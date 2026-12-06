<?php
/** Espace pro · compte en attente de vérification (ou refusé). Variables : $pro, $flash */
$pageTitle = 'Vérification en cours';
$currentPage = 'pro-tableau';
$etat = $pro->getEtatVerification();
$titrePro = $etat === 'refuse' ? 'Inscription à compléter' : 'Vérification en cours';
$sousTitrePro = 'Bienvenue ' . $pro->getNomComplet() . ' !';
require __DIR__ . '/includes/pro_debut.php';
?>
<div class="sanad-card text-center p-5">
  <?php if ($etat === 'refuse'): ?>
    <i class="bi bi-exclamation-octagon text-danger" style="font-size:3rem"></i>
    <h2 class="h4 mt-3">Votre carte professionnelle n’a pas pu être validée</h2>
    <p class="text-body-secondary">Motif indiqué par l’équipe Sanad : <strong><?= e($pro->getMotifRefus()) ?></strong></p>
    <p class="text-body-secondary mb-0">Écrivez-nous à contact@sanad.tn avec une photo lisible de votre carte.</p>
  <?php else: ?>
    <div class="sn-loader justify-content-center mb-3"><span></span><span></span><span></span></div>
    <h2 class="h4">Nous vérifions votre carte professionnelle</h2>
    <p class="text-body-secondary">Cela prend en général moins de 48 heures. Dès la validation, votre cabinet apparaîtra sur la carte et vous pourrez recevoir des demandes de rendez-vous.</p>
    <p class="text-body-secondary mb-4">En attendant, vous pouvez déjà préparer votre espace :</p>
    <div class="d-flex flex-wrap gap-2 justify-content-center">
      <a href="index.php?page=pro/cabinet" class="sn-btn sn-btn-primary"><i class="bi bi-geo-alt"></i> Compléter mon cabinet</a>
      <a href="index.php?page=pro/taches" class="sn-btn sn-btn-light"><i class="bi bi-check2-square"></i> Mes tâches</a>
      <a href="index.php?page=securite" class="sn-btn sn-btn-light"><i class="bi bi-fingerprint"></i> Activer Face ID</a>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/pro_fin.php'; ?>
