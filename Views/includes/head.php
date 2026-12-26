<?php
// $pageTitle doit être défini dans la page appelante avant l'inclusion
$pageTitle = $pageTitle ?? 'Sanad';
?>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?= e($pageTitle) ?> · Sanad</title>
  <meta name="description" content="Sanad : la santé accessible, vérifiée par ceux qui la vivent.">
  <meta name="theme-color" content="#0d9488">
  <!-- Jeton CSRF lu par les scripts qui envoient des requêtes (passkeys, recherche) -->
  <meta name="csrf-token" content="<?= e((new AuthController())->getCsrfToken()) ?>">

  <!-- Thème clair / sombre appliqué avant l'affichage (évite un flash blanc) -->
  <script src="Views/assets/js/theme.js"></script>

  <link href="Views/assets/img/sanad-icon.svg" rel="icon" type="image/svg+xml">

  <!-- Police -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bibliothèques -->
  <link href="Views/assets/lib/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="Views/assets/lib/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="Views/assets/lib/fontawesome-free/css/all.min.css" rel="stylesheet">
<?php if (!empty($avecCarte)): ?>
  <!-- Leaflet : carte OpenStreetMap -->
  <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet" crossorigin="">
<?php endif; ?>

  <!-- Design Sanad -->
  <!-- ?v= : le navigateur recharge la feuille de style dès qu'elle change -->
  <link href="Views/assets/css/main.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/main.css') ?>" rel="stylesheet">
