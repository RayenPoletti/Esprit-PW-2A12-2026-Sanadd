<?php
/** Espace pro · mon cabinet. Variables : $old, $erreurs, $pro (Professionnel), $cabinet (ligne), $nbDemandes, $csrfToken, $flash */
$pageTitle = 'Mon cabinet';
$currentPage = 'pro-cabinet';
$titrePro = 'Mon cabinet';
$sousTitrePro = 'Ces informations sont affichées aux patients sur la page Professionnels et sur la carte.';
require __DIR__ . '/includes/pro_debut.php';
$etat = $pro->getEtatVerification();
?>
<div class="row g-4">
  <div class="col-xl-8">
    <form class="sanad-card" action="index.php?page=pro/cabinet" method="post" data-validate novalidate>
      <?= champCsrf($csrfToken) ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="specialite">Spécialité *</label>
          <select class="form-select<?= invalide($erreurs, 'specialite') ?>" id="specialite" name="specialite" data-label="La spécialité" data-required>
            <?php foreach (Professionnel::SPECIALITES as $s): ?><option<?= ($old['specialite'] ?? '') === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
          </select>
          <?= zoneErreur($erreurs, 'specialite') ?>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="telephone">Téléphone *</label>
          <input type="tel" class="form-control<?= invalide($erreurs, 'telephone') ?>" id="telephone" name="telephone" value="<?= e($old['telephone'] ?? '') ?>" data-label="Le téléphone" data-required data-rule="telephone">
          <?= zoneErreur($erreurs, 'telephone') ?>
        </div>
        <div class="col-12">
          <label class="form-label" for="description">Présentation</label>
          <textarea class="form-control<?= invalide($erreurs, 'description') ?>" id="description" name="description" rows="3" data-label="La présentation" data-maxlength="500"><?= e($old['description'] ?? '') ?></textarea>
          <?= zoneErreur($erreurs, 'description') ?>
        </div>
        <div class="col-md-8">
          <label class="form-label" for="adresse">Adresse *</label>
          <input class="form-control<?= invalide($erreurs, 'adresse') ?>" id="adresse" name="adresse" value="<?= e($old['adresse'] ?? '') ?>" data-label="L’adresse" data-required data-minlength="5" data-maxlength="200">
          <?= zoneErreur($erreurs, 'adresse') ?>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="ville">Ville *</label>
          <input class="form-control<?= invalide($erreurs, 'ville') ?>" id="ville" name="ville" value="<?= e($old['ville'] ?? '') ?>" data-label="La ville" data-required data-rule="nom">
          <?= zoneErreur($erreurs, 'ville') ?>
        </div>
        <div class="col-12">
          <span class="form-label d-block">Emplacement * <small class="text-body-secondary fw-normal">— cliquez sur la carte ou déplacez le marqueur</small></span>
          <div class="sn-carte petite" id="carteCabinet"><div class="sn-carte-vide">Chargement de la carte…</div></div>
          <div class="row g-2 mt-1">
            <div class="col-6"><label class="visually-hidden" for="latitude">Latitude</label>
              <input class="form-control form-control-sm<?= invalide($erreurs, 'latitude') ?>" id="latitude" name="latitude" value="<?= e($old['latitude'] ?? '') ?>" inputmode="decimal" data-label="La latitude" data-required data-rule="decimal"><?= zoneErreur($erreurs, 'latitude') ?></div>
            <div class="col-6"><label class="visually-hidden" for="longitude">Longitude</label>
              <input class="form-control form-control-sm<?= invalide($erreurs, 'longitude') ?>" id="longitude" name="longitude" value="<?= e($old['longitude'] ?? '') ?>" inputmode="decimal" data-label="La longitude" data-required data-rule="decimal"><?= zoneErreur($erreurs, 'longitude') ?></div>
          </div>
        </div>
      </div>
      <div class="mt-4"><button type="submit" class="sn-btn sn-btn-primary"><i class="bi bi-save"></i> Enregistrer</button></div>
    </form>
  </div>
  <div class="col-xl-4">
    <div class="sanad-card mb-4">
      <h2 class="h6 text-uppercase text-body-secondary">Vérification</h2>
      <?php if ($etat === 'valide'): ?>
        <p class="mb-0"><span class="badge text-bg-success"><i class="bi bi-patch-check"></i> Vérifié</span> Votre profil est visible par les patients.</p>
      <?php elseif ($etat === 'refuse'): ?>
        <p class="mb-0"><span class="badge text-bg-danger">Refusé</span> <?= e($pro->getMotifRefus()) ?></p>
      <?php else: ?>
        <p class="mb-0"><span class="badge text-bg-warning">En cours</span> Notre équipe vérifie votre carte professionnelle.</p>
      <?php endif; ?>
      <p class="small text-body-secondary mt-2 mb-0">N° d’Ordre : <?= e($pro->getNumeroOrdre() ?: '—') ?></p>
    </div>
    <?php if ($pro->getCarteProfessionnelle() !== ''): ?>
      <div class="sanad-card">
        <h2 class="h6 text-uppercase text-body-secondary">Carte envoyée</h2>
        <img src="index.php?page=carte-pro&amp;id=<?= (int) $pro->getId() ?>" alt="Ma carte professionnelle" class="img-fluid rounded-3">
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/pro_fin.php'; ?>
