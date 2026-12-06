<?php
/**
 * Statistiques d'accessibilité · Module 1 · Rayen Poletti
 * Variables : $evolution (labels, scores, nombres), $manques (libellé => % de lieux sans ce critère),
 *             $parVille (ville => score moyen), $budget (type => DT), $kpi
 */
$cartes = [
    ['Lieux enregistrés', (string) $kpi['lieux']],
    ['Lieux audités', (string) $kpi['audites']],
    ['Score moyen', $kpi['moyenne'] !== null ? nombre($kpi['moyenne'], 1) . ' / 5' : '—'],
    ['Accessibles en fauteuil', $kpi['audites'] ? $kpi['accessibles'] . ' / ' . $kpi['audites'] : '—'],
];
?>
<?= filAriane('Statistiques d’accessibilité', ['Audits' => 'index.php?page=admin/audits']) ?>
<div class="mb-5 grid grid-cols-2 gap-4 xl:grid-cols-4">
  <?php foreach ($cartes as [$libelle, $valeur]): ?>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
      <span class="text-theme-sm text-gray-500 dark:text-gray-400"><?= e($libelle) ?></span>
      <p class="mt-2 text-2xl font-bold text-gray-800 dark:text-white/90"><?= e($valeur) ?></p>
    </div>
  <?php endforeach; ?>
</div>
<p class="mb-4 text-theme-sm text-gray-500 dark:text-gray-400">« Accessible en fauteuil » = aucun critère indispensable manquant (rampe, porte de 90 cm, ascenseur, toilettes) au dernier audit validé · Module 1 · Rayen Poletti</p>

<div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
  <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Score moyen des audits par mois</h3>
    <p class="text-theme-sm text-gray-500 dark:text-gray-400">12 derniers mois · audits validés</p>
    <div id="chartEvolution" data-labels="<?= e(json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE)) ?>" data-scores="<?= e(json_encode($evolution['scores'], JSON_UNESCAPED_UNICODE)) ?>" data-nombres="<?= e(json_encode($evolution['nombres'], JSON_UNESCAPED_UNICODE)) ?>"></div>
  </div>
  <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Critères les plus souvent absents</h3>
    <p class="text-theme-sm text-gray-500 dark:text-gray-400">% des lieux audités où le critère manque</p>
    <div id="chartManques" data-labels="<?= e(json_encode(array_keys($manques), JSON_UNESCAPED_UNICODE)) ?>" data-valeurs="<?= e(json_encode(array_values($manques), JSON_UNESCAPED_UNICODE)) ?>"></div>
  </div>
  <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Score moyen par ville</h3>
    <div id="chartVilles" data-labels="<?= e(json_encode(array_keys($parVille), JSON_UNESCAPED_UNICODE)) ?>" data-valeurs="<?= e(json_encode(array_values($parVille), JSON_UNESCAPED_UNICODE)) ?>"></div>
  </div>
  <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Budget des travaux restants</h3>
    <p class="text-theme-sm text-gray-500 dark:text-gray-400">Total : <?= e(nombre(array_sum($budget), 0)) ?> DT</p>
    <div id="chartBudget" data-labels="<?= e(json_encode(array_keys($budget), JSON_UNESCAPED_UNICODE)) ?>" data-valeurs="<?= e(json_encode(array_values($budget), JSON_UNESCAPED_UNICODE)) ?>"></div>
  </div>
</div>
