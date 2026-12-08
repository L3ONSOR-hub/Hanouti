<?php
// Installation depuis la machine du serveur. Se verrouille seule (install.lock) une fois terminée.
if (is_file(__DIR__ . '/install.lock')) { http_response_code(403); exit('Déjà installé. Supprimez le fichier install.lock pour relancer l’installation, ou supprimez install.php.'); }
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Installation locale uniquement.'); }

/** Données de démonstration : clients, commandes sur 4 semaines, avis. Pour tester le tableau de bord. */
function seed_demo(PDO $pdo) {
    mt_srand(7);
    $people = [['Alaoui', 'Sara'], ['Benani', 'Youssef'], ['El Idrissi', 'Salma'], ['Tazi', 'Omar'], ['Chraibi', 'Imane'], ['Berrada', 'Mehdi'], ['Fassi', 'Nada'], ['Lahlou', 'Karim']];
    $cities = ['Casablanca', 'Rabat', 'Marrakech', 'Tanger', 'Fès', 'Agadir', 'El Jadida', 'Meknès'];
    $hash = password_hash('Demo1234!', PASSWORD_DEFAULT);
    $insUser = $pdo->prepare('INSERT INTO users (nom, prenom, email, telephone, adresse, password) VALUES (?, ?, ?, ?, ?, ?)');
    $users = [];
    foreach ($people as $i => $p) {
        $insUser->execute([$p[0], $p[1], 'client' . ($i + 1) . '@demo.ma', sprintf('06%08d', 12345670 + $i * 1111111), 'Rue Al Massira n° ' . (10 + $i * 3), $hash]);
        $users[] = ['id' => (int)$pdo->lastInsertId(), 'city' => $cities[$i]];
    }
    $products = $pdo->query('SELECT id, prix, stock, seuil_alerte FROM products')->fetchAll(PDO::FETCH_ASSOC);
    $stock = array_column($products, 'stock', 'id');
    $price = array_column($products, 'prix', 'id');
    $comments = ['Très satisfait, conforme à la description.', 'Bonne qualité, livraison rapide.', 'Excellent rapport qualité-prix.', 'Correct, sans plus.', 'Je recommande vivement !', 'Produit élégant, emballage soigné.'];
    $reviewed = [];
    $q = fn($sql, $a) => $pdo->prepare($sql)->execute($a);
    $pdo->beginTransaction();
    for ($k = 0; $k < 40; $k++) {
        $age = mt_rand(0, 27);                                   // jours écoulés
        $ts = time() - $age * 86400 - mt_rand(0, 40000);
        $user = $users[array_rand($users)];
        $picked = array_rand($products, mt_rand(1, 3));
        $lines = [];
        foreach ((array)$picked as $idx) {
            $pid = (int)$products[$idx]['id'];
            $qty = mt_rand(1, 2);
            if ($stock[$pid] >= $qty + 3) $lines[$pid] = $qty;
        }
        if (!$lines) continue;
        $total = 0;
        foreach ($lines as $pid => $qty) $total += $price[$pid] * $qty;
        $online = mt_rand(1, 100) <= 60;
        // Avancement selon l'ancienneté de la commande
        $roll = mt_rand(1, 100);
        if ($age > 6)      $delivery = $roll <= 78 ? 'livrée' : ($roll <= 86 ? 'annulée' : 'en livraison');
        elseif ($age > 2)  $delivery = $roll <= 50 ? 'expédiée' : ($roll <= 85 ? 'en livraison' : 'préparée');
        else               $delivery = $roll <= 80 ? 'préparée' : 'expédiée';
        $cancelled = $delivery === 'annulée';
        $dStatus = $cancelled ? 'préparée' : $delivery;
        $oStatus = $cancelled ? 'annulée' : ($dStatus === 'préparée' ? ($online ? 'confirmée' : 'en attente') : 'en préparation');
        $pStatus = $cancelled ? ($online ? 'remboursé' : 'annulé') : ($online || $dStatus === 'livrée' ? 'accepté' : 'en attente');

        $q('INSERT INTO orders (user_id, date_commande, total, statut) VALUES (?, ?, ?, ?)', [$user['id'], date('Y-m-d H:i:s', $ts), $total, $oStatus]);
        $oid = (int)$pdo->lastInsertId();
        foreach ($lines as $pid => $qty) {
            $q('INSERT INTO order_items (order_id, product_id, quantite, prix) VALUES (?, ?, ?, ?)', [$oid, $pid, $qty, $price[$pid]]);
            if (!$cancelled) { $q('UPDATE products SET stock = stock - ? WHERE id = ?', [$qty, $pid]); $stock[$pid] -= $qty; }
        }
        $q('INSERT INTO payments (order_id, mode, date_paiement, montant, statut, reference) VALUES (?, ?, ?, ?, ?, ?)',
            [$oid, $online ? 'en_ligne' : 'livraison', $pStatus === 'accepté' ? date('Y-m-d H:i:s', $ts) : null, $total, $pStatus, 'PAY-' . strtoupper(bin2hex(random_bytes(6)))]);
        $q('INSERT INTO deliveries (order_id, adresse, ville, telephone, statut, date_prevue) VALUES (?, ?, ?, ?, ?, ?)',
            [$oid, 'Rue Al Massira n° ' . mt_rand(1, 90), $user['city'], '0612345678', $dStatus, date('Y-m-d', $ts + 3 * 86400)]);
        $q('INSERT INTO invoices (order_id, numero, date_facture) VALUES (?, ?, ?)', [$oid, sprintf('FAC-%s-%05d', date('Y', $ts), $oid), date('Y-m-d', $ts)]);

        if ($dStatus === 'livrée') foreach ($lines as $pid => $qty) {
            if (isset($reviewed[$user['id'] . '-' . $pid]) || mt_rand(1, 100) > 50) continue;
            $reviewed[$user['id'] . '-' . $pid] = true;
            $q('INSERT INTO reviews (user_id, product_id, note, commentaire, created) VALUES (?, ?, ?, ?, ?)',
                [$user['id'], $pid, mt_rand(3, 5), $comments[array_rand($comments)], date('Y-m-d H:i:s', $ts + 4 * 86400)]);
        }
    }
    // Quelques produits en alerte de stock pour illustrer le tableau de bord
    $pdo->exec("UPDATE products SET stock = 3 WHERE nom = 'Veste en cuir'");
    $pdo->exec("UPDATE products SET stock = 2 WHERE nom LIKE 'Écran 24%'");
    $pdo->exec("UPDATE products SET stock = 0 WHERE nom LIKE 'Haltères%'");
    $pdo->commit();
}


/**
 * Lit un script SQL : d'abord le fichier à côté d'install.php (ou dans sql/), sinon la copie intégrée install_data.php.
 * Ainsi l'installation fonctionne même si database.sql / seed.sql ont été perdus lors d'une copie ou d'un partage.
 */
function install_sql($name) {
    foreach ([__DIR__ . '/' . $name, __DIR__ . '/sql/' . $name] as $file) {
        if (is_file($file) && is_readable($file)) {
            $sql = file_get_contents($file);
            if ($sql !== false && trim($sql) !== '') return str_replace("\r\n", "\n", $sql);
        }
    }
    if (is_file(__DIR__ . '/install_data.php')) {
        $data = require __DIR__ . '/install_data.php';
        if (!empty($data[$name])) return str_replace("\r\n", "\n", $data[$name]);
    }
    throw new RuntimeException("Fichier $name introuvable. Copiez à nouveau tout le dossier du projet (database.sql, seed.sql et install_data.php doivent être à côté d'install.php), puis relancez l'installation.");
}

$message = '';
$done = false;
$demoInfo = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = ['driver' => 'mysql', 'host' => trim((string)($_POST['host'] ?? '127.0.0.1')) ?: '127.0.0.1', 'port' => (int)($_POST['port'] ?? 3306),
           'name' => trim((string)($_POST['name'] ?? 'hanouti')) ?: 'hanouti', 'user' => (string)($_POST['user'] ?? 'root'), 'pass' => (string)($_POST['pass'] ?? ''),
           'app_url' => rtrim(trim((string)($_POST['app_url'] ?? '')), '/'),
           // E-mails envoyés par PHPMailer : serveur SMTP de test Mailtrap (facultatif)
           'mail' => ['host' => trim((string)($_POST['smtp_host'] ?? '')), 'port' => (int)($_POST['smtp_port'] ?? 2525) ?: 2525,
                      'user' => trim((string)($_POST['smtp_user'] ?? '')), 'pass' => (string)($_POST['smtp_pass'] ?? ''), 'from' => 'boutique@hanouti.ma']];
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db['name'])) {
        $message = 'Nom de base invalide (lettres, chiffres et _ uniquement).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $message = 'Compte administrateur : e-mail valide et mot de passe de 8 caractères minimum.';
    } elseif ($db['app_url'] !== '' && !preg_match('#^https?://[^\s]+$#', $db['app_url'])) {
        $message = 'Adresse du site invalide (exemple : https://hanouti.example.com).';
    } else {
        try {
            $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$db['name']}`");
            foreach (array_filter(array_map('trim', explode(';', install_sql('database.sql')))) as $sql) {
                if (preg_match('/^(CREATE DATABASE|USE)\b/i', $sql)) continue;   // la base est déjà créée ci-dessus
                $pdo->exec($sql);
            }
            if (!$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn()) {
                $seed = preg_replace('/^\s*(USE\s+\w+;|SET NAMES[^;]*;)/mi', '', install_sql('seed.sql'));
                $pdo->exec('SET NAMES utf8mb4');
                foreach (array_filter(array_map('trim', explode(";\n", $seed))) as $sql) $pdo->exec($sql);
            }
            $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?'); $exists->execute([$email]);
            if ($exists->fetchColumn()) {
                $message = 'Connexion enregistrée. Ce compte existe déjà : son mot de passe n’a pas changé.';
            } else {
                $pdo->prepare("INSERT INTO users (nom, prenom, email, password, role) VALUES ('Admin', 'Hanouti', ?, ?, 'admin')")
                    ->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
                $message = 'Installation terminée.';
            }
            if (!empty($_POST['demo']) && !$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn()) { seed_demo($pdo); $demoInfo = true; }
            if (file_put_contents(__DIR__ . '/config.local.php', "<?php\nreturn " . var_export($db, true) . ";\n") === false) {
                throw new RuntimeException('Impossible d’écrire config.local.php dans le dossier du site.');
            }
            @file_put_contents(__DIR__ . '/install.lock', 'Installé le ' . date('c') . "\n");
            $done = true;
        } catch (Exception $e) {
            $message = 'Erreur : ' . $e->getMessage();
        }
    }
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Installation Hanouti</title>
<style>
body{font-family:system-ui,sans-serif;background:#fbf9f4;color:#1c2a26;margin:0;padding:32px 16px}
.box{max-width:480px;margin:0 auto;background:#fffefa;border:1px solid #e8e2d8;padding:30px;box-shadow:0 12px 34px rgba(34,29,20,.07)}
h1{font-family:Georgia,serif;margin:0 0 4px}h3{margin:22px 0 6px;font-size:.8rem;letter-spacing:.14em;text-transform:uppercase;color:#8a6a1c}
label{display:block;font-size:.85rem;margin-top:10px}input:not([type=checkbox]){width:100%;box-sizing:border-box;padding:10px;margin-top:4px;border:1px solid #ddd6ca}
button{width:100%;margin-top:22px;padding:12px;background:#0c3d33;color:#fff;border:0;font-weight:700;cursor:pointer}button:hover{background:#c9a24b;color:#0c3d33}
.msg{padding:10px 12px;background:#f3efe6;border-left:3px solid #c9a24b;margin:14px 0}.check{display:flex;gap:8px;align-items:flex-start}.check input{width:auto;margin-top:3px}small{color:#68645d}
</style></head><body><div class="box">
<h1>Installation Hanouti</h1><small>Boutique e-commerce PHP / MySQL</small>
<?php if ($message): ?><div class="msg"><strong><?= $h($message) ?></strong></div><?php endif; ?>
<?php if ($done): ?>
<p><a href="login.php">Se connecter</a> · <a href="index.php">Ouvrir la boutique</a></p>
<?php if ($demoInfo): ?><div class="msg">Données de démonstration créées : comptes <strong>client1@demo.ma</strong> à <strong>client8@demo.ma</strong>, mot de passe <strong>Demo1234!</strong></div><?php endif; ?>
<p>L’installation est verrouillée (<code>install.lock</code>). Pour plus de sécurité, supprimez aussi le fichier <code>install.php</code>.</p>
<?php else: ?>
<form method="post">
<h3>MySQL</h3>
<label>Hôte<input name="host" value="<?= $h($_POST['host'] ?? '127.0.0.1') ?>" required></label>
<label>Port<input type="number" name="port" value="<?= $h($_POST['port'] ?? 3306) ?>" required></label>
<label>Utilisateur<input name="user" value="<?= $h($_POST['user'] ?? 'root') ?>" required></label>
<label>Mot de passe MySQL (vide par défaut avec XAMPP)<input type="password" name="pass"></label>
<label>Nom de la base<input name="name" value="<?= $h($_POST['name'] ?? 'hanouti') ?>" required></label>
<h3>Compte administrateur du site</h3>
<label>E-mail<input type="email" name="email" value="<?= $h($_POST['email'] ?? '') ?>" required></label>
<label>Mot de passe (8 caractères minimum)<input type="password" name="password" minlength="8" required></label>
<h3>E-mails : Mailtrap (facultatif)</h3>
<small>Créez une boîte de test gratuite sur mailtrap.io (Email Testing &gt; SMTP) et copiez ses identifiants. Vide : mail() de PHP.</small>
<label>Serveur SMTP<input name="smtp_host" placeholder="sandbox.smtp.mailtrap.io" value="<?= $h($_POST['smtp_host'] ?? '') ?>"></label>
<label>Port<input type="number" name="smtp_port" value="<?= $h($_POST['smtp_port'] ?? 2525) ?>"></label>
<label>Utilisateur SMTP<input name="smtp_user" value="<?= $h($_POST['smtp_user'] ?? '') ?>"></label>
<label>Mot de passe SMTP<input type="password" name="smtp_pass"></label>
<h3>Options</h3>
<label>Adresse publique du site (facultatif, pour les liens des e-mails)<input name="app_url" placeholder="https://hanouti.example.com" value="<?= $h($_POST['app_url'] ?? '') ?>"></label>
<label class="check"><input type="checkbox" name="demo" value="1" <?= !empty($_POST['demo']) ? 'checked' : '' ?>><span>Ajouter des données de démonstration (clients, commandes, avis) pour tester le tableau de bord</span></label>
<button>Installer</button>
</form>
<?php endif; ?>
</div></body></html>
