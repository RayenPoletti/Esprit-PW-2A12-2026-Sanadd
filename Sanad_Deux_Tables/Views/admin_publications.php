<?php
/**
 * Publications · Module 4 · Houssem Hafsi · composition Publication ◆— Commentaire
 * Variables : $lignes (['publication' => Publication, 'auteur', 'nbCommentaires']), $statut, $csrfToken, $flash
 */
$td = CLASSE_CELLULE;
?>
<?= filAriane('Publications') ?>
<?= adminBandeauFlash($flash) ?>
<div class="mb-4 flex flex-wrap gap-2">
  <?php foreach (['' => 'Toutes'] + Publication::STATUTS as $cle => $libelle): ?>
    <a href="index.php?page=admin/publications<?= $cle !== '' ? '&amp;statut=' . e($cle) : '' ?>" class="rounded-full border px-3 py-1.5 text-theme-sm <?= $statut === $cle ? 'border-brand-500 bg-brand-50 text-brand-600' : 'border-gray-300 text-gray-600 dark:border-gray-700 dark:text-gray-400' ?>"><?= e($libelle) ?></a>
  <?php endforeach; ?>
</div>
<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <?= enteteListe('Publications de la communauté', count($lignes) . ' publication(s) · les publications « signalées » attendent votre décision · Module 4 · Houssem Hafsi', 'publications', null, 'index.php?page=admin/publication-form', 'Ajouter une publication') ?>
  <?= debutTableau(['Auteur', 'Publication', 'Date', 'Commentaires', 'Statut', 'Actions']) ?>
    <?php foreach ($lignes as $ligne): $p = $ligne['publication']; ?>
      <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
        <td class="<?= $td ?>"><span class="font-medium text-gray-800 dark:text-white/90"><?= e($ligne['auteur']) ?></span></td>
        <td class="<?= $td ?>"><strong><?= e($p->getTitre() !== '' ? $p->getTitre() : 'Publication sans titre') ?></strong>
          <span class="block text-theme-xs"><?= e($p->getLibelleCategorie()) ?></span>
          <span class="block max-w-sm truncate"><?= e($p->getContenu()) ?></span>
          <?php if ($ligne['typeMedia']): ?>
            <span class="text-theme-sm text-gray-500 dark:text-gray-400"><?= e(MediaPublication::TYPES[$ligne['typeMedia']]) ?></span>
          <?php endif; ?></td>
        <td class="<?= $td ?>"><?= e(adminDateFr($p->getDatePublication(), true)) ?></td>
        <td class="<?= $td ?>"><?= (int) $ligne['nbCommentaires'] ?></td>
        <td class="<?= $td ?>"><?= badge($p->getLibelleStatut(), couleurStatut((string) $p->getStatut())) ?></td>
        <td class="<?= $td ?>"><div class="flex flex-wrap items-center gap-2">
          <?php if ($p->getStatut() !== 'publie'): ?><?= boutonAction('index.php?page=admin/publication-statut', (int) $p->getId(), $csrfToken, 'Publier', 'succes', '', ['statut' => 'publie']) ?><?php endif; ?>
          <?php if ($p->getStatut() !== 'masque'): ?><?= boutonAction('index.php?page=admin/publication-statut', (int) $p->getId(), $csrfToken, 'Masquer', 'neutre', '', ['statut' => 'masque']) ?><?php endif; ?>
          <?= boutonModifier('index.php?page=admin/publication-edit&id=' . (int) $p->getId()) ?>
          <?= boutonAction('index.php?page=admin/publication-delete', (int) $p->getId(), $csrfToken, 'Supprimer', 'danger', 'Supprimer cette publication et ses médias, commentaires et réactions ?') ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
  <?= finTableau(count($lignes), 6, 'Aucune publication.') ?>
</div>
