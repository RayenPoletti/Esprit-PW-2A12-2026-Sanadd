<?php
/** Espace pro · tableau de bord. Variables : $kpi, $demandes, $prochains, $taches, $pro, $nbDemandes, $csrfToken, $flash */
$pageTitle = 'Espace professionnel';
$currentPage = 'pro-tableau';
$titrePro = 'Bonjour, ' . $pro->getNomComplet();
$sousTitrePro = 'Voici votre journée du ' . date('d/m/Y') . '.';
$actionsPro = '<a href="index.php?page=pro/agenda" class="sn-btn sn-btn-light"><i class="bi bi-calendar-week"></i> Voir l’agenda</a>';
require __DIR__ . '/includes/pro_debut.php';
$cartes = [
    ['bi-hourglass-split', $kpi['attente'], 'demandes à traiter', 'index.php?page=pro/rendezvous'],
    ['bi-calendar-day', $kpi['aujourdhui'], 'rendez-vous aujourd’hui', 'index.php?page=pro/agenda'],
    ['bi-calendar-range', $kpi['semaine'], 'confirmés sur 7 jours', 'index.php?page=pro/rendezvous&onglet=avenir'],
    ['bi-people', $kpi['patients'], 'patients suivis', 'index.php?page=patients'],
];
?>
<div class="row g-3 mb-4">
  <?php foreach ($cartes as [$icone, $valeur, $libelle, $lien]): ?>
    <div class="col-sm-6 col-xl-3">
      <a href="<?= e($lien) ?>" class="sanad-card sn-card-hover sn-kpi d-flex h-100 text-decoration-none">
        <span class="sn-icone"><i class="bi <?= e($icone) ?>"></i></span>
        <div><strong data-compteur="<?= (int) $valeur ?>"><?= (int) $valeur ?></strong><span><?= e($libelle) ?></span></div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="sanad-card h-100">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 mb-0"><i class="bi bi-inbox text-warning"></i> Demandes à traiter</h2>
        <a href="index.php?page=pro/rendezvous" class="small">Tout voir</a>
      </div>
      <div id="listeDemandes">
        <?php foreach ($demandes as $r): $retour = 'tableau'; require __DIR__ . '/includes/pro_rdv.php'; endforeach; ?>
      </div>
      <p class="text-body-secondary mb-0 py-3" data-vide <?= $demandes ? 'hidden' : '' ?>><i class="bi bi-emoji-smile"></i> Aucune demande en attente. Bravo !</p>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="sanad-card mb-4">
      <h2 class="h5"><i class="bi bi-calendar-check text-success"></i> Prochains rendez-vous</h2>
      <?php if (!$prochains): ?><p class="text-body-secondary mb-0">Aucun rendez-vous confirmé à venir.</p><?php endif; ?>
      <?php foreach ($prochains as $r): ?>
        <div class="d-flex gap-3 py-2 border-bottom">
          <div class="text-center" style="min-width:58px"><strong class="d-block"><?= e(date('d/m', strtotime($r['dateHeure']))) ?></strong><small class="text-body-secondary"><?= e(date('H:i', strtotime($r['dateHeure']))) ?></small></div>
          <div><strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong><div class="small text-body-secondary"><?= e($r['motif']) ?></div>
            <?php foreach ($r['besoins'] as $b): ?><span class="badge rounded-pill sanad-chip me-1"><?= e($b) ?></span><?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="sanad-card">
      <div class="d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0"><i class="bi bi-check2-square text-primary"></i> Tâches (<?= (int) $kpi['taches'] ?>)</h2>
        <a href="index.php?page=pro/taches" class="small">Gérer</a>
      </div>
      <?php if (!$taches): ?><p class="text-body-secondary mt-2 mb-0">Rien à faire pour le moment.</p><?php endif; ?>
      <?php foreach ($taches as $t): ?>
        <div class="sn-tache">
          <span class="sn-priorite <?= e($t->getPriorite()) ?>" title="Priorité <?= e(Tache::PRIORITES[$t->getPriorite()] ?? '') ?>"></span>
          <span class="sn-tache-titre flex-grow-1"><?= e($t->getTitre()) ?></span>
          <?php if ($t->getEcheance()): ?><small class="<?= $t->estEnRetard() ? 'text-danger fw-semibold' : 'text-body-secondary' ?>"><?= e(dateFr($t->getEcheance())) ?></small><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/pro_fin.php'; ?>
