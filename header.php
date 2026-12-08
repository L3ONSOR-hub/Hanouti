<?php
// Gabarit commun (haut de page). Variables facultatives : $pageTitle, $pageDescription
$me = user();
$unread = $me ? (int)query('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0', [$me['id']])->fetchColumn() : 0;
$cartCount = $me ? cart_count($me['id']) : 0;
$here = basename($_SERVER['SCRIPT_NAME'] ?? '');
$title = isset($pageTitle) ? $pageTitle . ' · Hanouti' : 'Hanouti — Votre boutique, votre trésor';
$navActive = fn(array $files) => in_array($here, $files, true) ? ' active' : '';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c3d33">
  <meta name="description" content="<?= e($pageDescription ?? 'Hanouti, votre boutique en ligne : une sélection soignée, livraison suivie et facture PDF. Votre boutique, votre trésor.') ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($title) ?></title>
  <link rel="icon" href="assets/hanouti-mark.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&family=Reem+Kufi:wght@500;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/style.css?v=12" rel="stylesheet">
</head>
<body data-auth="<?= $me ? '1' : '0' ?>">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<nav class="navbar navbar-expand-lg navbar-dark site-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand brand-logo" href="index.php" aria-label="Hanouti - حانوتي, accueil"><svg class="brand-mark" viewBox="0 0 100 100" aria-hidden="true"><polygon points="50.0,4.0 61.5,22.3 82.5,17.5 77.7,38.5 96.0,50.0 77.7,61.5 82.5,82.5 61.5,77.7 50.0,96.0 38.5,77.7 17.5,82.5 22.3,61.5 4.0,50.0 22.3,38.5 17.5,17.5 38.5,22.3" fill="#0f6b57" stroke="#c9a24b" stroke-width="4" stroke-linejoin="round"/><path d="M40 70V53a10 10 0 0 1 20 0v17z" fill="#c9a24b"/><circle cx="50" cy="36" r="4.2" fill="#f6efdc"/></svg><span class="brand-text"><span class="brand-word">Hanouti</span><span class="brand-ar" lang="ar">حانوتي</span></span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir le menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link<?= $navActive(['index.php', 'product.php']) ?>" href="index.php">La boutique</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#categories">Catégories</a></li>
        <li class="nav-item"><button type="button" class="nav-link nav-btn" data-bs-toggle="offcanvas" data-bs-target="#fav-panel" aria-controls="fav-panel"><i class="bi bi-heart"></i> Favoris <span class="cart-badge" id="fav-badge" hidden>0</span></button></li>
        <li class="nav-item"><a class="nav-link cart-link<?= $navActive(['cart.php', 'checkout.php', 'payment.php']) ?>" href="cart.php"><i class="bi bi-bag"></i> Panier <span class="cart-badge" id="cart-badge"><?= $cartCount ?></span></a></li>
        <?php if ($me): ?>
          <li class="nav-item"><a class="nav-link cart-link<?= $navActive(['notifications.php']) ?>" href="notifications.php" aria-label="Notifications"><i class="bi bi-bell"></i> <span class="cart-badge" id="notif-badge"<?= $unread ? '' : ' hidden' ?>><?= $unread ?></span></a></li>
          <?php if ($me['role'] === 'admin'): ?><li class="nav-item"><a class="nav-link<?= $navActive(['admin.php']) ?>" href="admin.php"><i class="bi bi-speedometer2"></i> Administration</a></li><?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle account-link" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-person-circle"></i> <?= e($me['prenom'] . ' ' . $me['nom']) ?></a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-gear me-2"></i>Mon profil</a></li>
              <li><a class="dropdown-item" href="orders.php"><i class="bi bi-receipt me-2"></i>Mes commandes</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><form method="post" action="logout.php"><?= csrf_field() ?><button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</button></form></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Connexion</a></li>
          <li class="nav-item"><a class="btn btn-gold btn-sm ms-lg-1" href="register.php">Créer un compte <i class="bi bi-arrow-up-right ms-1"></i></a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container page-shell" id="contenu">
