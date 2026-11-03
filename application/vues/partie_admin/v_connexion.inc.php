<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administration — Menuiserie Mouton</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&display=swap"
    rel="stylesheet">
  <style>
    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', sans-serif;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #2C2B28;
      background-image:
        radial-gradient(ellipse at 20% 50%, rgba(200, 169, 110, .12) 0%, transparent 50%),
        radial-gradient(ellipse at 80% 50%, rgba(200, 169, 110, .08) 0%, transparent 50%);
      padding: 20px;
    }

    .login-card {
      width: 100%;
      max-width: 420px;
      background: #fff;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 24px 64px rgba(0, 0, 0, .35);
    }

    .login-banner {
      background: linear-gradient(135deg, #2C2B28 0%, #3E3C38 100%);
      padding: 36px 36px 28px;
      text-align: center;
      position: relative;
    }

    .login-banner::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(90deg, #C8A96E, #A8893E, #C8A96E);
    }

    .login-logo {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.8rem;
      color: #C8A96E;
      letter-spacing: .04em;
      margin-bottom: 4px;
    }

    .login-logo-icon {
      font-size: 2rem;
      margin-bottom: 10px;
      display: block;
    }

    .login-sub {
      font-size: .7rem;
      color: rgba(255, 255, 255, .4);
      text-transform: uppercase;
      letter-spacing: .2em;
    }

    .login-body {
      padding: 32px 36px 36px;
    }

    .login-title {
      font-size: 1rem;
      font-weight: 700;
      color: #2C2B28;
      margin-bottom: 24px;
    }

    .form-group {
      margin-bottom: 18px;
    }

    .form-label {
      display: block;
      font-size: .78rem;
      font-weight: 600;
      color: #555;
      margin-bottom: 6px;
    }

    .form-control {
      width: 100%;
      padding: 12px 14px;
      border: 1.5px solid #E0DDD5;
      border-radius: 8px;
      font-size: .9rem;
      font-family: inherit;
      transition: border-color .2s, box-shadow .2s;
      color: #2C2B28;
    }

    .form-control:focus {
      outline: none;
      border-color: #C8A96E;
      box-shadow: 0 0 0 3px rgba(200, 169, 110, .15);
    }

    .error-box {
      background: #FFEBEE;
      border: 1px solid #FFCDD2;
      border-radius: 8px;
      padding: 12px 14px;
      color: #C62828;
      font-size: .82rem;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .btn-login {
      width: 100%;
      padding: 13px;
      background: #C8A96E;
      color: #fff;
      border: none;
      border-radius: 8px;
      font-size: .9rem;
      font-weight: 700;
      cursor: pointer;
      font-family: inherit;
      letter-spacing: .03em;
      transition: background .2s, box-shadow .2s;
      margin-top: 6px;
    }

    .btn-login:hover {
      background: #A8893E;
      box-shadow: 0 6px 20px rgba(200, 169, 110, .4);
    }

    .back-link {
      display: block;
      text-align: center;
      margin-top: 20px;
      font-size: .78rem;
      color: #999;
      text-decoration: none;
    }

    .back-link:hover {
      color: #C8A96E;
    }

    .checkbox-group {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 20px;
    }

    .checkbox-group input[type="checkbox"] {
      accent-color: #C8A96E;
      width: 15px;
      height: 15px;
    }

    .checkbox-group label {
      font-size: .8rem;
      color: #777;
      cursor: pointer;
    }
  </style>
</head>

<body>
  <div class="login-card">
    <div class="login-banner">
      <span class="login-logo-icon">🔐</span>
      <div class="login-logo">Menuiserie Mouton</div>
      <div class="login-sub">Espace Administrateur</div>
    </div>
    <div class="login-body">
      <div class="login-title">Connexion</div>

      <?php if (!empty($error)): ?>
        <div class="error-box">❌ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php?action=admin&cas=verifierConnexion">
        <div class="form-group">
          <label class="form-label" for="login">Identifiant</label>
          <input type="text" id="login" name="login" class="form-control" placeholder="admin" required autofocus
            autocomplete="username">
        </div>
        <div class="form-group">
          <label class="form-label" for="passe">Mot de passe</label>
          <input type="password" id="passe" name="passe" class="form-control" placeholder="••••••••" required
            autocomplete="current-password">
        </div>
        <div class="checkbox-group">
          <input type="checkbox" id="connexion_auto" name="connexion_auto">
          <label for="connexion_auto">Rester connecté</label>
        </div>
        <button type="submit" class="btn-login">Se connecter →</button>
      </form>
      <a href="index.php" class="back-link">← Retour au site</a>
    </div>
  </div>
</body>

</html>