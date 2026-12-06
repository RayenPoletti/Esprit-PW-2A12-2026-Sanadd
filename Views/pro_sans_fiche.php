<?php
/** Espace pro · compte « professionnel » sans fiche (créé par l'administrateur). Variables : $flash */
$pageTitle = 'Espace professionnel';
$currentPage = 'pro-tableau';
$titrePro = 'Espace professionnel';
$sousTitrePro = 'Votre compte n’est relié à aucune fiche professionnelle.';
require __DIR__ . '/includes/pro_debut.php';
?>
<div class="sanad-card text-center p-5">
  <i class="bi bi-person-badge" style="font-size:3rem"></i>
  <h2 class="h4 mt-3">Fiche professionnelle introuvable</h2>
  <p class="text-body-secondary mb-0">Demandez à l’administrateur de relier votre compte à votre fiche, ou écrivez à contact@sanad.tn.</p>
</div>
<?php require __DIR__ . '/includes/pro_fin.php'; ?>
