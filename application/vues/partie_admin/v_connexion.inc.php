<?php
/**
 * Formulaire de connexion au back-office.
 *
 * Variable : $messageErreur (chaîne vide si aucune erreur)
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Connexion — Administration Menuiserie Mouton</title>
  <link rel="icon" type="image/svg+xml" href="<?php echo Chemins::IMAGES; ?>favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?php echo Chemins::STYLES; ?>admin.css">
</head>
<body class="admin-login-shell">

  <div class="login-card">
    <div class="login-card-header">
      <div class="login-card-header-icon" aria-hidden="true">🔐</div>
      <h1>Menuiserie Mouton</h1>
      <p>Espace administrateur</p>
    </div>

    <div class="login-card-body">
      <?php foreach (($flashes ?? []) as $flash): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>" role="alert">
          <?php echo htmlspecialchars($flash['texte']); ?>
        </div>
      <?php endforeach; ?>

      <?php if (!empty($messageErreur)): ?>
        <div class="alert alert-error" role="alert">
          ❌ <?php echo htmlspecialchars($messageErreur); ?>
        </div>
      <?php endif; ?>

      <form method="post" action="index.php?controleur=Admin&amp;action=verifierConnexion" class="admin-form">
        <?php echo Controleur::champCsrf(); ?>

        <div class="form-group">
          <label class="form-label" for="login">Identifiant</label>
          <input class="form-control" type="text" id="login" name="login"
                 placeholder="Votre identifiant" required autofocus autocomplete="username">
        </div>

        <div class="form-group">
          <label class="form-label" for="passe">Mot de passe</label>
          <input class="form-control" type="password" id="passe" name="passe"
                 placeholder="••••••••" required autocomplete="current-password">
        </div>

        <div class="form-group" style="flex-direction:row;align-items:center;gap:8px;">
          <input type="checkbox" id="connexion_auto" name="connexion_auto" value="1">
          <label class="form-label" for="connexion_auto" style="font-weight:400;">Rester connecté 7 jours</label>
        </div>

        <button type="submit" class="btn-login-submit">Se connecter →</button>
      </form>

      <p class="form-hint" style="margin-top:16px;text-align:center;">
        🔒 Connexion sécurisée : mot de passe chiffré, jeton CSRF et cookie de session HttpOnly.
      </p>
    </div>

    <div class="login-card-footer">
      <a href="index.php">← Retour au site</a>
    </div>
  </div>

</body>
</html>
