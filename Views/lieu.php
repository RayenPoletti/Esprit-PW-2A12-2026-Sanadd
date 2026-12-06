<?php
/**
 * Fiche d'un lieu (public) · Module 1 · Rayen Poletti
 * Variables : $lieu (Lieu), $audits (['audit' => Audit, 'ambassadeur' => prénom]), $dernier (?Audit),
 *             $categories (nom => ['taux' => ?int, 'criteres' => [cle => ['libelle', 'ok']]]), $travaux (Intervention[]), $avancement (?int),
 *             $comparaison (?['recent', 'ancien', 'differences', 'ecart']), $ancien (bool : dernier audit de plus d'un an), $flash
 */
$pageTitle   = $lieu->getNom();
$currentPage = 'lieux';
$score = $lieu->getScoreAccessibilite();
$couleurs = ['a_faire' => '#94a3b8', 'planifiee' => '#38bdf8', 'en_cours' => '#f59e0b', 'terminee' => '#16a34a'];
$badges = ['a_faire' => 'secondary', 'planifiee' => 'info', 'en_cours' => 'warning', 'terminee' => 'success'];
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
    <section class="section pt-4">
      <div class="container">
        <?= bandeauFlash($flash) ?>
        <nav aria-label="Fil d’Ariane" class="small mb-3"><a href="index.php?page=lieux">Lieux de soin</a> › <?= e($lieu->getNom()) ?></nav>

        <!-- En-tête : score global -->
        <div class="sanad-card mb-4">
          <div class="d-flex flex-wrap align-items-center gap-4">
            <div class="sn-score-rond" style="--p: <?= $score !== null ? (int) round($score * 20) : 0 ?>" role="img" aria-label="Score d’accessibilité <?= $score !== null ? e(nombre($score, 1)) . ' sur 5' : 'non disponible' ?>">
              <div><div><strong><?= $score !== null ? e(nombre($score, 1)) : '—' ?></strong><br><small class="text-body-secondary">/ 5</small></div></div>
            </div>
            <div class="flex-grow-1">
              <h1 class="h2 mb-1"><?= e($lieu->getNom()) ?></h1>
              <p class="text-body-secondary mb-2"><i class="bi bi-geo-alt"></i> <?= e($lieu->getAdresse() . ', ' . $lieu->getVille()) ?></p>
              <div class="d-flex flex-wrap gap-2">
                <span class="sn-pill"><i class="bi bi-clipboard2-check"></i> <?= count($audits) ?> audit(s) validé(s)</span>
                <?php if ($dernier): ?><span class="sn-pill"><i class="bi bi-calendar-check"></i> Dernière visite : <?= e(dateFr($dernier->getDateAudit())) ?></span><?php endif; ?>
                <?php if ($dernier && $dernier->getNoteAccueil()): ?><span class="sn-pill"><i class="bi bi-star-fill text-warning"></i> Accueil <?= (int) $dernier->getNoteAccueil() ?>/5</span><?php endif; ?>
                <?php if ($lieu->estAReverifier()): ?><span class="badge rounded-pill text-bg-warning">Travaux terminés : contre-audit en attente</span><?php endif; ?>
                <?php if ($ancien): ?><span class="badge rounded-pill text-bg-info">Dernier audit de plus d’un an : à revérifier</span><?php endif; ?>
              </div>
            </div>
            <a class="sn-btn sn-btn-ghost" href="index.php?page=lieu-rapport&amp;id=<?= (int) $lieu->getId() ?>"><i class="bi bi-printer"></i> Rapport PDF</a>
            <?php if (AuthController::hasRole('ambassadeur', 'admin')): ?>
              <a class="sn-btn sn-btn-primary" href="index.php?page=audits&amp;lieu=<?= (int) $lieu->getId() ?>#formAudit"><i class="bi bi-clipboard2-check"></i> Auditer ce lieu</a>
            <?php endif; ?>
          </div>
        </div>

        <div class="row g-4">
          <!-- Détail par catégorie -->
          <div class="col-lg-7">
            <div class="sanad-card h-100">
              <h2 class="h5">Accessibilité par catégorie</h2>
              <?php if (!$dernier): ?>
                <p class="text-body-secondary mb-0">Ce lieu n’a pas encore été audité par un ambassadeur.</p>
              <?php else: ?>
                <p class="small text-body-secondary">D’après l’audit validé du <?= e(dateFr($dernier->getDateAudit())) ?><?= $dernier->getLargeurPorte() ? ' · porte mesurée à ' . (int) $dernier->getLargeurPorte() . ' cm' : '' ?><?= $dernier->getNbMarches() !== null ? ' · ' . (int) $dernier->getNbMarches() . ' marche(s)' : '' ?>.</p>
                <div class="accordion" id="categories">
                  <?php $k = 0; foreach ($categories as $nom => $cat): $k++; ?>
                    <div class="mb-3">
                      <div class="d-flex justify-content-between small fw-semibold"><span><?= e($nom) ?></span><span><?= (int) $cat['taux'] ?> %</span></div>
                      <div class="sn-barre mt-1 mb-2"><span style="width: <?= (int) $cat['taux'] ?>%"></span></div>
                      <div class="row">
                        <?php foreach ($cat['criteres'] as $c => $info): ?>
                          <div class="col-sm-6 sn-critere-ligne"><i class="bi <?= $info['ok'] ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>" aria-hidden="true"></i><span><?= e($info['libelle']) ?><span class="visually-hidden"> : <?= $info['ok'] ? 'oui' : 'non' ?></span></span></div>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <?php if ($dernier->getPhoto() !== ''): ?>
                  <img src="index.php?page=photo-audit&amp;id=<?= (int) $dernier->getId() ?>" alt="Photo prise lors de l’audit" class="img-fluid rounded-4 mt-2">
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>

          <!-- Plan de travaux -->
          <div class="col-lg-5">
            <div class="sanad-card mb-4">
              <h2 class="h5"><i class="bi bi-tools"></i> Plan de travaux</h2>
              <?php if (!$travaux): ?>
                <p class="text-body-secondary mb-0">Aucun travail prévu pour ce lieu.</p>
              <?php else: ?>
                <div class="d-flex justify-content-between small"><span>Avancement</span><strong><?= (int) $avancement ?> %</strong></div>
                <div class="sn-barre mt-1 mb-3"><span style="width: <?= (int) $avancement ?>%"></span></div>
                <?php foreach ($travaux as $t): ?>
                  <div class="sn-intervention">
                    <span class="sn-statut-pastille" style="background: <?= e($couleurs[$t->getStatut()] ?? '#94a3b8') ?>"></span>
                    <div class="flex-grow-1">
                      <strong class="d-block"><?= e($t->getTitre()) ?></strong>
                      <small class="text-body-secondary"><?= e($t->getLibelleType()) ?>
                        <?= $t->getStatut() === 'terminee' && $t->getDateRealisation() ? ' · fait le ' . e(dateFr($t->getDateRealisation())) : '' ?>
                        <?= $t->getStatut() !== 'terminee' && $t->getDatePrevue() ? ' · prévu le ' . e(dateFr($t->getDatePrevue())) : '' ?></small>
                    </div>
                    <span class="badge rounded-pill align-self-start text-bg-<?= e($badges[$t->getStatut()] ?? 'secondary') ?>"><?= e($t->getLibelleStatut()) ?></span>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <?php if ($comparaison): $ec = $comparaison['ecart']; ?>
              <div class="sanad-card mb-4">
                <h2 class="h5"><i class="bi bi-arrow-repeat"></i> Ce qui a changé</h2>
                <p class="small text-body-secondary">Audit du <?= e(dateFr($comparaison['recent']->getDateAudit())) ?> comparé à celui du <?= e(dateFr($comparaison['ancien']->getDateAudit())) ?></p>
                <p class="mb-2">Score : <?= e(nombre($comparaison['ancien']->score(), 1)) ?> → <strong><?= e(nombre($comparaison['recent']->score(), 1)) ?></strong> / 5
                  <span class="badge rounded-pill text-bg-<?= $ec > 0 ? 'success' : ($ec < 0 ? 'danger' : 'secondary') ?>"><?= $ec > 0 ? '+' : '' ?><?= e(nombre($ec, 1)) ?></span></p>
                <?php if (!$comparaison['differences']): ?>
                  <p class="small text-body-secondary mb-0">Aucun critère n’a changé entre les deux visites.</p>
                <?php endif; ?>
                <?php foreach ($comparaison['differences'] as $c => $d): ?>
                  <div class="sn-diff">
                    <?php if ($d['apres']): ?><i class="bi bi-arrow-up mieux" aria-hidden="true"></i><span><?= e(Audit::CRITERES[$c]) ?> <span class="mieux fw-semibold">ajouté</span></span>
                    <?php else: ?><i class="bi bi-arrow-down moins" aria-hidden="true"></i><span><?= e(Audit::CRITERES[$c]) ?> <span class="moins fw-semibold">n’est plus constaté</span></span><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="sanad-card">
              <h2 class="h5">Historique des audits</h2>
              <?php if (!$audits): ?><p class="text-body-secondary mb-0">Aucun audit validé.</p><?php endif; ?>
              <?php foreach ($audits as $x): $a = $x['audit']; ?>
                <div class="py-2 border-bottom">
                  <div class="d-flex justify-content-between"><strong><?= e(dateFr($a->getDateAudit())) ?></strong><span><?= e(nombre($a->score(), 1)) ?> / 5</span></div>
                  <small class="text-body-secondary">par <?= e($x['ambassadeur']) ?>, ambassadeur·rice</small>
                  <p class="small mb-0 mt-1"><?= e($a->getCommentaire()) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
