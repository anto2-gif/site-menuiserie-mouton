<?php
/**
 * Carte produit — partial réutilisé par le catalogue et la page catégorie.
 *
 * Variables attendues :
 *   $produit  array  une ligne de la table produits
 *   $delai    int    index pour décaler l'animation d'apparition (facultatif)
 */
$delai = $delai ?? 0;

$image           = trim((string) ($produit['image'] ?? ''));
$libelleMaterial = ($produit['material_label'] ?? '') !== '' ? $produit['material_label'] : ucfirst((string) $produit['material']);
$libelleType     = ($produit['type_label'] ?? '') !== '' ? $produit['type_label'] : ucfirst((string) $produit['type']);
$classeDelai     = $delai > 0 ? ' reveal-delay-' . min(3, $delai) : '';
$description     = (string) ($produit['description'] ?? '');
$descriptionCourte = mb_strimwidth($description, 0, 110, '…');
?>
<article class="product-card reveal<?php echo $classeDelai; ?>"
  data-product-id="<?php echo (int) $produit['id']; ?>"
  data-material="<?php echo htmlspecialchars(strtolower((string) $produit['material'])); ?>"
  data-type="<?php echo htmlspecialchars(strtolower((string) $produit['type'])); ?>"
  data-name="<?php echo htmlspecialchars((string) $produit['name']); ?>"
  data-desc="<?php echo htmlspecialchars($description); ?>"
  data-material-label="<?php echo htmlspecialchars($libelleMaterial); ?>"
  data-type-label="<?php echo htmlspecialchars($libelleType); ?>"
  data-prix="<?php echo htmlspecialchars((string) ($produit['prix'] ?? '')); ?>"
  data-prix-num="<?php echo (float) ($produit['prix_num'] ?? 0); ?>"
  data-uw="<?php echo htmlspecialchars((string) ($produit['uw'] ?? '')); ?>"
  data-dims="<?php echo htmlspecialchars((string) ($produit['dimensions'] ?? '')); ?>"
  data-couleur="<?php echo htmlspecialchars((string) ($produit['couleurs'] ?? '')); ?>">

  <div class="product-image">
    <?php if ($image !== ''): ?>
      <a class="product-image-lien" href="<?php echo Chemins::IMAGES_PRODUITS . htmlspecialchars($image); ?>"
         data-visionneuse="produits"
         data-legende="<?php echo htmlspecialchars((string) $produit['name'] . ' — ' . $libelleType . ' ' . $libelleMaterial); ?>"
         aria-label="Agrandir la photo : <?php echo htmlspecialchars((string) $produit['name']); ?>">
        <img src="<?php echo Chemins::IMAGES_PRODUITS . htmlspecialchars($image); ?>"
             alt=""
             width="400" height="300" loading="lazy">
        <span class="zoom-indice" aria-hidden="true">⤢</span>
      </a>
    <?php else: ?>
      <div class="product-image-bg"></div>
    <?php endif; ?>
    <div class="product-image-overlay"></div>
    <span class="product-material-badge tag-<?php echo htmlspecialchars(strtolower((string) $produit['material'])); ?>">
      <?php echo htmlspecialchars($libelleMaterial); ?>
    </span>
  </div>

  <div class="product-body">
    <div class="product-type"><?php echo htmlspecialchars($libelleType); ?></div>
    <h3 class="product-name">
      <a href="index.php?controleur=Produit&amp;action=detail&amp;id=<?php echo (int) $produit['id']; ?>">
        <?php echo htmlspecialchars((string) $produit['name']); ?>
      </a>
    </h3>
    <p class="product-desc"><?php echo htmlspecialchars($descriptionCourte); ?></p>

    <div class="product-footer">
      <div class="product-price">À partir de <strong><?php echo htmlspecialchars((string) ($produit['prix'] ?? 'N/A')); ?></strong></div>
      <span class="product-uw"><?php echo htmlspecialchars((string) ($produit['uw'] ?? '')); ?></span>
    </div>

    <div class="product-actions">
      <button type="button" class="btn-primary" data-add-panier
              aria-label="Ajouter <?php echo htmlspecialchars((string) $produit['name']); ?> au panier">
        ➕ Panier
      </button>
      <button type="button" class="btn-secondary" data-details-btn
              aria-label="Voir le détail de <?php echo htmlspecialchars((string) $produit['name']); ?>">
        👁️ Détails
      </button>
    </div>
  </div>
</article>
