<?php $categories = GestionBoutique::getLesCategories(); ?>

<!-- FORM AJOUT -->
<fieldset class="add-fieldset">
  <legend>➕ Ajouter une catégorie</legend>
  <form method="post" action="index.php?action=admin&cas=ajouterCategorie"
    style="display:flex;gap:12px;align-items:flex-end;margin-top:18px;">
    <div class="form-group" style="flex:1;">
      <label class="form-label">Nom de la catégorie *</label>
      <input type="text" name="libelleCateg" class="form-control" placeholder="Ex: Fenêtres, Portes, Baies vitrées…"
        required>
    </div>
    <button type="submit" class="btn btn-primary" style="flex-shrink:0;">✓ Ajouter</button>
  </form>
</fieldset>

<!-- TABLE CATÉGORIES -->
<div class="panel">
  <div class="panel-header">
    <span class="panel-title">📋 Catégories existantes <span
        style="font-weight:400;color:var(--text-muted);">(<?= count($categories) ?>)</span></span>
  </div>

  <?php if (empty($categories)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">📁</div>
      <div class="empty-state-title">Aucune catégorie</div>
      <div class="empty-state-text">Créez votre première catégorie pour organiser le catalogue.</div>
    </div>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Nom</th>
            <th style="text-align:center;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td style="color:var(--text-muted);font-size:.8rem;"><?= $c->id ?></td>
              <td><strong><?= htmlspecialchars($c->libelle) ?></strong></td>
              <td style="text-align:center;">
                <div class="actions" style="justify-content:center;">
                  <button onclick="toggleEditRow('edit-cat-<?= $c->id ?>')" class="btn btn-ghost btn-sm">✏️
                    Renommer</button>
                  <a href="index.php?action=admin&cas=supprimerCategorie&idCateg=<?= $c->id ?>"
                    onclick="return confirm('Supprimer la catégorie « <?= htmlspecialchars(addslashes($c->libelle)) ?> » ?')"
                    class="btn btn-danger btn-sm">🗑️</a>
                </div>
              </td>
            </tr>
            <!-- Inline edit -->
            <tr id="edit-cat-<?= $c->id ?>" class="edit-row" style="display:none;">
              <td colspan="3">
                <form method="post" action="index.php?action=admin&cas=modifierCategorie"
                  style="display:flex;gap:12px;align-items:flex-end;">
                  <input type="hidden" name="idCateg" value="<?= $c->id ?>">
                  <div class="form-group" style="flex:1;">
                    <label class="form-label">Nouveau nom</label>
                    <input type="text" name="libelleCateg" value="<?= htmlspecialchars($c->libelle) ?>" class="form-control"
                      required>
                  </div>
                  <button type="submit" class="btn btn-success" style="flex-shrink:0;">💾 Enregistrer</button>
                  <button type="button" onclick="toggleEditRow('edit-cat-<?= $c->id ?>')" class="btn btn-ghost"
                    style="flex-shrink:0;">Annuler</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
  function toggleEditRow(id) {
    const row = document.getElementById(id);
    if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
  }
</script>