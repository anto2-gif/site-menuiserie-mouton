<?php
/**
 * Section « Catalogue » de la page d'accueil.
 *
 * Données : VariablesGlobales::$lesProduits (chargés par ControleurAccueil).
 * Aucun appel au modèle ici.
 */
$lesProduits = VariablesGlobales::$lesProduits;
?>
<section class="catalogue" id="catalogue" aria-label="Catalogue produits">
  <div class="container">

    <header class="section-header reveal">
      <div class="section-tag">Catalogue</div>
      <h2 class="section-title">Nos <em>produits</em></h2>
      <p class="section-desc">
        Filtrez par matériau ou par type de menuiserie, ou recherchez directement un modèle.
      </p>
    </header>

    <!-- Barre de recherche + filtres -->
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
      <?php echo count($lesProduits); ?> produit<?php echo count($lesProduits) > 1 ? 's' : ''; ?> disponible<?php echo count($lesProduits) > 1 ? 's' : ''; ?>
    </p>

    <!-- Grille produits -->
    <div class="products-grid" id="productsGrid">
      <?php if (empty($lesProduits)): ?>
        <p class="catalogue-vide">
          Aucun produit n'est disponible pour le moment. Revenez bientôt ou
          <a href="index.php#contact">contactez-nous</a> pour un projet sur mesure.
        </p>
      <?php else: ?>
        <?php $delai = 0; ?>
        <?php foreach ($lesProduits as $produit): ?>
          <?php
            $delai = $delai > 3 ? 0 : $delai;
            require Chemins::VUES . 'v_carte_produit.inc.php';
            $delai++;
          ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <p class="catalogue-vide" id="catalogueVide" hidden>
      Aucun produit ne correspond à votre recherche.
      <button type="button" class="lien-bouton" id="reinitialiserRecherche">Réinitialiser</button>
    </p>

    <?php if (!empty($lesProduits)): ?>
      <div class="catalogue-pied">
        <a href="index.php?controleur=Produit&amp;action=afficher" class="btn-ghost">
          Voir tout le catalogue en détail →
        </a>
      </div>
    <?php endif; ?>

  </div>
</section>
