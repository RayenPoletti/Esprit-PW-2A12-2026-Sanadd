<?php
$titre = $publication ? 'Modifier une publication' : 'Ajouter une publication';
$action = $publication
    ? 'index.php?page=publication-edit&id=' . (int) $publication->getId()
    : 'index.php?page=publication-form';
?>
<?= filAriane($titre, ['Publications' => 'index.php?page=publications']) ?>
<div class="sanad-admin-panel rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <form action="<?= e($action) ?>" method="post" data-validate novalidate class="p-5 sm:p-6">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <?php if (isset($erreurs['_form'])): ?>
      <?= bandeauFlash(['type' => 'danger', 'message' => $erreurs['_form']]) ?>
    <?php endif; ?>
    <div class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
      <?= champ($erreurs, $old, 'titre', 'Titre', 'maxlength="120" data-label="Le titre" data-required data-maxlength="120"') ?>
      <?= champListe($erreurs, $old, 'categorie', 'Catégorie', Publication::CATEGORIES, 'data-label="La catégorie" data-required') ?>
      <?= champListe($erreurs, $old, 'statut', 'Statut', Publication::STATUTS, 'data-label="Le statut" data-required', '', '') ?>
      <?= champZone($erreurs, $old, 'contenu', $typeMedia ? 'Description facultative' : 'Contenu',
          'data-label="Le contenu" data-maxlength="2000"' . ($typeMedia ? '' : ' data-required data-minlength="10"')) ?>
      <?php if ($typeMedia): ?>
        <div class="sanad-admin-media">
          <?php $idMedia = (int) $publication->getId(); require __DIR__ . '/includes/communaute-media.php'; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600">
        <?= $publication ? 'Enregistrer les modifications' : 'Publier' ?>
      </button>
      <a href="index.php?page=publications" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50">Annuler</a>
    </div>
  </form>
</div>
