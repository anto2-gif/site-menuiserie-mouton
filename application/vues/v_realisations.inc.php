<?php
/**
 * Section « Réalisations » de la page d'accueil.
 *
 * Données : VariablesGlobales::$lesRealisations (chargées par le contrôleur).
 */
$lesRealisations = VariablesGlobales::$lesRealisations;
?>
<section class="realisations" id="realisations" aria-label="Nos réalisations">
  <div class="container">
    <header class="section-header reveal">
      <div class="section-tag">Portfolio</div>
      <h2 class="section-title">Nos <em>réalisations</em></h2>
      <p class="section-desc">Quelques chantiers récents qui illustrent la diversité et la qualité de notre travail.</p>
    </header>

    <?php if (empty($lesRealisations)): ?>
      <div class="portfolio-grid">
        <div class="portfolio-item portfolio-item-1">
          <div class="portfolio-bg portfolio-bg-1"></div>
          <div class="portfolio-overlay">
            <div class="portfolio-info">
              <h3>Rénovation complète maison normande</h3>
              <p>12 fenêtres bois · Rouen · 2024</p>
            </div>
          </div>
        </div>
        <div class="portfolio-item portfolio-item-2">
          <div class="portfolio-bg portfolio-bg-2"></div>
          <div class="portfolio-overlay">
            <div class="portfolio-info">
              <h3>Baie vitrée sur mesure</h3>
              <p>Alu · Caen · 2024</p>
            </div>
          </div>
        </div>
      </div>
      <p class="realisations-note">
        Portfolio en cours d'enrichissement — retrouvez nos chantiers au fil des publications.
      </p>
    <?php else: ?>
      <div class="portfolio-grid">
        <?php foreach ($lesRealisations as $index => $real): ?>
          <?php
            $imageUrl  = '';
            if (!empty($real->image)) {
                $imageUrl = Chemins::IMAGES_REALISATIONS . $real->image;
            }
            $style     = $imageUrl !== ''
                ? "background-image:url('" . htmlspecialchars($imageUrl, ENT_QUOTES) . "');background-size:cover;background-position:center;"
                : '';
            $classeBg  = $imageUrl === '' ? ' portfolio-bg-1' : '';
            $sousTitre = trim(($real->annee ?? '') . ' · ' . ($real->lieu ?? '') . ' · ' . ($real->materiau ?? ''), ' ·');
            $classeItem = 'portfolio-item-' . (($index % 3) + 1);
          ?>
          <div class="portfolio-item <?php echo $classeItem; ?>">
            <?php if ($imageUrl !== ''): ?>
              <a class="portfolio-bg portfolio-zoom" href="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES); ?>"
                 style="<?php echo $style; ?>"
                 data-visionneuse="realisations"
                 data-legende="<?php echo htmlspecialchars((string) $real->titre . ($sousTitre !== '' ? ' — ' . $sousTitre : '')); ?>"
                 aria-label="Agrandir la photo : <?php echo htmlspecialchars((string) $real->titre); ?>">
                <span class="zoom-indice" aria-hidden="true">⤢</span>
              </a>
            <?php else: ?>
              <div class="portfolio-bg<?php echo $classeBg; ?>" style="<?php echo $style; ?>"></div>
            <?php endif; ?>
            <div class="portfolio-overlay">
              <div class="portfolio-info">
                <h3><?php echo htmlspecialchars((string) $real->titre); ?></h3>
                <p><?php echo htmlspecialchars($sousTitre); ?></p>
                <?php if (!empty($real->description)): ?>
                  <p class="portfolio-desc"><?php echo htmlspecialchars(mb_strimwidth((string) $real->description, 0, 120, '…')); ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
