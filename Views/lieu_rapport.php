<?php
/**
 * Rapport d'accessibilité imprimable d'un lieu (enregistrable en PDF via « Imprimer ») · Module 1 · Rayen Poletti
 * Mêmes variables que la fiche lieu.php : $lieu, $audits, $dernier, $categories, $comparaison, $ancien, $travaux, $avancement
 * rapport.js : bouton « Imprimer / PDF » (la CSP du site interdit le JavaScript en ligne).
 */
$score = $lieu->getScoreAccessibilite();
$verdict = $score === null ? 'Non audité' : ($score >= 4 ? 'Très accessible' : ($score >= 2.5 ? 'Partiellement accessible' : 'Peu accessible'));
$manques = $dernier ? $dernier->manquesIndispensables() : [];
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Rapport d’accessibilité · <?= e($lieu->getNom()) ?> · Sanad</title>
  <link href="Views/assets/img/sanad-icon.svg" rel="icon" type="image/svg+xml">
  <link href="Views/assets/lib/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="Views/assets/lib/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="Views/assets/lib/fontawesome-free/css/all.min.css" rel="stylesheet">
  <link href="Views/assets/css/main.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/main.css') ?>" rel="stylesheet">
</head>

<body class="sn-rapport-page">
  <div class="sn-pas-imprimer sn-rapport-barre">
    <a href="index.php?page=lieu&amp;id=<?= (int) $lieu->getId() ?>" class="sn-btn sn-btn-ghost"><i class="bi bi-arrow-left"></i> Retour à la fiche</a>
    <button type="button" class="sn-btn sn-btn-primary" id="btnImprimer"><i class="bi bi-printer"></i> Imprimer / enregistrer en PDF</button>
  </div>

  <main class="sn-rapport" id="contenu">
    <header class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
      <div>
        <p class="text-uppercase small fw-bold text-body-secondary mb-1">Rapport d’accessibilité</p>
        <h1 class="h3 mb-1"><?= e($lieu->getNom()) ?></h1>
        <p class="mb-0"><?= e($lieu->getAdresse() . ', ' . $lieu->getVille()) ?></p>
      </div>
      <div class="text-end">
        <img src="Views/assets/img/sanad-icon.svg" alt="" width="40" height="40">
        <p class="small mb-0 mt-1"><strong>Sanad</strong><br>Édité le <?= e(dateFr(date('Y-m-d'))) ?></p>
      </div>
    </header>

    <section class="row g-3 mb-4">
      <div class="col-4"><div class="sn-rapport-case"><span>Score global</span><strong><?= $score !== null ? e(nombre($score, 1)) . ' / 5' : '—' ?></strong><small><?= e($verdict) ?></small></div></div>
      <div class="col-4"><div class="sn-rapport-case"><span>Audits validés</span><strong><?= count($audits) ?></strong><small><?= $dernier ? 'dernier : ' . e(dateFr($dernier->getDateAudit())) : 'aucun' ?></small></div></div>
      <div class="col-4"><div class="sn-rapport-case"><span>Travaux réalisés</span><strong><?= $avancement !== null ? (int) $avancement . ' %' : '—' ?></strong><small><?= count($travaux) ?> intervention(s)</small></div></div>
    </section>

    <?php if ($lieu->estAReverifier() || $ancien): ?>
      <p class="alert alert-warning py-2 small">
        <?= $lieu->estAReverifier() ? 'Des travaux ont été terminés depuis le dernier audit : un contre-audit est en attente. ' : '' ?>
        <?= $ancien ? 'Le dernier audit validé date de plus d’un an : les informations doivent être revérifiées.' : '' ?>
      </p>
    <?php endif; ?>

    <?php if (!$dernier): ?>
      <p>Ce lieu n’a encore fait l’objet d’aucun audit validé.</p>
    <?php else: ?>
      <h2 class="h5">1. Constat du dernier audit (<?= e(dateFr($dernier->getDateAudit())) ?>)</h2>
      <p class="small">
        <?= $dernier->getLargeurPorte() ? 'Largeur de porte mesurée : ' . (int) $dernier->getLargeurPorte() . ' cm (minimum ' . Audit::LARGEUR_PORTE_MIN . ' cm). ' : '' ?>
        <?= $dernier->getNbMarches() !== null ? 'Marches à l’entrée : ' . (int) $dernier->getNbMarches() . '. ' : '' ?>
        <?= $dernier->getNoteAccueil() ? 'Qualité de l’accueil : ' . (int) $dernier->getNoteAccueil() . '/5.' : '' ?>
      </p>
      <?php if ($manques): ?>
        <p class="small"><strong>Critères indispensables manquants :</strong> <?= e(implode(', ', array_map(fn($c) => Audit::CRITERES[$c], $manques))) ?>.</p>
      <?php else: ?>
        <p class="small"><strong>Tous les critères indispensables au fauteuil roulant sont respectés.</strong></p>
      <?php endif; ?>
      <table class="table table-sm sn-rapport-table">
        <thead><tr><th>Catégorie</th><th>Critères</th><th class="text-end">Taux</th></tr></thead>
        <tbody>
          <?php foreach ($categories as $nom => $cat): ?>
            <tr>
              <td class="fw-semibold"><?= e($nom) ?></td>
              <td><?php foreach ($cat['criteres'] as $info): ?><span class="sn-rapport-critere <?= $info['ok'] ? 'ok' : 'ko' ?>"><?= $info['ok'] ? '✓' : '✗' ?> <?= e($info['libelle']) ?></span><?php endforeach; ?></td>
              <td class="text-end"><?= (int) $cat['taux'] ?> %</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <?php if ($comparaison): ?>
      <h2 class="h5 mt-4">2. Évolution depuis l’audit du <?= e(dateFr($comparaison['ancien']->getDateAudit())) ?></h2>
      <p class="small">Score : <?= e(nombre($comparaison['ancien']->score(), 1)) ?> → <?= e(nombre($comparaison['recent']->score(), 1)) ?> / 5 (<?= $comparaison['ecart'] > 0 ? '+' : '' ?><?= e(nombre($comparaison['ecart'], 1)) ?>).</p>
      <?php if ($comparaison['differences']): ?>
        <ul class="small">
          <?php foreach ($comparaison['differences'] as $c => $d): ?>
            <li><?= e(Audit::CRITERES[$c]) ?> : <?= $d['apres'] ? 'ajouté' : 'n’est plus constaté' ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?><p class="small">Aucun critère n’a changé.</p><?php endif; ?>
    <?php endif; ?>

    <h2 class="h5 mt-4"><?= $comparaison ? '3' : '2' ?>. Plan de travaux</h2>
    <?php if (!$travaux): ?>
      <p class="small">Aucun travail prévu.</p>
    <?php else: ?>
      <table class="table table-sm sn-rapport-table">
        <thead><tr><th>Intervention</th><th>Type</th><th>Statut</th><th class="text-end">Date</th></tr></thead>
        <tbody>
          <?php foreach ($travaux as $t): ?>
            <tr>
              <td><?= e($t->getTitre()) ?></td>
              <td><?= e($t->getLibelleType()) ?></td>
              <td><?= e($t->getLibelleStatut()) ?></td>
              <td class="text-end"><?= e($t->getStatut() === 'terminee' ? dateFr((string) $t->getDateRealisation()) : ($t->getDatePrevue() ? 'prévu ' . dateFr($t->getDatePrevue()) : '—')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <?php if ($audits): ?>
      <h2 class="h5 mt-4"><?= $comparaison ? '4' : '3' ?>. Historique des audits validés</h2>
      <table class="table table-sm sn-rapport-table">
        <thead><tr><th>Date</th><th>Ambassadeur·rice</th><th>Commentaire</th><th class="text-end">Score</th></tr></thead>
        <tbody>
          <?php foreach ($audits as $x): $a = $x['audit']; ?>
            <tr><td><?= e(dateFr($a->getDateAudit())) ?></td><td><?= e($x['ambassadeur']) ?></td><td><?= e($a->getCommentaire()) ?></td><td class="text-end"><?= e(nombre($a->score(), 1)) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <footer class="border-top pt-2 mt-4 small text-body-secondary">
      Score pondéré sur 5 : critères indispensables ×3, importants ×2, utiles ×1. Audits réalisés par des ambassadeurs Sanad et validés par l’équipe.
      · Module 1 · Rayen Poletti
    </footer>
  </main>

<?php foreach ($scriptsPage ?? [] as $script): ?>
<script src="Views/assets/js/<?= e($script) ?>.js"></script>
<?php endforeach; ?>
</body>

</html>
