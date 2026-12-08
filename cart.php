<?php
require 'config.php';
$me = need_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int)post('id');
    $cart = cart_id($me['id']);
    $ok = true;
    $message = '';

    if ($action === 'clear') {
        query('DELETE FROM cart_items WHERE cart_id = ?', [$cart]);
        $message = 'Panier vidé.';
    } elseif (in_array($action, ['add', 'update', 'remove'], true)) {
        $current = (int)query('SELECT quantite FROM cart_items WHERE cart_id = ? AND product_id = ?', [$cart, $id])->fetchColumn();
        $p = query('SELECT nom, stock FROM products WHERE id = ? AND actif = 1', [$id])->fetch();
        $wanted = $action === 'add' ? $current + max(1, min(99, (int)(post('qte') ?: 1)))
                : ($action === 'update' ? (int)post('qte') : 0);

        if ($wanted <= 0) {
            query('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?', [$cart, $id]);
            $message = 'Produit retiré du panier.';
        } elseif (!$p || $p['stock'] < 1) {
            $ok = false;
            $message = 'Ce produit n’est plus disponible.';
        } else {
            // Quantité ramenée au stock disponible plutôt que refusée
            $qty = min($wanted, (int)$p['stock']);
            if ($current) query('UPDATE cart_items SET quantite = ? WHERE cart_id = ? AND product_id = ?', [$qty, $cart, $id]);
            else query('INSERT INTO cart_items (cart_id, product_id, quantite) VALUES (?, ?, ?)', [$cart, $id, $qty]);
            if ($qty < $wanted) { $ok = false; $message = 'Stock limité : quantité ajustée à ' . $qty . '.'; }
            else $message = $action === 'add' ? '« ' . $p['nom'] . ' » ajouté au panier.' : 'Panier mis à jour.';
        }
    } else {
        $ok = false;
        $message = 'Action inconnue.';
    }

    if (is_ajax()) json_out(array_merge(cart_payload($me['id']), ['ok' => $ok, 'message' => $message, 'type' => $ok ? 'success' : 'warning']));
    flash($message, $ok ? 'success' : 'warning');
    redirect('cart.php');
}

$items = cart_lines($me['id']);
$total = cart_total($items);
$pageTitle = 'Mon panier';
include 'header.php'; ?>
<div class="hn-page-heading"><span class="hn-eyebrow">Hanouti · PANIER</span><h1>Mon panier</h1></div>

<div id="cart-empty" class="empty-state" <?= $items ? 'hidden' : '' ?>>
  <i class="bi bi-bag-x"></i><h2 class="h4 mt-3">Votre panier est vide</h2>
  <p>Parcourez la collection et ajoutez vos coups de cœur.</p>
  <a href="index.php#collection" class="btn btn-primary">Continuer mes achats</a>
</div>

<div class="row g-4" id="cart-content" <?= $items ? '' : 'hidden' ?>>
  <div class="col-lg-8">
    <div class="hn-panel p-0 overflow-hidden">
      <?php foreach ($items as $l): ?>
      <div class="cart-line" data-line="<?= (int)$l['id'] ?>">
        <a href="product.php?id=<?= (int)$l['id'] ?>" class="cart-thumb"><img src="<?= e(img_src($l['image'])) ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='assets/placeholder.svg';"></a>
        <div class="cart-info">
          <a href="product.php?id=<?= (int)$l['id'] ?>" class="cart-name"><?= e($l['nom']) ?></a>
          <span class="cart-unit"><?= money($l['prix']) ?> l’unité</span>
          <?php if ($l['stock'] < $l['quantite']): ?><span class="text-danger small">Stock restant : <?= (int)$l['stock'] ?></span><?php endif; ?>
        </div>
        <form method="post" action="cart.php" class="qty-stepper" data-ajax-cart data-max="<?= (int)$l['stock'] ?>"><?= csrf_field() ?>
          <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button type="button" data-step="-1" aria-label="Diminuer la quantité"><i class="bi bi-dash"></i></button>
          <input type="number" name="qte" value="<?= (int)$l['quantite'] ?>" min="1" max="<?= (int)$l['stock'] ?>" aria-label="Quantité">
          <button type="button" data-step="1" aria-label="Augmenter la quantité"><i class="bi bi-plus"></i></button>
        </form>
        <strong class="cart-sub" data-sub><?= money($l['prix'] * $l['quantite']) ?></strong>
        <form method="post" action="cart.php" data-ajax-cart data-remove><?= csrf_field() ?>
          <input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button class="icon-btn" aria-label="Retirer <?= e($l['nom']) ?>"><i class="bi bi-trash3"></i></button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
      <a href="index.php#collection" class="hn-back-link m-0"><i class="bi bi-arrow-left me-1"></i>Continuer mes achats</a>
      <form method="post" action="cart.php" data-ajax-cart data-clear data-confirm="Vider tout le panier ?"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-sm btn-outline-dark"><i class="bi bi-trash3 me-1"></i>Vider le panier</button></form>
    </div>
  </div>
  <div class="col-lg-4">
    <aside class="hn-panel summary-sticky">
      <h2 class="hn-panel-title">Récapitulatif</h2>
      <div class="hn-mini-line"><span>Articles</span><strong id="sum-count"><?= cart_count($me['id']) ?></strong></div>
      <div class="hn-mini-line"><span>dont TVA (20 %)</span><strong id="sum-vat"><?= money($total - $total / (1 + VAT_RATE)) ?></strong></div>
      <div class="hn-total-row"><span>Total TTC</span><strong id="sum-total"><?= money($total) ?></strong></div>
      <a href="checkout.php" class="btn btn-gold btn-lg w-100 mt-3">Passer la commande <i class="bi bi-arrow-right ms-1"></i></a>
      <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>Paiement en ligne simulé ou à la livraison.</p>
    </aside>
  </div>
</div>
<?php include 'footer.php'; ?>
