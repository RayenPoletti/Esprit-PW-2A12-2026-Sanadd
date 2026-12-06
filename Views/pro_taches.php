<?php
/** Espace pro · tâches. Variables : $taches (Tache[]), $erreurs, $old, $pro, $nbDemandes, $csrfToken, $flash */
$pageTitle = 'Mes tâches';
$currentPage = 'pro-taches';
$titrePro = 'Tâches';
$sousTitrePro = 'Rappels, commandes, appels : tout ce qu’il ne faut pas oublier.';
require __DIR__ . '/includes/pro_debut.php';
$restantes = count(array_filter($taches, fn($t) => !$t->isFaite()));
?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="sanad-card">
      <h2 class="h5">Nouvelle tâche</h2>
      <form action="index.php?page=pro/tache-ajouter" method="post" data-validate novalidate>
        <?= champCsrf($csrfToken) ?>
        <div class="mb-3">
          <label class="form-label" for="titre">Titre *</label>
          <input class="form-control<?= invalide($erreurs, 'titre') ?>" id="titre" name="titre" value="<?= e($old['titre']) ?>" placeholder="Ex. : rappeler M. Mejri" data-label="Le titre" data-required data-minlength="3" data-maxlength="120">
          <?= zoneErreur($erreurs, 'titre') ?>
        </div>
        <div class="row g-2">
          <div class="col-7">
            <label class="form-label" for="echeance">Échéance</label>
            <input type="date" class="form-control<?= invalide($erreurs, 'echeance') ?>" id="echeance" name="echeance" value="<?= e($old['echeance']) ?>" min="<?= date('Y-m-d') ?>" data-label="L’échéance">
            <?= zoneErreur($erreurs, 'echeance') ?>
          </div>
          <div class="col-5">
            <label class="form-label" for="priorite">Priorité</label>
            <select class="form-select<?= invalide($erreurs, 'priorite') ?>" id="priorite" name="priorite">
              <?php foreach (Tache::PRIORITES as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $old['priorite'] === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
            </select>
            <?= zoneErreur($erreurs, 'priorite') ?>
          </div>
        </div>
        <div class="d-grid mt-3"><button type="submit" class="sn-btn sn-btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</button></div>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="sanad-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 mb-0">Ma liste</h2>
        <span class="sn-pill" data-restantes><?= (int) $restantes ?> à faire</span>
      </div>
      <?php if (!$taches): ?><p class="text-body-secondary mb-0 py-3">Aucune tâche. Ajoutez-en une à gauche.</p><?php endif; ?>
      <?php foreach ($taches as $t): ?>
        <div class="sn-tache<?= $t->isFaite() ? ' faite' : '' ?>">
          <form action="index.php?page=pro/tache-basculer" method="post" class="js-tache">
            <?= champCsrf($csrfToken) ?>
            <input type="hidden" name="id" value="<?= (int) $t->getId() ?>">
            <button type="submit" class="sn-coche" aria-pressed="<?= $t->isFaite() ? 'true' : 'false' ?>" aria-label="Marquer « <?= e($t->getTitre()) ?> » comme <?= $t->isFaite() ? 'à faire' : 'faite' ?>"><i class="bi bi-check-lg"></i></button>
          </form>
          <span class="sn-priorite <?= e($t->getPriorite()) ?>" title="Priorité <?= e(Tache::PRIORITES[$t->getPriorite()] ?? '') ?>"></span>
          <div class="flex-grow-1">
            <span class="sn-tache-titre"><?= e($t->getTitre()) ?></span>
            <?php if ($t->getEcheance()): ?><div class="small <?= $t->estEnRetard() ? 'text-danger fw-semibold' : 'text-body-secondary' ?>"><i class="bi bi-clock"></i> <?= $t->estEnRetard() ? 'En retard · ' : '' ?><?= e(dateFr($t->getEcheance())) ?></div><?php endif; ?>
          </div>
          <form action="index.php?page=pro/tache-supprimer" method="post" data-confirm="Supprimer cette tâche ?">
            <?= champCsrf($csrfToken) ?>
            <input type="hidden" name="id" value="<?= (int) $t->getId() ?>">
            <button type="submit" class="btn btn-sm btn-link text-danger" aria-label="Supprimer « <?= e($t->getTitre()) ?> »"><i class="bi bi-trash"></i></button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/pro_fin.php'; ?>
