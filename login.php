<?php
require 'config.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (user()) redirect($next);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = post('email');
    if (login_blocked($email)) {
        flash('Trop de tentatives. Patientez quelques minutes avant de réessayer.', 'danger');
        redirect('login.php?next=' . urlencode($next));
    }
    $u = query('SELECT id, password FROM users WHERE email = ? AND actif = 1', [$email])->fetch();
    // Même coût de calcul si le compte n'existe pas : le temps de réponse ne révèle rien
    $hash = $u['password'] ?? '$2y$10$SIbBLeQoV8mmFffAJDuT2uy43HLtk.TKQCHGbVbwKb1J9dCUR/RTy';
    if (password_verify((string)($_POST['password'] ?? ''), $hash) && $u) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        login_ok($email);
        redirect($next);
    }
    login_failed($email);
    flash('E-mail ou mot de passe incorrect.', 'danger');
    redirect('login.php?next=' . urlencode($next));
}
$pageTitle = 'Connexion';
include 'header.php'; ?>
<div class="auth-card">
  <div class="auth-icon"><i class="bi bi-person-lock"></i></div>
  <h1 class="auth-title">Connexion</h1>
  <p class="auth-sub">Heureux de vous revoir. Accédez à votre espace Hanouti.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="mb-3"><label class="form-label" for="email">Adresse e-mail</label><input id="email" name="email" type="email" class="form-control" required autocomplete="email" autofocus></div>
    <?= password_input('password', 'Mot de passe', false, 'current-password') ?>
    <button class="btn btn-gold w-100 btn-lg">Se connecter</button>
  </form>
  <div class="auth-links"><a href="reset.php">Mot de passe oublié ?</a><span>Pas encore de compte ? <a href="register.php">Créer un compte</a></span></div>
</div>
<?php include 'footer.php'; ?>
