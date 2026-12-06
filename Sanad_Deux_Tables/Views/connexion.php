<!doctype html>
<html lang="fr">
<head>
  <?php $pageTitle = 'Connexion'; require __DIR__ . '/includes/head.php'; ?>
</head>
<body>
  <?php require __DIR__ . '/includes/navbar.php'; ?>
  <main class="container py-5" style="max-width: 540px">
    <h1 class="h3 mb-4">Connexion à la communauté</h1>
    <?= bandeauFlash($flash) ?>
    <form method="post" action="index.php?page=connexion" class="sanad-card">
      <?= champCsrf($csrfToken) ?>
      <label for="email" class="form-label">Adresse e-mail</label>
      <input id="email" name="email" class="form-control mb-3" type="email" autocomplete="username" maxlength="150" required value="<?= e($email) ?>">
      <label for="password" class="form-label">Mot de passe</label>
      <input id="password" name="password" class="form-control mb-3" type="password" autocomplete="current-password" required>
      <button type="submit" class="btn btn-primary">Se connecter</button>
    </form>
  </main>
</body>
</html>
