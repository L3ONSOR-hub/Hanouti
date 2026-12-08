<?php
require 'config.php';
if (user()) redirect('index.php');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = [];
    foreach (['nom', 'prenom', 'email', 'telephone', 'adresse'] as $k) $f[$k] = post($k);
    $f['email'] = mb_strtolower($f['email']);
    $password = (string)($_POST['password'] ?? '');
    if (in_array('', $f, true)) $errors[] = 'Tous les champs sont obligatoires.';
    if (mb_strlen($f['nom']) > 60 || mb_strlen($f['prenom']) > 60 || mb_strlen($f['adresse']) > 255) $errors[] = 'Un des champs est trop long.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Adresse e-mail invalide.';
    if (!valid_phone($f['telephone'])) $errors[] = PHONE_ERROR;
    if (strlen($password) < 8) $errors[] = 'Mot de passe : 8 caractères au minimum.';
    if ($password !== (string)($_POST['password2'] ?? '')) $errors[] = 'Les deux mots de passe ne correspondent pas.';
    if (!$errors && query('SELECT id FROM users WHERE email = ?', [$f['email']])->fetch()) $errors[] = 'Cette adresse e-mail est déjà utilisée.';
    if (!$errors) {
        try {
            query('INSERT INTO users (nom, prenom, email, telephone, adresse, password) VALUES (?, ?, ?, ?, ?, ?)',
                [$f['nom'], $f['prenom'], $f['email'], $f['telephone'], $f['adresse'], password_hash($password, PASSWORD_DEFAULT)]);
            flash('Compte créé. Connectez-vous pour commencer vos achats.');
            redirect('login.php');
        } catch (PDOException $ex) {   // inscription simultanée avec le même e-mail
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }
}
$pageTitle = 'Créer un compte';
include 'header.php'; ?>
<div class="auth-card auth-wide">
  <div class="auth-icon"><i class="bi bi-person-plus"></i></div>
  <h1 class="auth-title">Créer un compte</h1>
  <p class="auth-sub">Quelques informations suffisent pour commander et suivre vos livraisons.</p>
  <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" class="row g-3"><?= csrf_field() ?>
    <div class="col-md-6"><label class="form-label" for="prenom">Prénom</label><input id="prenom" name="prenom" class="form-control" maxlength="60" value="<?= e(post('prenom')) ?>" required autocomplete="given-name"></div>
    <div class="col-md-6"><label class="form-label" for="nom">Nom</label><input id="nom" name="nom" class="form-control" maxlength="60" value="<?= e(post('nom')) ?>" required autocomplete="family-name"></div>
    <div class="col-12"><label class="form-label" for="email">Adresse e-mail</label><input id="email" name="email" type="email" class="form-control" maxlength="120" value="<?= e(post('email')) ?>" required autocomplete="email"></div>
    <div class="col-md-6"><label class="form-label" for="telephone">Téléphone</label><input id="telephone" name="telephone" <?= phone_attributes() ?> class="form-control" placeholder="06… ou 07…" value="<?= e(post('telephone')) ?>" required autocomplete="tel"></div>
    <div class="col-md-6"><label class="form-label" for="adresse">Adresse</label><input id="adresse" name="adresse" class="form-control" maxlength="255" value="<?= e(post('adresse')) ?>" required autocomplete="street-address"></div>
    <div class="col-md-6"><?= password_input('password', 'Mot de passe', true) ?></div>
    <div class="col-md-6"><?= password_input('password2', 'Confirmer le mot de passe') ?></div>
    <div class="col-12"><button class="btn btn-gold w-100 btn-lg">Créer mon compte</button></div>
  </form>
  <div class="auth-links"><span>Déjà inscrit ? <a href="login.php">Se connecter</a></span></div>
</div>
<?php include 'footer.php'; ?>
