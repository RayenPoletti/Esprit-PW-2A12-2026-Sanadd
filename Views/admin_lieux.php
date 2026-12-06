<?php
/**
 * Lieux de soin · Module 1 · Rayen Poletti · jointures Lieu ↔ Audit et Lieu ↔ Intervention
 * Variables : $lignes (['lieu' => Lieu, 'nbAudits', 'nbValides', 'nbTravaux', 'nbTermines', 'ancien']), $q, $nbOubliees, $csrfToken, $flash
 */
$td = CLASSE_CELLULE;
?>
<?= filAriane('Lieux de soin') ?>
<?= bandeauFlash($flash) ?>
<?php if ($nbOubliees > 0): ?>
  <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-theme-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400" role="alert">
    ⚠ <strong><?= (int) $nbOubliees ?> intervention(s) urgente(s)</strong> attendent depuis plus de <?= Intervention::ALERTE_URGENCE_JOURS ?> jours. <a class="underline" href="index.php?page=admin/interventions">Voir le plan de travaux</a>
  </div>
<?php endif; ?>
<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <?= enteteListe('Lieux de soin', count($lignes) . ' lieu(x) · score pondéré calculé à partir des audits validés · Module 1 · Rayen Poletti', 'lieux', $q, 'index.php?page=admin/lieu-form', 'Ajouter un lieu') ?>
  <?= debutTableau(['Lieu', 'Ville', 'Audits (validés)', 'Score', 'Plan de travaux', 'Actions']) ?>
    <?php foreach ($lignes as $ligne): $l = $ligne['lieu']; $pct = $ligne['nbTravaux'] ? (int) round(100 * $ligne['nbTermines'] / $ligne['nbTravaux']) : null; ?>
      <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
        <td class="<?= $td ?>"><span class="block font-medium text-gray-800 dark:text-white/90"><?= e($l->getNom()) ?></span><span class="text-theme-xs"><?= e($l->getAdresse()) ?></span>
          <?php if ($l->estAReverifier()): ?><span class="mt-1 block"><?= badge('Contre-audit demandé', 'orange') ?></span><?php endif; ?>
          <?php if ($ligne['ancien']): ?><span class="mt-1 block"><?= badge('Audit de plus d’un an', 'bleu') ?></span><?php endif; ?></td>
        <td class="<?= $td ?>"><?= e($l->getVille()) ?></td>
        <td class="<?= $td ?>"><?= (int) $ligne['nbAudits'] ?> (<?= (int) $ligne['nbValides'] ?>)</td>
        <td class="<?= $td ?>"><?= $l->estVerifie() ? badge(nombre($l->getScoreAccessibilite(), 1) . ' / 5', $l->getScoreAccessibilite() >= 4 ? 'vert' : ($l->getScoreAccessibilite() >= 2.5 ? 'orange' : 'rouge')) : badge('Non vérifié') ?></td>
        <td class="<?= $td ?>">
          <?php if ($pct === null): ?>—<?php else: ?>
            <a href="index.php?page=admin/interventions&amp;lieu=<?= (int) $l->getId() ?>" class="block min-w-32 hover:underline">
              <span class="text-theme-xs"><?= (int) $ligne['nbTermines'] ?> / <?= (int) $ligne['nbTravaux'] ?> terminée(s)</span>
              <span class="mt-1 block h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800"><span class="block h-2 rounded-full bg-brand-500" style="width: <?= $pct ?>%"></span></span>
            </a>
          <?php endif; ?>
        </td>
        <td class="<?= $td ?>"><div class="flex flex-wrap items-center gap-2">
          <a href="index.php?page=lieu&amp;id=<?= (int) $l->getId() ?>" target="_blank" rel="noopener" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-1.5 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400">Fiche publique</a>
          <a href="index.php?page=admin/intervention-form&amp;lieu=<?= (int) $l->getId() ?>" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-1.5 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400">+ Travaux</a>
          <?= boutonModifier('index.php?page=admin/lieu-edit&id=' . (int) $l->getId()) ?>
          <?= boutonAction('index.php?page=admin/lieu-delete', (int) $l->getId(), $csrfToken, 'Supprimer', 'danger', 'Supprimer « ' . $l->getNom() . ' », ses audits et son plan de travaux ?') ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
  <?= finTableau(count($lignes), 6, $q !== '' ? 'Aucun lieu ne correspond à la recherche.' : 'Aucun lieu pour le moment.') ?>
</div>
