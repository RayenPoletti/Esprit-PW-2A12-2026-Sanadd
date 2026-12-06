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
    <?php
    $dansAdmin = false;
    $idChamp = $champId;
    $cleErreur = $champCommentaire;
    $classeLibelleCommentaire = 'visually-hidden';
    $libelleChamp = $libelleCommentaire;
    $valeurChamp = $old[$champCommentaire] ?? '';
    $lignesChamp = 0;
    require __DIR__ . '/../../../communaute/Views/commentaire-champ.php';
    ?>
    <button class="btn btn-sm sanad-btn" type="submit">Envoyer</button>
  </div>
  <div class="sanad-erreur" id="erreur-<?= $champId ?>" data-error-for="commentaire"><?= e($erreurs[$champCommentaire] ?? '') ?></div>
</form>
