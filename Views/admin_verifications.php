<?php
/**
 * Vérification des professionnels · Module 2 · Aziz Kouki
 * Variables : $demandes (lignes professionnel + lieu + utilisateur), $filtre, $compteurs, $csrfToken, $flash
 */
$onglets = ['attente' => 'En attente', 'refuse' => 'Refusées', 'valide' => 'Validées'];
?>
<?= filAriane('Vérification des professionnels') ?>
<?= bandeauFlash($flash) ?>
<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <div class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
    <div>
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Vérification des professionnels</h3>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">Comparez la carte professionnelle au nom et au n° d’Ordre déclarés avant de valider · Module 2 · Aziz Kouki</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($onglets as $cle => $libelle): ?>
        <a href="index.php?page=admin/verifications&amp;statut=<?= e($cle) ?>"
           class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-theme-sm font-medium <?= $filtre === $cle ? 'border-brand-500 bg-brand-500 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300' ?>">
          <?= e($libelle) ?> <span class="rounded-full bg-white/20 px-2 text-theme-xs"><?= (int) ($compteurs[$cle] ?? 0) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="grid gap-5 border-t border-gray-100 p-5 sm:p-6 lg:grid-cols-2 dark:border-gray-800">
    <?php if (empty($demandes)): ?>
      <p class="py-10 text-center text-theme-sm text-gray-500 lg:col-span-2 dark:text-gray-400">Aucune demande dans cette catégorie.</p>
    <?php endif; ?>
    <?php foreach ($demandes as $d): ?>
      <article class="rounded-2xl border border-gray-200 p-5 dark:border-gray-800">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">Dr <?= e($d['prenom'] . ' ' . $d['nom']) ?></h4>
            <p class="text-theme-sm text-gray-500 dark:text-gray-400"><?= e($d['specialite']) ?> · inscrit(e) le <?= e(dateFr($d['dateInscription'])) ?></p>
          </div>
          <?= (int) $d['valide'] === 1 ? badge('Validé', 'vert') : ($d['motifRefus'] !== '' ? badge('Refusé', 'rouge') : badge('À vérifier', 'orange')) ?>
        </div>
        <dl class="mt-4 grid grid-cols-3 gap-x-3 gap-y-2 text-theme-sm">
          <dt class="text-gray-500 dark:text-gray-400">N° d’Ordre</dt><dd class="col-span-2 font-medium text-gray-800 dark:text-white/90"><?= e($d['numeroOrdre'] ?: '—') ?></dd>
          <dt class="text-gray-500 dark:text-gray-400">E-mail</dt><dd class="col-span-2 text-gray-800 dark:text-white/90"><?= e($d['email']) ?></dd>
          <dt class="text-gray-500 dark:text-gray-400">Téléphone</dt><dd class="col-span-2 text-gray-800 dark:text-white/90"><?= e($d['telephone']) ?></dd>
          <dt class="text-gray-500 dark:text-gray-400">Cabinet</dt><dd class="col-span-2 text-gray-800 dark:text-white/90"><?= e($d['adresse'] . ', ' . $d['ville']) ?>
            <?php if ($d['latitude'] !== null): ?><a class="ml-1 text-brand-500 hover:underline" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= e($d['latitude']) ?>&amp;mlon=<?= e($d['longitude']) ?>#map=17/<?= e($d['latitude']) ?>/<?= e($d['longitude']) ?>">voir sur la carte</a><?php endif; ?></dd>
          <?php if ($d['motifRefus'] !== ''): ?>
            <dt class="text-gray-500 dark:text-gray-400">Motif du refus</dt><dd class="col-span-2 text-red-600"><?= e($d['motifRefus']) ?></dd>
          <?php endif; ?>
        </dl>
        <?php if ($d['carteProfessionnelle'] !== ''): ?>
          <a href="index.php?page=carte-pro&amp;id=<?= (int) $d['id'] ?>" target="_blank" rel="noopener" class="mt-4 block overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
            <img src="index.php?page=carte-pro&amp;id=<?= (int) $d['id'] ?>" alt="Carte professionnelle de <?= e($d['prenom'] . ' ' . $d['nom']) ?>" class="max-h-56 w-full bg-gray-50 object-contain dark:bg-white/5" loading="lazy">
          </a>
        <?php else: ?>
          <p class="mt-4 rounded-xl bg-gray-50 p-4 text-center text-theme-sm text-gray-500 dark:bg-white/5">Pas de carte envoyée.</p>
        <?php endif; ?>
        <div class="mt-4 flex flex-wrap items-start gap-2">
          <?php if ((int) $d['valide'] !== 1): ?>
            <?= boutonAction('index.php?page=admin/verification-decision', (int) $d['id'], $csrfToken, 'Valider le professionnel', 'succes', '', ['decision' => 'valider']) ?>
          <?php endif; ?>
          <form action="index.php?page=admin/verification-decision" method="post" class="flex flex-1 flex-wrap gap-2" data-validate novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
            <input type="hidden" name="decision" value="refuser">
            <div class="min-w-48 flex-1">
              <label class="sr-only" for="motif-<?= (int) $d['id'] ?>">Motif du refus</label>
              <input id="motif-<?= (int) $d['id'] ?>" name="motif" class="<?= CLASSE_CHAMP ?>" placeholder="Motif du refus (ex. : carte illisible)" data-label="Le motif" data-required data-minlength="5" data-maxlength="255">
              <div class="mt-1 text-theme-xs text-red-600" data-error-for="motif"></div>
            </div>
            <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-red-200 bg-white px-3 text-theme-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:bg-transparent dark:text-red-400">Refuser</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>
