<!-- ========== MODAL PRODUIT ========== -->
<div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true" aria-label="Détail produit">
  <div class="modal" id="modal">
    <div class="modal-header">
      <div>
        <div id="modalType" style="font-size:0.65rem;letter-spacing:0.2em;text-transform:uppercase;color:var(--text-light);margin-bottom:0.3rem;"></div>
        <h3 id="modalName" style="font-family:var(--ff-display);font-size:1.8rem;font-weight:300;color:var(--anthracite);"></h3>
      </div>
      <button class="modal-close" id="modalClose" aria-label="Fermer">×</button>
    </div>
    <div class="modal-body">
      <div class="modal-img" id="modalImg"></div>
      <p id="modalDesc" style="font-size:0.9rem;color:var(--text-muted);line-height:1.75;margin-bottom:1rem;"></p>
      <div class="modal-specs" id="modalSpecs"></div>
      <div style="display: flex; gap: 10px; margin-top: 1rem;">
        <button onclick="openQtyModalFromDetails()" class="btn-primary" style="display:inline-flex;align-items:center;gap:0.5rem;flex:1;justify-content:center;">
          ➕ Ajouter au panier
        </button>
        <a href="#contact" class="btn-primary" style="display:inline-flex;align-items:center;gap:0.5rem;flex:1;justify-content:center;text-decoration:none;" id="modalCta">
          📋 Demander un devis
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ========== FOOTER ========== -->
<footer role="contentinfo">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand-name">Menuiserie Mouton</div>
        <div class="footer-brand-sub">Emmanuel Mouton · Artisan</div>
        <p class="footer-brand-desc">Artisan menuisier depuis plus de 25 ans, spécialisé dans la pose de fenêtres, portes et volets sur mesure en bois, PVC et aluminium.</p>
      </div>
      <div class="footer-col">
        <h4>Navigation</h4>
        <ul>
          <li><a href="#services">Services</a></li>
          <li><a href="#catalogue">Catalogue produits</a></li>
          <li><a href="#realisations">Réalisations</a></li>
          <li><a href="#avis">Avis clients</a></li>
          <li><a href="#contact">Devis gratuit</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Produits</h4>
        <ul>
          <li><a href="#catalogue">Fenêtres PVC</a></li>
          <li><a href="#catalogue">Fenêtres Bois</a></li>
          <li><a href="#catalogue">Fenêtres Alu</a></li>
          <li><a href="#catalogue">Portes d'entrée</a></li>
          <li><a href="#catalogue">Baies vitrées</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="tel:0235123456">02 35 12 34 56</a></li>
          <li><a href="mailto:contact@menuiserie-mouton.fr">contact@menuiserie-mouton.fr</a></li>
          <li><a href="#contact">Demander un devis</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© 2025 Menuiserie Mouton — Emmanuel Mouton · SIRET : XXX XXX XXX XXXXX · RGE certifié</p>
      <p><a href="#" style="color: rgba(247,244,238,0.3);">Mentions légales</a> · <a href="#" style="color: rgba(247,244,238,0.3);">Politique de confidentialité</a></p>
    </div>
  </div>
</footer>

<!-- MODAL PANIER -->
<?php require Chemins::VUES_PERMANENTES . 'v_panier_modal.inc.php'; ?>

<!-- MODAL ADMIN retiré -->

<!-- Scripts -->
<script src="<?php echo Chemins::JS; ?>panier.js"></script>
<script src="<?php echo Chemins::JS; ?>main.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Mettre à jour le résumé du panier dans le formulaire devis
  const updateSummary = () => {
    const summary = document.getElementById('panierSummary');
    if (summary && typeof panier !== 'undefined' && panier && panier.items) {
      if (panier.items.length === 0) {
        summary.innerHTML = '<em>Aucun produit sélectionné</em><br><small>Vous pouvez ajouter des produits du catalogue ci-dessus.</small>';
      } else {
        let html = '<strong>' + panier.items.length + ' produit(s) dans votre panier :</strong><ul style="margin: 10px 0; font-size: 13px;">';
        panier.items.forEach(item => {
          html += '<li>' + item.name + ' (x' + item.qty + ')</li>';
        });
        html += '</ul>';
        summary.innerHTML = html;
      }
    }
  };
  setTimeout(updateSummary, 600);
  setInterval(updateSummary, 1000);
});
</script>

</body>
</html>
