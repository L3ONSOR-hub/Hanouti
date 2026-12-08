<?php
require 'config.php';
require 'orders_lib.php';
$me = need_login();

// Annulation par le client (tant que la commande n'est pas expédiée)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'cancel') {
    try {
        cancel_order_as_customer((int)post('id'), $me['id']);
        flash('Commande annulée. Le stock est remis en rayon et un éventuel paiement sera remboursé.');
    } catch (DomainException $ex) {
        flash($ex->getMessage(), 'danger');
    }
    redirect('orders.php');
}

$total = (int)query('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$me['id']])->fetchColumn();
[$page, $pages, $offset] = paginate($total, 8, $_GET['p'] ?? 1);
$orders = query('SELECT o.*, p.mode, p.statut AS paiement, d.statut AS livraison, d.date_prevue, d.adresse, d.ville
                 FROM orders o JOIN payments p ON p.order_id = o.id JOIN deliveries d ON d.order_id = o.id
                 WHERE o.user_id = ? ORDER BY o.id DESC LIMIT 8 OFFSET ' . $offset, [$me['id']])->fetchAll();

// Lignes de toutes les commandes affichées, en une seule requête
$lines = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    foreach (query("SELECT i.*, pr.nom, pr.image FROM order_items i JOIN products pr ON pr.id = i.product_id WHERE i.order_id IN ($marks) ORDER BY i.id", $ids)->fetchAll() as $row) {
        $lines[$row['order_id']][] = $row;
    }
}
$pageTitle = 'Mes commandes';
include 'header.php'; ?>
<div class="hn-page-heading"><span class="hn-eyebrow">Hanouti · COMMANDES</span><h1>Mes commandes</h1></div>

<?php foreach ($orders as $o):
    $step = array_search($o['livraison'], DELIVERY_STATUSES);
    $cancelled = $o['statut'] === 'annulée';
    $canCancel = !$cancelled && $o['livraison'] === 'préparée'; ?>
<article class="order-card">
  <header class="order-head">
    <div><strong>Commande #<?= (int)$o['id'] ?></strong><small><?= e(format_date($o['date_commande'])) ?></small></div>
    <div class="order-badges"><?= badge($o['statut']) ?></div>
    <strong class="order-total"><?= money($o['total']) ?></strong>
  </header>

  <div class="order-lines">
    <?php foreach ($lines[$o['id']] ?? [] as $i): ?>
      <a class="order-line" href="product.php?id=<?= (int)$i['product_id'] ?>">
        <img src="<?= e(img_src($i['image'])) ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='assets/placeholder.svg';">
        <span><?= e($i['nom']) ?><small>× <?= (int)$i['quantite'] ?> · <?= money($i['prix']) ?></small></span>
        <?php if ($o['livraison'] === 'livrée' && !$cancelled): ?><em><i class="bi bi-star"></i> Donner un avis</em><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="order-body">
    <?php if ($cancelled): ?>
      <div class="order-cancelled"><i class="bi bi-x-circle me-2"></i>Commande annulée<?= $o['paiement'] === 'remboursé' ? ' : paiement remboursé.' : '.' ?></div>
    <?php else: ?>
      <ol class="track" aria-label="Suivi de livraison">
        <?php foreach (DELIVERY_STATUSES as $n => $label): ?>
          <li class="<?= $n < $step ? 'done' : ($n === $step ? 'current' : '') ?>"><span><?= $n < $step || ($n === $step && $step === 3) ? '<i class="bi bi-check-lg"></i>' : $n + 1 ?></span><em><?= e(ucfirst($label)) ?></em></li>
        <?php endforeach; ?>
      </ol>
      <p class="small text-muted mb-0"><i class="bi bi-geo-alt me-1"></i>Livraison à <?= e($o['adresse'] . ', ' . $o['ville']) ?> · <?= $o['livraison'] === 'livrée' ? 'livrée' : 'prévue le ' . e(format_date($o['date_prevue'], false)) ?></p>
    <?php endif; ?>
    <p class="small mb-0 mt-2">Paiement : <?= $o['mode'] === 'en_ligne' ? 'carte (simulation)' : 'à la livraison' ?> <?= badge($o['paiement']) ?></p>
  </div>

  <footer class="order-actions">
    <a class="btn btn-sm btn-outline-dark" href="invoice.php?id=<?= (int)$o['id'] ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Facture PDF</a>
    <?php if ($canCancel): ?>
      <form method="post" data-confirm="Annuler la commande #<?= (int)$o['id'] ?> ? Cette action est définitive."><?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Annuler la commande</button>
      </form>
    <?php endif; ?>
  </footer>
</article>
<?php endforeach; ?>

<?php if (!$orders): ?>
  <div class="empty-state"><i class="bi bi-receipt"></i><h2 class="h4 mt-3">Aucune commande pour le moment</h2><p>Vos prochains achats apparaîtront ici avec leur suivi.</p><a href="index.php#collection" class="btn btn-primary">Découvrir la collection</a></div>
<?php endif; ?>
<?= pagination_html($page, $pages) ?>
<?php include 'footer.php'; ?>
