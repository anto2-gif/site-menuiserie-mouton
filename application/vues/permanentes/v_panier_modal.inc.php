<?php
/**
 * Le panier peut être rempli librement, mais sa validation (envoi de la
 * demande de devis) exige un compte client connecté.
 */
$clientConnectePanier = SessionClient::estConnecte();
$urlConnexionPanier   = 'index.php?controleur=Compte&amp;action=connexion&amp;retour=' . urlencode('index.php#contact');
?>
<!-- ========== MODAL : CHOIX DE LA QUANTITÉ ========== -->
<div class="modal-overlay" id="qtyModal" role="dialog" aria-modal="true" aria-label="Ajouter au panier">
  <div class="modal modal-qty">
    <div class="modal-header">
      <h3>🛒 Ajouter au panier</h3>
      <button type="button" class="modal-close" data-close-modal="qtyModal" aria-label="Fermer">×</button>
    </div>
    <div class="modal-body">
      <div id="qtyProductName" class="qty-product-name">Produit</div>
      <div id="qtyProductPrice" class="qty-product-price">Prix</div>

      <label class="qty-label" for="qtyInput">Quantité</label>
      <div class="qty-control">
        <button type="button" class="qty-step" data-qty-pas="-1" aria-label="Diminuer la quantité">−</button>
        <input type="number" id="qtyInput" value="1" min="1" max="20" inputmode="numeric"
               >
        <button type="button" class="qty-step" data-qty-pas="1" aria-label="Augmenter la quantité">+</button>
      </div>

      <div class="qty-total">
        <span>Total estimé</span>
        <strong id="qtyTotalPrice">À partir de 0 €</strong>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn-ghost" data-close-modal="qtyModal">Annuler</button>
      <button type="button" class="btn-primary" id="qtyConfirmBtn" >Ajouter au panier</button>
    </div>
  </div>
</div>

<!-- ========== MODAL : RÉCAPITULATIF DU PANIER ========== -->
<div class="modal-overlay" id="panierModal" role="dialog" aria-modal="true" aria-label="Contenu du panier">
  <div class="modal modal-panier">
    <div class="modal-header">
      <h3>🛒 Votre panier</h3>
      <button type="button" class="modal-close" id="panierClose" aria-label="Fermer">×</button>
    </div>
    <div class="modal-body" id="panierContent">
      <!-- Contenu généré par panier.js -->
    </div>
    <div class="modal-footer">
      <button type="button" class="btn-ghost btn-vider" id="panierVider">🗑️ Vider le panier</button>
      <?php if ($clientConnectePanier): ?>
        <a href="index.php#contact" class="btn-primary" id="panierDevis">📋 Continuer vers le devis</a>
      <?php else: ?>
        <a href="<?php echo $urlConnexionPanier; ?>" class="btn-primary" id="panierDevis">🔒 Se connecter pour valider</a>
      <?php endif; ?>
    </div>
  </div>
</div>
