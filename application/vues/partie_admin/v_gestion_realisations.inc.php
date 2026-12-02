<?php
/**
 * Gestion des réalisations : ajout et suppression.
 *
 * Variables : $realisations
 */
?>
<!-- Formulaire d'ajout -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>➕ Ajouter une réalisation</h2>
    <span class="badge"><?php echo count($realisations); ?> réalisation(s)</span>
  </div>
  <div class="admin-panel-body">
    <form class="admin-form" method="post" action="index.php?controleur=Admin&amp;action=ajouterRealisation">
      <?php echo Controleur::champCsrf(); ?>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="titre">Titre du chantier <span class="req">*</span></label>
          <input class="form-control" type="text" id="titre" name="titre"
                 placeholder="Ex : Rénovation maison normande" required maxlength="200">
        </div>
        <div class="form-group">
          <label class="form-label" for="image">Image (nom de fichier)</label>
          <input class="form-control" type="text" id="image" name="image"
                 placeholder="RenoFenetre.webp" maxlength="200">
          <span class="form-hint">Fichier à placer dans public/images/realisations/.</span>
        </div>
      </div>

      <div class="form-row-3">
        <div class="form-group">
          <label class="form-label" for="lieu">Lieu</label>
          <input class="form-control" type="text" id="lieu" name="lieu" placeholder="Rouen" maxlength="100">
        </div>
        <div class="form-group">
          <label class="form-label" for="annee">Année</label>
          <input class="form-control" type="text" id="annee" name="annee"
                 value="<?php echo date('Y'); ?>" maxlength="10">
        </div>
        <div class="form-group">
          <label class="form-label" for="materiau">Matériau</label>
          <input class="form-control" type="text" id="materiau" name="materiau"
                 placeholder="Bois, PVC, Aluminium" maxlength="100">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control" id="description" name="description"
                  placeholder="Courte description du chantier réalisé…"></textarea>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-success">✓ Ajouter la réalisation</button>
      </div>
    </form>
  </div>
</div>

<!-- Tableau -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>🖼️ Réalisations publiées</h2>
  </div>

  <?php if (empty($realisations)): ?>
    <div class="empty-state">
      <div class="empty-state-icon" aria-hidden="true">🏗️</div>
      <div class="empty-state-title">Aucune réalisation</div>
      <div class="empty-state-text">Ajoutez des photos de chantiers pour enrichir le portfolio.</div>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Photo</th>
            <th>Titre</th>
            <th>Lieu</th>
            <th>Année</th>
            <th>Matériau</th>
            <th style="text-align:center;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($realisations as $realisation): ?>
            <tr>
              <td>
                <?php if (!empty($realisation->image)): ?>
                  <img class="vignette"
                       src="<?php echo Chemins::IMAGES_REALISATIONS . htmlspecialchars((string) $realisation->image); ?>"
                       alt="" width="48" height="36" loading="lazy"
                       >
                <?php else: ?>
                  <span class="vignette vignette-vide" aria-hidden="true">🖼️</span>
                <?php endif; ?>
              </td>
              <td>
                <strong><?php echo htmlspecialchars((string) $realisation->titre); ?></strong>
                <?php if (!empty($realisation->description)): ?>
                  <br><small class="texte-discret">
                    <?php echo htmlspecialchars(mb_strimwidth((string) $realisation->description, 0, 70, '…')); ?>
                  </small>
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars((string) ($realisation->lieu ?: '—')); ?></td>
              <td><?php echo htmlspecialchars((string) ($realisation->annee ?: '—')); ?></td>
              <td><?php echo htmlspecialchars((string) ($realisation->materiau ?: '—')); ?></td>
              <td>
                <div class="td-actions">
                  <button type="button" class="btn btn-secondary btn-sm"
                          data-bascule="edit-real-<?php echo (int) $realisation->id; ?>">✏️ Modifier</button>

                  <form method="post" action="index.php?controleur=Admin&amp;action=supprimerRealisation"
                        data-confirmer="Supprimer cette réalisation ?">
                    <?php echo Controleur::champCsrf(); ?>
                    <input type="hidden" name="idRealisation" value="<?php echo (int) $realisation->id; ?>">
                    <button type="submit" class="btn btn-danger btn-sm">🗑️ Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>

            <tr id="edit-real-<?php echo (int) $realisation->id; ?>" class="inline-edit-row" style="display:none;">
              <td colspan="6">
                <form class="inline-edit-form" method="post" action="index.php?controleur=Admin&amp;action=modifierRealisation">
                  <?php echo Controleur::champCsrf(); ?>
                  <input type="hidden" name="idRealisation" value="<?php echo (int) $realisation->id; ?>">

                  <div class="form-group">
                    <label class="form-label">Titre</label>
                    <input class="form-control" type="text" name="titre"
                           value="<?php echo htmlspecialchars((string) $realisation->titre); ?>" required maxlength="200">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Lieu</label>
                    <input class="form-control" type="text" name="lieu"
                           value="<?php echo htmlspecialchars((string) ($realisation->lieu ?? '')); ?>" maxlength="100">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Année</label>
                    <input class="form-control" type="text" name="annee"
                           value="<?php echo htmlspecialchars((string) ($realisation->annee ?? '')); ?>" maxlength="10">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Matériau</label>
                    <input class="form-control" type="text" name="materiau"
                           value="<?php echo htmlspecialchars((string) ($realisation->materiau ?? '')); ?>" maxlength="100">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Image (nom de fichier)</label>
                    <input class="form-control" type="text" name="image"
                           value="<?php echo htmlspecialchars((string) ($realisation->image ?? '')); ?>" maxlength="200">
                  </div>
                  <div class="form-group inline-edit-form-full">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description"><?php echo htmlspecialchars((string) ($realisation->description ?? '')); ?></textarea>
                  </div>

                  <div class="form-actions inline-edit-form-full">
                    <button type="submit" class="btn btn-success">💾 Enregistrer</button>
                    <button type="button" class="btn btn-secondary"
                            data-bascule="edit-real-<?php echo (int) $realisation->id; ?>">Annuler</button>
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
