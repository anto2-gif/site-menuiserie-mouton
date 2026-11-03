</main>

<!-- ========== MODAL PRODUIT ========== -->
<div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true" aria-label="Détail du produit">
  <div class="modal" id="modal">
    <div class="modal-header">
      <div>
        <div id="modalType" class="modal-type"></div>
        <h3 id="modalName" class="modal-name"></h3>
      </div>
      <button type="button" class="modal-close" id="modalClose" aria-label="Fermer">×</button>
    </div>
    <div class="modal-body">
      <div class="modal-img" id="modalImg"></div>
      <p id="modalDesc" class="modal-desc"></p>
      <div class="modal-specs" id="modalSpecs"></div>
      <div class="modal-actions">
        <button type="button" onclick="openQtyModalFromDetails()" class="btn-primary">
          ➕ Ajouter au panier
        </button>
        <a href="index.php#contact" class="btn-primary" id="modalCta">📋 Demander un devis</a>
      </div>
    </div>
  </div>
</div>

<!-- MODAL PANIER -->
<?php require Chemins::VUES_PERMANENTES . 'v_panier_modal.inc.php'; ?>

<!-- ========== PIED DE PAGE ========== -->
<footer class="footer" role="contentinfo">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand-name">Menuiserie Mouton</div>
        <div class="footer-brand-sub">Emmanuel Mouton · Artisan</div>
        <p class="footer-brand-desc">
          Artisan menuisier depuis plus de 25 ans, spécialisé dans la pose de fenêtres, portes et
          volets sur mesure en bois, PVC et aluminium.
        </p>
      </div>
      <div class="footer-col">
        <h4>Navigation</h4>
        <ul>
          <li><a href="<?php echo VariablesGlobales::$prefixeAncre; ?>#services">Services</a></li>
          <li><a href="index.php?controleur=Produit&amp;action=afficher">Catalogue produits</a></li>
          <li><a href="<?php echo VariablesGlobales::$prefixeAncre; ?>#realisations">Réalisations</a></li>
          <li><a href="<?php echo VariablesGlobales::$prefixeAncre; ?>#avis">Avis clients</a></li>
          <li><a href="<?php echo VariablesGlobales::$prefixeAncre; ?>#contact">Devis gratuit</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Produits</h4>
        <ul>
          <?php foreach (VariablesGlobales::$lesCategories as $categorie): ?>
            <li>
              <a href="index.php?controleur=Produit&amp;action=afficher&amp;categorie=<?php echo urlencode($categorie->libelle); ?>">
                <?php echo htmlspecialchars($categorie->libelle); ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="tel:+33235123456">02 35 12 34 56</a></li>
          <li><a href="mailto:contact@menuiserie-mouton.fr">contact@menuiserie-mouton.fr</a></li>
          <li><a href="<?php echo VariablesGlobales::$prefixeAncre; ?>#contact">Demander un devis</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© <?php echo date('Y'); ?> Menuiserie Mouton — Emmanuel Mouton · SIRET : 000 000 000 00000 · RGE certifié</p>
      <p>
        <a href="index.php?controleur=Page&amp;action=mentions">Mentions légales</a> ·
        <a href="index.php?controleur=Page&amp;action=confidentialite">Politique de confidentialité</a>
      </p>
    </div>
  </div>
</footer>

<script src="<?php echo Chemins::JS; ?>panier.js"></script>
<script src="<?php echo Chemins::JS; ?>main.js"></script>
</body>
</html>
