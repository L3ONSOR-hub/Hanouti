<?php
require 'config.php';
require 'orders_lib.php';
$me = need_admin();

$tabs = [
    'stats'      => ['Tableau de bord', 'bi-speedometer2'],
    'products'   => ['Produits', 'bi-box-seam'],
    'categories' => ['Catégories', 'bi-tags'],
    'orders'     => ['Commandes', 'bi-bag-check'],
    'reviews'    => ['Avis', 'bi-star'],
    'users'      => ['Utilisateurs', 'bi-people'],
    'mails'      => ['E-mails', 'bi-envelope'],
];
$page = isset($tabs[$_GET['page'] ?? '']) ? $_GET['page'] : 'stats';

// ---------- Images : fichier téléversé (type réel vérifié) ou URL http(s) ----------
function product_image() {
    $file = $_FILES['photo'] ?? null;
    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $mime = $file['error'] === UPLOAD_ERR_OK ? mime_content_type($file['tmp_name']) : '';
        if (!isset($types[$mime]) || $file['size'] > 2 * 1024 * 1024) throw new DomainException('Image refusée (JPG, PNG, WEBP ou GIF, 2 Mo max).');
        $name = 'uploads/p_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $name)) throw new DomainException('Téléversement impossible.');
        return $name;
    }
    $url = post('image');
    if ($url !== '' && !preg_match('#^(https?://|uploads/|assets/)#', $url)) throw new DomainException('Adresse d’image invalide.');
    return $url;
}
function product_fields() {
    $name = post('nom'); $price = post('prix'); $stock = post('stock'); $limit = post('seuil_alerte');
    if ($name === '' || !is_numeric($price) || $price <= 0 || !ctype_digit($stock) || !ctype_digit($limit)) {
        throw new DomainException('Nom, prix positif, stock et seuil sont obligatoires.');
    }
    return [$name, post('description'), $price, product_image(), (int)post('category_id') ?: null, (int)$stock, (int)$limit];
}

// ---------- Actions (toutes en POST avec jeton CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('a'); $id = (int)post('id');
    $type = 'success'; $msg = 'Action effectuée.';
    try {
        switch ($a) {
            case 'cat_add':
            case 'cat_edit':
                if (post('nom') === '') throw new DomainException('Nom de catégorie obligatoire.');
                if ($a === 'cat_add') query('INSERT INTO categories (nom) VALUES (?)', [post('nom')]);
                else query('UPDATE categories SET nom = ? WHERE id = ?', [post('nom'), $id]);
                break;
            case 'cat_del': query('DELETE FROM categories WHERE id = ?', [$id]); break;
            case 'prod_add':
                query('INSERT INTO products (nom, description, prix, image, category_id, stock, seuil_alerte) VALUES (?, ?, ?, ?, ?, ?, ?)', product_fields());
                $msg = 'Produit ajouté.';
                break;
            case 'prod_edit':
                query('UPDATE products SET nom = ?, description = ?, prix = ?, image = ?, category_id = ?, stock = ?, seuil_alerte = ? WHERE id = ?', [...product_fields(), $id]);
                $msg = 'Produit modifié.';
                break;
            case 'prod_del':
                // Archivage : l'historique des commandes reste intact
                query('UPDATE products SET actif = 0 WHERE id = ?', [$id]);
                query('DELETE FROM cart_items WHERE product_id = ?', [$id]);
                $msg = 'Produit archivé.';
                break;
            case 'prod_restore': query('UPDATE products SET actif = 1 WHERE id = ?', [$id]); $msg = 'Produit réactivé.'; break;
            case 'order_status': set_order_status($id, post('statut')); break;
            case 'delivery_next': advance_delivery($id); break;
            case 'review_del': query('DELETE FROM reviews WHERE id = ?', [$id]); $msg = 'Avis supprimé.'; break;
            case 'user_role':
                if ($id === (int)$me['id']) throw new DomainException('Vous ne pouvez pas changer votre propre rôle.');
                if (!in_array(post('role'), ['client', 'admin'], true)) throw new DomainException('Rôle inconnu.');
                query('UPDATE users SET role = ? WHERE id = ?', [post('role'), $id]);
                break;
            case 'user_toggle':
                if ($id === (int)$me['id']) throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
                query('UPDATE users SET actif = 1 - actif WHERE id = ?', [$id]);
                break;
            case 'user_del':
                if ($id === (int)$me['id']) throw new DomainException('Vous ne pouvez pas supprimer votre compte.');
                // Un compte avec commandes est désactivé, sinon supprimé
                if (query('SELECT 1 FROM orders WHERE user_id = ?', [$id])->fetch()) { query('UPDATE users SET actif = 0 WHERE id = ?', [$id]); $msg = 'Compte désactivé (il a des commandes).'; }
                else query('DELETE FROM users WHERE id = ?', [$id]);
                break;
            case 'mail_send':
                $report = process_mail_queue();
                $sent = count(array_filter($report, fn($r) => $r['ok']));
                $msg = $report ? "$sent e-mail(s) envoyé(s) sur " . count($report) . '.' : 'Aucun e-mail en attente.';
                if ($report && $sent < count($report)) { $type = 'warning'; $msg .= ' Vérifiez la configuration SMTP (Mailtrap) dans config.local.php. Détail : ' . ($report[0]['error'] ?? ''); }
                break;
            default: throw new DomainException('Action inconnue.');
        }
        flash($msg, $type);
    } catch (DomainException $ex) {
        flash($ex->getMessage(), 'danger');
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        flash('Opération impossible : une donnée existante en dépend ou une valeur est invalide.', 'danger');
    }
    redirect("admin.php?page=$page");
}

function hidden($action, $id = 0) {
    return csrf_field() . '<input type="hidden" name="a" value="' . e($action) . '"><input type="hidden" name="id" value="' . (int)$id . '">';
}
$cats = query('SELECT * FROM categories ORDER BY nom')->fetchAll();
$todo = (int)query("SELECT COUNT(*) FROM orders o JOIN deliveries d ON d.order_id = o.id WHERE o.statut <> 'annulée' AND d.statut = 'préparée'")->fetchColumn();
$mailsWaiting = (int)query("SELECT COUNT(*) FROM jobs WHERE statut = 'en attente'")->fetchColumn();
$badges = ['orders' => $todo, 'mails' => $mailsWaiting];
$needChart = $page === 'stats';
$pageTitle = 'Administration · ' . $tabs[$page][0];
include 'header.php'; ?>
<div class="adm-head">
  <div><span class="hn-eyebrow">Hanouti · ADMINISTRATION</span><h1><?= e($tabs[$page][0]) ?></h1></div>
  <?php if ($page === 'products'): ?><button class="btn btn-gold" data-new-product><i class="bi bi-plus-lg me-1"></i>Nouveau produit</button><?php endif; ?>
</div>
<nav class="adm-tabs" aria-label="Sections d’administration">
  <?php foreach ($tabs as $k => [$label, $icon]): ?>
    <a href="?page=<?= $k ?>" class="<?= $page === $k ? 'active' : '' ?>"><i class="bi <?= $icon ?>"></i><?= e($label) ?><?php if (!empty($badges[$k])): ?><span class="count"><?= (int)$badges[$k] ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($page === 'stats'):
    $count = fn($sql) => (int)query($sql)->fetchColumn();
    $revenue = (float)query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE statut <> 'annulée'")->fetchColumn();
    $lowCount = $count('SELECT COUNT(*) FROM products WHERE actif = 1 AND stock < seuil_alerte');
    $kpis = [
        ['bi-cash-coin', 'Chiffre d’affaires', money($revenue), ''],
        ['bi-bag-check', 'Commandes', $count('SELECT COUNT(*) FROM orders'), ''],
        ['bi-people', 'Clients', $count("SELECT COUNT(*) FROM users WHERE role = 'client' AND actif = 1"), ''],
        ['bi-box-seam', 'Produits', $count('SELECT COUNT(*) FROM products WHERE actif = 1'), ''],
        ['bi-truck', 'À expédier', $todo, $todo ? 'warn' : ''],
        ['bi-exclamation-triangle', 'Stocks bas', $lowCount, $lowCount ? 'warn' : ''],
    ];
    // Ventes des 14 derniers jours (jours sans vente à zéro)
    $since = date('Y-m-d', strtotime('-13 days'));
    $byDay = [];
    foreach (query("SELECT DATE(date_commande) AS d, SUM(total) AS s, COUNT(*) AS n FROM orders WHERE statut <> 'annulée' AND date_commande >= ? GROUP BY DATE(date_commande)", [$since . ' 00:00:00'])->fetchAll() as $r) $byDay[$r['d']] = $r;
    $days = ['labels' => [], 'revenue' => [], 'orders' => []];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $days['labels'][] = date('d/m', strtotime($d));
        $days['revenue'][] = (float)($byDay[$d]['s'] ?? 0);
        $days['orders'][] = (int)($byDay[$d]['n'] ?? 0);
    }
    $statusCounts = array_column(query('SELECT statut, COUNT(*) AS n FROM orders GROUP BY statut')->fetchAll(), 'n', 'statut');
    $status = ['labels' => ORDER_STATUSES, 'values' => array_map(fn($s) => (int)($statusCounts[$s] ?? 0), ORDER_STATUSES)];
    $topRows = query("SELECT p.nom, SUM(i.quantite) AS q FROM order_items i JOIN orders o ON o.id = i.order_id JOIN products p ON p.id = i.product_id
                      WHERE o.statut <> 'annulée' GROUP BY p.id, p.nom ORDER BY q DESC LIMIT 5")->fetchAll();
    $top = ['labels' => array_column($topRows, 'nom'), 'values' => array_map('intval', array_column($topRows, 'q'))];
    $low = query('SELECT id, nom, stock, seuil_alerte FROM products WHERE actif = 1 AND stock < seuil_alerte ORDER BY stock LIMIT 8')->fetchAll();
    $recent = query('SELECT o.id, o.total, o.date_commande, o.statut, u.prenom, u.nom FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 6')->fetchAll();
?>
<div class="kpi-grid">
  <?php foreach ($kpis as [$icon, $label, $value, $cls]): ?>
    <div class="kpi <?= $cls ?>"><span class="kpi-icon"><i class="bi <?= $icon ?>"></i></span><div><small><?= e($label) ?></small><strong><?= e($value) ?></strong></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-3">
  <div class="col-lg-8"><div class="adm-card h-100"><h2>Ventes des 14 derniers jours</h2><div class="chart-box"><canvas id="chart-revenue" aria-label="Graphique des ventes"></canvas></div></div></div>
  <div class="col-lg-4"><div class="adm-card h-100"><h2>Commandes par statut</h2><div class="chart-box"><canvas id="chart-status" aria-label="Répartition des commandes"></canvas></div></div></div>
  <div class="col-lg-6"><div class="adm-card h-100"><h2>Produits les plus vendus</h2>
    <?php if ($top['labels']): ?><div class="chart-box"><canvas id="chart-top" aria-label="Meilleures ventes"></canvas></div><?php else: ?><p class="text-muted mb-0">Pas encore de ventes.</p><?php endif; ?></div></div>
  <div class="col-lg-6"><div class="adm-card h-100"><h2>Alertes de stock</h2>
    <?php foreach ($low as $p): ?>
      <div class="d-flex justify-content-between align-items-center py-2 border-bottom"><span><?= e($p['nom']) ?> <small class="text-muted">(seuil <?= (int)$p['seuil_alerte'] ?>)</small></span><span class="stock-pill <?= $p['stock'] == 0 ? 'out' : 'low' ?>"><?= (int)$p['stock'] ?></span></div>
    <?php endforeach; if (!$low) echo '<p class="text-muted mb-0"><i class="bi bi-check-circle me-1"></i>Aucun produit sous son seuil.</p>'; ?>
    <?php if ($low): ?><a href="?page=products" class="btn btn-sm btn-outline-dark mt-3">Gérer les stocks</a><?php endif; ?></div></div>
  <div class="col-12"><div class="adm-card"><h2>Dernières commandes</h2>
    <div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>N°</th><th>Client</th><th>Date</th><th>Statut</th><th class="text-end">Total</th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?><tr><td>#<?= (int)$o['id'] ?></td><td><?= e($o['prenom'] . ' ' . $o['nom']) ?></td><td><?= e(format_date($o['date_commande'])) ?></td><td><?= badge($o['statut']) ?></td><td class="text-end"><?= money($o['total']) ?></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="text-muted">Aucune commande.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<script type="application/json" id="chart-data"><?= json_encode(compact('days', 'status', 'top'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<?php elseif ($page === 'products'):
    $q = mb_substr(post_or_get('q'), 0, 80); $cat = (int)($_GET['c'] ?? 0); $arch = !empty($_GET['arch']);
    $where = [$arch ? 'p.actif = 0' : 'p.actif = 1']; $params = [];
    if ($q !== '') { $where[] = "p.nom LIKE ? ESCAPE '!'"; $params[] = '%' . like_escape($q) . '%'; }
    if ($cat) { $where[] = 'p.category_id = ?'; $params[] = $cat; }
    $w = implode(' AND ', $where);
    $total = (int)query("SELECT COUNT(*) FROM products p WHERE $w", $params)->fetchColumn();
    [$pg, $pages, $off] = paginate($total, 12, $_GET['p'] ?? 1);
    $rows = query("SELECT p.*, c.nom AS cat FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $w ORDER BY p.id DESC LIMIT 12 OFFSET $off", $params)->fetchAll();
?>
<form class="adm-toolbar" method="get"><input type="hidden" name="page" value="products">
  <input type="search" name="q" class="form-control grow" placeholder="Rechercher un produit…" value="<?= e($q) ?>">
  <select name="c" class="form-select" data-autosubmit><option value="0">Toutes les catégories</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?></select>
  <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="arch" name="arch" value="1" <?= $arch ? 'checked' : '' ?> data-autosubmit><label class="form-check-label" for="arch">Archivés</label></div>
  <button class="btn btn-primary">Filtrer</button>
</form>
<div class="table-responsive"><table class="table adm-table align-middle mb-3"><thead><tr><th></th><th>Produit</th><th>Catégorie</th><th class="text-end">Prix</th><th class="text-center">Stock</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $p):
    $json = json_encode(['id' => (int)$p['id'], 'nom' => $p['nom'], 'description' => $p['description'], 'prix' => $p['prix'], 'category_id' => $p['category_id'], 'stock' => (int)$p['stock'], 'seuil_alerte' => (int)$p['seuil_alerte'], 'image' => $p['image']], JSON_UNESCAPED_UNICODE);
    $cls = $p['stock'] == 0 ? 'out' : ($p['stock'] < $p['seuil_alerte'] ? 'low' : ''); ?>
  <tr>
    <td style="width:62px"><img class="thumb" src="<?= e(img_src($p['image'])) ?>" alt="" onerror="this.onerror=null;this.src='assets/placeholder.svg';"></td>
    <td><strong><?= e($p['nom']) ?></strong><br><small class="text-muted"><?= e(mb_strimwidth((string)$p['description'], 0, 70, '…')) ?></small></td>
    <td><?= e($p['cat'] ?? '—') ?></td>
    <td class="text-end"><?= money($p['prix']) ?></td>
    <td class="text-center"><span class="stock-pill <?= $cls ?>"><?= (int)$p['stock'] ?></span></td>
    <td class="text-end text-nowrap">
      <?php if ($arch): ?>
        <form method="post" class="d-inline"><?= hidden('prod_restore', $p['id']) ?><button class="btn btn-sm btn-outline-dark"><i class="bi bi-arrow-counterclockwise me-1"></i>Réactiver</button></form>
      <?php else: ?>
        <button class="btn btn-sm btn-outline-dark" data-edit-product="<?= e($json) ?>"><i class="bi bi-pencil me-1"></i>Modifier</button>
        <form method="post" class="d-inline" data-confirm="Archiver « <?= e($p['nom']) ?> » ? Il disparaît de la boutique mais reste dans l’historique des commandes."><?= hidden('prod_del', $p['id']) ?><button class="btn btn-sm btn-outline-danger" aria-label="Archiver"><i class="bi bi-archive"></i></button></form>
      <?php endif; ?>
    </td>
  </tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-muted py-4 text-center">Aucun produit.</td></tr><?php endif; ?>
</tbody></table></div>
<?= pagination_html($pg, $pages, ['page' => 'products', 'q' => $q, 'c' => $cat ?: null, 'arch' => $arch ? 1 : null]) ?>

<div class="modal fade" id="product-modal" tabindex="-1" aria-labelledby="product-modal-title" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content kz-modal">
  <form method="post" enctype="multipart/form-data" id="product-form"><?= csrf_field() ?><input type="hidden" name="a" value="prod_add"><input type="hidden" name="id" value="0">
    <div class="modal-header"><h2 class="h5 m-0" id="product-modal-title">Nouveau produit</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
    <div class="modal-body"><div class="row g-3">
      <div class="col-md-8"><label class="form-label">Nom</label><input name="nom" class="form-control" maxlength="120" required></div>
      <div class="col-md-4"><label class="form-label">Catégorie</label><select name="category_id" class="form-select"><option value="0">Sans catégorie</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
      <div class="col-md-4"><label class="form-label">Prix (MAD)</label><input name="prix" type="number" step="0.01" min="0.01" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Stock</label><input name="stock" type="number" min="0" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Seuil d’alerte</label><input name="seuil_alerte" type="number" min="0" class="form-control" required></div>
      <div class="col-md-7"><label class="form-label">URL de l’image</label><input name="image" class="form-control" placeholder="https://… ou assets/products/…"><label class="form-label mt-3">…ou téléverser (2 Mo max)</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control"></div>
      <div class="col-md-5 d-flex align-items-center"><img id="img-preview" class="img-preview" alt="Aperçu" hidden></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Annuler</button><button class="btn btn-gold">Enregistrer</button></div>
  </form></div></div></div>

<?php elseif ($page === 'categories'):
    $rows = query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.actif = 1) AS n FROM categories c ORDER BY c.nom')->fetchAll(); ?>
<form method="post" class="adm-toolbar"><?= hidden('cat_add') ?><input name="nom" class="form-control grow" placeholder="Nouvelle catégorie" maxlength="80" required><button class="btn btn-gold"><i class="bi bi-plus-lg me-1"></i>Ajouter</button></form>
<div class="adm-card">
<?php foreach ($rows as $c): ?>
  <div class="d-flex flex-wrap gap-2 align-items-center py-2 border-bottom">
    <form method="post" class="d-flex gap-2 flex-grow-1"><?= hidden('cat_edit', $c['id']) ?><input name="nom" class="form-control" value="<?= e($c['nom']) ?>" maxlength="80" required><button class="btn btn-outline-dark">Renommer</button></form>
    <span class="text-muted small"><?= (int)$c['n'] ?> produit(s)</span>
    <form method="post" data-confirm="Supprimer la catégorie « <?= e($c['nom']) ?> » ? Ses <?= (int)$c['n'] ?> produit(s) passeront « sans catégorie »."><?= hidden('cat_del', $c['id']) ?><button class="btn btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
  </div>
<?php endforeach; if (!$rows) echo '<p class="text-muted mb-0">Aucune catégorie.</p>'; ?>
</div>

<?php elseif ($page === 'orders'):
    $s = is_string($_GET['s'] ?? null) && in_array($_GET['s'], ORDER_STATUSES, true) ? $_GET['s'] : '';
    $q = mb_substr(post_or_get('q'), 0, 80);
    $where = ['1 = 1']; $params = [];
    if ($s !== '') { $where[] = 'o.statut = ?'; $params[] = $s; }
    if ($q !== '') {
        $where[] = "(o.id = ? OR u.email LIKE ? ESCAPE '!' OR u.nom LIKE ? ESCAPE '!' OR u.prenom LIKE ? ESCAPE '!')";
        $like = '%' . like_escape($q) . '%';
        array_push($params, ctype_digit(ltrim($q, '#')) ? (int)ltrim($q, '#') : 0, $like, $like, $like);
    }
    $w = implode(' AND ', $where);
    $total = (int)query("SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id WHERE $w", $params)->fetchColumn();
    [$pg, $pages, $off] = paginate($total, 8, $_GET['p'] ?? 1);
    $list = query("SELECT o.*, u.nom, u.prenom, u.email, p.mode, p.statut AS paiement, d.statut AS livraison, d.adresse, d.ville, d.telephone
                   FROM orders o JOIN users u ON u.id = o.user_id JOIN payments p ON p.order_id = o.id JOIN deliveries d ON d.order_id = o.id
                   WHERE $w ORDER BY o.id DESC LIMIT 8 OFFSET $off", $params)->fetchAll();
    $items = [];
    if ($list) {
        $ids = array_column($list, 'id');
        foreach (query('SELECT i.*, p.nom FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY i.id', $ids)->fetchAll() as $r) $items[$r['order_id']][] = $r;
    }
?>
<form class="adm-toolbar" method="get"><input type="hidden" name="page" value="orders">
  <input type="search" name="q" class="form-control grow" placeholder="N° de commande, nom ou e-mail du client…" value="<?= e($q) ?>">
  <select name="s" class="form-select" data-autosubmit><option value="">Tous les statuts</option><?php foreach (ORDER_STATUSES as $st): ?><option <?= $s === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select>
  <button class="btn btn-primary">Filtrer</button><span class="text-muted small"><?= $total ?> commande(s)</span>
</form>
<?php foreach ($list as $o):
    $next = DELIVERY_STATUSES[array_search($o['livraison'], DELIVERY_STATUSES) + 1] ?? null; ?>
<div class="adm-order">
  <div class="adm-order-head">
    <strong>#<?= (int)$o['id'] ?></strong>
    <div class="who"><?= e($o['prenom'] . ' ' . $o['nom']) ?><small><?= e(format_date($o['date_commande'])) ?> · <?= e($o['email']) ?></small></div>
    <?= badge($o['statut']) ?> <?= badge($o['paiement']) ?> <?= badge($o['livraison']) ?>
    <strong><?= money($o['total']) ?></strong>
    <button class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#o<?= (int)$o['id'] ?>" aria-expanded="false">Détails</button>
  </div>
  <div class="collapse" id="o<?= (int)$o['id'] ?>"><div class="adm-order-body">
    <div class="row g-3">
      <div class="col-md-6"><strong>Livraison</strong><br><?= e($o['adresse'] . ', ' . $o['ville']) ?><br><i class="bi bi-telephone me-1"></i><?= e($o['telephone']) ?><br>Paiement : <?= $o['mode'] === 'en_ligne' ? 'carte (simulation)' : 'à la livraison' ?></div>
      <div class="col-md-6"><strong>Articles</strong><ul class="mb-0 ps-3"><?php foreach ($items[$o['id']] ?? [] as $i): ?><li><?= e($i['nom']) ?> × <?= (int)$i['quantite'] ?> <span class="text-muted">· <?= money($i['prix'] * $i['quantite']) ?></span></li><?php endforeach; ?></ul></div>
    </div>
    <div class="adm-actions">
      <?php if ($o['statut'] !== 'annulée'): ?>
        <form method="post"><?= hidden('order_status', $o['id']) ?><select name="statut" class="form-select form-select-sm w-auto"><?php foreach (ORDER_STATUSES as $st): ?><option <?= $st === $o['statut'] ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-primary">Changer le statut</button></form>
        <?php if ($next): ?><form method="post"><?= hidden('delivery_next', $o['id']) ?><button class="btn btn-sm btn-gold"><i class="bi bi-truck me-1"></i>Livraison → <?= e($next) ?></button></form><?php endif; ?>
      <?php endif; ?>
      <a class="btn btn-sm btn-outline-dark" href="invoice.php?id=<?= (int)$o['id'] ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Facture</a>
    </div>
  </div></div>
</div>
<?php endforeach; if (!$list) echo '<div class="empty-state"><i class="bi bi-inbox"></i><p class="mt-3 mb-0">Aucune commande ne correspond.</p></div>'; ?>
<?= pagination_html($pg, $pages, ['page' => 'orders', 'q' => $q, 's' => $s ?: null]) ?>

<?php elseif ($page === 'reviews'):
    $total = (int)query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    [$pg, $pages, $off] = paginate($total, 12, $_GET['p'] ?? 1);
    $list = query("SELECT r.*, u.email, p.nom AS produit FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id ORDER BY r.id DESC LIMIT 12 OFFSET $off")->fetchAll(); ?>
<?php foreach ($list as $r): ?>
  <div class="adm-card d-flex justify-content-between gap-3 py-3 mb-2">
    <div><strong><?= e($r['produit']) ?></strong> <?= stars_html($r['note']) ?><br><small class="text-muted"><?= e($r['email']) ?> · <?= e(format_date($r['created'], false)) ?></small><p class="mb-0 mt-1"><?= e($r['commentaire']) ?></p></div>
    <form method="post" data-confirm="Supprimer cet avis ?"><?= hidden('review_del', $r['id']) ?><button class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
  </div>
<?php endforeach; if (!$list) echo '<div class="empty-state"><i class="bi bi-star"></i><p class="mt-3 mb-0">Aucun avis.</p></div>'; ?>
<?= pagination_html($pg, $pages, ['page' => 'reviews']) ?>

<?php elseif ($page === 'users'):
    $q = mb_substr(post_or_get('q'), 0, 80);
    $where = ['1 = 1']; $params = [];
    if ($q !== '') { $where[] = "(u.email LIKE ? ESCAPE '!' OR u.nom LIKE ? ESCAPE '!' OR u.prenom LIKE ? ESCAPE '!')"; $like = '%' . like_escape($q) . '%'; array_push($params, $like, $like, $like); }
    $w = implode(' AND ', $where);
    $total = (int)query("SELECT COUNT(*) FROM users u WHERE $w", $params)->fetchColumn();
    [$pg, $pages, $off] = paginate($total, 12, $_GET['p'] ?? 1);
    $list = query("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS n,
                          (SELECT COALESCE(SUM(o.total), 0) FROM orders o WHERE o.user_id = u.id AND o.statut <> 'annulée') AS spent
                   FROM users u WHERE $w ORDER BY u.id LIMIT 12 OFFSET $off", $params)->fetchAll(); ?>
<form class="adm-toolbar" method="get"><input type="hidden" name="page" value="users"><input type="search" name="q" class="form-control grow" placeholder="Nom ou e-mail…" value="<?= e($q) ?>"><button class="btn btn-primary">Rechercher</button><span class="text-muted small"><?= $total ?> utilisateur(s)</span></form>
<div class="table-responsive"><table class="table adm-table align-middle mb-3"><thead><tr><th>Utilisateur</th><th>Téléphone</th><th>Rôle</th><th class="text-center">Commandes</th><th class="text-end">Dépensé</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($list as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
  <tr class="<?= $u['actif'] ? '' : 'text-muted' ?>">
    <td><strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong> <?= $u['actif'] ? '' : '<span class="kz-badge kz-cancelled">désactivé</span>' ?><br><small><?= e($u['email']) ?></small></td>
    <td><?= e($u['telephone']) ?></td>
    <td><?php if ($self): ?><?= e($u['role']) ?> <small>(vous)</small><?php else: ?>
      <form method="post"><?= hidden('user_role', $u['id']) ?><select name="role" class="form-select form-select-sm w-auto" data-autosubmit><?php foreach (['client', 'admin'] as $role): ?><option <?= $role === $u['role'] ? 'selected' : '' ?>><?= $role ?></option><?php endforeach; ?></select></form><?php endif; ?></td>
    <td class="text-center"><?= (int)$u['n'] ?></td><td class="text-end"><?= money($u['spent']) ?></td>
    <td class="text-end text-nowrap"><?php if (!$self): ?>
      <form method="post" class="d-inline"><?= hidden('user_toggle', $u['id']) ?><button class="btn btn-sm btn-outline-dark"><?= $u['actif'] ? 'Désactiver' : 'Réactiver' ?></button></form>
      <form method="post" class="d-inline" data-confirm="Supprimer <?= e($u['prenom'] . ' ' . $u['nom']) ?> ? Un compte avec commandes est seulement désactivé."><?= hidden('user_del', $u['id']) ?><button class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
    <?php endif; ?></td>
  </tr>
<?php endforeach; ?></tbody></table></div>
<?= pagination_html($pg, $pages, ['page' => 'users', 'q' => $q]) ?>

<?php else:
    $jobs = query('SELECT * FROM jobs ORDER BY id DESC LIMIT 40')->fetchAll(); ?>
<div class="adm-toolbar"><form method="post"><?= hidden('mail_send') ?><button class="btn btn-gold" <?= $mailsWaiting ? '' : 'disabled' ?>><i class="bi bi-send me-1"></i>Envoyer la file maintenant (<?= $mailsWaiting ?>)</button></form>
  <span class="text-muted small">Les e-mails sont mis en file à chaque événement et envoyés avec PHPMailer (<?= MAIL_CONFIG['host'] ? 'SMTP ' . e(MAIL_CONFIG['host']) : 'mail() de PHP : configurez Mailtrap dans config.local.php' ?>). Planifiez <code>php worker.php</code> pour un envoi automatique.</span></div>
<div class="table-responsive"><table class="table adm-table align-middle"><thead><tr><th>#</th><th>Destinataire</th><th>Sujet</th><th>Statut</th><th>Date</th></tr></thead><tbody>
<?php foreach ($jobs as $j): ?>
  <tr><td><?= (int)$j['id'] ?></td><td><?= e($j['destinataire']) ?></td>
    <td><?= e($j['sujet']) ?><?php if (is_local_request()): ?><details><summary class="small text-muted">Voir le message</summary><div class="mail-body"><?= e($j['corps']) ?></div></details><?php endif; ?></td>
    <td><?= badge($j['statut']) ?></td><td><?= e(format_date($j['created'])) ?></td></tr>
<?php endforeach; if (!$jobs) echo '<tr><td colspan="5" class="text-muted">Aucun e-mail.</td></tr>'; ?>
</tbody></table></div>
<?php endif; ?>
<?php include 'footer.php'; ?>
