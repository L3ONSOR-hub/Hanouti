<?php
// Fragment « résultats du catalogue » : inclus par index.php (page complète) ou renvoyé seul pour la recherche dynamique.
// Variables attendues : $products, $total, $page, $pages, $q, $filterParams
?>
<div class="catalog-meta" aria-live="polite">
  <span><strong><?= (int)$total ?></strong> produit<?= $total > 1 ? 's' : '' ?><?= $q !== '' ? ' pour « ' . e($q) . ' »' : '' ?></span>
</div>
<div class="row g-3 g-lg-4">
  <?php foreach ($products as $p): ?>
    <div class="col-6 col-lg-3">
      <article class="product-card" data-id="<?= (int)$p['id'] ?>" data-name="<?= e($p['nom']) ?>" data-price="<?= e(number_format((float)$p['prix'], 2, ',', ' ')) ?>" data-img="<?= e(img_src($p['image'])) ?>" data-cat="<?= e($p['categorie_nom'] ?? 'Collection') ?>" data-desc="<?= e($p['description']) ?>" data-stock="<?= (int)$p['stock'] ?>">
        <a class="product-image-wrap" href="product.php?id=<?= (int)$p['id'] ?>" aria-label="Voir <?= e($p['nom']) ?>">
          <img src="<?= e(img_src($p['image'])) ?>" alt="<?= e($p['nom']) ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/placeholder.svg';">
          <?php if ((int)$p['stock'] <= 0): ?><span class="card-flag out">Épuisé</span>
          <?php elseif ((int)$p['stock'] <= 5): ?><span class="card-flag low">Stock limité</span><?php endif; ?>
        </a>
        <button type="button" class="fav-btn" data-fav aria-pressed="false" aria-label="Ajouter aux favoris"><i class="bi bi-heart"></i></button>
        <button type="button" class="quick-btn" data-quick><i class="bi bi-eye me-1"></i>Aperçu rapide</button>
        <div class="product-body">
          <div class="product-category"><?= e($p['categorie_nom'] ?? 'Collection') ?></div>
          <h3 class="product-title"><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['nom']) ?></a></h3>
          <?php if ($p['note']): ?><div class="stars"><?= stars_html($p['note']) ?> <small class="text-muted">(<?= (int)$p['nb_avis'] ?>)</small></div><?php endif; ?>
          <p class="product-description flex-grow-1"><?= e($p['description']) ?></p>
          <div class="product-meta">
            <span class="price"><?= number_format((float)$p['prix'], 2, ',', ' ') ?> MAD</span>
            <?= stock_label($p['stock']) ?>
          </div>
          <?php if ($p['stock'] > 0): ?>
            <form method="post" action="cart.php" data-ajax-cart><?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="btn btn-add-cart" type="submit"><i class="bi bi-bag-plus me-2"></i>Ajouter au panier</button>
            </form>
          <?php else: ?>
            <button class="btn btn-add-cart" type="button" disabled>Indisponible</button>
          <?php endif; ?>
        </div>
      </article>
    </div>
  <?php endforeach; ?>

  <?php if (!$products): ?>
    <div class="col-12">
      <div class="empty-state">
        <i class="bi bi-search"></i>
        <h3 class="h5 mt-3">Aucun produit trouvé</h3>
        <p class="mb-3">Essayez une autre recherche ou retirez certains filtres.</p>
        <a href="index.php#collection" class="btn btn-primary" data-reset-filters>Réinitialiser les filtres</a>
      </div>
    </div>
  <?php endif; ?>
</div>
<div class="mt-4" data-ajax-pages><?= pagination_html($page, $pages, $filterParams) ?></div>
