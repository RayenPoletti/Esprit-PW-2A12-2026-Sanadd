<?php
/**
 * Lieux de soin (public) · Module 1 · Rayen Poletti
 * Variables : $lieux (['lieu' => Lieu, 'nbValides', 'nbTravaux', 'nbTermines', 'ancien']), $villes, $flash
 * lieux.js : filtres instantanés (texte, ville, score minimum) + carte Leaflet synchronisée avec la liste.
 */
$pageTitle   = 'Lieux de soin';
$currentPage = 'lieux';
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
    <div class="page-title">
      <div class="heading">
        <div class="container text-center">
          <h1>Lieux de soin <span class="sn-texte-degrade">audités</span></h1>
          <p class="mb-0">Scores calculés à partir des visites des ambassadeurs, et travaux d’accessibilité suivis en toute transparence.</p>
          <span class="sanad-module">Module 1 · Rayen Poletti · Lieu ↔ Audit ↔ Intervention</span>
        </div>
      </div>
    </div>

    <section class="section pt-2">
      <div class="container">
        <?= bandeauFlash($flash) ?>
        <form class="sanad-card mb-4" role="search" id="filtresLieux">
          <div class="row g-2 align-items-center">
            <div class="col-md-5">
              <div class="sn-recherche">
                <i class="bi bi-search" aria-hidden="true"></i>
                <label class="visually-hidden" for="filtreLieux">Rechercher un lieu</label>
                <input type="search" class="form-control" id="filtreLieux" placeholder="Nom, ville, adresse…" autocomplete="off">
              </div>
            </div>
            <div class="col-md-3">
              <label class="visually-hidden" for="filtreVille">Ville</label>
              <select class="form-select" id="filtreVille">
                <option value="">Toutes les villes</option>
                <?php foreach ($villes as $v): ?><option><?= e($v) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="visually-hidden" for="filtreScore">Score minimum</label>
              <select class="form-select" id="filtreScore">
                <option value="">Tous les scores</option>
                <option value="2">Score ≥ 2 / 5</option>
                <option value="3">Score ≥ 3 / 5</option>
                <option value="4">Score ≥ 4 / 5 (très accessible)</option>
              </select>
            </div>
          </div>
        </form>

        <div class="sanad-card p-2 mb-4">
          <div id="carteLieux" class="sn-carte-lieux" role="region" aria-label="Carte des lieux de soin"></div>
          <p class="small text-body-secondary mb-0 px-2 pt-2">
            <span class="sn-legende" style="--c:#16a34a"></span> score ≥ 4 ·
            <span class="sn-legende" style="--c:#f59e0b"></span> 2,5 à 4 ·
            <span class="sn-legende" style="--c:#dc2626"></span> &lt; 2,5 ·
            <span class="sn-legende" style="--c:#94a3b8"></span> non audité
          </p>
        </div>
        <p class="small fw-semibold" id="compteurLieux" aria-live="polite"></p>
        <div class="row g-4" id="listeLieux">
          <?php foreach ($lieux as $x): $l = $x['lieu']; $score = $l->getScoreAccessibilite(); $pct = $x['nbTravaux'] ? (int) round(100 * $x['nbTermines'] / $x['nbTravaux']) : null; ?>
            <div class="col-md-6 col-xl-4 sn-lieu" data-recherche="<?= e($l->getNom() . ' ' . $l->getVille() . ' ' . $l->getAdresse()) ?>" data-ville="<?= e($l->getVille()) ?>"
                 data-score="<?= $score !== null ? e((string) $score) : '' ?>" data-id="<?= (int) $l->getId() ?>" data-nom="<?= e($l->getNom()) ?>"
                 data-lat="<?= e((string) $l->getLatitude()) ?>" data-lng="<?= e((string) $l->getLongitude()) ?>">
              <a href="index.php?page=lieu&amp;id=<?= (int) $l->getId() ?>" class="sanad-card sn-card-hover d-block h-100 text-decoration-none">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <h2 class="h5 mb-1"><?= e($l->getNom()) ?></h2>
                    <p class="small text-body-secondary mb-0"><i class="bi bi-geo-alt"></i> <?= e($l->getAdresse() . ', ' . $l->getVille()) ?></p>
                  </div>
                  <?php if ($score !== null): ?>
                    <span class="badge rounded-pill fs-6 text-bg-<?= $score >= 4 ? 'success' : ($score >= 2.5 ? 'warning' : 'danger') ?>"><?= e(nombre($score, 1)) ?>/5</span>
                  <?php else: ?>
                    <span class="badge rounded-pill text-bg-secondary">Non audité</span>
                  <?php endif; ?>
                </div>
                <p class="small text-body-secondary mt-3 mb-2"><?= (int) $x['nbValides'] ?> audit(s) validé(s)<?= $l->estAReverifier() ? ' · <span class="text-warning-emphasis fw-semibold">travaux à revérifier</span>' : '' ?><?= $x['ancien'] ? ' · <span class="text-info-emphasis fw-semibold">audit de plus d’un an</span>' : '' ?></p>
                <?php if ($pct !== null): ?>
                  <div class="d-flex justify-content-between small"><span><i class="bi bi-tools"></i> Travaux</span><span><?= (int) $x['nbTermines'] ?>/<?= (int) $x['nbTravaux'] ?></span></div>
                  <div class="sn-barre mt-1"><span style="width: <?= $pct ?>%"></span></div>
                <?php endif; ?>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="text-center text-body-secondary py-4" id="aucunLieu" hidden>Aucun lieu ne correspond à votre recherche.</p>
      </div>
    </section>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
