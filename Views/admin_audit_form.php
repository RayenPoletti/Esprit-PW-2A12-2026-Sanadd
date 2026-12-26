<?php
/**
 * Ajouter / Modifier un audit · Module 1 · Rayen Poletti
 * Variables : $audit (?Audit), $old, $criteres (critère => bool), $erreurs, $lieux, $ambassadeurs, $csrfToken
 */
$titre  = $audit ? 'Modifier un audit' : 'Ajouter un audit';
$action = $audit ? 'index.php?page=admin/audit-edit&id=' . (int) $audit->getId() : 'index.php?page=admin/audit-form';
$notes  = ['1' => '1 · très mauvais', '2' => '2 · mauvais', '3' => '3 · correct', '4' => '4 · bon', '5' => '5 · excellent'];
?>
<?= filAriane($titre, ['Audits' => 'index.php?page=admin/audits']) ?>
<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <div class="px-5 py-4 sm:px-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($titre) ?></h3>
    <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">Module 1 · Rayen Poletti · Grille de <?= count(Audit::CRITERES) ?> critères en <?= count(Audit::CATEGORIES) ?> catégories. Les critères marqués ★ sont indispensables (poids 3).</p>
  </div>
  <form action="<?= e($action) ?>" method="post" data-validate novalidate class="border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
    <?php if (isset($erreurs['_form'])): ?><?= bandeauFlash(['type' => 'danger', 'message' => $erreurs['_form']]) ?><?php endif; ?>
    <div class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
      <?= champListe($erreurs, $old, 'lieuId', 'Lieu audité *', $lieux, 'data-label="Le lieu" data-required') ?>
      <?= champListe($erreurs, $old, 'utilisateurId', 'Ambassadeur *', $ambassadeurs, 'data-label="L’ambassadeur" data-required') ?>
      <?= champ($erreurs, $old, 'dateAudit', 'Date de l’audit *', 'max="' . date('Y-m-d') . '" data-label="La date de l’audit" data-required data-rule="date-passee"', 'date') ?>
      <?= champListe($erreurs, $old, 'statut', 'Statut *', Audit::STATUTS, 'data-label="Le statut" data-required', '', '') ?>
    </div>
    <?php foreach (Audit::CATEGORIES as $categorie => $criteresCat): ?>
      <fieldset class="mb-4 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
        <legend class="px-2 text-sm font-semibold text-gray-800 dark:text-white/90"><?= e($categorie) ?></legend>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <?php foreach ($criteresCat as $cle => $libelle): ?><?= caseCochee('criteres[]', $libelle . (Audit::POIDS[$cle] === 3 ? ' ★' : ''), $criteres[$cle], $cle) ?><?php endforeach; ?>
        </div>
      </fieldset>
    <?php endforeach; ?>
    <div class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-3">
      <?= champ($erreurs, $old, 'largeurPorte', 'Largeur de la porte (cm)', 'min="40" max="250" data-label="La largeur de la porte" data-rule="entier" data-min="40" data-max="250"', 'number') ?>
      <?= champ($erreurs, $old, 'nbMarches', 'Marches à l’entrée', 'min="0" max="30" data-label="Le nombre de marches" data-rule="entier" data-min="0" data-max="30"', 'number') ?>
      <?= champListe($erreurs, $old, 'noteAccueil', 'Qualité de l’accueil', $notes, 'data-label="La note de l’accueil"', '', 'Non notée') ?>
      <?= champZone($erreurs, $old, 'commentaire', 'Commentaire *', 'placeholder="Ce qui a été constaté sur place…" data-label="Le commentaire" data-required data-minlength="10" data-maxlength="1000"', 'sm:col-span-3') ?>
    </div>
    <?php if ($audit && $audit->getPhoto() !== ''): ?>
      <p class="mt-2 text-theme-sm text-gray-600 dark:text-gray-400">Photo envoyée par l’ambassadeur :</p>
      <img src="index.php?page=photo-audit&amp;id=<?= (int) $audit->getId() ?>" alt="Photo de l’audit" class="mt-2 max-h-56 rounded-xl border border-gray-200 dark:border-gray-800">
    <?php endif; ?>
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600"><?= $audit ? 'Enregistrer les modifications' : 'Ajouter l’audit' ?></button>
      <a href="index.php?page=admin/audits" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">Annuler</a>
    </div>
  </form>
</div>
