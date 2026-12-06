<!doctype html>
<html lang="fr">
<head>
  <?php $pageTitle = 'Modifier ma publication'; require __DIR__ . '/includes/head.php'; ?>
  <link rel="stylesheet" href="Views/assets/css/communaute.css">
</head>
<body>
  <?php $currentPage = 'communaute'; require __DIR__ . '/includes/navbar.php'; ?>
  <main class="sanad-community">
    <div class="sanad-fil">
      <?= bandeauFlash($flash) ?>
      <form class="sanad-card" method="post" action="<?= e($formulaire) ?>" data-validate novalidate>
        <?= champCsrf($csrfToken) ?>
        <h1 class="h4 mb-3">Modifier ma publication</h1>
        <?php require __DIR__ . '/../../communaute/Views/publication-champs.php'; ?>
        <?php if ($typeMedia): ?>
          <div class="sanad-publication-media"><?php require __DIR__ . '/../../communaute/Views/publication-media.php'; ?></div>
        <?php endif; ?>
        <label class="form-label" for="contenu"><?= $typeMedia ? 'Description facultative' : 'Texte de la publication' ?></label>
        <textarea class="form-control<?= invalide($erreurs, 'contenu') ?>" id="contenu" name="contenu" rows="5"
                  data-label="Votre message" data-maxlength="2000"<?= $typeMedia ? '' : ' data-required data-minlength="10"' ?>><?= e($contenu) ?></textarea>
        <?= zoneErreur($erreurs, 'contenu') ?>
        <div class="d-flex flex-wrap gap-3 mt-3">
          <button class="btn sanad-btn" type="submit">Enregistrer</button>
          <a class="btn btn-outline-secondary" href="<?= e($retour) ?>">Annuler</a>
        </div>
      </form>
    </div>
  </main>
  <?php require __DIR__ . '/includes/scripts.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
