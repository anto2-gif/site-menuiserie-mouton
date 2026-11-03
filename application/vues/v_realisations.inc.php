<!-- ========== RÉALISATIONS ========== -->
<?php
$realisations = GestionBoutique::getLesRealisations();
?>
<section class="realisations" id="realisations" aria-label="Nos réalisations">
  <div class="container">
    <header class="section-header reveal">
      <div class="section-tag" style="color: var(--oak);">Portfolio</div>
      <h2 class="section-title">Nos <em>réalisations</em></h2>
      <p class="section-desc">Quelques chantiers récents qui illustrent la diversité et la qualité de notre travail.</p>
    </header>

    <?php if (empty($realisations)): ?>
      <div class="portfolio-grid">
        <div class="portfolio-item portfolio-item-1">
          <div class="portfolio-bg" style="background: linear-gradient(135deg, #4A3828 0%, #8B6940 35%, #C8A96E 60%, #6B4A2A 100%);"></div>
          <div class="portfolio-overlay">
            <div class="portfolio-info">
              <h4>Rénovation complète maison normande</h4>
              <p>12 fenêtres bois · Rouen · 2024</p>
            </div>
          </div>
        </div>
        <div class="portfolio-item portfolio-item-2">
          <div class="portfolio-bg" style="background: linear-gradient(135deg, #B8C8D8 0%, #7A9AB8 50%, #3A5A78 100%);"></div>
          <div class="portfolio-overlay">
            <div class="portfolio-info">
              <h4>Baie vitrée sur mesure</h4>
              <p>Alu · Caen · 2024</p>
            </div>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="portfolio-grid">
        <?php foreach ($realisations as $index => $real): ?>
          <?php
            $imageUrl = '';
            if (!empty($real->image)) {
                $imageUrl = Chemins::IMAGES . 'realisations/' . htmlspecialchars($real->image);
            }
            $bgStyle = $imageUrl ? "background-image:url('" . $imageUrl . "'); background-size:cover; background-position:center;" : "background: linear-gradient(135deg, #4A3828 0%, #8B6940 35%, #C8A96E 60%, #6B4A2A 100%);";
            $subtitle = trim($real->annee . ' · ' . $real->lieu . ' · ' . $real->materiau);
          ?>
          <?php 
          // Cycle classes 1, 2, 3 for the masonry layout
          $itemClass = 'portfolio-item-' . (($index % 3) + 1); 
          ?>
          <div class="portfolio-item <?php echo $itemClass; ?>">
            <div class="portfolio-bg" style="<?php echo $bgStyle; ?>"></div>
            <div class="portfolio-overlay">
              <div class="portfolio-info">
                <h4><?php echo htmlspecialchars($real->titre); ?></h4>
                <p><?php echo htmlspecialchars($subtitle); ?></p>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
