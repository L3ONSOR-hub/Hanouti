<?php
// Facture PDF générée avec Dompdf à la création de la commande, enregistrée dans factures/ (chemin dans invoices.chemin_pdf).
// Si le fichier manque (ou après un changement de statut), il est régénéré au téléchargement.
use Dompdf\Dompdf;
use Dompdf\Options;

const INVOICE_DIR = 'factures';

/** Ajoute la colonne chemin_pdf aux bases créées avant cette version (mise à jour sans réimport). */
function ensure_invoice_path_column() {
    static $done = false;
    if ($done || DB_DRIVER !== 'mysql') return;
    $done = true;
    $exists = query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'invoices' AND COLUMN_NAME = 'chemin_pdf'")->fetchColumn();
    if (!$exists) query('ALTER TABLE invoices ADD COLUMN chemin_pdf VARCHAR(255) NULL');
}

function invoice_data($orderId) {
    $o = query('SELECT o.*, f.numero, f.date_facture, p.mode, p.statut AS paiement, p.reference, d.adresse, d.ville, d.telephone, d.statut AS livraison, u.nom, u.prenom, u.email
                FROM orders o JOIN invoices f ON f.order_id = o.id JOIN payments p ON p.order_id = o.id
                JOIN deliveries d ON d.order_id = o.id JOIN users u ON u.id = o.user_id WHERE o.id = ?', [(int)$orderId])->fetch();
    if (!$o) return null;
    $o['items'] = query('SELECT i.*, p.nom FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ? ORDER BY i.id', [$o['id']])->fetchAll();
    return $o;
}

function invoice_html(array $o) {
    $rows = '';
    foreach ($o['items'] as $n => $i) {
        $rows .= '<tr class="' . ($n % 2 ? 'alt' : '') . '"><td>' . e($i['nom']) . '</td><td class="c">' . (int)$i['quantite'] . '</td><td class="r">'
               . money($i['prix'] / (1 + VAT_RATE)) . '</td><td class="r">' . money($i['prix'] * $i['quantite']) . '</td></tr>';
    }
    $ttc = (float)$o['total']; $ht = $ttc / (1 + VAT_RATE);
    $mode = $o['mode'] === 'en_ligne' ? 'Carte bancaire (paiement simulé)' : 'Paiement à la livraison';
    $cancel = $o['statut'] === 'annulée' ? '<div class="stamp">Commande annulée</div>' : '';
    return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><style>
@page { margin: 0; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #211f1b; margin: 0; }
.head { background: #0c3d33; color: #f6efdc; padding: 28px 40px 22px; border-bottom: 4px solid #c9a24b; }
.brand { font-family: "DejaVu Serif", serif; font-size: 30px; font-weight: bold; }
.tag { color: #c9a24b; font-size: 10px; letter-spacing: 1px; }
.doc { float: right; text-align: right; }
.doc h1 { margin: 0; color: #c9a24b; font-size: 22px; letter-spacing: 2px; }
.wrap { padding: 26px 40px; }
.cols td { vertical-align: top; width: 50%; padding: 0; }
.lbl { color: #a07d2e; font-size: 9px; font-weight: bold; letter-spacing: 1.5px; margin-bottom: 4px; }
.name { font-size: 13px; font-weight: bold; color: #0c3d33; }
.muted { color: #5e6b66; }
table.items { width: 100%; border-collapse: collapse; margin-top: 22px; }
.items th { background: #0f6b57; color: #fff; padding: 8px 10px; text-align: left; font-size: 10px; }
.items td { padding: 8px 10px; border-bottom: 1px solid #ece6d8; }
.items tr.alt td { background: #f3f7f4; }
.c, .items th.c { text-align: center; } .r, .items th.r { text-align: right; }
.totals { width: 260px; margin-left: auto; margin-top: 14px; border-collapse: collapse; }
.totals td { padding: 5px 10px; }
.totals .grand td { background: #c9a24b; color: #0c3d33; font-weight: bold; font-size: 13px; padding: 9px 10px; }
.pay { margin-top: 18px; padding: 10px 12px; background: #f7f3e8; border-left: 3px solid #c9a24b; }
.stamp { position: absolute; top: 300px; left: 120px; transform: rotate(-18deg); border: 4px solid #b3261e; color: #b3261e; font-size: 34px; font-weight: bold; padding: 6px 18px; opacity: .55; text-transform: uppercase; }
.foot { position: fixed; bottom: 0; left: 0; right: 0; padding: 14px 40px 22px; border-top: 1px solid #c9a24b; color: #5e6b66; font-size: 9px; }
</style></head><body>
<div class="head"><div class="doc"><h1>FACTURE</h1><div>' . e($o['numero']) . '</div><div class="tag">Date : ' . date('d/m/Y', strtotime($o['date_facture'])) . ' · Commande #' . (int)$o['id'] . '</div></div>
<div class="brand">Hanouti</div><div class="tag">VOTRE BOUTIQUE, VOTRE TRÉSOR</div></div>
' . $cancel . '
<div class="wrap">
<table class="cols" width="100%"><tr>
<td><div class="lbl">FACTURÉ À</div><div class="name">' . e($o['prenom'] . ' ' . $o['nom']) . '</div><div class="muted">' . e($o['email']) . '</div></td>
<td><div class="lbl">LIVRAISON</div><div>' . e($o['adresse']) . '</div><div>' . e($o['ville']) . '</div><div class="muted">Tél : ' . e($o['telephone']) . '</div></td>
</tr></table>
<table class="items"><thead><tr><th>Produit</th><th class="c">Qté</th><th class="r">Prix unitaire HT</th><th class="r">Montant TTC</th></tr></thead><tbody>' . $rows . '</tbody></table>
<table class="totals"><tr><td>Total HT</td><td class="r">' . money($ht) . '</td></tr><tr><td>TVA (' . (int)(VAT_RATE * 100) . ' %)</td><td class="r">' . money($ttc - $ht) . '</td></tr>
<tr class="grand"><td>TOTAL TTC</td><td class="r">' . money($ttc) . '</td></tr></table>
<div class="pay"><strong>Paiement :</strong> ' . e($mode) . ' · référence ' . e($o['reference']) . '<br><strong>Statut du paiement :</strong> ' . e($o['paiement']) . ' · <strong>Commande :</strong> ' . e($o['statut']) . ' · <strong>Livraison :</strong> ' . e($o['livraison']) . '</div>
</div>
<div class="foot"><strong style="color:#0c3d33">Merci pour votre confiance.</strong><br>Hanouti · Projet pédagogique : aucune transaction réelle. Facture générée le ' . date('d/m/Y à H:i') . '.</div>
</body></html>';
}

/** Génère (ou régénère) la facture PDF d'une commande et enregistre son chemin. Retourne le chemin relatif. */
function generate_invoice_pdf($orderId) {
    ensure_invoice_path_column();
    $o = invoice_data($orderId);
    if (!$o) throw new DomainException('Facture introuvable.');
    $options = new Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('isRemoteEnabled', false);
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml(invoice_html($o), 'UTF-8');
    $dompdf->setPaper('A4');
    $dompdf->render();
    if (!is_dir(__DIR__ . '/' . INVOICE_DIR)) mkdir(__DIR__ . '/' . INVOICE_DIR, 0775, true);
    $path = INVOICE_DIR . '/' . preg_replace('/[^A-Za-z0-9_-]/', '', $o['numero']) . '.pdf';
    file_put_contents(__DIR__ . '/' . $path, $dompdf->output());
    query('UPDATE invoices SET chemin_pdf = ? WHERE order_id = ?', [$path, $o['id']]);
    return $path;
}

/** Supprime le PDF enregistré : il sera régénéré avec les nouveaux statuts au prochain téléchargement. */
function invalidate_invoice($orderId) {
    ensure_invoice_path_column();
    $path = query('SELECT chemin_pdf FROM invoices WHERE order_id = ?', [(int)$orderId])->fetchColumn();
    if ($path && is_file(__DIR__ . '/' . $path)) @unlink(__DIR__ . '/' . $path);
}
