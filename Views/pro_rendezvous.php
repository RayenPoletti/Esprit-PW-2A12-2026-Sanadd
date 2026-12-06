<?php
/** Espace pro · rendez-vous. Variables : $onglet, $liste, $pro, $nbDemandes, $csrfToken, $flash */
$pageTitle = 'Mes rendez-vous';
$currentPage = 'pro-rendezvous';
$titrePro = 'Rendez-vous';
$sousTitrePro = 'Acceptez ou refusez les demandes ; le passeport du patient vous aide à préparer sa venue.';
require __DIR__ . '/includes/pro_debut.php';
$onglets = ['attente' => 'À traiter', 'avenir' => 'À venir', 'passes' => 'Passés', 'tous' => 'Tous'];
?>
<div class="sanad-card">
  <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-3">
    <nav class="sn-onglets" aria-label="Filtrer les rendez-vous">
      <?php foreach ($onglets as $cle => $libelle): ?>
        <a href="index.php?page=pro/rendezvous&amp;onglet=<?= e($cle) ?>" class="<?= $onglet === $cle ? 'active' : '' ?>"><?= e($libelle) ?><?= $cle === 'attente' && $nbDemandes ? ' (' . (int) $nbDemandes . ')' : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <form class="sn-recherche flex-grow-1" style="max-width:320px" role="search">
      <i class="bi bi-search" aria-hidden="true"></i>
      <label class="visually-hidden" for="filtreRdv">Rechercher un patient ou un motif</label>
      <input type="search" class="form-control" id="filtreRdv" placeholder="Patient, motif, date…" data-filtre="#listeRdv" autocomplete="off">
    </form>
  </div>
  <p class="small text-body-secondary mb-1" data-filtre-compteur="#listeRdv"></p>
  <div id="listeRdv">
    <?php foreach ($liste as $r): $retour = 'rendezvous'; require __DIR__ . '/includes/pro_rdv.php'; endforeach; ?>
  </div>
  <p class="text-body-secondary text-center py-4 mb-0" data-filtre-vide="#listeRdv" data-vide hidden><i class="bi bi-calendar-x fs-3 d-block mb-2"></i>Aucun rendez-vous ici.</p>
</div>
<?php require __DIR__ . '/includes/pro_fin.php'; ?>
