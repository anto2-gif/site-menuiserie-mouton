<?php
/**
 * En-tête du back-office (gabarit commun à toutes les pages admin).
 *
 * Variables fournies par ControleurAdmin::rendre() :
 *   $titreAdmin, $actionActiveVue, $utilisateur, $flashes
 */
$liensAdmin = [
    'index'        => ['📊', 'Tableau de bord'],
    'produits'     => ['📦', 'Produits'],
    'categories'   => ['📁', 'Catégories'],
    'realisations' => ['🖼️', 'Réalisations'],
    'devis'        => ['📋', 'Demandes de devis'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?php echo htmlspecialchars($titreAdmin); ?> — Administration Menuiserie Mouton</title>
  <link rel="icon" type="image/svg+xml" href="<?php echo Chemins::IMAGES; ?>favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?php echo Chemins::STYLES; ?>admin.css">
</head>
<body>
<div class="admin-shell">

  <!-- Barre supérieure -->
  <header class="admin-topbar">
    <a class="admin-topbar-brand" href="index.php?controleur=Admin&amp;action=index">
      <span class="admin-topbar-brand-icon" aria-hidden="true">🪟</span>
      <span class="admin-topbar-brand-text">
        <span>Menuiserie Mouton</span>
        <span>Espace administrateur</span>
      </span>
    </a>

    <div class="admin-topbar-right">
      <span class="admin-topbar-user">
        👤 <strong><?php echo htmlspecialchars($utilisateur['nom'] ?? $utilisateur['identifiant']); ?></strong>
      </span>
      <a class="btn-topbar btn-topbar-home" href="index.php">🏠 Voir le site</a>
      <a class="btn-topbar btn-topbar-logout" href="index.php?controleur=Admin&amp;action=deconnexion">🚪 Déconnexion</a>
    </div>
  </header>

  <!-- Navigation mobile (la barre latérale est masquée sur petit écran) -->
  <nav class="admin-mobile-nav" aria-label="Navigation administration (mobile)">
    <?php foreach ($liensAdmin as $cle => [$icone, $libelle]): ?>
      <a href="index.php?controleur=Admin&amp;action=<?php echo $cle; ?>"
         class="admin-mobile-link<?php echo $actionActiveVue === $cle ? ' active' : ''; ?>">
        <?php echo $icone; ?> <?php echo htmlspecialchars($libelle); ?>
        <?php if ($cle === 'devis' && ($nbDevisNouveaux ?? 0) > 0): ?>
          <span class="sidebar-badge"><?php echo (int) $nbDevisNouveaux; ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="admin-layout">

    <!-- Barre latérale -->
    <aside class="admin-sidebar">
      <div class="sidebar-section-label">Gestion du site</div>
      <?php foreach ($liensAdmin as $cle => [$icone, $libelle]): ?>
        <a href="index.php?controleur=Admin&amp;action=<?php echo $cle; ?>"
           class="sidebar-link<?php echo $actionActiveVue === $cle ? ' active' : ''; ?>"
           <?php echo $actionActiveVue === $cle ? 'aria-current="page"' : ''; ?>>
          <span class="sidebar-link-icon" aria-hidden="true"><?php echo $icone; ?></span>
          <?php echo htmlspecialchars($libelle); ?>
          <?php if ($cle === 'devis' && ($nbDevisNouveaux ?? 0) > 0): ?>
            <span class="sidebar-badge" title="Demandes au statut « nouveau »"><?php echo (int) $nbDevisNouveaux; ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>

      <div class="sidebar-divider"></div>
      <div class="sidebar-section-label">Raccourcis</div>
      <a href="index.php" class="sidebar-link"><span class="sidebar-link-icon">🏠</span> Retour au site</a>
      <a href="index.php#contact" class="sidebar-link"><span class="sidebar-link-icon">✉️</span> Formulaire public</a>
    </aside>

    <!-- Contenu -->
    <main class="admin-main">
      <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>" role="status">
          <?php echo htmlspecialchars($flash['texte']); ?>
        </div>
      <?php endforeach; ?>

      <header class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="index.php?controleur=Admin&amp;action=index">Administration</a>
            <span aria-hidden="true">›</span>
            <span><?php echo htmlspecialchars($titreAdmin); ?></span>
          </div>
          <h1><?php echo htmlspecialchars($titreAdmin); ?></h1>
        </div>
      </header>
