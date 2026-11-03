<?php
/**
 * Page « catalogue » (tous les produits) ou « catégorie ».
 *
 * Données : VariablesGlobales::$lesProduits et ::$categorieCourante
 * fournies par ControleurProduit. Aucun appel au modèle ici.
 */
$lesProduits  = VariablesGlobales::$lesProduits;
$categorie    = VariablesGlobales::$categorieCourante;
$lesCategories = VariablesGlobales::$lesCategories;
$titreSection = $categorie === '' ? 'Toutes nos menuiseries' : $categorie;
?>
<section class="page-catalogue" aria-label="Catalogue">

  <div class="container">

    <!-- Fil d'Ariane -->
    <nav class="fil-ariane" aria-label="Fil d'Ariane">
      <a href="index.php">Accueil</a>
      <span aria-hidden="true">›</span>
      <a href="index.php?controleur=Produit&amp;action=afficher">Catalogue</a>
      <?php if ($categorie !== ''): ?>
        <span aria-hidden="true">›</span>
        <span aria-current="page"><?php echo htmlspecialchars($categorie); ?></span>
      <?php endif; ?>
    </nav>

    <header class="page-catalogue-entete">
      <h1 class="page-titre"><?php echo htmlspecialchars($titreSection); ?></h1>
      <p class="page-sous-titre">
        <?php if ($categorie === ''): ?>
          Fenêtres, portes, baies vitrées et volets fabriqués et posés par nos soins.
          Chaque modèle est réalisable sur mesure.
        <?php else: ?>
          Toutes nos menuiseries de la catégorie « <?php echo htmlspecialchars($categorie); ?> ».
          Prix indicatifs « à partir de », devis gratuit et sans engagement.
        <?php endif; ?>
      </p>
    </header>

    <!-- Navigation par catégorie -->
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

    <p class="catalogue-compteur">
      <?php echo count($lesProduits); ?> produit<?php echo count($lesProduits) > 1 ? 's' : ''; ?>
      <?php echo $categorie === '' ? 'au catalogue' : 'dans cette catégorie'; ?>
    </p>

    <?php if (empty($lesProduits)): ?>
      <div class="catalogue-vide-bloc">
        <p>Aucun produit n'est encore publié dans cette catégorie.</p>
        <a href="index.php#contact" class="btn-primary">Demander un devis sur mesure</a>
      </div>
    <?php else: ?>
      <div class="products-grid">
        <?php $delai = 0; ?>
        <?php foreach ($lesProduits as $produit): ?>
          <?php
            $delai = $delai > 3 ? 0 : $delai;
            require Chemins::VUES . 'v_carte_produit.inc.php';
            $delai++;
          ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="catalogue-pied">
      <a href="index.php#contact" class="btn-primary">Demander un devis gratuit →</a>
    </div>

  </div>
</section>
