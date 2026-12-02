<?php
/**
 * Page « catalogue » (tous les produits) ou « catégorie ».
 *
 * Cette vue ne se présente plus comme une page technique à part : elle ouvre
 * sur un bandeau dans la langue visuelle du hero de l'accueil, réutilise
 * exactement les composants de recherche et de filtres de la section
 * « Catalogue » de l'accueil, puis se referme sur le formulaire de devis
 * commun (v_contact.inc.php, chargé par le contrôleur).
 *
 * Données : VariablesGlobales::$lesProduits, ::$categorieCourante, ::$lesCategories
 * fournies par ControleurProduit. Aucun appel au modèle ici.
 */
$lesProduits   = VariablesGlobales::$lesProduits;
$categorie     = VariablesGlobales::$categorieCourante;
$lesCategories = VariablesGlobales::$lesCategories;
$nombre        = count($lesProduits);
?>

<!-- ========== OUVERTURE DE PAGE (même langage que le hero de l'accueil) ========== -->
<header class="page-hero">
  <div class="hero-bg"></div>
  <div class="hero-grain"></div>
  <div class="hero-overlay"></div>

  <div class="container hero-content">
    <nav class="fil-ariane" aria-label="Fil d'Ariane">
      <a href="index.php">Accueil</a>
      <span aria-hidden="true">›</span>
      <?php if ($categorie === ''): ?>
        <span aria-current="page">Catalogue</span>
      <?php else: ?>
        <a href="index.php?controleur=Produit&amp;action=afficher">Catalogue</a>
        <span aria-hidden="true">›</span>
        <span aria-current="page"><?php echo htmlspecialchars($categorie); ?></span>
      <?php endif; ?>
    </nav>

    <div class="hero-eyebrow">
      <span class="hero-eyebrow-line"></span>
      <span>Artisan menuisier</span>
    </div>

    <h1 class="page-titre page-hero-titre">
      <?php if ($categorie === ''): ?>
        Toutes nos <em>menuiseries</em>
      <?php else: ?>
        Nos <em><?php echo htmlspecialchars(mb_strtolower($categorie)); ?></em>
      <?php endif; ?>
    </h1>

    <p class="page-hero-sous-titre">
      <?php if ($categorie === ''): ?>
        Fenêtres, portes, baies vitrées, volets et accessoires fabriqués et posés par nos soins.
        Chaque modèle est réalisable sur mesure.
      <?php else: ?>
        Toutes nos menuiseries de la catégorie « <?php echo htmlspecialchars($categorie); ?> ».
        Prix indicatifs « à partir de », devis gratuit et sans engagement.
      <?php endif; ?>
    </p>
  </div>
</header>

<!-- ========== CATALOGUE (mêmes composants que la section d'accueil) ========== -->
<section class="page-catalogue page-catalogue-suite" id="catalogue" aria-label="Catalogue produits">
  <div class="container">

    <nav class="categories-puces" aria-label="Catégories de produits">
      <a href="index.php?controleur=Produit&amp;action=afficher"
         class="puce<?php echo $categorie === '' ? ' puce-active' : ''; ?>">Tout</a>
      <?php foreach ($lesCategories as $uneCategorie): ?>
        <a href="index.php?controleur=Produit&amp;action=afficher&amp;categorie=<?php echo urlencode($uneCategorie->libelle); ?>"
           class="puce<?php echo $categorie === $uneCategorie->libelle ? ' puce-active' : ''; ?>">
          <?php echo htmlspecialchars($uneCategorie->libelle); ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- Barre de recherche + filtres (identique à l'accueil) -->
    <div class="catalogue-toolbar reveal">
      <div class="catalogue-recherche">
        <label class="sr-only" for="rechercheProduit">Rechercher un produit</label>
        <input type="search" id="rechercheProduit" class="recherche-champ"
               placeholder="Rechercher : chêne, PVC, baie vitrée…"
               autocomplete="off"
               role="combobox"
               aria-autocomplete="list"
               aria-expanded="false"
               aria-controls="suggestionsProduit"
               aria-describedby="rechercheStatut"
               data-url-recherche="index.php?controleur=Produit&amp;action=rechercher">
        <ul id="suggestionsProduit" class="suggestions-produit" role="listbox"
            aria-label="Suggestions de produits" hidden></ul>
        <span id="rechercheStatut" class="recherche-statut" role="status" aria-live="polite"></span>
      </div>

      <div class="filter-bar" role="group" aria-label="Filtrer les produits">
        <button type="button" class="filter-btn active" data-filter="all">Tous les produits</button>
        <button type="button" class="filter-btn" data-filter="bois">
          <span class="pastille pastille-bois" aria-hidden="true"></span>Bois
        </button>
        <button type="button" class="filter-btn" data-filter="pvc">
          <span class="pastille pastille-pvc" aria-hidden="true"></span>PVC
        </button>
        <button type="button" class="filter-btn" data-filter="alu">
          <span class="pastille pastille-alu" aria-hidden="true"></span>Aluminium
        </button>
        <button type="button" class="filter-btn" data-filter="fenetre">Fenêtres</button>
        <button type="button" class="filter-btn" data-filter="porte">Portes</button>
        <button type="button" class="filter-btn" data-filter="baie">Baies vitrées</button>
        <button type="button" class="filter-btn" data-filter="volet">Volets</button>
        <button type="button" class="filter-btn" data-filter="accessoire">Accessoires</button>
      </div>
    </div>

    <p class="catalogue-compteur" id="catalogueCompteur" role="status" aria-live="polite">
      <?php echo $nombre; ?> produit<?php echo $nombre > 1 ? 's' : ''; ?>
      <?php echo $categorie === '' ? 'au catalogue' : 'dans cette catégorie'; ?>
    </p>

    <?php if ($nombre === 0): ?>
      <div class="catalogue-vide-bloc">
        <p>Aucun produit n'est encore publié dans cette catégorie.</p>
        <a href="index.php#contact" class="btn-primary">Demander un devis sur mesure</a>
      </div>
    <?php else: ?>
      <div class="products-grid" id="productsGrid">
        <?php $delai = 0; ?>
        <?php foreach ($lesProduits as $produit): ?>
          <?php
            $delai = $delai > 3 ? 0 : $delai;
            require Chemins::VUES . 'v_carte_produit.inc.php';
            $delai++;
          ?>
        <?php endforeach; ?>
      </div>

      <p class="catalogue-vide" id="catalogueVide" hidden>
        Aucun produit ne correspond à votre recherche.
        <button type="button" class="lien-bouton" id="reinitialiserRecherche">Réinitialiser</button>
      </p>

      <div class="catalogue-pied">
        <a href="index.php#contact" class="btn-primary">Demander un devis gratuit →</a>
        <a href="index.php" class="lien-discret">← Retour à l'accueil</a>
      </div>
    <?php endif; ?>

  </div>
</section>
