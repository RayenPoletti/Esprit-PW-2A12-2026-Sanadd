<?php
$nom = $dansAdmin ? 'contenu' : 'commentaire';
$classe = $dansAdmin ? str_replace('h-11', 'min-h-28', CLASSE_CHAMP) : 'form-control';
$erreur = $erreurs[$cleErreur] ?? '';
if (!$dansAdmin && $erreur !== '') {
    $classe .= ' is-invalid';
}
?>
<label class="<?= e($classeLibelleCommentaire) ?>" for="<?= e($idChamp) ?>"><?= e($libelleChamp) ?></label>
<?php if ($lignesChamp > 0): ?>
  <textarea id="<?= e($idChamp) ?>" name="<?= e($nom) ?>" class="<?= e($classe) ?>" rows="<?= $lignesChamp ?>"
            aria-describedby="erreur-<?= e($idChamp) ?>" data-label="<?= e($libelleChamp) ?>" data-required data-minlength="2" data-maxlength="500"<?= $erreur !== '' ? ' aria-invalid="true"' : '' ?>><?= e($valeurChamp) ?></textarea>
<?php else: ?>
  <input id="<?= e($idChamp) ?>" name="<?= e($nom) ?>" class="<?= e($classe) ?>" type="text"
         value="<?= e($valeurChamp) ?>" placeholder="<?= e($libelleChamp) ?>…"
         aria-describedby="erreur-<?= e($idChamp) ?>" data-label="<?= e($libelleChamp) ?>" data-required data-minlength="2" data-maxlength="500"<?= $erreur !== '' ? ' aria-invalid="true"' : '' ?>>
<?php endif; ?>
