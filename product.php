<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$product = query('SELECT p.*, c.nom AS categorie_nom FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.actif = 1', [$id])->fetch();
if (!$product) abort(404, 'Ce produit n’est plus disponible ou le lien est incorrect.');

// Avis : réservé aux clients dont une commande contenant ce produit est livrée, un seul avis par produit
$me = user();
$delivered = $me && query("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id JOIN deliveries d ON d.order_id = o.id
    WHERE o.user_id = ? AND i.product_id = ? AND d.statut = 'livrée' AND o.statut <> 'annulée'", [$me['id'], $id])->fetch();
$already = $me && query('SELECT 1 FROM reviews WHERE user_id = ? AND product_id = ?', [$me['id'], $id])->fetch();
$canReview = $delivered && !$already;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note = (int)post('note');
    if ($canReview && $note >= 1 && $note <= 5) {
        query('INSERT INTO reviews (user_id, product_id, note, commentaire, created) VALUES (?, ?, ?, ?, ?)',
            [$me['id'], $id, $note, mb_substr(post('commentaire'), 0, 500), now()]);
        flash('Merci pour votre avis.');
    } else {
        flash('Avis non autorisé.', 'danger');
    }
    redirect("product.php?id=$id#avis");
}

$reviews = query('SELECT r.*, u.prenom FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.id DESC', [$id])->fetchAll();
$count = count($reviews);
$average = $count ? array_sum(array_column($reviews, 'note')) / $count : 0;
$distribution = array_fill(1, 5, 0);
foreach ($reviews as $r) $distribution[(int)$r['note']]++;

$related = $product['category_id'] ? query('SELECT p.*, (SELECT AVG(note) FROM reviews r WHERE r.product_id = p.id) AS note, (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS nb_avis, c.nom AS categorie_nom
    FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.category_id = ? AND p.id <> ? AND p.actif = 1 ORDER BY p.id DESC LIMIT 4',
    [$product['category_id'], $id])->fetchAll() : [];

$pageTitle = $product['nom'];
$pageDescription = mb_substr($product['description'] ?: 'Un produit soigneusement sélectionné par Hanouti.', 0, 150);
include 'header.php';
?>
<nav aria-label="breadcrumb" class="product-breadcrumb"><a href="index.php">Accueil</a><i class="bi bi-chevron-right"></i><?php if ($product['category_id']): ?><a href="index.php?c=<?= (int)$product['category_id'] ?>#collection"><?= e($product['categorie_nom']) ?></a><?php else: ?><span>Collection</span><?php endif; ?><i class="bi bi-chevron-right"></i><span><?= e($product['nom']) ?></span></nav>
<section class="product-detail-grid">
  <div class="product-detail-image detail-zoom"><img src="<?= e(img_src($product['image'])) ?>" alt="<?= e($product['nom']) ?>" onerror="this.onerror=null;this.src='assets/placeholder.svg';"></div>
  <div class="product-detail-info">
    <div class="product-category"><?= e($product['categorie_nom'] ?? 'Collection Hanouti') ?></div>
    <h1><?= e($product['nom']) ?></h1>
    <?php if ($count): ?><a href="#avis" class="rating-link"><?= stars_html($average) ?> <span><?= number_format($average, 1, ',', '') ?> / 5 · <?= $count ?> avis</span></a><?php endif; ?>
    <div class="detail-price"><?= number_format((float)$product['prix'], 2, ',', ' ') ?> <small>MAD TTC</small></div>
    <div class="detail-divider"></div>
    <h2 class="detail-heading">À propos de ce produit</h2>
    <p class="detail-description"><?= nl2br(e($product['description'] ?: 'Un produit soigneusement sélectionné par Hanouti.')) ?></p>
    <div class="detail-stock"><?= stock_label($product['stock']) ?></div>
    <?php if ((int)$product['stock'] > 0): ?>
      <form method="post" action="cart.php" class="detail-actions" data-ajax-cart data-max="<?= (int)$product['stock'] ?>"><?= csrf_field() ?>
        <input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
        <div class="qty-stepper"><button type="button" data-step="-1" aria-label="Diminuer"><i class="bi bi-dash"></i></button><input type="number" name="qte" value="1" min="1" max="<?= (int)$product['stock'] ?>" aria-label="Quantité"><button type="button" data-step="1" aria-label="Augmenter"><i class="bi bi-plus"></i></button></div>
        <button class="btn btn-add-cart" type="submit"><i class="bi bi-bag-plus me-2"></i>Ajouter au panier</button>
        <a href="cart.php" class="btn btn-outline-dark">Voir le panier</a>
      </form>
    <?php else: ?><button class="btn btn-add-cart" type="button" disabled>Indisponible</button><?php endif; ?>
    <div class="detail-promises"><span><i class="bi bi-shield-check"></i> Achat en toute confiance</span><span><i class="bi bi-truck"></i> Livraison suivie</span><span><i class="bi bi-file-earmark-pdf"></i> Facture PDF</span></div>
  </div>
</section>

<section class="hn-panel mt-5" id="avis">
  <div class="row g-4">
    <div class="col-lg-4">
      <h2 class="hn-panel-title">Avis clients</h2>
      <?php if ($count): ?>
        <div class="rating-big"><strong><?= number_format($average, 1, ',', '') ?></strong><span>/ 5</span></div>
        <?= stars_html($average) ?> <small class="text-muted"><?= $count ?> avis</small>
        <div class="rating-bars mt-3">
          <?php for ($n = 5; $n >= 1; $n--): $pct = $count ? round($distribution[$n] * 100 / $count) : 0; ?>
            <div class="rating-bar"><span><?= $n ?> ★</span><div><i style="width:<?= $pct ?>%"></i></div><em><?= $distribution[$n] ?></em></div>
          <?php endfor; ?>
        </div>
      <?php else: ?><p class="text-muted">Aucun avis pour le moment.</p><?php endif; ?>
    </div>
    <div class="col-lg-8">
      <?php foreach ($reviews as $r): ?>
        <article class="review">
          <div class="review-head"><strong><?= e($r['prenom']) ?></strong><?= stars_html($r['note']) ?><time><?= e(format_date($r['created'], false)) ?></time></div>
          <?php if ($r['commentaire'] !== null && $r['commentaire'] !== ''): ?><p><?= e($r['commentaire']) ?></p><?php endif; ?>
        </article>
      <?php endforeach; ?>

      <?php if ($canReview): ?>
        <form method="post" class="review-form"><?= csrf_field() ?>
          <h3 class="h6 mb-2">Donnez votre avis</h3>
          <div class="star-picker" role="radiogroup" aria-label="Note">
            <?php for ($n = 5; $n >= 1; $n--): ?><input type="radio" id="star<?= $n ?>" name="note" value="<?= $n ?>" <?= $n === 5 ? 'checked' : '' ?>><label for="star<?= $n ?>" title="<?= $n ?> / 5"><i class="bi bi-star-fill"></i></label><?php endfor; ?>
          </div>
          <textarea name="commentaire" class="form-control my-2" rows="3" maxlength="500" placeholder="Votre commentaire (facultatif)"></textarea>
          <button class="btn btn-gold">Publier mon avis</button>
        </form>
      <?php elseif ($already): ?><p class="small text-muted mb-0"><i class="bi bi-check-circle me-1"></i>Vous avez déjà donné votre avis sur ce produit.</p>
      <?php else: ?><p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i>L’avis est réservé aux clients qui ont reçu ce produit (un seul avis par produit).</p><?php endif; ?>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="mt-5">
  <div class="section-kicker">Dans la même catégorie</div>
  <h2 class="section-title mb-4">Vous aimerez aussi</h2>
  <div class="row g-3 g-lg-4">
    <?php foreach ($related as $p): ?>
      <div class="col-6 col-lg-3">
        <article class="product-card">
          <a class="product-image-wrap" href="product.php?id=<?= (int)$p['id'] ?>" aria-label="Voir <?= e($p['nom']) ?>"><img src="<?= e(img_src($p['image'])) ?>" alt="<?= e($p['nom']) ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/placeholder.svg';"></a>
          <div class="product-body">
            <h3 class="product-title"><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['nom']) ?></a></h3>
            <div class="product-meta mb-0"><span class="price"><?= number_format((float)$p['prix'], 2, ',', ' ') ?> MAD</span><?= stock_label($p['stock']) ?></div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<div class="detail-back"><a href="index.php#collection"><i class="bi bi-arrow-left me-2"></i>Retour à la collection</a></div>
<?php include 'footer.php'; ?>
