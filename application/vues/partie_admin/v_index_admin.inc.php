<?php
/**
 * Tableau de bord du back-office.
 *
 * Variables :
 *   $compteurs    array   indicateurs calculés en SQL (GestionBoutique::getCompteursDevis)
 *   $evolution    array   6 derniers mois (GestionBoutique::getEvolutionMensuelle)
 *   $topProduits  array   menuiseries les plus demandées
 *   $derniers     array   les 5 dernières demandes
 *   $stats        object  compteurs du catalogue
 */
$parStatut    = $compteurs['parStatut'];
$maximumMois  = max(1, ...array_column($evolution, 'nb'));
$ceMois       = (int) $compteurs['ceMois'];
$moisPrecedent = (int) $compteurs['moisPrecedent'];
$variation    = $moisPrecedent > 0
    ? (int) round((($ceMois - $moisPrecedent) / $moisPrecedent) * 100)
    : ($ceMois > 0 ? 100 : 0);
?>

<!-- Indicateurs principaux : les demandes de devis d'abord -->
<div class="stats-grid">
  <a class="stat-card stat-card-oak" href="index.php?controleur=Admin&amp;action=devis&amp;statut=nouveau">
    <span class="stat-card-icon" aria-hidden="true">🔔</span>
    <div class="stat-card-value"><?php echo (int) $compteurs['aTraiter']; ?></div>
    <div class="stat-card-label">À traiter</div>
    <div class="stat-card-note">
      <?php echo $compteurs['total'] > 0 ? $compteurs['tauxTraitement'] . ' % des demandes traitées' : 'Aucune demande pour le moment'; ?>
    </div>
  </a>

  <a class="stat-card stat-card-blue" href="index.php?controleur=Admin&amp;action=devis&amp;statut=contacte">
    <span class="stat-card-icon" aria-hidden="true">📞</span>
    <div class="stat-card-value"><?php echo (int) $compteurs['enCours']; ?></div>
    <div class="stat-card-label">En cours</div>
    <div class="stat-card-note">
      <?php echo $parStatut['contacte']; ?> contactée(s) · <?php echo $parStatut['visite']; ?> visite(s)
    </div>
  </a>

  <a class="stat-card stat-card-green" href="index.php?controleur=Admin&amp;action=devis&amp;statut=accepte">
    <span class="stat-card-icon" aria-hidden="true">✅</span>
    <div class="stat-card-value"><?php echo (int) $compteurs['acceptes']; ?></div>
    <div class="stat-card-label">Devis acceptés</div>
    <div class="stat-card-note">
      Taux d'acceptation : <?php echo (int) $compteurs['tauxAcceptation']; ?> %
    </div>
  </a>

  <a class="stat-card stat-card-purple" href="index.php?controleur=Admin&amp;action=devis">
    <span class="stat-card-icon" aria-hidden="true">📋</span>
    <div class="stat-card-value"><?php echo $ceMois; ?></div>
    <div class="stat-card-label">Demandes ce mois</div>
    <div class="stat-card-note">
      <?php if ($variation === 0): ?>
        Stable par rapport au mois dernier
      <?php else: ?>
        <?php echo $variation > 0 ? '▲' : '▼'; ?> <?php echo abs($variation); ?> % vs mois dernier
      <?php endif; ?>
    </div>
  </a>
</div>

<!-- Fréquentation des demandes sur 6 mois -->
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>📈 Demandes reçues sur 6 mois</h2>
    <span class="badge"><?php echo (int) $compteurs['total']; ?> au total</span>
  </div>
  <div class="admin-panel-body">
    <div class="chart-barres" role="img"
         aria-label="Nombre de demandes de devis par mois : <?php echo htmlspecialchars(implode(', ', array_map(static fn (array $m): string => $m['libelle'] . ' ' . $m['nb'], $evolution))); ?>">
      <?php foreach ($evolution as $mois): ?>
        <div class="chart-colonne">
          <div class="chart-valeur"><?php echo (int) $mois['nb']; ?></div>
          <div class="chart-barre" style="height:<?php echo $mois['nb'] > 0 ? max(6, (int) round(($mois['nb'] / $maximumMois) * 100)) : 2; ?>%"></div>
          <div class="chart-libelle"><?php echo htmlspecialchars($mois['libelle']); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="split-2">
  <!-- Menuiseries les plus demandées -->
  <div class="admin-panel">
    <div class="admin-panel-header">
      <h2>🏆 Menuiseries les plus demandées</h2>
    </div>
    <div class="admin-panel-body">
      <?php if ($topProduits === []): ?>
        <p class="texte-discret">Aucun produit joint à une demande pour le moment.</p>
      <?php else: ?>
        <ul class="liste-classement">
          <?php $rang = 0; foreach ($topProduits as $nom => $quantite): $rang++; ?>
            <li class="liste-classement-item">
              <span class="liste-classement-rang"><?php echo $rang; ?></span>
              <span class="liste-classement-nom"><?php echo htmlspecialchars((string) $nom); ?></span>
              <span class="liste-classement-valeur"><?php echo (int) $quantite; ?> demande<?php echo $quantite > 1 ? 's' : ''; ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <!-- Catalogue -->
  <div class="admin-panel">
    <div class="admin-panel-header">
      <h2>📦 Le catalogue</h2>
      <a href="index.php?controleur=Admin&amp;action=produits" class="btn btn-secondary btn-sm">Gérer</a>
    </div>
    <div class="admin-panel-body">
      <ul class="liste-chiffres">
        <li><strong><?php echo (int) $stats->nbProduits; ?></strong> produits en ligne</li>
        <li><strong><?php echo (int) $stats->nbCategories; ?></strong> catégories</li>
        <li><strong><?php echo (int) $stats->nbRealisations; ?></strong> réalisations publiées</li>
        <li><strong><?php echo (int) $compteurs['refuses']; ?></strong> demandes refusées</li>
      </ul>
    </div>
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
              <th>PDF</th>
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
                <td>
                  <span class="badge badge-<?php echo htmlspecialchars((string) ($devis->status ?? 'nouveau')); ?>">
                    <?php echo htmlspecialchars((string) ($devis->status ?? 'nouveau')); ?>
                  </span>
                </td>
                <td>
                  <a class="btn btn-ghost btn-sm" href="index.php?controleur=Admin&amp;action=pdfDevis&amp;id=<?php echo (int) $devis->id; ?>">
                    ⬇️ PDF
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
