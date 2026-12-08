<?php
require 'config.php';
$me = need_login();

// Compteur utilisé par la cloche (interrogé régulièrement par le navigateur)
$unread = fn() => (int)query('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0', [$me['id']])->fetchColumn();
if (isset($_GET['count'])) json_out(['count' => $unread()]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('id')) query('UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ?', [(int)post('id'), $me['id']]);
    else query('UPDATE notifications SET lu = 1 WHERE user_id = ?', [$me['id']]);
    if (is_ajax()) json_out(['ok' => true, 'count' => $unread()]);
    redirect('notifications.php');
}

$total = (int)query('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$me['id']])->fetchColumn();
[$page, $pages, $offset] = paginate($total, 20, $_GET['p'] ?? 1);
$list = query('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 20 OFFSET ' . $offset, [$me['id']])->fetchAll();
$icons = ['stock_bas' => 'bi-box-seam', 'nouvelle_commande' => 'bi-bag-check', 'statut_commande' => 'bi-truck'];
$pageTitle = 'Notifications';
include 'header.php'; ?>
<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
  <div class="hn-page-heading mb-0"><span class="hn-eyebrow">Hanouti · NOTIFICATIONS</span><h1>Notifications</h1></div>
  <form method="post" data-ajax-notif="all"><?= csrf_field() ?><button class="btn btn-sm btn-outline-dark"><i class="bi bi-check2-all me-1"></i>Tout marquer comme lu</button></form>
</div>
<div class="notif-list" id="notif-list">
<?php foreach ($list as $n): ?>
  <div class="notif <?= $n['lu'] ? '' : 'unread' ?>" data-id="<?= (int)$n['id'] ?>">
    <span class="notif-icon"><i class="bi <?= $icons[$n['type']] ?? 'bi-bell' ?>"></i></span>
    <div class="notif-text"><?= e($n['message']) ?><small><?= e(format_date($n['created'])) ?></small></div>
    <?php if (!$n['lu']): ?><form method="post" data-ajax-notif="one"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="btn btn-sm btn-link" title="Marquer comme lu"><i class="bi bi-check2"></i></button></form><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<?php if (!$list): ?><div class="empty-state"><i class="bi bi-bell-slash"></i><h2 class="h4 mt-3">Aucune notification</h2><p>Les événements de vos commandes apparaîtront ici.</p></div><?php endif; ?>
<?= pagination_html($page, $pages) ?>
<?php include 'footer.php'; ?>
