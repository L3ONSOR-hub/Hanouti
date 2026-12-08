<?php
require 'config.php';
$current = need_login();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = post('nom'); $prenom = post('prenom'); $email = mb_strtolower(post('email'));
    $telephone = post('telephone'); $adresse = post('adresse');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
    $currentPassword = (string)($_POST['current_password'] ?? '');

    if ($nom === '' || $prenom === '' || $email === '') $errors[] = 'Le nom, le prénom et l’adresse e-mail sont obligatoires.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    if (!valid_phone($telephone)) $errors[] = PHONE_ERROR;
    if (query('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $current['id']])->fetch()) $errors[] = 'Cette adresse e-mail est déjà utilisée.';
    if ($newPassword !== '' && strlen($newPassword) < 8) $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    if ($newPassword !== '' && $newPassword !== $confirmPassword) $errors[] = 'La confirmation du mot de passe ne correspond pas.';
    // Changer l'e-mail ou le mot de passe demande le mot de passe actuel
    if (!$errors && ($newPassword !== '' || $email !== mb_strtolower($current['email']))) {
        $hash = query('SELECT password FROM users WHERE id = ?', [$current['id']])->fetchColumn();
        if (!password_verify($currentPassword, (string)$hash)) $errors[] = 'Mot de passe actuel incorrect (requis pour changer l’e-mail ou le mot de passe).';
    }
    if (!$errors) {
        $sql = 'UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ?' . ($newPassword !== '' ? ', password = ?' : '') . ' WHERE id = ?';
        $args = [$nom, $prenom, $email, $telephone, $adresse];
        if ($newPassword !== '') $args[] = password_hash($newPassword, PASSWORD_DEFAULT);
        $args[] = $current['id'];
        query($sql, $args);
        if ($newPassword !== '') session_regenerate_id(true);
        flash('Votre profil a été mis à jour avec succès.');
        redirect('profile.php');
    }
}
$v = fn($k) => e($_POST[$k] ?? $current[$k] ?? '');
$pageTitle = 'Mon profil';
include 'header.php'; ?>
<section class="profile-page-head"><span class="section-kicker">Votre espace Hanouti</span><h1>Mon profil</h1><p>Gérez vos informations personnelles et vos identifiants.</p></section>
<div class="profile-layout">
  <aside class="profile-aside">
    <div class="profile-avatar"><?= e(mb_strtoupper(mb_substr($current['prenom'], 0, 1) . mb_substr($current['nom'], 0, 1))) ?></div>
    <h2><?= e($current['prenom'] . ' ' . $current['nom']) ?></h2><p><?= e($current['email']) ?></p>
    <div class="profile-aside-links">
      <a class="active" href="profile.php"><i class="bi bi-person-gear"></i>Informations</a>
      <a href="orders.php"><i class="bi bi-receipt"></i>Mes commandes</a>
      <a href="notifications.php"><i class="bi bi-bell"></i>Notifications</a>
      <a href="cart.php"><i class="bi bi-bag"></i>Mon panier</a>
    </div>
  </aside>
  <section class="profile-form-card"><div class="profile-form-title"><h2>Informations personnelles</h2><p>Elles sont utilisées pour pré-remplir vos commandes.</p></div>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="row g-3"><?= csrf_field() ?>
      <div class="col-md-6"><label class="form-label" for="prenom">Prénom</label><input id="prenom" name="prenom" class="form-control" maxlength="60" value="<?= $v('prenom') ?>" required></div>
      <div class="col-md-6"><label class="form-label" for="nom">Nom</label><input id="nom" name="nom" class="form-control" maxlength="60" value="<?= $v('nom') ?>" required></div>
      <div class="col-12"><label class="form-label" for="email">Adresse e-mail</label><input id="email" name="email" type="email" class="form-control" maxlength="120" value="<?= $v('email') ?>" required></div>
      <div class="col-md-6"><label class="form-label" for="telephone">Téléphone</label><input id="telephone" name="telephone" <?= phone_attributes() ?> required class="form-control" value="<?= $v('telephone') ?>"></div>
      <div class="col-md-6"><label class="form-label" for="adresse">Adresse</label><input id="adresse" name="adresse" class="form-control" maxlength="255" value="<?= $v('adresse') ?>"></div>
      <div class="col-12"><div class="password-section"><h3>Sécurité</h3><p>Laissez vide pour conserver votre mot de passe. Le mot de passe actuel est demandé pour changer l’e-mail ou le mot de passe.</p></div></div>
      <div class="col-md-4"><label class="form-label" for="current_password">Mot de passe actuel</label><input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password"></div>
      <div class="col-md-4"><label class="form-label" for="new_password">Nouveau mot de passe</label><input id="new_password" name="new_password" type="password" class="form-control" minlength="8" autocomplete="new-password" data-strength><div class="strength" aria-hidden="true"><i></i><i></i><i></i><i></i></div></div>
      <div class="col-md-4"><label class="form-label" for="confirm_password">Confirmation</label><input id="confirm_password" name="confirm_password" type="password" class="form-control" minlength="8" autocomplete="new-password"></div>
      <div class="col-12 d-flex justify-content-end"><button class="btn btn-gold" type="submit">Enregistrer les modifications <i class="bi bi-arrow-right ms-2"></i></button></div>
    </form>
  </section>
</div>
<?php include 'footer.php'; ?>
