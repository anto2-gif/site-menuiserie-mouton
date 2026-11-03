<!-- ========== CATALOGUE ========== -->
<section class="catalogue" id="catalogue" aria-label="Catalogue produits">

  <!-- MODAL QUANTITÉ PANIER -->
  <div class="modal-overlay" id="qtyModal" role="dialog" aria-label="Ajouter au panier">
    <div class="modal" style="max-width: 400px;">
      <div class="modal-header">
        <h3>🛒 Ajouter au panier</h3>
        <button class="modal-close" onclick="document.getElementById('qtyModal').classList.remove('active');">×</button>
      </div>
      <div class="modal-body" style="padding: 30px;">
        <div id="qtyProductName" style="font-size: 18px; font-weight: 600; color: #2C2B28; margin-bottom: 10px;">Produit</div>
        <div id="qtyProductPrice" style="font-size: 14px; color: #999; margin-bottom: 20px;">Prix</div>
        
        <div style="margin-bottom: 20px;">
          <label style="display: block; margin-bottom: 12px; font-weight: 500; color: #2C2B28; font-size: 14px;">Quantité</label>
          <div style="display: flex; align-items: center; gap: 10px;">
            <button type="button" onclick="updateQtyDisplay(-1)" style="padding: 8px 12px; background: #F7F4EE; border: 1px solid #DDD; border-radius: 4px; cursor: pointer; font-weight: 600;">−</button>
            <input type="number" id="qtyInput" value="1" min="1" onchange="updateQtyDisplay()" oninput="updateQtyDisplay()" style="width: 60px; padding: 8px; border: 1px solid #DDD; border-radius: 4px; text-align: center; font-size: 16px; font-weight: 600;">
            <button type="button" onclick="updateQtyDisplay(1)" style="padding: 8px 12px; background: #F7F4EE; border: 1px solid #DDD; border-radius: 4px; cursor: pointer; font-weight: 600;">+</button>
          </div>
        </div>

        <div style="background: #F7F4EE; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span style="color: #999; font-size: 13px;">Prix total (estimé)</span>
            <span id="qtyTotalPrice" style="font-size: 18px; font-weight: 600; color: #2C2B28;">À partir de 0 €</span>
          </div>
        </div>
      </div>
      <div style="padding: 20px; border-top: 1px solid #EEE; display: flex; gap: 10px;">
        <button type="button" onclick="document.getElementById('qtyModal').classList.remove('active');" style="flex: 1; padding: 12px; background: #EEE; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">Annuler</button>
        <button type="button" id="qtyConfirmBtn" onclick="confirmAddToCart();" style="flex: 1; padding: 12px; background: #C8A96E; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">Ajouter au panier</button>
      </div>
    </div>
  </div>

  <div class="container">
    <header class="section-header reveal">
      <div class="section-tag">Catalogue</div>
      <h2 class="section-title">Nos <em>produits</em></h2>
      <p class="section-desc">Filtrez par matériau ou type de produit pour trouver la menuiserie idéale pour votre projet.</p>
    </header>

    <!-- Filtres -->
    <div class="filter-bar" role="group" aria-label="Filtrer les produits">
      <button class="filter-btn active" data-filter="all">Tous les produits</button>
      <button class="filter-btn" data-filter="bois">
        <span style="display:inline-block;width:8px;height:8px;background:#C8993A;border-radius:50%;margin-right:4px;"></span>Bois
      </button>
      <button class="filter-btn" data-filter="pvc">
        <span style="display:inline-block;width:8px;height:8px;background:#5A8FB5;border-radius:50%;margin-right:4px;"></span>PVC
      </button>
      <button class="filter-btn" data-filter="alu">
        <span style="display:inline-block;width:8px;height:8px;background:#888;border-radius:50%;margin-right:4px;"></span>Aluminium
      </button>
      <button class="filter-btn" data-filter="fenetre">Fenêtres</button>
      <button class="filter-btn" data-filter="porte">Portes</button>
      <button class="filter-btn" data-filter="baie">Baies vitrées</button>
    </div>

    <!-- Grille produits -->
    <div class="products-grid" id="productsGrid">
      <?php
      // Charger les produits depuis la base de données
      try {
        // Utiliser la classe GestionBoutique pour accéder aux produits
        $produits = GestionBoutique::getLesProduits() ?? [];
        
        // Filtrer pour active seulement (si la colonne existe)
        $produits = array_filter($produits, function($p) {
          return ($p['active'] ?? true) !== false;
        });

        $delay = 0;
        foreach ($produits as $produit) {
          $materialClass = 'tag-' . strtolower($produit['material']);
          
          // Utiliser l'image de la base de données
          $imagePath = !empty($produit['image']) ? $produit['image'] : '';

          echo '<article class="product-card reveal' . ($delay > 0 ? ' reveal-delay-' . $delay : '') . '" ' .
               'data-product-id="' . htmlspecialchars($produit['id']) . '" ' .
               'data-material="' . htmlspecialchars(strtolower($produit['material'])) . '" ' .
               'data-type="' . htmlspecialchars(strtolower($produit['type'])) . '" ' .
               'data-name="' . htmlspecialchars($produit['name']) . '" ' .
               'data-desc="' . htmlspecialchars($produit['description'] ?? '') . '" ' .
               'data-material-label="' . htmlspecialchars($produit['material_label'] ?? $produit['material']) . '" ' .
               'data-type-label="' . htmlspecialchars($produit['type_label'] ?? $produit['type']) . '" ' .
               'data-prix="' . htmlspecialchars($produit['prix'] ?? '') . '" ' .
               'data-uw="' . htmlspecialchars($produit['uw'] ?? '') . '" ' .
               'data-dims="' . htmlspecialchars($produit['dimensions'] ?? '') . '" ' .
               'data-couleur="' . htmlspecialchars($produit['couleurs'] ?? '') . '">' .
               '<div class="product-image">' .
               ($imagePath ? '<img src="' . Chemins::IMAGES_PRODUITS . $imagePath . '" alt="' . htmlspecialchars($produit['name']) . '" style="width: 100%; height: 100%; object-fit: cover;">' : '<div class="product-image-bg" style="background: linear-gradient(135deg, #CCCCCC 0%, #E0E0E0 40%, #F0F0F0 60%, #B0B0B0 100%);"></div>') .
               '<div class="product-image-overlay"></div>' .
               '<span class="product-material-badge ' . $materialClass . '">' . htmlspecialchars($produit['material_label'] ?? $produit['material']) . '</span>' .
               '</div>' .
               '<div class="product-body">' .
               '<div class="product-type">' . htmlspecialchars($produit['type_label'] ?? $produit['type']) . '</div>' .
               '<h3 class="product-name">' . htmlspecialchars($produit['name']) . '</h3>' .
               '<p class="product-desc">' . htmlspecialchars(substr($produit['description'] ?? '', 0, 100)) . (strlen($produit['description'] ?? '') > 100 ? '...' : '') . '</p>' .
               '<div class="product-footer">' .
               '<div class="product-price">À partir de <strong>' . htmlspecialchars($produit['prix'] ?? 'N/A') . '</strong></div>' .
               '<span class="product-uw">' . htmlspecialchars($produit['uw'] ?? '') . '</span>' .
               '</div>' .
               '<div style="display: flex; gap: 10px; margin-top: 15px;">' .
               '<button class="btn-primary" style="flex: 1; padding: 10px;" data-add-panier aria-label="Ajouter ' . htmlspecialchars($produit['name']) . ' au panier">➕ Panier</button>' .
               '<button class="btn-secondary" style="flex: 1; padding: 10px; background: #F7F4EE; border: 1px solid #DDD; cursor: pointer;" onclick="openModal(this.closest(\'[data-product-id]\'));" aria-label="Voir les détails de ' . htmlspecialchars($produit['name']) . '">👁️ Détails</button>' .
               '</div>' .
               '</div>' .
               '</article>';

          $delay++;
          if ($delay > 3) $delay = 0; // Reset delay after 4 items
        }

        if (empty($produits)) {
          echo '<div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #666;">Aucun produit disponible pour le moment.</div>';
        }

      } catch (Exception $e) {
        echo '<div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #C33;">Erreur de chargement des produits.</div>';
      }
      ?>
    </div>
  </div>
</section>
