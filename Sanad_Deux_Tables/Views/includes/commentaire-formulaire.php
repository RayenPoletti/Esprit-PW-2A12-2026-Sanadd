<?php
$champCommentaire = $parentId ? 'reponse_' . $parentId : 'commentaire_' . $pid;
$champId = $parentId ? 'r-' . $parentId : 'c-' . $pid;
$libelleCommentaire = $parentId ? 'Votre réponse' : 'Votre commentaire';
?>
<form class="sanad-commentaire-formulaire" action="index.php?page=communaute-commenter" method="post" data-validate novalidate>
  <?= champCsrf($csrfToken) ?>
  <input type="hidden" name="publicationId" value="<?= $pid ?>">
  <?php if ($parentId): ?><input type="hidden" name="parentId" value="<?= $parentId ?>"><?php endif; ?>
  <div class="sanad-commentaire-saisie">
    <label class="visually-hidden" for="<?= $champId ?>"><?= e($libelleCommentaire) ?></label>
    <input type="text" class="form-control<?= invalide($erreurs, $champCommentaire) ?>" id="<?= $champId ?>"
           name="commentaire" value="<?= e($old[$champCommentaire] ?? '') ?>" placeholder="<?= e($libelleCommentaire) ?>…"
           aria-describedby="erreur-<?= $champId ?>" data-label="<?= e($libelleCommentaire) ?>" data-required data-minlength="2" data-maxlength="500">
    <button class="btn btn-sm sanad-btn" type="submit">Envoyer</button>
  </div>
  <div class="sanad-erreur" id="erreur-<?= $champId ?>" data-error-for="commentaire"><?= e($erreurs[$champCommentaire] ?? '') ?></div>
</form>
