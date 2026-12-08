<?php
require 'config.php';
require 'orders_lib.php';
$me = need_login();

// Résultat affiché une seule fois après la redirection
$paid = null;
if (($_GET['result'] ?? '') === 'success' && !empty($_SESSION['payment_result'])) {
    $paid = $_SESSION['payment_result'];
    unset($_SESSION['payment_result']);
}

$pending = $_SESSION['payment_pending'] ?? null;
if (!$paid && (!$pending || (int)$pending['user_id'] !== (int)$me['id'])) {
    flash('Aucun paiement en cours. Reprenez votre commande depuis le panier.', 'warning');
    redirect('cart.php');
}

$items = $paid ? [] : cart_lines($me['id']);
$total = $paid ? 0 : $pending['total'];
$result = null;
$error = null;

if (!$paid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $choice = post('payment_choice');
    if ($choice === 'failure') {
        $result = 'failure';   // rien n'est enregistré, le panier est conservé
    } elseif ($choice === 'success') {
        try {
            $orderId = place_order($me['id'], $pending['delivery'], 'en_ligne', $pending['total']);
            unset($_SESSION['payment_pending']);
            $_SESSION['payment_result'] = ['order_id' => $orderId, 'total' => $pending['total']];
            redirect('payment.php?result=success');
        } catch (DomainException $e) {
            // Stock ou prix modifiés pendant le paiement : rien n'est enregistré
            unset($_SESSION['payment_pending']);
            flash($e->getMessage() . ' Aucune commande n’a été enregistrée ; le paiement est annulé (simulation).', 'warning');
            redirect('cart.php');
        } catch (Throwable $e) {
            error_log('Remboursement à effectuer (simulation) : ' . $e->getMessage());
            $error = 'Erreur d’enregistrement. Aucune commande n’a été enregistrée ; le paiement est remboursé (simulation).';
        }
    }
}

$pageTitle = $paid ? 'Paiement confirmé' : 'Paiement';
include 'header.php';
?>
<section class="hn-checkout">
<?php if ($paid): ?>
    <div class="hn-result-card text-center">
        <div class="hn-result-icon success"><i class="bi bi-check-lg"></i></div>
        <span class="hn-eyebrow">PAIEMENT CONFIRMÉ</span>
        <h1>Merci pour votre commande</h1>
        <p>Votre commande Hanouti a été confirmée. Une facture PDF est disponible dans « Mes commandes ».</p>
        <div class="hn-result-details">
            <span>Commande n° <?= (int)$paid['order_id'] ?></span>
            <strong><?= money($paid['total']) ?></strong>
            <?= badge('accepté') ?>
        </div>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a href="orders.php" class="btn btn-gold btn-lg">Suivre ma commande</a>
            <a href="invoice.php?id=<?= (int)$paid['order_id'] ?>" class="btn btn-outline-dark btn-lg"><i class="bi bi-file-earmark-pdf me-1"></i>Facture</a>
        </div>
        <a href="index.php" class="hn-back-link d-block">Continuer mes achats</a>
    </div>
<?php else: ?>
    <div class="hn-page-heading">
        <span class="hn-eyebrow">Hanouti · PAIEMENT</span>
        <h1>Paiement par carte</h1>
        <p>Parcours de démonstration : aucune transaction bancaire réelle.</p>
        <ol class="checkout-steps"><li class="done">Panier</li><li class="current">Livraison &amp; paiement</li><li>Confirmation</li></ol>
    </div>

    <?php if ($result === 'failure'): ?>
        <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Paiement refusé par la banque (simulation). Aucune commande n’a été enregistrée et votre panier est conservé.</div>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-warning"><?= e($error) ?></div><?php endif; ?>

    <div class="row justify-content-center g-4">
        <div class="col-lg-7">
            <div class="hn-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="hn-panel-title mb-0">Carte bancaire</h2>
                    <div class="hn-card-brands"><span class="hn-card-visa">VISA</span><span class="hn-card-master"><i></i><b>mastercard</b></span></div>
                </div>
                <div class="hn-demo-notice"><i class="bi bi-info-circle me-2"></i>Démonstration : n’utilisez pas votre vraie carte. Carte de test : <strong>4242 4242 4242 4242</strong>, date future, CVV au choix. Ces informations restent dans votre navigateur et ne sont jamais envoyées.</div>
                <div class="hn-card-flip" aria-hidden="true"><div class="hn-card-inner">
                <div class="hn-fake-card">
                    <div class="d-flex justify-content-between"><span>Hanouti</span><i class="bi bi-wifi"></i></div>
                    <div class="hn-fake-chip"></div>
                    <div class="hn-fake-number" id="card-preview-number">•••• •••• •••• ••••</div>
                    <div class="d-flex justify-content-between small"><span id="card-preview-name">NOM DU TITULAIRE</span><span id="card-preview-date">MM/AA</span></div>
                </div>
                <div class="hn-fake-card hn-fake-back">
                    <div class="hn-fake-stripe"></div>
                    <div class="hn-fake-sign"><span>CVV</span><b id="card-preview-cvv">•••</b></div>
                    <small>Carte de démonstration · aucune donnée envoyée</small>
                </div>
                </div></div>
                <div class="hn-payment-actions">
                    <form method="post" id="card-form" class="row g-3" autocomplete="off">
                        <?= csrf_field() ?>
                        <input type="hidden" name="payment_choice" value="success">
                        <div class="col-12"><label class="form-label" for="card-name">Nom sur la carte</label>
                            <input id="card-name" class="form-control" maxlength="40" required></div>
                        <div class="col-12"><label class="form-label" for="card-number">Numéro de carte</label>
                            <input id="card-number" class="form-control" inputmode="numeric" maxlength="19" placeholder="4242 4242 4242 4242" required></div>
                        <div class="col-6"><label class="form-label" for="card-date">Expiration</label>
                            <input id="card-date" class="form-control" inputmode="numeric" maxlength="5" placeholder="MM/AA" required></div>
                        <div class="col-6"><label class="form-label" for="card-cvv">CVV</label>
                            <input id="card-cvv" type="password" class="form-control" inputmode="numeric" pattern="[0-9]{3}" maxlength="3" placeholder="123" required></div>
                        <div class="col-12"><button type="submit" class="btn btn-gold btn-lg w-100" data-submit-label="Autorisation bancaire…" data-delay="900"><i class="bi bi-lock me-2"></i>Payer <?= money($total) ?></button></div>
                    </form>
                    <form method="post" class="mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="payment_choice" value="failure">
                        <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-2"></i>Simuler un refus de la banque</button>
                    </form>
                </div>
                <p class="hn-secure-caption"><i class="bi bi-shield-lock me-1"></i>Environnement pédagogique : aucune donnée bancaire n’est collectée.</p>
            </div>
        </div>
        <div class="col-lg-5">
            <aside class="hn-panel summary-sticky">
                <h2 class="hn-panel-title">Votre commande</h2>
                <?php foreach ($items as $item): ?>
                    <div class="summary-item"><img src="<?= e(img_src($item['image'])) ?>" alt="" onerror="this.onerror=null;this.src='assets/placeholder.svg';"><span><?= e($item['nom']) ?><small>× <?= (int)$item['quantite'] ?></small></span><strong><?= money($item['prix'] * $item['quantite']) ?></strong></div>
                <?php endforeach; ?>
                <div class="hn-total-row"><span>Total</span><strong><?= money($total) ?></strong></div>
                <div class="small text-muted mt-3"><i class="bi bi-geo-alt me-1"></i><?= e($pending['delivery']['adresse'] . ', ' . $pending['delivery']['ville']) ?></div>
                <a href="checkout.php" class="hn-back-link">Modifier ma commande</a>
            </aside>
        </div>
    </div>
<?php endif; ?>
</section>
<?php include 'footer.php'; ?>
