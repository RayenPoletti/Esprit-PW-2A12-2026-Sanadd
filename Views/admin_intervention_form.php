<?php
/**
 * Ajouter / Modifier une intervention · Module 1 · Rayen Poletti
 * Variables : $intervention (?Intervention), $old, $erreurs, $lieux, $csrfToken
 */
$titre  = $intervention ? 'Modifier une intervention' : 'Ajouter une intervention';
$action = $intervention ? 'index.php?page=admin/intervention-edit&id=' . (int) $intervention->getId() : 'index.php?page=admin/intervention-form';
?>
<?= filAriane($titre, ['Plan de travaux' => 'index.php?page=admin/interventions']) ?>
<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <div class="px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($titre) ?></h3>
    <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">Module 1 · Rayen Poletti · « Planifiée » exige une date prévue ; « Terminée » exige la date de réalisation et déclenche un contre-audit.</p>
  </div>
  <form action="<?= e($action) ?>" method="post" data-validate novalidate class="border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
    <?php if (isset($erreurs['_form'])): ?><?= bandeauFlash(['type' => 'danger', 'message' => $erreurs['_form']]) ?><?php endif; ?>
    <div class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
      <?= champListe($erreurs, $old, 'lieuId', 'Lieu *', $lieux, 'data-label="Le lieu" data-required') ?>
      <?= champListe($erreurs, $old, 'type', 'Type de travaux *', Intervention::TYPES, 'data-label="Le type de travaux" data-required') ?>
      <?= champ($erreurs, $old, 'titre', 'Titre *', 'placeholder="Ex. : installer une rampe d’accès" data-label="Le titre" data-required data-minlength="5" data-maxlength="120"', 'text', 'sm:col-span-2') ?>
      <?= champZone($erreurs, $old, 'description', 'Description *', 'data-label="La description" data-required data-minlength="10" data-maxlength="2000"') ?>
      <?= champListe($erreurs, $old, 'priorite', 'Priorité *', Intervention::PRIORITES, 'data-label="La priorité" data-required', '', '') ?>
      <?= champListe($erreurs, $old, 'statut', 'Statut *', Intervention::STATUTS, 'data-label="Le statut" data-required', '', '') ?>
      <?= champ($erreurs, $old, 'coutEstime', 'Coût estimé (DT)', 'inputmode="decimal" placeholder="Ex. : 1500" data-label="Le coût estimé" data-rule="decimal" data-min="0" data-max="1000000"') ?>
      <?= champ($erreurs, $old, 'prestataire', 'Prestataire', 'placeholder="Entreprise ou association" data-label="Le prestataire" data-maxlength="100"') ?>
      <?= champ($erreurs, $old, 'datePrevue', 'Date prévue', 'data-label="La date prévue"', 'date') ?>
      <?= champ($erreurs, $old, 'dateRealisation', 'Date de réalisation', 'max="' . date('Y-m-d') . '" data-label="La date de réalisation" data-rule="date-passee"', 'date') ?>
    </div>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600"><?= $intervention ? 'Enregistrer les modifications' : 'Ajouter l’intervention' ?></button>
      <a href="index.php?page=admin/interventions" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">Annuler</a>
    </div>
  </form>
</div>
