<?php
/** Espace pro · agenda de la semaine. Variables : $lundi, $grille, $creneaux, $precedente, $suivante, $pro, $nbDemandes, $flash */
$pageTitle = 'Agenda';
$currentPage = 'pro-agenda';
$titrePro = 'Agenda';
$sousTitrePro = 'Semaine du ' . date('d/m', $lundi) . ' au ' . date('d/m/Y', strtotime('+6 days', $lundi));
$actionsPro = '<div class="d-flex gap-2"><a class="sn-btn sn-btn-light sn-btn-sm" href="index.php?page=pro/agenda&amp;semaine=' . e($precedente) . '"><i class="bi bi-chevron-left"></i> Précédente</a>'
    . '<a class="sn-btn sn-btn-light sn-btn-sm" href="index.php?page=pro/agenda">Cette semaine</a>'
    . '<a class="sn-btn sn-btn-light sn-btn-sm" href="index.php?page=pro/agenda&amp;semaine=' . e($suivante) . '">Suivante <i class="bi bi-chevron-right"></i></a></div>';
require __DIR__ . '/includes/pro_debut.php';
$jours = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
?>
<div class="sanad-card">
  <div class="d-flex gap-3 small mb-3">
    <span><span class="sn-priorite d-inline-block" style="background:#0d9488"></span> Confirmé</span>
    <span><span class="sn-priorite d-inline-block" style="background:#f97362"></span> En attente</span>
  </div>
  <div class="sn-agenda" role="table" aria-label="Agenda de la semaine">
    <div></div>
    <?php for ($i = 0; $i < 7; $i++): $j = strtotime("+$i days", $lundi); ?>
      <div class="entete<?= date('Y-m-d', $j) === date('Y-m-d') ? ' aujourdhui' : '' ?>" role="columnheader"><?= e($jours[$i]) ?> <?= date('d/m', $j) ?></div>
    <?php endfor; ?>
    <?php foreach ($creneaux as $heure): ?>
      <div class="heure" role="rowheader"><?= e($heure) ?></div>
      <?php for ($i = 0; $i < 7; $i++): $date = date('Y-m-d', strtotime("+$i days", $lundi)); ?>
        <div class="case" role="cell">
          <?php foreach ($grille[$date][$heure] ?? [] as $r): ?>
            <a href="index.php?page=pro/rendezvous&amp;onglet=<?= $r['statut'] === 'en_attente' ? 'attente' : 'avenir' ?>" class="creneau d-block text-decoration-none<?= $r['statut'] === 'en_attente' ? ' attente' : '' ?>" title="<?= e($r['motif']) ?>">
              <?= e($r['prenom'] . ' ' . mb_substr($r['nom'], 0, 1) . '.') ?><br><span class="fw-normal"><?= e(mb_strimwidth($r['motif'], 0, 22, '…')) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/pro_fin.php'; ?>
