<?php
/**
 * Fiche détaillée d'un produit.
 *
 * Données : VariablesGlobales::$leProduit et ::$lesCategories (contrôleur).
 * Aucun appel au modèle ici (règle MVC).
 *
 * L'article porte les mêmes attributs data-* qu'une carte du catalogue :
 * la modale de quantité et le panier (public/js/main.js) fonctionnent donc
 * sans la moindre adaptation.
 */
$produit = VariablesGlobales::$leProduit;
if ($produit === null) {
    return;
}

$image           = trim((string) ($produit['image'] ?? ''));
$libelleMaterial = ($produit['material_label'] ?? '') !== ''
    ? (string) $produit['material_label']
    : ucfirst((string) $produit['material']);
$libelleType     = ($produit['type_label'] ?? '') !== ''
    ? (string) $produit['type_label']
    : ucfirst((string) $produit['type']);
$categorie       = (string) ($produit['categorie_libelle'] ?? '');
$description     = (string) ($produit['description'] ?? '');
$prix            = (string) ($produit['prix'] ?? '');

$specifications = array_filter([
    'Prix indicatif' => $prix,
    'Isolation'      => (string) ($produit['uw'] ?? ''),
    'Dimensions'     => (string) ($produit['dimensions'] ?? ''),
    'Coloris'        => (string) ($produit['couleurs'] ?? ''),
], static fn (string $valeur): bool => trim($valeur) !== '');
?>

<section class="fiche-section" aria-label="Fiche produit">
  <div class="container">

    <nav class="fil-ariane" aria-label="Fil d'Ariane">
      <a href="index.php">Accueil</a>
      <span aria-hidden="true">›</span>
      <a href="index.php?controleur=Produit&amp;action=afficher">Catalogue</a>
      <?php if ($categorie !== ''): ?>
        <span aria-hidden="true">›</span>
        <a href="index.php?controleur=Produit&amp;action=afficher&amp;categorie=<?php echo urlencode($categorie); ?>">
          <?php echo htmlspecialchars($categorie); ?>
        </a>
      <?php endif; ?>
      <span aria-hidden="true">›</span>
      <span aria-current="page"><?php echo htmlspecialchars((string) $produit['name']); ?></span>
    </nav>

    <article class="fiche-produit"
      data-product-id="<?php echo (int) $produit['id']; ?>"
      data-material="<?php echo htmlspecialchars(strtolower((string) $produit['material'])); ?>"
      data-type="<?php echo htmlspecialchars(strtolower((string) $produit['type'])); ?>"
      data-name="<?php echo htmlspecialchars((string) $produit['name']); ?>"
      data-desc="<?php echo htmlspecialchars($description); ?>"
      data-material-label="<?php echo htmlspecialchars($libelleMaterial); ?>"
      data-type-label="<?php echo htmlspecialchars($libelleType); ?>"
      data-prix="<?php echo htmlspecialchars($prix); ?>"
      data-prix-num="<?php echo (float) ($produit['prix_num'] ?? 0); ?>"
      data-uw="<?php echo htmlspecialchars((string) ($produit['uw'] ?? '')); ?>"
      data-dims="<?php echo htmlspecialchars((string) ($produit['dimensions'] ?? '')); ?>"
      data-couleur="<?php echo htmlspecialchars((string) ($produit['couleurs'] ?? '')); ?>">

      <div class="fiche-media">
        <?php if ($image !== ''): ?>
          <a class="fiche-media-lien" href="<?php echo Chemins::IMAGES_PRODUITS . htmlspecialchars($image); ?>"
             data-visionneuse="produits"
             data-legende="<?php echo htmlspecialchars((string) $produit['name'] . ' — ' . $libelleType . ' ' . $libelleMaterial); ?>"
             aria-label="Agrandir la photo : <?php echo htmlspecialchars((string) $produit['name']); ?>">
            <img src="<?php echo Chemins::IMAGES_PRODUITS . htmlspecialchars($image); ?>"
                 alt="<?php echo htmlspecialchars($libelleType . ' ' . $produit['name'] . ' en ' . $libelleMaterial); ?>"
                 width="800" height="600">
            <span class="zoom-indice" aria-hidden="true">⤢</span>
          </a>
        <?php else: ?>
          <div class="product-image-bg"></div>
        <?php endif; ?>
        <span class="product-material-badge tag-<?php echo htmlspecialchars(strtolower((string) $produit['material'])); ?>">
          <?php echo htmlspecialchars($libelleMaterial); ?>
        </span>
      </div>

      <div class="fiche-infos">
        <div class="product-type"><?php echo htmlspecialchars($libelleType); ?></div>
        <h1 class="page-titre fiche-titre"><?php echo htmlspecialchars((string) $produit['name']); ?></h1>

        <p class="fiche-prix">
          <?php if ($prix !== ''): ?>
            À partir de <strong><?php echo htmlspecialchars($prix); ?></strong>
          <?php else: ?>
            Prix sur devis
          <?php endif; ?>
        </p>

        <?php if ($description !== ''): ?>
          <p class="fiche-description"><?php echo htmlspecialchars($description); ?></p>
        <?php endif; ?>

        <?php if ($specifications !== []): ?>
          <dl class="fiche-specs">
            <?php foreach ($specifications as $libelle => $valeur): ?>
              <div class="fiche-spec">
                <dt><?php echo htmlspecialchars((string) $libelle); ?></dt>
                <dd><?php echo htmlspecialchars($valeur); ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        <?php endif; ?>

        <div class="fiche-actions">
          <button type="button" class="btn-primary" data-add-panier
                  aria-label="Ajouter <?php echo htmlspecialchars((string) $produit['name']); ?> au panier">
            ➕ Ajouter au panier
          </button>
          <a href="#contact" class="btn-contour">📋 Demander un devis</a>
        </div>

        <p class="fiche-note">
          Prix indicatif « à partir de » : le devis définitif est établi après mesure,
          gratuitement et sans engagement.
        </p>
      </div>
    </article>

    <div class="fiche-retour">
      <a href="index.php?controleur=Produit&amp;action=afficher" class="lien-discret">← Toutes nos menuiseries</a>
    </div>

  </div>
</section>
