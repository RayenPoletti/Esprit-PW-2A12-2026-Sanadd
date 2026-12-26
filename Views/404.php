<?php
/** Page introuvable (erreur 404). Variables : $flash */
$pageTitle   = 'Page introuvable';
$currentPage = '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>

<?php require_once __DIR__ . '/includes/spinner.php'; ?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

  <main class="main" id="contenu">
    <section class="sn-hero text-center">
      <div class="container">
        <p class="sn-texte-degrade fw-bold" style="font-size:clamp(5rem,14vw,9rem);line-height:1">404</p>
        <h1 class="h2">Cette page n’existe pas</h1>
        <p class="lead mx-auto">Le lien est peut-être incorrect, ou la page a été déplacée.</p>
        <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
          <a href="index.php?page=accueil" class="sn-btn sn-btn-primary"><i class="bi bi-house"></i> Retour à l’accueil</a>
          <a href="index.php?page=professionnels" class="sn-btn sn-btn-light"><i class="bi bi-geo-alt"></i> Trouver un cabinet</a>
        </div>
      </div>
    </section>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
