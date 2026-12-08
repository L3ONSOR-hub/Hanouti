<?php
require 'config.php';
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
// On ne garde en base que l'empreinte du jeton
$account = $token !== ''
    ? query('SELECT id FROM users WHERE reset_token = ? AND reset_expiration > ? AND actif = 1', [hash('sha256', $token), now()])->fetch()
    : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($token === '') {
        $u = query('SELECT id, email, reset_expiration FROM users WHERE email = ? AND actif = 1', [post('email')])->fetch();
        // Une demande toutes les 2 minutes au plus par compte
        $recent = $u && $u['reset_expiration'] && strtotime($u['reset_expiration']) > time() + 1680;
        if ($u && !$recent) {
            $new = bin2hex(random_bytes(32));
            query('UPDATE users SET reset_token = ?, reset_expiration = ? WHERE id = ?',
                [hash('sha256', $new), date('Y-m-d H:i:s', time() + 1800), $u['id']]);
            queue_mail($u['email'], 'Hanouti : nouveau mot de passe', "Lien valable 30 minutes :\n" . APP_URL . "/reset.php?token=$new");
        }
        flash('Si ce compte existe, un e-mail avec un lien vient d’être préparé.');
        redirect('login.php');
    }
    $password = (string)($_POST['password'] ?? '');
    if (!$account) { flash('Lien invalide ou expiré.', 'danger'); redirect('reset.php'); }
    if (strlen($password) < 8) { flash('Mot de passe : 8 caractères au minimum.', 'danger'); redirect('reset.php?token=' . urlencode($token)); }
    if ($password !== (string)($_POST['password2'] ?? '')) { flash('Les deux mots de passe ne correspondent pas.', 'danger'); redirect('reset.php?token=' . urlencode($token)); }
    query('UPDATE users SET password = ?, reset_token = NULL, reset_expiration = NULL WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), $account['id']]);
    login_ok((string)query('SELECT email FROM users WHERE id = ?', [$account['id']])->fetchColumn());
    flash('Mot de passe modifié, connectez-vous.');
    redirect('login.php');
}
$pageTitle = 'Mot de passe oublié';
include 'header.php'; ?>
<div class="auth-card">
  <div class="auth-icon"><i class="bi bi-key"></i></div>
  <h1 class="auth-title">Mot de passe oublié</h1>
<?php if ($token === ''): ?>
  <p class="auth-sub">Saisissez l’e-mail de votre compte : nous vous envoyons un lien valable 30 minutes.</p>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="email">Adresse e-mail</label><input id="email" type="email" name="email" class="form-control" required autocomplete="email" autofocus></div>
    <button class="btn btn-gold w-100 btn-lg">Recevoir le lien</button></form>
<?php elseif ($account): ?>
  <p class="auth-sub">Choisissez un nouveau mot de passe.</p>
  <form method="post"><?= csrf_field() ?>
    <?= password_input('password', 'Nouveau mot de passe', true) ?>
    <?= password_input('password2', 'Confirmer le mot de passe') ?>
    <button class="btn btn-gold w-100 btn-lg">Enregistrer</button></form>
<?php else: ?>
  <p class="auth-sub">Ce lien est invalide ou a expiré.</p><a class="btn btn-gold w-100" href="reset.php">Faire une nouvelle demande</a>
<?php endif; ?>
  <div class="auth-links"><a href="login.php"><i class="bi bi-arrow-left me-1"></i>Retour à la connexion</a></div>
</div>
<?php include 'footer.php'; ?>
