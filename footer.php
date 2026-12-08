<?php
// Messages éclair : affichés en notifications (toasts) ; version sans JavaScript dans <noscript>
$flashMsg = null;
if (!empty($_SESSION['flash'])) { $flashMsg = $_SESSION['flash']; unset($_SESSION['flash']); }
?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="footer-main row g-4 align-items-start">
      <div class="col-lg-5">
        <a class="footer-brand brand-logo" href="index.php" aria-label="Hanouti"><svg class="brand-mark" viewBox="0 0 100 100" aria-hidden="true"><polygon points="50.0,4.0 61.5,22.3 82.5,17.5 77.7,38.5 96.0,50.0 77.7,61.5 82.5,82.5 61.5,77.7 50.0,96.0 38.5,77.7 17.5,82.5 22.3,61.5 4.0,50.0 22.3,38.5 17.5,17.5 38.5,22.3" fill="#0f6b57" stroke="#c9a24b" stroke-width="4" stroke-linejoin="round"/><path d="M40 70V53a10 10 0 0 1 20 0v17z" fill="#c9a24b"/><circle cx="50" cy="36" r="4.2" fill="#f6efdc"/></svg><span class="brand-text"><span class="brand-word">Hanouti</span><span class="brand-ar" lang="ar">حانوتي</span></span></a>
        <p class="footer-tagline">Votre boutique, votre trésor.</p>
        <p class="footer-copy">Une boutique en ligne pensée comme le hanout du quartier : une sélection soignée, des prix clairs et un suivi de livraison à chaque étape.</p>
        <p class="footer-copy footer-localized"><span lang="ar">حانوتي</span> · « mon magasin » en darija</p>
      </div>
      <div class="col-6 col-lg-3">
        <h6>Navigation</h6>
        <a href="index.php">La boutique</a>
        <a href="cart.php">Mon panier</a>
        <a href="orders.php">Mes commandes</a>
        <a href="profile.php">Mon profil</a>
      </div>
      <div class="col-6 col-lg-4">
        <h6>Notre engagement</h6>
        <p><i class="bi bi-truck me-2"></i>Livraison suivie étape par étape</p>
        <p><i class="bi bi-shield-check me-2"></i>Commandes et paiements sécurisés</p>
        <p><i class="bi bi-file-earmark-pdf me-2"></i>Facture PDF pour chaque commande</p>
      </div>
    </div>
    <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
      <span>© <?= date('Y') ?> Hanouti. Tous droits réservés.</span>
      <span>Projet pédagogique ENSAJ · aucune transaction réelle · <a href="credits.php">Crédits photos</a></span>
    </div>
  </div>
</footer>

<!-- Favoris (enregistrés dans le navigateur) -->
<div class="offcanvas offcanvas-end hn-offcanvas" tabindex="-1" id="fav-panel" aria-labelledby="fav-title">
  <div class="offcanvas-header"><h2 class="h5 m-0" id="fav-title"><i class="bi bi-heart-fill me-2"></i>Mes favoris</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button></div>
  <div class="offcanvas-body"><div id="fav-list" class="fav-list"></div>
    <div id="fav-empty" class="fav-empty" hidden><i class="bi bi-heart"></i><p>Aucun favori pour le moment.<br>Touchez le cœur d’un produit pour le retrouver ici.</p></div>
  </div>
</div>

<!-- Aperçu rapide d’un produit -->
<div class="modal fade" id="quick-modal" tabindex="-1" aria-labelledby="quick-name" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content hn-quick">
      <button type="button" class="btn-close quick-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      <div class="quick-grid">
        <div class="quick-img"><img id="quick-img" src="assets/placeholder.svg" alt=""></div>
        <div class="quick-info">
          <div class="product-category" id="quick-cat"></div>
          <h2 id="quick-name"></h2>
          <div class="detail-price"><span id="quick-price"></span> <small>MAD TTC</small></div>
          <p class="quick-desc" id="quick-desc"></p>
          <div id="quick-stock" class="mb-3"></div>
          <form method="post" action="cart.php" data-ajax-cart id="quick-form" class="detail-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add"><input type="hidden" name="id" id="quick-id" value="">
            <div class="qty-stepper"><button type="button" data-step="-1" aria-label="Diminuer"><i class="bi bi-dash"></i></button><input type="number" name="qte" id="quick-qty" value="1" min="1" max="1" aria-label="Quantité"><button type="button" data-step="1" aria-label="Augmenter"><i class="bi bi-plus"></i></button></div>
            <button class="btn btn-add-cart" type="submit"><i class="bi bi-bag-plus me-2"></i>Ajouter au panier</button>
          </form>
          <a id="quick-link" class="hn-back-link" href="#">Voir la fiche complète <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="toast-stack" id="toasts" aria-live="polite" aria-atomic="false"></div>
<button type="button" class="back-to-top" id="back-to-top" aria-label="Retour en haut" hidden><i class="bi bi-arrow-up"></i></button>

<!-- Fenêtre de confirmation commune (boutons avec data-confirm) -->
<div class="modal fade" id="confirm-modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content kz-modal">
      <div class="modal-body text-center p-4">
        <div class="kz-modal-icon"><i class="bi bi-exclamation-triangle"></i></div>
        <h2 class="h5 mb-2" id="confirm-title">Confirmer l’action</h2>
        <p class="text-muted small mb-4" id="confirm-text"></p>
        <div class="d-flex gap-2 justify-content-center">
          <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-danger" id="confirm-ok">Confirmer</button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($flashMsg): ?>
<script type="application/json" id="flash-data"><?= json_encode(['message' => $flashMsg[0], 'type' => $flashMsg[1]], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<noscript><div class="container"><div class="alert alert-<?= e($flashMsg[1]) ?>"><?= e($flashMsg[0]) ?></div></div></noscript>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($needChart)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<script src="assets/app.js?v=12"></script>
</body>
</html>
