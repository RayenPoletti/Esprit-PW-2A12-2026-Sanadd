<?php
/**
 * Plan de travaux (interventions) · Module 1 · Rayen Poletti · jointure Lieu ↔ Intervention
 * Variables : $lignes (['intervention' => Intervention, 'lieu' => string]), $statut, $lieuId, $lieux, $kpi, $csrfToken, $flash
 */
$td = CLASSE_CELLULE;
$couleursPriorite = ['urgente' => 'rouge', 'haute' => 'orange', 'normale' => 'bleu', 'basse' => 'gris'];
$boutons = ['planifiee' => 'Planifier', 'en_cours' => 'Démarrer', 'terminee' => 'Terminer', 'annulee' => 'Annuler', 'a_faire' => 'Rouvrir'];
$cartes = [
    ['À faire', $kpi['a_faire'], 'text-gray-800'], ['Planifiées', $kpi['planifiee'], 'text-sky-600'], ['En cours', $kpi['en_cours'], 'text-amber-600'],
    ['Terminées', $kpi['terminee'], 'text-green-600'], ['En retard', $kpi['retard'], 'text-red-600'],
];
?>
<?= filAriane('Plan de travaux') ?>
<?= bandeauFlash($flash) ?>
<?php if ($kpi['oubliees']): ?>
  <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-theme-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400" role="alert">
    <strong>⚠ <?= count($kpi['oubliees']) ?> intervention(s) urgente(s) en attente depuis plus de <?= Intervention::ALERTE_URGENCE_JOURS ?> jours :</strong>
    <ul class="mt-1 list-inside list-disc">
      <?php foreach ($kpi['oubliees'] as $o): ?><li><a class="underline" href="index.php?page=admin/intervention-edit&amp;id=<?= (int) $o->getId() ?>"><?= e($o->getTitre()) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
<div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-6">
  <?php foreach ($cartes as [$libelle, $valeur, $couleur]): ?>
    <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/3">
      <span class="text-theme-sm text-gray-500 dark:text-gray-400"><?= e($libelle) ?></span>
      <p class="mt-1 text-2xl font-bold <?= $couleur ?> dark:text-white/90"><?= (int) $valeur ?></p>
    </div>
  <?php endforeach; ?>
  <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/3">
    <span class="text-theme-sm text-gray-500 dark:text-gray-400">Budget restant</span>
    <p class="mt-1 text-2xl font-bold text-gray-800 dark:text-white/90"><?= e(nombre($kpi['budget'], 0)) ?> DT</p>
  </div>
</div>

<form method="get" action="index.php" class="mb-4 flex flex-wrap items-end gap-3">
  <input type="hidden" name="page" value="admin/interventions">
  <div>
    <label for="filtreStatut" class="<?= CLASSE_LIBELLE ?>">Statut</label>
    <select id="filtreStatut" name="statut" class="<?= CLASSE_CHAMP ?>" onchange="this.form.submit()">
      <option value="">Tous</option>
      <?php foreach (Intervention::STATUTS as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $statut === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="filtreLieu" class="<?= CLASSE_LIBELLE ?>">Lieu</label>
    <select id="filtreLieu" name="lieu" class="<?= CLASSE_CHAMP ?>" onchange="this.form.submit()">
      <option value="">Tous les lieux</option>
      <?php foreach ($lieux as $id => $nom): ?><option value="<?= e($id) ?>"<?= (string) $lieuId === (string) $id ? ' selected' : '' ?>><?= e($nom) ?></option><?php endforeach; ?>
    </select>
  </div>
  <noscript><button class="rounded-lg bg-brand-500 px-4 py-3 text-sm text-white">Filtrer</button></noscript>
</form>

<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <?= enteteListe('Interventions', count($lignes) . ' intervention(s) · créées automatiquement à la validation d’un audit, ou ajoutées à la main · Module 1 · Rayen Poletti', 'interventions', null, 'index.php?page=admin/intervention-form' . ($lieuId ? '&lieu=' . (int) $lieuId : ''), 'Ajouter une intervention') ?>
  <?= debutTableau(['Travaux', 'Lieu', 'Priorité', 'Coût estimé', 'Dates', 'Statut', 'Actions']) ?>
    <?php foreach ($lignes as $ligne): $i = $ligne['intervention']; ?>
      <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
        <td class="<?= $td ?>"><span class="block font-medium text-gray-800 dark:text-white/90"><?= e($i->getTitre()) ?></span>
          <span class="block text-theme-xs"><?= e($i->getLibelleType()) ?><?= $i->getAuditId() ? ' · issue d’un audit' : '' ?><?= $i->getPrestataire() !== '' ? ' · ' . e($i->getPrestataire()) : '' ?></span></td>
        <td class="<?= $td ?>"><?= e($ligne['lieu']) ?></td>
        <td class="<?= $td ?>"><?= badge($i->getLibellePriorite(), $couleursPriorite[$i->getPriorite()] ?? 'gris') ?></td>
        <td class="<?= $td ?>"><?= $i->getCoutEstime() !== null ? e(nombre($i->getCoutEstime(), 0)) . ' DT' : '—' ?></td>
        <td class="<?= $td ?> text-theme-xs">
          <?= $i->getDatePrevue() ? 'Prévue le ' . e(dateFr($i->getDatePrevue())) . '<br>' : '' ?>
          <?= $i->getDateRealisation() ? 'Faite le ' . e(dateFr($i->getDateRealisation())) : '' ?>
          <?= $i->estEnRetard() ? '<span class="font-semibold text-red-600">En retard</span>' : '' ?>
        </td>
        <td class="<?= $td ?>"><?= badge($i->getLibelleStatut(), couleurStatut($i->getStatut())) ?></td>
        <td class="<?= $td ?>"><div class="flex flex-wrap items-center gap-2">
          <?php foreach (Intervention::TRANSITIONS[$i->getStatut()] as $suivant): ?>
            <?= boutonAction('index.php?page=admin/intervention-statut', (int) $i->getId(), $csrfToken, $boutons[$suivant],
                $suivant === 'terminee' ? 'succes' : ($suivant === 'annulee' ? 'danger' : 'neutre'),
                $suivant === 'annulee' ? 'Annuler cette intervention ?' : '', ['statut' => $suivant]) ?>
          <?php endforeach; ?>
          <?= boutonModifier('index.php?page=admin/intervention-edit&id=' . (int) $i->getId()) ?>
          <?= boutonAction('index.php?page=admin/intervention-delete', (int) $i->getId(), $csrfToken, 'Supprimer', 'danger', 'Supprimer définitivement cette intervention ?') ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
  <?= finTableau(count($lignes), 7, 'Aucune intervention.') ?>
</div>
