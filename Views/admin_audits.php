<?php
/**
 * Audits d'accessibilité · Module 1 · Rayen Poletti · jointure Lieu ↔ Audit
 * Variables : $lignes (['audit' => Audit, 'lieu' => string, 'ambassadeur' => string, 'nbInterventions' => int]), $statut, $tri,
 *             $total, $pageCourante, $nbPages, $csrfToken, $flash
 */
$td = CLASSE_CELLULE;
$tris = ['date' => 'Plus récents', 'date_asc' => 'Plus anciens', 'score' => 'Meilleur score', 'score_asc' => 'Score le plus bas', 'lieu' => 'Lieu (A → Z)'];
$lien = fn(array $p) => 'index.php?' . http_build_query(array_filter(['page' => 'admin/audits', 'statut' => $statut, 'tri' => $tri !== 'date' ? $tri : null] + $p, fn($v) => $v !== null && $v !== ''));
?>
<?= filAriane('Audits d’accessibilité') ?>
<?= bandeauFlash($flash) ?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
  <div class="flex flex-wrap gap-2">
    <?php foreach (['' => 'Tous'] + Audit::STATUTS as $cle => $libelle): ?>
      <a href="<?= e($lien(['statut' => $cle, 'p' => null])) ?>" class="rounded-full border px-3 py-1.5 text-theme-sm <?= $statut === $cle ? 'border-brand-500 bg-brand-50 text-brand-600' : 'border-gray-300 text-gray-600 dark:border-gray-700 dark:text-gray-400' ?>"><?= e($libelle) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <form method="get" action="index.php" class="flex items-center gap-2">
      <input type="hidden" name="page" value="admin/audits">
      <?php if ($statut !== ''): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif; ?>
      <label for="tri" class="text-theme-sm text-gray-500 dark:text-gray-400">Trier :</label>
      <select id="tri" name="tri" class="<?= CLASSE_CHAMP ?>" style="height: 2.5rem; width: auto" onchange="this.form.submit()">
        <?php foreach ($tris as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $tri === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
      </select>
      <noscript><button class="rounded-lg border px-3 py-2 text-theme-sm">OK</button></noscript>
    </form>
    <a href="index.php?page=admin/audits-stats" class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-theme-sm font-medium text-white hover:bg-brand-600">📊 Statistiques</a>
  </div>
</div>
<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <?= enteteListe('Audits reçus', $total . ' audit(s) · valider : +' . Audit::POINTS_AUDIT . ' points, score recalculé et travaux créés pour chaque manque important', 'audits', null, 'index.php?page=admin/audit-form', 'Ajouter un audit') ?>
  <?= debutTableau(['Lieu', 'Ambassadeur', 'Date', 'Score', 'Mesures', 'Travaux', 'Statut', 'Actions']) ?>
    <?php foreach ($lignes as $ligne): $a = $ligne['audit']; $score = $a->score(); ?>
      <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
        <td class="<?= $td ?>"><span class="block font-medium text-gray-800 dark:text-white/90"><?= e($ligne['lieu']) ?></span><span class="block max-w-xs truncate text-theme-xs"><?= e($a->getCommentaire()) ?></span>
          <?php if ($a->getPhoto() !== ''): ?><a class="text-theme-xs text-brand-500 hover:underline" href="index.php?page=photo-audit&amp;id=<?= (int) $a->getId() ?>" target="_blank" rel="noopener">📷 voir la photo</a><?php endif; ?></td>
        <td class="<?= $td ?>"><?= e($ligne['ambassadeur']) ?></td>
        <td class="<?= $td ?>"><?= e(dateFr($a->getDateAudit())) ?></td>
        <td class="<?= $td ?>"><?= badge(nombre($score, 1) . ' / 5', $score >= 4 ? 'vert' : ($score >= 2.5 ? 'orange' : 'rouge')) ?><span class="mt-1 block text-theme-xs"><?= (int) $a->nbCriteresOK() ?> / <?= count(Audit::CRITERES) ?> critères</span>
          <?php if ($a->manquesIndispensables()): ?><span class="block text-theme-xs text-red-600">⚠ <?= count($a->manquesIndispensables()) ?> indispensable(s) manquant(s)</span><?php endif; ?></td>
        <td class="<?= $td ?> text-theme-xs">
          <?= $a->getLargeurPorte() !== null ? 'Porte ' . (int) $a->getLargeurPorte() . ' cm<br>' : '' ?>
          <?= $a->getNbMarches() !== null ? (int) $a->getNbMarches() . ' marche(s)<br>' : '' ?>
          <?= $a->getNoteAccueil() !== null ? 'Accueil ' . str_repeat('★', (int) $a->getNoteAccueil()) : '' ?>
        </td>
        <td class="<?= $td ?>"><?= $ligne['nbInterventions'] ? '<a class="text-brand-500 hover:underline" href="index.php?page=admin/interventions&amp;lieu=' . (int) $a->getLieuId() . '">' . (int) $ligne['nbInterventions'] . ' créée(s)</a>' : '—' ?></td>
        <td class="<?= $td ?>"><?= badge($a->getLibelleStatut(), couleurStatut((string) $a->getStatut())) ?></td>
        <td class="<?= $td ?>"><div class="flex flex-wrap items-center gap-2">
          <?php if ($a->getStatut() !== 'valide'): ?><?= boutonAction('index.php?page=admin/audit-statut', (int) $a->getId(), $csrfToken, 'Valider', 'succes', '', ['statut' => 'valide']) ?><?php endif; ?>
          <?php if ($a->getStatut() !== 'refuse'): ?><?= boutonAction('index.php?page=admin/audit-statut', (int) $a->getId(), $csrfToken, 'Refuser', 'neutre', 'Refuser cet audit ?', ['statut' => 'refuse']) ?><?php endif; ?>
          <?= boutonModifier('index.php?page=admin/audit-edit&id=' . (int) $a->getId()) ?>
          <?= boutonAction('index.php?page=admin/audit-delete', (int) $a->getId(), $csrfToken, 'Supprimer', 'danger', 'Supprimer définitivement cet audit ?') ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
  <?= finTableau(count($lignes), 8, 'Aucun audit.') ?>
</div>
<?php if ($nbPages > 1): ?>
  <nav class="mt-4 flex flex-wrap items-center justify-center gap-2" aria-label="Pages des audits">
    <?php if ($pageCourante > 1): ?><a class="rounded-lg border border-gray-300 px-3 py-1.5 text-theme-sm text-gray-700 dark:border-gray-700 dark:text-gray-400" href="<?= e($lien(['p' => $pageCourante - 1])) ?>">← Précédente</a><?php endif; ?>
    <?php for ($n = 1; $n <= $nbPages; $n++): ?>
      <a class="rounded-lg border px-3 py-1.5 text-theme-sm <?= $n === $pageCourante ? 'border-brand-500 bg-brand-500 text-white' : 'border-gray-300 text-gray-700 dark:border-gray-700 dark:text-gray-400' ?>" href="<?= e($lien(['p' => $n])) ?>"<?= $n === $pageCourante ? ' aria-current="page"' : '' ?>><?= $n ?></a>
    <?php endfor; ?>
    <?php if ($pageCourante < $nbPages): ?><a class="rounded-lg border border-gray-300 px-3 py-1.5 text-theme-sm text-gray-700 dark:border-gray-700 dark:text-gray-400" href="<?= e($lien(['p' => $pageCourante + 1])) ?>">Suivante →</a><?php endif; ?>
  </nav>
<?php endif; ?>
