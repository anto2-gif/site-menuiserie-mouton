<?php
/**
 * Tableau de bord du back-office.
 *
 * Variables : $stats (object), $derniers (array de devis)
 */
?>
<!-- Compteurs -->
<div class="stats-grid">
  <div class="stat-card stat-card-oak">
    <span class="stat-card-icon" aria-hidden="true">📦</span>
    <div class="stat-card-value"><?php echo (int) $stats->nbProduits; ?></div>
    <div class="stat-card-label">Produits au catalogue</div>
  </div>
  <div class="stat-card stat-card-blue">
    <span class="stat-card-icon" aria-hidden="true">📁</span>
    <div class="stat-card-value"><?php echo (int) $stats->nbCategories; ?></div>
    <div class="stat-card-label">Catégories</div>
  </div>
  <div class="stat-card stat-card-purple">
    <span class="stat-card-icon" aria-hidden="true">🖼️</span>
    <div class="stat-card-value"><?php echo (int) $stats->nbRealisations; ?></div>
    <div class="stat-card-label">Réalisations publiées</div>
  </div>
  <div class="stat-card stat-card-green">
    <span class="stat-card-icon" aria-hidden="true">📋</span>
    <div class="stat-card-value"><?php echo (int) $stats->nbDevis; ?></div>
    <div class="stat-card-label">Demandes de devis</div>
  </div>
</div>

<!-- Dernières demandes -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>Dernières demandes de devis</h2>
    <a href="index.php?controleur=Admin&amp;action=devis" class="btn btn-primary btn-sm">Tout voir</a>
  </div>
  <div class="admin-panel-body">
    <?php if (empty($derniers)): ?>
      <div class="empty-state">
        <div class="empty-state-icon" aria-hidden="true">📭</div>
        <div class="empty-state-title">Aucune demande pour le moment</div>
        <div class="empty-state-text">
          Les demandes envoyées depuis le formulaire public apparaîtront ici.
        </div>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Client</th>
              <th>Projet</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($derniers as $devis): ?>
              <tr>
                <td class="td-date"><?php echo htmlspecialchars(substr((string) $devis->created_at, 0, 16)); ?></td>
                <td>
                  <strong><?php echo htmlspecialchars(trim(($devis->prenom ?? '') . ' ' . ($devis->nom ?? ''))); ?></strong><br>
                  <small class="texte-discret"><?php echo htmlspecialchars((string) $devis->email); ?></small>
                </td>
                <td><?php echo htmlspecialchars((string) ($devis->projet ?? '—')); ?></td>
                <td><span class="badge"><?php echo htmlspecialchars((string) ($devis->status ?? 'nouveau')); ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Accès rapides -->
<div class="action-grid">
  <a class="action-card" href="index.php?controleur=Admin&amp;action=produits">
    <div class="action-card-banner" style="background:linear-gradient(135deg,#C8A96E,#A0823E);">
      <span class="action-card-banner-icon" aria-hidden="true">📦</span>
      <h3>Gérer les produits</h3>
      <p>Ajouter, modifier ou retirer une menuiserie du catalogue.</p>
    </div>
    <div class="action-card-footer">Ouvrir la gestion →</div>
  </a>

  <a class="action-card" href="index.php?controleur=Admin&amp;action=categories">
    <div class="action-card-banner" style="background:linear-gradient(135deg,#4facfe,#00a2c7);">
      <span class="action-card-banner-icon" aria-hidden="true">📁</span>
      <h3>Gérer les catégories</h3>
      <p>Organiser le catalogue par famille de menuiseries.</p>
    </div>
    <div class="action-card-footer">Ouvrir la gestion →</div>
  </a>

  <a class="action-card" href="index.php?controleur=Admin&amp;action=realisations">
    <div class="action-card-banner" style="background:linear-gradient(135deg,#a18cd1,#7f6bb5);">
      <span class="action-card-banner-icon" aria-hidden="true">🖼️</span>
      <h3>Gérer les réalisations</h3>
      <p>Publier les photos des chantiers terminés.</p>
    </div>
    <div class="action-card-footer">Ouvrir la gestion →</div>
  </a>

  <a class="action-card" href="index.php?controleur=Admin&amp;action=devis">
    <div class="action-card-banner" style="background:linear-gradient(135deg,#43e97b,#2fa860);">
      <span class="action-card-banner-icon" aria-hidden="true">📋</span>
      <h3>Suivre les devis</h3>
      <p>Consulter les demandes et faire évoluer leur statut.</p>
    </div>
    <div class="action-card-footer">Ouvrir la gestion →</div>
  </a>
</div>
