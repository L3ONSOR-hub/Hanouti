<?php
require 'config.php';
require 'orders_lib.php';
$me = need_login();
$items = cart_lines($me['id']);
if (!$items) { flash('Votre panier est vide.', 'warning'); redirect('cart.php'); }
foreach ($items as $i) {
    if (!$i['actif'] || $i['stock'] < $i['quantite']) { flash('Stock insuffisant pour : ' . $i['nom'], 'warning'); redirect('cart.php'); }
}
$total = cart_total($items);
$error = null;
$cities = ['Casablanca', 'Rabat', 'Marrakech', 'Fès', 'Tanger', 'Agadir', 'Meknès', 'Oujda', 'Kénitra', 'Tétouan', 'Salé', 'El Jadida', 'Nador', 'Béni Mellal', 'Safi', 'Mohammedia'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery = ['adresse' => post('adresse'), 'ville' => post('ville'), 'telephone' => post('telephone')];
    $mode = post('mode');
    if (in_array('', $delivery, true) || !in_array($mode, ['en_ligne', 'livraison'], true)) {
        $error = 'Remplissez l’adresse, la ville, le téléphone et le mode de paiement.';
    } elseif (mb_strlen($delivery['adresse']) < 5 || mb_strlen($delivery['ville']) < 2) {
        $error = 'Adresse ou ville trop courte.';
    } elseif (!valid_phone($delivery['telephone'])) {
        $error = PHONE_ERROR;
    } elseif ($mode === 'en_ligne') {
        $_SESSION['payment_pending'] = ['user_id' => $me['id'], 'delivery' => $delivery, 'total' => $total];
        redirect('payment.php');
    } else {
        try {
            $orderId = place_order($me['id'], $delivery, 'livraison', $total);
            flash("Commande #$orderId enregistrée. Paiement à la livraison.");
            redirect('orders.php');
        } catch (DomainException $ex) {
            $error = $ex->getMessage();
        }
    }
}
$pageTitle = 'Finaliser la commande';
include 'header.php'; ?>
<section class="hn-checkout">
<div class="hn-page-heading">
  <span class="hn-eyebrow">Hanouti · FINALISATION</span><h1>Finaliser votre commande</h1>
  <ol class="checkout-steps"><li class="done">Panier</li><li class="current">Livraison &amp; paiement</li><li>Confirmation</li></ol>
</div>
<?php if ($error): ?><div class="alert alert-warning"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="row g-4">
  <?= csrf_field() ?>
  <div class="col-lg-7">
    <div class="hn-panel mb-4">
      <h2 class="hn-panel-title"><i class="bi bi-geo-alt me-2"></i>Livraison</h2>
      <div class="row g-3">
        <div class="col-12"><label class="form-label" for="adresse">Adresse</label>
          <input id="adresse" name="adresse" class="form-control" placeholder="N°, rue, quartier" maxlength="255" value="<?= e(post('adresse') ?: $me['adresse']) ?>" required autocomplete="street-address"></div>
        <div class="col-md-6"><label class="form-label" for="ville">Ville</label>
          <input id="ville" name="ville" list="cities" class="form-control" maxlength="80" value="<?= e(post('ville')) ?>" required autocomplete="address-level2">
          <datalist id="cities"><?php foreach ($cities as $city): ?><option value="<?= e($city) ?>"><?php endforeach; ?></datalist></div>
        <div class="col-md-6"><label class="form-label" for="telephone">Téléphone</label>
          <input id="telephone" name="telephone" <?= phone_attributes() ?> class="form-control" placeholder="06… ou 07…" value="<?= e(post('telephone') ?: $me['telephone']) ?>" required autocomplete="tel"></div>
      </div>
    </div>
    <div class="hn-panel">
      <h2 class="hn-panel-title"><i class="bi bi-wallet2 me-2"></i>Paiement</h2>
      <div class="pay-options">
        <label class="pay-option"><input type="radio" name="mode" value="en_ligne" <?= post('mode') !== 'livraison' ? 'checked' : '' ?>>
          <span class="pay-card"><i class="bi bi-credit-card-2-front"></i><span><strong>Carte bancaire</strong><small>Paiement en ligne (simulation, aucune donnée réelle)</small></span></span></label>
        <label class="pay-option"><input type="radio" name="mode" value="livraison" <?= post('mode') === 'livraison' ? 'checked' : '' ?>>
          <span class="pay-card"><i class="bi bi-cash-coin"></i><span><strong>À la livraison</strong><small>Réglez en espèces à la réception du colis</small></span></span></label>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <aside class="hn-panel summary-sticky">
      <h2 class="hn-panel-title">Récapitulatif</h2>
      <?php foreach ($items as $i): ?>
        <div class="summary-item"><img src="<?= e(img_src($i['image'])) ?>" alt="" onerror="this.onerror=null;this.src='assets/placeholder.svg';"><span><?= e($i['nom']) ?><small>× <?= (int)$i['quantite'] ?></small></span><strong><?= money($i['prix'] * $i['quantite']) ?></strong></div>
      <?php endforeach; ?>
      <div class="hn-mini-line mt-2"><span>dont TVA (20 %)</span><strong><?= money($total - $total / (1 + VAT_RATE)) ?></strong></div>
      <div class="hn-total-row"><span>Total à payer</span><strong><?= money($total) ?></strong></div>
      <button class="btn btn-gold w-100 btn-lg mt-3" data-submit-label="Traitement…"><i class="bi bi-lock me-2"></i>Commander</button>
      <a href="cart.php" class="hn-back-link d-block text-center">Retour au panier</a>
    </aside>
  </div>
</form>
</section>
<?php include 'footer.php'; ?>
