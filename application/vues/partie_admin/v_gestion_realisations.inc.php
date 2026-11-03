<!-- FORM AJOUT -->
<fieldset class="add-fieldset">
  <legend>➕ Ajouter une réalisation</legend>
  <form method="post" action="index.php?action=admin&cas=ajouterRealisation">
    <div class="form-grid form-grid-2" style="margin-top:18px;">
      <div class="form-group">
        <label class="form-label">Titre du projet *</label>
        <input type="text" name="titre" class="form-control" placeholder="Ex: Rénovation maison normande" required>
      </div>
      <div class="form-group">
        <label class="form-label">Image (nom de fichier)</label>
        <input type="text" name="image" class="form-control" placeholder="realisation-01.jpg">
      </div>
      <div class="form-group">
        <label class="form-label">Lieu</label>
        <input type="text" name="lieu" class="form-control" placeholder="Ex: Rouen, Seine-Maritime">
      </div>
      <div class="form-group">
        <label class="form-label">Année</label>
        <input type="text" name="annee" class="form-control" placeholder="<?= date('Y') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Matériau</label>
        <input type="text" name="materiau" class="form-control" placeholder="Ex: Bois, PVC, Aluminium">
      </div>
    </div>
    <div class="form-group" style="margin-top:16px;">
      <label class="form-label">Description</label>
      <textarea name="description" class="form-control"
        placeholder="Courte description du chantier réalisé…"></textarea>
    </div>
    <div style="margin-top:20px;">
      <button type="submit" class="btn btn-primary">✓ Ajouter la réalisation</button>
    </div>
  </form>
</fieldset>

<!-- TABLE RÉALISATIONS -->
<div class="panel">
  <div class="panel-header">
    <span class="panel-title">📋 Réalisations publiées <span
        style="font-weight:400;color:var(--text-muted);">(<?= count($lesRealisations) ?>)</span></span>
  </div>

  <?php if (empty($lesRealisations)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">🏗️</div>
      <div class="empty-state-title">Aucune réalisation</div>
      <div class="empty-state-text">Ajoutez des photos de chantiers pour enrichir votre portfolio.</div>
    </div>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Titre</th>
            <th>Lieu</th>
            <th>Année</th>
            <th>Matériau</th>
            <th style="text-align:center;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lesRealisations as $r): ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($r->titre ?? '') ?></strong>
                <?php if (!empty($r->description)): ?>
                  <br><small
                    style="color:var(--text-muted);"><?= htmlspecialchars(mb_strimwidth($r->description, 0, 70, '…')) ?></small>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($r->lieu ?? '—') ?></td>
              <td><?= htmlspecialchars($r->annee ?? '—') ?></td>
              <td><?= htmlspecialchars($r->materiau ?? '—') ?></td>
              <td style="text-align:center;">
                <div class="actions" style="justify-content:center;">
                  <a href="index.php?action=admin&cas=supprimerRealisation&idRealisation=<?= $r->id ?>"
                    onclick="return confirm('Supprimer cette réalisation ?')" class="btn btn-danger btn-sm">🗑️
                    Supprimer</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>