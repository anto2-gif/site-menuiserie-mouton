<?php
/**
 * En-tête commun du site public.
 *
 * Variables lues : VariablesGlobales::$titrePage, ::$descriptionPage, ::$prefixeAncre
 * Aucune requête base de données n'est faite ici (règle MVC).
 */
$utilisateurConnecte = $_SESSION['utilisateur'] ?? null;
$clientConnecte      = SessionClient::utilisateur();
$prefixe             = VariablesGlobales::$prefixeAncre;

// « Catalogue » renvoie vers la section du site (accueil) ; depuis la page
// catalogue elle-même, on reste sur place.
$surCatalogue  = VariablesGlobales::$pageActive === 'catalogue';
$lienCatalogue = $surCatalogue ? '#catalogue' : $prefixe . '#catalogue';

// URL absolue de la page (nécessaire pour les balises Open Graph)
$protocole  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$hote       = $_SERVER['HTTP_HOST'] ?? 'localhost';
$urlCourante = $protocole . '://' . $hote . ($_SERVER['REQUEST_URI'] ?? '/');
$imagePartage = $protocole . '://' . $hote . '/' . Chemins::IMAGES_PRODUITS . 'fenetreAluBlanc.jpg';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars(VariablesGlobales::$titrePage); ?></title>
  <meta name="description" content="<?php echo htmlspecialchars(VariablesGlobales::$descriptionPage); ?>">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="<?php echo htmlspecialchars($urlCourante); ?>">

  <!-- Open Graph (partage sur les réseaux sociaux) -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Menuiserie Mouton">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:title" content="<?php echo htmlspecialchars(VariablesGlobales::$titrePage); ?>">
  <meta property="og:description" content="<?php echo htmlspecialchars(VariablesGlobales::$descriptionPage); ?>">
  <meta property="og:url" content="<?php echo htmlspecialchars($urlCourante); ?>">
  <meta property="og:image" content="<?php echo htmlspecialchars($imagePartage); ?>">

  <link rel="icon" type="image/svg+xml" href="<?php echo Chemins::IMAGES; ?>favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
  <link href="<?php echo Chemins::STYLES; ?>style.css" rel="stylesheet">
  <link href="<?php echo Chemins::STYLES; ?>composants.css" rel="stylesheet">
</head>
<body>

<a class="skip-link" href="#contenu">Aller au contenu principal</a>

<!-- ========== NAVIGATION ========== -->
<nav class="nav" id="nav" aria-label="Navigation principale">
  <div class="container nav-inner">
    <a href="index.php" class="nav-logo" aria-label="Menuiserie Mouton, retour à l'accueil">
      <span class="nav-logo-main">Menuiserie Mouton</span>
      <span class="nav-logo-sub">Emmanuel Mouton · Artisan</span>
    </a>

    <ul class="nav-links">
      <li><a href="<?php echo $prefixe; ?>#accueil">Accueil</a></li>
      <li><a href="<?php echo $prefixe; ?>#services">Services</a></li>
      <li><a href="<?php echo $lienCatalogue; ?>"<?php echo $surCatalogue ? ' aria-current="page"' : ''; ?>>Catalogue</a></li>
      <li><a href="<?php echo $prefixe; ?>#realisations">Réalisations</a></li>
      <li><a href="<?php echo $prefixe; ?>#avis">Avis</a></li>
      <li><a href="<?php echo $prefixe; ?>#contact" class="nav-cta">Devis gratuit</a></li>
    </ul>

    <div class="nav-actions">
      <button type="button" id="panierBtn" class="nav-panier" aria-label="Ouvrir le panier">
        <span aria-hidden="true">🛒</span>
        <span id="panierCount" class="nav-panier-badge" hidden>0</span>
      </button>

      <?php if ($clientConnecte !== null): ?>
        <a href="index.php?controleur=Compte&amp;action=afficher" class="nav-btn nav-btn-compte" title="Mon compte client">
          👤 <span class="nav-btn-libelle"><?php echo htmlspecialchars((string) $clientConnecte['identifiant']); ?></span>
        </a>
      <?php else: ?>
        <a href="index.php?controleur=Compte&amp;action=connexion" class="nav-btn nav-btn-compte" title="Mon compte client">
          👤 <span class="nav-btn-libelle">Mon compte</span>
        </a>
      <?php endif; ?>

      <?php if ($utilisateurConnecte !== null): ?>
        <a href="index.php?controleur=Admin&amp;action=index" class="nav-btn nav-btn-oak">⚙️ Admin</a>
        <a href="index.php?controleur=Admin&amp;action=deconnexion" class="nav-btn nav-btn-danger">🚪 Déconnexion</a>
      <?php else: ?>
        <a href="index.php?controleur=Admin&amp;action=connexion" class="nav-btn nav-btn-oak">⚙️ Admin</a>
      <?php endif; ?>

      <button type="button" class="nav-burger" id="burgerBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="navDrawer">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<!-- Menu mobile -->
<div class="nav-drawer" id="navDrawer" role="dialog" aria-modal="true" aria-label="Menu mobile">
  <a href="<?php echo $prefixe; ?>#accueil" class="nav-drawer-link">Accueil</a>
  <a href="<?php echo $prefixe; ?>#services" class="nav-drawer-link">Services</a>
  <a href="<?php echo $lienCatalogue; ?>" class="nav-drawer-link">Catalogue</a>
  <a href="<?php echo $prefixe; ?>#realisations" class="nav-drawer-link">Réalisations</a>
  <a href="<?php echo $prefixe; ?>#avis" class="nav-drawer-link">Avis clients</a>
  <a href="index.php?controleur=Compte&amp;action=afficher" class="nav-drawer-link">Mon compte</a>
  <a href="<?php echo $prefixe; ?>#contact" class="nav-drawer-link nav-drawer-cta">Devis gratuit →</a>
</div>

<main id="contenu">
