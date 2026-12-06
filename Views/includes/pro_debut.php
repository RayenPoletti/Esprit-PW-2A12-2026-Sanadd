<?php
/**
 * Début commun des pages de l'espace professionnel (en-tête, menu latéral).
 * Variables attendues : $pageTitle, $currentPage, $titrePro, $sousTitrePro, $pro (Professionnel|null), $nbDemandes, $flash
 */
$pro = $pro ?? null;
$nbDemandes = $nbDemandes ?? 0;
$liensPro = [
    'pro-tableau'    => ['index.php?page=pro/tableau', 'bi-speedometer2', 'Tableau de bord'],
    'pro-rendezvous' => ['index.php?page=pro/rendezvous', 'bi-calendar-check', 'Rendez-vous'],
    'pro-agenda'     => ['index.php?page=pro/agenda', 'bi-calendar-week', 'Agenda'],
    'pro-patients'   => ['index.php?page=patients', 'bi-people', 'Mes patients'],
    'pro-taches'     => ['index.php?page=pro/taches', 'bi-check2-square', 'Tâches'],
    'pro-cabinet'    => ['index.php?page=pro/cabinet', 'bi-geo-alt', 'Mon cabinet'],
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/head.php'; ?>
</head>

<body>

<?php require_once __DIR__ . '/spinner.php'; ?>

<?php require_once __DIR__ . '/navbar.php'; ?>

  <main class="main" id="contenu">
    <section class="section pt-4">
      <div class="container">
        <div class="sn-pro-layout">
          <aside class="sanad-card sn-pro-nav" aria-label="Menu de l’espace professionnel">
            <?php if ($pro): ?>
              <div class="sn-pro-id">
                <span class="sanad-avatar sm" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $pro->getPrenom(), 0, 1) . mb_substr((string) $pro->getNom(), 0, 1))) ?></span>
                <div>
                  <strong class="d-block"><?= e($pro->getNomComplet()) ?></strong>
                  <small class="text-body-secondary"><?= e($pro->getSpecialite()) ?></small>
                </div>
              </div>
            <?php endif; ?>
            <?php foreach ($liensPro as $cle => [$url, $icone, $libelle]): ?>
              <a href="<?= e($url) ?>" class="<?= $currentPage === $cle ? 'active' : '' ?>"<?= $currentPage === $cle ? ' aria-current="page"' : '' ?>>
                <i class="bi <?= e($icone) ?>"></i> <?= e($libelle) ?>
                <?php if ($cle === 'pro-rendezvous' && !empty($nbDemandes)): ?><span class="badge rounded-pill text-bg-warning" data-compteur-demandes><?= (int) $nbDemandes ?></span><?php endif; ?>
              </a>
            <?php endforeach; ?>
            <a href="index.php?page=securite"><i class="bi bi-fingerprint"></i> Sécurité</a>
          </aside>

          <div>
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
              <div>
                <h1 class="h2 mb-1"><?= e($titrePro) ?></h1>
                <p class="text-body-secondary mb-0"><?= e($sousTitrePro ?? '') ?></p>
              </div>
              <?= $actionsPro ?? '' ?>
            </div>
            <?= bandeauFlash($flash) ?>
