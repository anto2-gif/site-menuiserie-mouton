<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Menuiserie Mouton – Expert en fenêtres, portes d'entrée et volets sur mesure. Artisan menuisier, pose et installation en Normandie.">
  <meta name="keywords" content="menuiserie, fenêtres, portes, volets, PVC, bois, aluminium, Mouton, artisan, sur mesure, rénovation">
  <title>Menuiserie Mouton – Le Meilleur Choix pour votre Maison</title>
  <link href="<?php echo Chemins::STYLES . 'style.css'; ?>" rel="stylesheet" type="text/css">
  <?php if (isset($_GET['action']) && $_GET['action'] === 'admin'): ?>
  <link href="<?php echo Chemins::STYLES . 'admin.css'; ?>" rel="stylesheet" type="text/css">
  <?php endif; ?>
  <link rel="shortcut icon" type="image/jpeg" href="<?php echo Chemins::IMAGES . 'favicon.ico'; ?>">
</head>
<body>

<!-- NAVIGATION -->
<nav class="nav" id="nav" role="navigation" aria-label="Navigation principale">
  <div class="container" style="display: flex; justify-content: space-between; align-items: center; height: 72px;">
    <a href="index.php" class="nav-logo" aria-label="Menuiserie Mouton - Retour à l'accueil">
      <span class="nav-logo-main">Menuiserie Mouton</span>
      <span class="nav-logo-sub">Emmanuel Mouton · Artisan</span>
    </a>
    <ul class="nav-links" role="list">
      <li><a href="#accueil">Accueil</a></li>
      <li><a href="#services">Services</a></li>
      <li><a href="#catalogue">Catalogue</a></li>
      <li><a href="#realisations">Réalisations</a></li>
      <li><a href="#avis">Avis</a></li>
      <li><a href="#contact" class="nav-cta">Devis gratuit</a></li>
    </ul>
    <div style="display: flex; gap: 15px; align-items: center;">
      <button class="nav-burger" id="burgerBtn" aria-label="Menu" aria-expanded="false" aria-controls="navDrawer">
        <span></span><span></span><span></span>
      </button>
      <button id="panierBtn" style="position: relative; background: none; border: none; cursor: pointer; padding: 8px 12px; font-size: 20px;" aria-label="Panier">
        🛒
        <span id="panierCount" style="position: absolute; top: -5px; right: -5px; background: #C8A96E; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold; display: none;"></span>
      </button>
      <?php if (isset($_SESSION['login_admin'])): ?>
        <a href="index.php?action=admin&cas=afficherIndexAdmin" id="adminBtn" style="background: #C8A96E; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; font-size: 14px; font-weight: 500;">⚙️ Admin</a>
        <a href="index.php?action=admin&cas=seDeconnecter" style="background: #dc3545; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; font-size: 14px; font-weight: 500;">🚪 Déconnexion</a>
      <?php else: ?>
        <a href="index.php?action=admin" id="adminBtn" style="background: #C8A96E; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; font-size: 14px; font-weight: 500;">⚙️ Admin</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Mobile drawer -->
<div class="nav-drawer" id="navDrawer" role="dialog" aria-modal="true" aria-label="Menu mobile">
  <a href="#accueil" class="nav-drawer-link">Accueil</a>
  <a href="#services" class="nav-drawer-link">Services</a>
  <a href="#catalogue" class="nav-drawer-link">Catalogue</a>
  <a href="#realisations" class="nav-drawer-link">Réalisations</a>
  <a href="#avis" class="nav-drawer-link">Avis clients</a>
  <a href="#contact" class="nav-drawer-link" style="color: var(--oak);">Devis gratuit →</a>
</div>
