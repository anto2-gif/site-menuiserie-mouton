<div class="panel">
  <div class="panel-header">
    <span class="panel-title">📋 Demandes de devis reçues <span
        style="font-weight:400;color:var(--text-muted);">(<?= count($lesDevis) ?>)</span></span>
  </div>

  <?php if (empty($lesDevis)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">📋</div>
      <div class="empty-state-title">Aucune demande de devis</div>
      <div class="empty-state-text">Les demandes envoyées via le formulaire de contact apparaîtront ici.</div>
    </div>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Client</th>
            <th>Projet</th>
            <th>Matériau</th>
            <th>Contact</th>
            <th>Panier</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lesDevis as $d): ?>
            <tr>
              <td style="white-space:nowrap;color:var(--text-muted);font-size:.8rem;">
                <?= htmlspecialchars($d->created_at ?? '—') ?>
              </td>
              <td>
                <strong><?= htmlspecialchars(($d->prenom ?? '') . ' ' . ($d->nom ?? '')) ?></strong>
                <br><small style="color:var(--text-muted);"><?= htmlspecialchars($d->email ?? '') ?></small>
              </td>
              <td style="max-width:200px;">
                <strong><?= htmlspecialchars($d->projet ?? '—') ?></strong>
                <?php if (!empty($d->description)): ?>
                  <br><small
                    style="color:var(--text-muted);"><?= htmlspecialchars(mb_strimwidth($d->description, 0, 80, '…')) ?></small>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($d->materiau ?? '—') ?></td>
              <td style="white-space:nowrap;">
                <a href="mailto:<?= htmlspecialchars($d->email ?? '') ?>" class="btn btn-ghost btn-sm">✉️ Email</a>
                <?php if (!empty($d->phone)): ?>
                  <a href="tel:<?= htmlspecialchars($d->phone) ?>" class="btn btn-ghost btn-sm">📞
                    <?= htmlspecialchars($d->phone) ?></a>
                <?php endif; ?>
              </td>
              <td style="font-size:.8rem;max-width:160px;">
                <?php if (!empty($d->panier_json)):
                  $items = json_decode($d->panier_json, true);
                  if (!empty($items) && is_array($items)): ?>
                    <ul style="margin:0;padding-left:16px;color:var(--text-muted);">
                      <?php foreach ($items as $item): ?>
                        <li><?= htmlspecialchars(($item['name'] ?? 'Produit') . ' ×' . ($item['qty'] ?? 1)) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php else: ?>
                    <em style="color:var(--text-muted);">Aucun produit</em>
                  <?php endif; ?>
                <?php else: ?>
                  <em style="color:var(--text-muted);">Pas de panier</em>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>