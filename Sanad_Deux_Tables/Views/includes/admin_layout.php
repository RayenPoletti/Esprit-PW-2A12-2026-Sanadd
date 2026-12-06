<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script src="Views/assets/js/theme.js"></script>
  <title><?= e($title) ?></title>
  <link rel="icon" href="Views/assets/img/sanad-icon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="Views/assets/css/sanad-palette.css">
  <link rel="stylesheet" href="Views/assets/css/admin.css">
</head>
<body class="sanad-admin">
  <header class="sanad-admin-entete">
    <nav class="sanad-admin-navigation" aria-label="Modération">
      <a class="sanad-admin-marque" href="index.php?page=admin/publications">
        <img src="Views/assets/img/sanad-icon.svg" alt=""> Sanad <span>Modération</span>
      </a>
      <a href="index.php?page=admin/publications"<?= in_array($currentPage, ['publications', 'publication-form'], true) ? ' aria-current="page"' : '' ?>>Publications</a>
      <a href="index.php?page=admin/commentaires"<?= $currentPage === 'commentaires' ? ' aria-current="page"' : '' ?>>Commentaires</a>
      <a class="sanad-admin-front" href="index.php?page=communaute">Front Office</a>
      <?php require __DIR__ . '/theme-toggle.php'; ?>
      <form method="post" action="index.php?page=deconnexion">
        <?= champCsrf((new AuthController())->getCsrfToken()) ?>
        <button type="submit">Se déconnecter</button>
      </form>
    </nav>
  </header>
  <main class="mx-auto max-w-screen-2xl p-6">
    <?= $content ?>
  </main>
  <?php require __DIR__ . '/scripts.php'; ?>
</body>
</html>
