<div class="sanad-bulle" id="commentaire-<?= $cid ?>">
  <span class="sanad-avatar sanad-avatar-commentaire <?= couleurAvatar((int) $c->getUtilisateurId()) ?>" aria-hidden="true"><?= e($cl['initiale']) ?></span>
  <div class="sanad-commentaire-contenu">
    <strong><?= e($cl['auteur']) ?></strong>
    <time class="sanad-bulle-date" datetime="<?= e(str_replace(' ', 'T', (string) $c->getDateCommentaire())) ?>" title="<?= e(dateFr($c->getDateCommentaire(), true)) ?>"><?= e(dateRelative($c->getDateCommentaire())) ?></time>
    <?php if ($solutionId === $cid): ?><span class="sanad-resolu-badge">✓ Solution retenue</span><?php endif; ?>
    <p><?= nl2br(e($c->getContenu())) ?></p>
  </div>
</div>
<?php if ($moi && (int) $c->getUtilisateurId() === $moi): ?>
  <?php if ($cid !== $solutionId): ?>
    <?php $champModification = 'modifier_commentaire_' . $cid; ?>
    <details class="sanad-repondre"<?= isset($erreurs[$champModification]) ? ' open' : '' ?>>
      <summary class="sanad-commentaire-action">Modifier</summary>
      <form class="sanad-commentaire-formulaire" action="index.php?page=communaute-modifier-commentaire" method="post" data-validate novalidate>
        <?= champCsrf($csrfToken) ?>
        <input type="hidden" name="commentaireId" value="<?= $cid ?>">
        <label class="form-label" for="<?= $champModification ?>">Modifier mon commentaire</label>
        <textarea id="<?= $champModification ?>" name="commentaire" class="form-control<?= invalide($erreurs, $champModification) ?>" rows="2"
                  data-label="Votre commentaire" data-required data-minlength="2" data-maxlength="500"
                  aria-describedby="erreur-<?= $champModification ?>"><?= e($old[$champModification] ?? $c->getContenu()) ?></textarea>
        <div class="sanad-erreur" id="erreur-<?= $champModification ?>" data-error-for="commentaire"><?= e($erreurs[$champModification] ?? '') ?></div>
        <button class="btn btn-sm sanad-btn mt-2" type="submit">Enregistrer</button>
      </form>
    </details>
  <?php endif; ?>
  <form action="index.php?page=communaute-supprimer" method="post"
        data-confirm="<?= $c->getParentId() === null ? 'Supprimer votre commentaire et les réponses associées ?' : 'Supprimer votre réponse ?' ?>">
    <?= champCsrf($csrfToken) ?>
    <input type="hidden" name="type" value="commentaire">
    <input type="hidden" name="id" value="<?= $cid ?>">
    <button class="btn btn-link btn-sm text-danger sanad-commentaire-action" type="submit">Supprimer</button>
  </form>
<?php elseif ($moi && $c->getStatut() === 'publie'): ?>
  <form action="index.php?page=communaute-signaler" method="post" data-confirm="Signaler ce commentaire à la modération ?">
    <?= champCsrf($csrfToken) ?>
    <input type="hidden" name="type" value="commentaire">
    <input type="hidden" name="id" value="<?= $cid ?>">
    <button class="btn btn-link btn-sm sanad-commentaire-action" type="submit">Signaler</button>
  </form>
<?php endif; ?>

<?php if (!$solutionId && $moi && (int) $p->getUtilisateurId() === $moi && (int) $c->getUtilisateurId() !== $moi): ?>
  <form action="index.php?page=communaute-resoudre" method="post"
        data-confirm="Mettre cette réponse en avant et fermer la discussion ?">
    <?= champCsrf($csrfToken) ?>
    <input type="hidden" name="publicationId" value="<?= $pid ?>">
    <input type="hidden" name="commentaireId" value="<?= $cid ?>">
    <button class="btn btn-link btn-sm sanad-commentaire-action" type="submit">Marquer comme résolu</button>
  </form>
<?php endif; ?>
