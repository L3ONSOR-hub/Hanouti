<?php
require_once __DIR__ . '/invoice_lib.php';
// Logique métier des commandes : chaque opération est faite dans une transaction.

/** Enregistre la commande, ses lignes, le paiement, la livraison et la facture. Retourne le numéro de commande. */
function place_order($userId, array $delivery, $mode, $expectedTotal) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        // Verrouille le panier : un double clic ne crée pas deux commandes
        query('SELECT id FROM carts WHERE user_id = ?' . lock_clause(), [$userId])->fetch();
        $lines = cart_lines($userId);
        if (!$lines) throw new DomainException('Votre panier est vide.');

        $total = 0;
        foreach ($lines as $i => $line) {
            // Verrouille chaque produit : le stock reste cohérent en accès concurrent
            $p = query('SELECT nom, prix, stock, seuil_alerte, actif FROM products WHERE id = ?' . lock_clause(), [$line['id']])->fetch();
            if (!$p || !$p['actif'] || $p['stock'] < $line['quantite']) {
                throw new DomainException('Stock insuffisant pour : ' . $line['nom']);
            }
            $lines[$i] = array_merge($line, $p);
            $total += $p['prix'] * $line['quantite'];
        }
        $total = round($total, 2);
        if (abs($total - $expectedTotal) > 0.001) throw new DomainException('Les prix ont changé. Vérifiez votre commande.');

        $online = $mode === 'en_ligne';
        query('INSERT INTO orders (user_id, date_commande, total, statut) VALUES (?, ?, ?, ?)',
            [$userId, now(), $total, $online ? 'confirmée' : 'en attente']);
        $orderId = (int)$pdo->lastInsertId();

        foreach ($lines as $l) {
            query('INSERT INTO order_items (order_id, product_id, quantite, prix) VALUES (?, ?, ?, ?)',
                [$orderId, $l['id'], $l['quantite'], $l['prix']]);
            query('UPDATE products SET stock = stock - ? WHERE id = ?', [$l['quantite'], $l['id']]);
            $rest = $l['stock'] - $l['quantite'];
            // Alerte au passage sous le seuil, et à la rupture complète
            if ($rest < $l['seuil_alerte'] && ($l['stock'] >= $l['seuil_alerte'] || $rest === 0)) {
                notify_admins('stock_bas', $rest === 0 ? "Rupture de stock : {$l['nom']}" : "Stock bas : {$l['nom']} ($rest restant(s))");
            }
        }
        query('INSERT INTO payments (order_id, mode, date_paiement, montant, statut, reference) VALUES (?, ?, ?, ?, ?, ?)',
            [$orderId, $mode, $online ? now() : null, $total, $online ? 'accepté' : 'en attente', 'PAY-' . strtoupper(bin2hex(random_bytes(6)))]);
        query('INSERT INTO deliveries (order_id, adresse, ville, telephone, date_prevue) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $delivery['adresse'], $delivery['ville'], $delivery['telephone'], date('Y-m-d', strtotime('+3 days'))]);
        query('INSERT INTO invoices (order_id, numero, date_facture) VALUES (?, ?, ?)',
            [$orderId, sprintf('FAC-%s-%05d', date('Y'), $orderId), date('Y-m-d')]);
        query('DELETE FROM cart_items WHERE cart_id = ?', [cart_id($userId)]);

        notify($userId, 'statut_commande', "Commande #$orderId enregistrée.");
        notify_admins('nouvelle_commande', "Nouvelle commande #$orderId (" . money($total) . ')');
        $pdo->commit();
        // Facture PDF créée juste après la validation (une erreur ici n'annule pas la commande : le PDF sera régénéré au téléchargement)
        try { generate_invoice_pdf($orderId); } catch (Throwable $e) { error_log('Facture #' . $orderId . ' : ' . $e->getMessage()); }
        return $orderId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function locked_order($orderId) {
    $o = query('SELECT * FROM orders WHERE id = ?' . lock_clause(), [$orderId])->fetch();
    if (!$o) throw new DomainException('Commande introuvable.');
    return $o;
}

/** Change le statut d'une commande. L'annulation remet le stock et rembourse un paiement accepté. */
function set_order_status($orderId, $status) {
    global $pdo;
    if (!in_array($status, ORDER_STATUSES, true)) throw new DomainException('Statut inconnu.');
    $pdo->beginTransaction();
    try {
        $o = locked_order($orderId);
        if ($o['statut'] === 'annulée') throw new DomainException('Une commande annulée ne peut plus changer.');
        if ($o['statut'] === $status) { $pdo->commit(); return; }

        if ($status === 'annulée') {
            $delivery = query('SELECT statut FROM deliveries WHERE order_id = ?', [$orderId])->fetchColumn();
            if ($delivery !== 'préparée') throw new DomainException('Commande déjà expédiée : annulation impossible.');
            foreach (query('SELECT product_id, quantite FROM order_items WHERE order_id = ?', [$orderId])->fetchAll() as $i) {
                query('UPDATE products SET stock = stock + ? WHERE id = ?', [$i['quantite'], $i['product_id']]);
            }
            $paid = query('SELECT statut FROM payments WHERE order_id = ?', [$orderId])->fetchColumn() === 'accepté';
            query('UPDATE payments SET statut = ? WHERE order_id = ?', [$paid ? 'remboursé' : 'annulé', $orderId]);
        } elseif (array_search($status, ORDER_STATUSES) < array_search($o['statut'], ORDER_STATUSES)) {
            throw new DomainException('Le statut ne peut pas revenir en arrière.');
        }
        query('UPDATE orders SET statut = ? WHERE id = ?', [$status, $orderId]);
        notify($o['user_id'], 'statut_commande', "Commande #$orderId : $status.");
        $pdo->commit();
        invalidate_invoice($orderId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Annulation demandée par le client : possible tant que la commande n'est pas expédiée. */
function cancel_order_as_customer($orderId, $userId) {
    $owner = query('SELECT user_id FROM orders WHERE id = ?', [$orderId])->fetchColumn();
    if ((int)$owner !== (int)$userId) throw new DomainException('Commande introuvable.');
    set_order_status($orderId, 'annulée');
    notify_admins('statut_commande', "Commande #$orderId annulée par le client.");
}

/** Fait avancer la livraison d'une étape. À la livraison, un paiement « à la livraison » devient accepté. */
function advance_delivery($orderId) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $o = locked_order($orderId);
        if ($o['statut'] === 'annulée') throw new DomainException('Commande annulée : pas de livraison.');
        $current = query('SELECT statut FROM deliveries WHERE order_id = ?', [$orderId])->fetchColumn();
        $next = DELIVERY_STATUSES[array_search($current, DELIVERY_STATUSES) + 1] ?? null;
        if (!$next) throw new DomainException('Commande déjà livrée.');
        query('UPDATE deliveries SET statut = ? WHERE order_id = ?', [$next, $orderId]);
        if ($o['statut'] !== 'en préparation') query("UPDATE orders SET statut = 'en préparation' WHERE id = ?", [$orderId]);
        if ($next === 'livrée') {
            query("UPDATE payments SET statut = 'accepté', date_paiement = ? WHERE order_id = ? AND statut = 'en attente'", [now(), $orderId]);
        }
        notify($o['user_id'], 'statut_commande', "Commande #$orderId : livraison $next.");
        $pdo->commit();
        invalidate_invoice($orderId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
