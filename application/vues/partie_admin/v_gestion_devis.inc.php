<?php
/**
 * Liste des demandes de devis.
 *
 * Variables : $devis, $compteurs, $filtre
 */
$statuts = [
    'nouveau'  => 'Nouveau',
    'contacte' => 'Contacté',
    'visite'   => 'Visite planifiée',
    'accepte'  => 'Accepté',
    'refuse'   => 'Refusé',
];

$parStatut = $compteurs['parStatut'] ?? [];
$total     = (int) ($compteurs['total'] ?? count($devis));
$filtre    = $filtre ?? '';

// Onglets de filtre : « Toutes » puis un onglet par statut, avec son compteur
$filtres = ['' => ['Toutes les demandes', $total]];
foreach ($statuts as $cle => $libelle) {
    $filtres[$cle] = [$libelle, (int) ($parStatut[$cle] ?? 0)];
}
?>
<div class="admin-panel">
  <div class="admin-panel-header">
    <h2>📋 Demandes de devis reçues</h2>
    <div class="admin-panel-actions">
      <span class="badge"><?php echo count($devis); ?> affichée(s)</span>
      <?php if ($total > 0): ?>
        <a class="btn btn-secondary btn-sm" href="index.php?controleur=Admin&amp;action=exporterDevis">
          ⬇️ Export CSV
        </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($total > 0): ?>
    <nav class="filtres-statut" aria-label="Filtrer les demandes par statut">
      <?php foreach ($filtres as $valeur => [$libelle, $nombre]): ?>
        <a class="filtre-statut<?php echo $filtre === $valeur ? ' active' : ''; ?>"
           href="index.php?controleur=Admin&amp;action=devis<?php echo $valeur !== '' ? '&amp;statut=' . urlencode($valeur) : ''; ?>"
           <?php echo $filtre === $valeur ? 'aria-current="true"' : ''; ?>>
          <?php echo htmlspecialchars($libelle); ?>
          <span class="filtre-statut-nb"><?php echo $nombre; ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if (empty($devis)): ?>
    <div class="empty-state">
      <div class="empty-state-icon" aria-hidden="true">📋</div>
      <div class="empty-state-title">
        <?php echo $filtre === '' ? 'Aucune demande de devis' : 'Aucune demande avec ce statut'; ?>
      </div>
      <div class="empty-state-text">
        <?php if ($filtre === ''): ?>
          Les demandes envoyées via le formulaire de contact apparaîtront ici.
        <?php else: ?>
          <a href="index.php?controleur=Admin&amp;action=devis">Voir toutes les demandes</a>
        <?php endif; ?>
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
            <th>Panier</th>
            <th>Photos</th>
            <th>Statut</th>
            <th>Devis</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($devis as $demande): ?>
            <tr>
              <td class="td-date"><?php echo htmlspecialchars(substr((string) $demande->created_at, 0, 16)); ?></td>

              <td>
                <strong><?php echo htmlspecialchars(trim(($demande->prenom ?? '') . ' ' . ($demande->nom ?? ''))); ?></strong><br>
                <small class="texte-discret"><?php echo htmlspecialchars((string) $demande->email); ?></small>
                <div class="devis-contact">
                  <a class="btn btn-ghost btn-sm" href="mailto:<?php echo htmlspecialchars((string) $demande->email); ?>">✉️ Répondre</a>
                  <?php if (!empty($demande->phone)): ?>
                    <a class="btn btn-ghost btn-sm" href="tel:<?php echo htmlspecialchars((string) $demande->phone); ?>">
                      📞 <?php echo htmlspecialchars((string) $demande->phone); ?>
                    </a>
                  <?php endif; ?>
                </div>
              </td>

              <td class="devis-desc">
                <strong><?php echo htmlspecialchars((string) ($demande->projet ?? '—')); ?></strong>
                <?php if (!empty($demande->materiau)): ?>
                  <span class="badge"><?php echo htmlspecialchars((string) $demande->materiau); ?></span>
                <?php endif; ?>
                <?php if (!empty($demande->description)): ?>
                  <br><small><?php echo htmlspecialchars(mb_strimwidth((string) $demande->description, 0, 90, '…')); ?></small>
                <?php endif; ?>
              </td>

              <td class="devis-panier">
                <?php
                  $items = json_decode((string) ($demande->panier_json ?? '[]'), true);
                  if (is_array($items) && $items !== []):
                ?>
                  <ul>
                    <?php foreach ($items as $item): ?>
                      <li><?php echo htmlspecialchars(($item['name'] ?? 'Produit') . ' ×' . ($item['qty'] ?? 1)); ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <em class="texte-discret">Aucun produit</em>
                <?php endif; ?>
              </td>

              <td class="devis-photos">
                <?php
                  $photosDemande = json_decode((string) ($demande->photos ?? '[]'), true);
                  $photosDemande = is_array($photosDemande) ? $photosDemande : [];
                ?>
                <?php if ($photosDemande !== []): ?>
                  <div class="devis-photos-liste">
                    <?php foreach ($photosDemande as $photo): ?>
                      <?php $urlPhoto = Chemins::UPLOADS . htmlspecialchars(basename((string) $photo)); ?>
                      <a href="<?php echo $urlPhoto; ?>" target="_blank" rel="noopener"
                         title="Ouvrir la photo envoyée par le client">
                        <img src="<?php echo $urlPhoto; ?>" alt="Photo jointe à la demande"
                             width="64" height="48" loading="lazy">
                      </a>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <em class="texte-discret">Aucune</em>
                <?php endif; ?>
              </td>

              <td>
                <form method="post" action="index.php?controleur=Admin&amp;action=modifierStatutDevis" class="form-statut">
                  <?php echo Controleur::champCsrf(); ?>
                  <input type="hidden" name="idDevis" value="<?php echo (int) $demande->id; ?>">
                  <label class="sr-only" for="statut-<?php echo (int) $demande->id; ?>">Statut de la demande</label>
                  <select class="form-control statut-<?php echo htmlspecialchars((string) ($demande->status ?? 'nouveau')); ?>"
                          id="statut-<?php echo (int) $demande->id; ?>" name="statut" data-soumettre>
                    <?php foreach ($statuts as $valeur => $libelle): ?>
                      <option value="<?php echo htmlspecialchars($valeur); ?>"
                        <?php echo ($demande->status ?? 'nouveau') === $valeur ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($libelle); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <noscript><button type="submit" class="btn btn-secondary btn-sm">OK</button></noscript>
                </form>
              </td>

              <td>
                <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener"
                   href="index.php?controleur=Admin&amp;action=pdfDevis&amp;id=<?php echo (int) $demande->id; ?>">
                  📄 PDF
                </a>
                <?php if (!empty($demande->token)): ?>
                  <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener"
                     title="Lien à envoyer au client : il ouvre son devis sans se connecter"
                     href="index.php?controleur=Devis&amp;action=pdf&amp;id=<?php echo (int) $demande->id; ?>&amp;token=<?php echo urlencode((string) $demande->token); ?>">
                    🔗 Lien client
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
