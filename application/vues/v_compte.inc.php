<?php
/**
 * Espace client : connexion, création de compte et récapitulatif du compte.
 *
 * Variables transmises par ControleurCompte :
 *   $modeVue    connexion | inscription | compte
 *   $erreurVue  message d'erreur (chaîne vide si aucune)
 *   $valeursVue valeurs à replacer dans le formulaire (+ adresse de retour)
 *   $flashes    messages flash de la session
 */
$modeVue    = $modeVue ?? 'connexion';
$erreurVue  = $erreurVue ?? '';
$valeursVue = $valeursVue ?? [];
$client     = SessionClient::utilisateur();

$urlConnexion   = 'index.php?controleur=Compte&amp;action=connexion&amp;retour=' . urlencode((string) ($valeursVue['retour'] ?? ''));
$urlInscription = 'index.php?controleur=Compte&amp;action=inscription&amp;retour=' . urlencode((string) ($valeursVue['retour'] ?? ''));
$estInscription = $modeVue === 'inscription';
?>
<section class="compte" id="compte" aria-label="Compte client">
  <div class="container">
    <div class="compte-card">

      <?php if ($modeVue === 'compte' && $client !== null): ?>

        <header class="compte-header">
          <p class="compte-tag">Compte client</p>
          <h1>Bonjour <?php echo htmlspecialchars((string) (($client['prenom'] ?? '') !== '' ? $client['prenom'] : $client['identifiant'])); ?></h1>
          <p class="compte-intro">
            Votre compte est actif : vous pouvez valider votre panier et envoyer vos demandes de devis.
          </p>
        </header>

        <?php foreach (($flashes ?? []) as $flash): ?>
          <div class="compte-alerte<?php echo $flash['type'] === 'error' ? ' compte-alerte-est-erreur' : ''; ?>" role="alert">
            <?php echo htmlspecialchars($flash['texte']); ?>
          </div>
        <?php endforeach; ?>

        <dl class="compte-infos">
          <div>
            <dt>Pseudo</dt>
            <dd><?php echo htmlspecialchars((string) $client['identifiant']); ?></dd>
          </div>
          <div>
            <dt>Nom</dt>
            <dd><?php echo htmlspecialchars(trim((string) ($client['prenom'] ?? '') . ' ' . (string) ($client['nom'] ?? ''))); ?></dd>
          </div>
          <div>
            <dt>E-mail</dt>
            <dd><?php echo htmlspecialchars((string) ($client['email'] ?? '')); ?></dd>
          </div>
        </dl>

        <div class="compte-actions">
          <a href="index.php#contact" class="btn-primary">📋 Demander un devis</a>
          <a href="index.php?controleur=Compte&amp;action=deconnexion" class="btn-ghost">Se déconnecter</a>
        </div>

      <?php else: ?>

        <header class="compte-header">
          <p class="compte-tag">Compte client</p>
          <h1><?php echo $estInscription ? 'Créer un compte' : 'Se connecter'; ?></h1>
          <p class="compte-intro">
            La validation du panier et l'envoi d'une demande de devis sont réservés aux clients
            disposant d'un compte.
          </p>
        </header>

        <?php foreach (($flashes ?? []) as $flash): ?>
          <div class="compte-alerte<?php echo $flash['type'] === 'error' ? ' compte-alerte-est-erreur' : ''; ?>" role="alert">
            <?php echo htmlspecialchars($flash['texte']); ?>
          </div>
        <?php endforeach; ?>

        <?php if ($erreurVue !== ''): ?>
          <div class="compte-alerte compte-alerte-est-erreur" role="alert">
            ❌ <?php echo htmlspecialchars($erreurVue); ?>
          </div>
        <?php endif; ?>

        <form id="compteForm" class="compte-form" method="post" novalidate
              action="index.php?controleur=Compte&amp;action=<?php echo $estInscription ? 'enregistrer' : 'verifierConnexion'; ?>">
          <?php echo Controleur::champCsrf(); ?>
          <input type="hidden" name="retour" value="<?php echo htmlspecialchars((string) ($valeursVue['retour'] ?? '')); ?>">

          <div class="form-group">
            <label class="form-label" for="identifiant">Pseudo</label>
            <input class="form-input" type="text" id="identifiant" name="identifiant"
                   value="<?php echo htmlspecialchars((string) ($valeursVue['identifiant'] ?? '')); ?>"
                   placeholder="antonin_m" required minlength="3" maxlength="20"
                   pattern="[A-Za-z0-9_-]{3,20}" autocomplete="username"
                   <?php echo $estInscription ? 'data-url-pseudo="index.php?controleur=Compte&amp;action=pseudo"' : ''; ?> />
            <?php if ($estInscription): ?>
              <span class="compte-statut" id="pseudoStatut" role="status" aria-live="polite"></span>
            <?php endif; ?>
          </div>

          <?php if ($estInscription): ?>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="prenom">Prénom</label>
                <input class="form-input" type="text" id="prenom" name="prenom"
                       value="<?php echo htmlspecialchars((string) ($valeursVue['prenom'] ?? '')); ?>"
                       placeholder="Jean" required minlength="2" autocomplete="given-name" />
              </div>
              <div class="form-group">
                <label class="form-label" for="nom">Nom</label>
                <input class="form-input" type="text" id="nom" name="nom"
                       value="<?php echo htmlspecialchars((string) ($valeursVue['nom'] ?? '')); ?>"
                       placeholder="Dupont" required minlength="2" autocomplete="family-name" />
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="email">E-mail</label>
              <input class="form-input" type="email" id="email" name="email"
                     value="<?php echo htmlspecialchars((string) ($valeursVue['email'] ?? '')); ?>"
                     placeholder="jean@exemple.fr" required autocomplete="email" />
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label class="form-label" for="mot_de_passe">Mot de passe</label>
            <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe"
                   placeholder="••••••••" required
                   minlength="<?php echo $estInscription ? '12' : '1'; ?>"
                   autocomplete="<?php echo $estInscription ? 'new-password' : 'current-password'; ?>" />
            <?php if ($estInscription): ?>
              <span class="compte-aide">12 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.</span>
            <?php endif; ?>
          </div>

          <?php if ($estInscription): ?>
            <div class="form-group">
              <label class="form-label" for="confirmation">Confirmer le mot de passe</label>
              <input class="form-input" type="password" id="confirmation" name="confirmation"
                     placeholder="••••••••" required minlength="12" autocomplete="new-password" />
            </div>
          <?php endif; ?>

          <button type="submit" class="form-submit" id="compteSubmit">
            <?php echo $estInscription ? 'Créer mon compte' : 'Se connecter'; ?>
          </button>
        </form>

        <p class="compte-bascule">
          <?php if ($estInscription): ?>
            Vous avez déjà un compte ?
            <a href="<?php echo $urlConnexion; ?>">Se connecter</a>
          <?php else: ?>
            Pas encore de compte ?
            <a href="<?php echo $urlInscription; ?>">Créer un compte client</a>
          <?php endif; ?>
        </p>

      <?php endif; ?>

    </div>
  </div>
</section>

<?php if ($modeVue !== 'compte'): ?>
  <script src="<?php echo Chemins::JS; ?>compte.js"></script>
<?php endif; ?>
