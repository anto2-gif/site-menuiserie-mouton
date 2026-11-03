<?php
/**
 * Gestion des catégories : ajout (avec vérification Ajax de l'existence),
 * renommage et suppression.
 *
 * Variables : $categories
 */
?>
<!-- Formulaire d'ajout -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>➕ Ajouter une catégorie</h2>
    <span class="badge"><?php echo count($categories); ?> catégorie(s)</span>
  </div>
  <div class="admin-panel-body">
    <form class="admin-form" method="post" action="index.php?controleur=Admin&amp;action=ajouterCategorie">
      <?php echo Controleur::champCsrf(); ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="libelleCateg">Nom de la catégorie <span class="req">*</span></label>
          <input class="form-control" type="text" id="libelleCateg" name="libelleCateg"
                 placeholder="Ex : Fenêtres, Portes, Baies vitrées…" required maxlength="50">
          <span class="form-hint" id="verifCategorie" role="status" aria-live="polite">
            Ce libellé est vérifié en direct dans la base (Ajax).
          </span>
        </div>
        <div class="form-group" style="align-self:end;">
          <button type="submit" class="btn btn-primary">✓ Ajouter</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Tableau -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>📁 Catégories existantes</h2>
  </div>

  <?php if (empty($categories)): ?>
    <div class="empty-state">
      <div class="empty-state-icon" aria-hidden="true">📁</div>
      <div class="empty-state-title">Aucune catégorie</div>
      <div class="empty-state-text">Créez votre première catégorie pour organiser le catalogue.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:80px;">#</th>
            <th>Nom</th>
            <th style="text-align:center;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $categorie): ?>
            <?php $idLigne = (int) $categorie->id; ?>
            <tr>
              <td class="texte-discret"><?php echo $idLigne; ?></td>
              <td><strong><?php echo htmlspecialchars((string) $categorie->libelle); ?></strong></td>
              <td>
                <div class="td-actions">
                  <button type="button" class="btn btn-secondary btn-sm"
                          onclick="toggleEditRow('edit-cat-<?php echo $idLigne; ?>')">✏️ Renommer</button>

                  <form method="post" action="index.php?controleur=Admin&amp;action=supprimerCategorie"
                        onsubmit="return confirm('Supprimer la catégorie « <?php echo htmlspecialchars(addslashes((string) $categorie->libelle)); ?> » ?');">
                    <?php echo Controleur::champCsrf(); ?>
                    <input type="hidden" name="idCateg" value="<?php echo $idLigne; ?>">
                    <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                  </form>
                </div>
              </td>
            </tr>

            <tr id="edit-cat-<?php echo $idLigne; ?>" class="inline-edit-row" style="display:none;">
              <td colspan="3">
                <form class="inline-edit-form" method="post" action="index.php?controleur=Admin&amp;action=modifierCategorie">
                  <?php echo Controleur::champCsrf(); ?>
                  <input type="hidden" name="idCateg" value="<?php echo $idLigne; ?>">
                  <div class="form-group">
                    <label class="form-label">Nouveau nom</label>
                    <input class="form-control" type="text" name="libelleCateg"
                           value="<?php echo htmlspecialchars((string) $categorie->libelle); ?>" required maxlength="50">
                  </div>
                  <div class="form-actions">
                    <button type="submit" class="btn btn-success">💾 Enregistrer</button>
                    <button type="button" class="btn btn-secondary"
                            onclick="toggleEditRow('edit-cat-<?php echo $idLigne; ?>')">Annuler</button>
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

<p class="form-hint">
  Une catégorie contenant des produits ne peut pas être supprimée : déplacez d'abord
  ses produits vers une autre catégorie.
</p>
