<?php
/**
 * Gestion des produits : ajout, modification (édition en ligne), suppression.
 *
 * Variables : $produits, $categories, $referentiels
 */
?>
<!-- Formulaire d'ajout -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>➕ Ajouter un produit</h2>
    <span class="badge"><?php echo count($produits); ?> produit(s) au catalogue</span>
  </div>
  <div class="admin-panel-body">
    <form class="admin-form" method="post" action="index.php?controleur=Admin&amp;action=ajouterProduit">
      <?php echo Controleur::champCsrf(); ?>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="nomProduit">Nom du produit <span class="req">*</span></label>
          <input class="form-control" type="text" id="nomProduit" name="nomProduit"
                 placeholder="Ex : Fenêtre Chêne Naturel" required maxlength="150"
                 autocomplete="off" aria-describedby="verifProduit">
          <span class="form-hint" id="verifProduit" role="status" aria-live="polite"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="idCateg">Catégorie <span class="req">*</span></label>
          <select class="form-control" id="idCateg" name="idCateg" required>
            <option value="">— Choisir une catégorie —</option>
            <?php foreach ($categories as $categorie): ?>
              <option value="<?php echo (int) $categorie->id; ?>"><?php echo htmlspecialchars($categorie->libelle); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row-3">
        <div class="form-group">
          <label class="form-label" for="type">Type <span class="req">*</span></label>
          <select class="form-control" id="type" name="type" required>
            <?php foreach ($referentiels['types'] as $valeur => $libelle): ?>
              <option value="<?php echo htmlspecialchars($valeur); ?>"><?php echo htmlspecialchars($libelle); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="material">Matériau <span class="req">*</span></label>
          <select class="form-control" id="material" name="material" required>
            <?php foreach ($referentiels['materiaux'] as $valeur => $libelle): ?>
              <option value="<?php echo htmlspecialchars($valeur); ?>"><?php echo htmlspecialchars($libelle); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="prixProduit">Prix indicatif</label>
          <input class="form-control" type="text" id="prixProduit" name="prixProduit"
                 placeholder="à partir de 650 €" maxlength="100">
          <span class="form-hint">Le montant numérique est extrait automatiquement en base.</span>
        </div>
      </div>

      <div class="form-row-3">
        <div class="form-group">
          <label class="form-label" for="uw">Performance thermique (Uw)</label>
          <input class="form-control" type="text" id="uw" name="uw" placeholder="Uw 1.1 W/m²K" maxlength="50">
        </div>
        <div class="form-group">
          <label class="form-label" for="dimensions">Dimensions</label>
          <input class="form-control" type="text" id="dimensions" name="dimensions"
                 placeholder="Sur mesure — largeur jusqu'à 1,4 m" maxlength="150">
        </div>
        <div class="form-group">
          <label class="form-label" for="imageProduit">Image (nom de fichier)</label>
          <input class="form-control" type="text" id="imageProduit" name="imageProduit"
                 placeholder="fenetreChene.png" maxlength="200">
          <span class="form-hint">Fichier à placer dans public/images/produits/.</span>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="couleurs">Coloris disponibles</label>
        <input class="form-control" type="text" id="couleurs" name="couleurs"
               placeholder="Chêne naturel, teinte ou laqué" maxlength="200">
      </div>

      <div class="form-group">
        <label class="form-label" for="descProduit">Description</label>
        <textarea class="form-control" id="descProduit" name="descProduit"
                  placeholder="Description commerciale du produit…"></textarea>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-success">✓ Ajouter le produit</button>
        <button type="reset" class="btn btn-secondary">Réinitialiser</button>
      </div>
    </form>
  </div>
</div>

<!-- Liste des produits -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>📦 Produits du catalogue</h2>
  </div>

  <?php if (empty($produits)): ?>
    <div class="empty-state">
      <div class="empty-state-icon" aria-hidden="true">📦</div>
      <div class="empty-state-title">Aucun produit</div>
      <div class="empty-state-text">Ajoutez votre première menuiserie avec le formulaire ci-dessus.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Produit</th>
            <th>Type / Matériau</th>
            <th>Catégorie</th>
            <th>Prix</th>
            <th style="text-align:center;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($produits as $produit): ?>
            <?php $idLigne = (int) $produit['id']; ?>
            <tr>
              <td>
                <div class="cellule-produit">
                  <?php if (!empty($produit['image'])): ?>
                    <img class="vignette" src="<?php echo Chemins::IMAGES_PRODUITS . htmlspecialchars($produit['image']); ?>"
                         alt="" width="48" height="36" loading="lazy">
                  <?php else: ?>
                    <span class="vignette vignette-vide" aria-hidden="true">🪟</span>
                  <?php endif; ?>
                  <div>
                    <strong><?php echo htmlspecialchars((string) $produit['name']); ?></strong><br>
                    <small class="texte-discret">
                      <?php echo htmlspecialchars(mb_strimwidth((string) ($produit['description'] ?? ''), 0, 60, '…')); ?>
                    </small>
                  </div>
                </div>
              </td>
              <td>
                <span class="badge"><?php echo htmlspecialchars((string) ($produit['type_label'] ?: $produit['type'])); ?></span>
                <span class="badge"><?php echo htmlspecialchars((string) ($produit['material_label'] ?: $produit['material'])); ?></span>
              </td>
              <td><?php echo htmlspecialchars((string) ($produit['categorie_libelle'] ?? '—')); ?></td>
              <td><?php echo htmlspecialchars((string) ($produit['prix'] ?? '—')); ?></td>
              <td>
                <div class="td-actions">
                  <button type="button" class="btn btn-secondary btn-sm"
                          onclick="toggleEditRow('edit-produit-<?php echo $idLigne; ?>')">✏️ Modifier</button>

                  <form method="post" action="index.php?controleur=Admin&amp;action=supprimerProduit"
                        onsubmit="return confirm('Supprimer définitivement « <?php echo htmlspecialchars(addslashes((string) $produit['name'])); ?> » ?');">
                    <?php echo Controleur::champCsrf(); ?>
                    <input type="hidden" name="idProduit" value="<?php echo $idLigne; ?>">
                    <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                  </form>
                </div>
              </td>
            </tr>

            <!-- Ligne d'édition en ligne -->
            <tr id="edit-produit-<?php echo $idLigne; ?>" class="inline-edit-row" style="display:none;">
              <td colspan="5">
                <form class="inline-edit-form" method="post" action="index.php?controleur=Admin&amp;action=modifierProduit">
                  <?php echo Controleur::champCsrf(); ?>
                  <input type="hidden" name="idProduit" value="<?php echo $idLigne; ?>">

                  <div class="form-group">
                    <label class="form-label">Nom</label>
                    <input class="form-control" type="text" name="nomProduit"
                           value="<?php echo htmlspecialchars((string) $produit['name']); ?>" required>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Catégorie</label>
                    <select class="form-control" name="idCateg" required>
                      <?php foreach ($categories as $categorie): ?>
                        <option value="<?php echo (int) $categorie->id; ?>"
                          <?php echo (int) $produit['categorie_id'] === (int) $categorie->id ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($categorie->libelle); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Type</label>
                    <select class="form-control" name="type">
                      <?php foreach ($referentiels['types'] as $valeur => $libelle): ?>
                        <option value="<?php echo htmlspecialchars($valeur); ?>"
                          <?php echo $produit['type'] === $valeur ? 'selected' : ''; ?>><?php echo htmlspecialchars($libelle); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Matériau</label>
                    <select class="form-control" name="material">
                      <?php foreach ($referentiels['materiaux'] as $valeur => $libelle): ?>
                        <option value="<?php echo htmlspecialchars($valeur); ?>"
                          <?php echo $produit['material'] === $valeur ? 'selected' : ''; ?>><?php echo htmlspecialchars($libelle); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Prix</label>
                    <input class="form-control" type="text" name="prixProduit"
                           value="<?php echo htmlspecialchars((string) $produit['prix']); ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Uw</label>
                    <input class="form-control" type="text" name="uw"
                           value="<?php echo htmlspecialchars((string) $produit['uw']); ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Dimensions</label>
                    <input class="form-control" type="text" name="dimensions"
                           value="<?php echo htmlspecialchars((string) $produit['dimensions']); ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Coloris</label>
                    <input class="form-control" type="text" name="couleurs"
                           value="<?php echo htmlspecialchars((string) $produit['couleurs']); ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Image</label>
                    <input class="form-control" type="text" name="imageProduit"
                           value="<?php echo htmlspecialchars((string) $produit['image']); ?>">
                  </div>
                  <div class="form-group inline-edit-form-full">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="descProduit"><?php echo htmlspecialchars((string) $produit['description']); ?></textarea>
                  </div>

                  <div class="form-actions inline-edit-form-full">
                    <button type="submit" class="btn btn-success">💾 Enregistrer</button>
                    <button type="button" class="btn btn-secondary"
                            onclick="toggleEditRow('edit-produit-<?php echo $idLigne; ?>')">Annuler</button>
                  </div>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
