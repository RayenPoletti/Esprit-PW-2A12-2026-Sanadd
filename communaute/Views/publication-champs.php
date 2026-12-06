<?php
$dansAdmin = $dansAdmin ?? false;
$classeLibelle = $dansAdmin ? CLASSE_LIBELLE : 'form-label fw-semibold';
$classeTitre = $dansAdmin ? CLASSE_CHAMP : 'form-control';
$classeCategorie = $dansAdmin ? CLASSE_CHAMP : 'form-select';
?>
<?php if (!$dansAdmin): ?><div class="sanad-metadonnees"><?php endif; ?>
<div>
  <label class="<?= e($classeLibelle) ?>" for="titre">Titre</label>
  <input id="titre" name="titre" type="text"
         class="<?= e($classeTitre) ?><?= !$dansAdmin && isset($erreurs['titre']) ? ' is-invalid' : '' ?>"
         value="<?= e($old['titre'] ?? '') ?>" maxlength="120" data-label="Le titre" data-required data-maxlength="120"<?= isset($erreurs['titre']) ? ' aria-invalid="true"' : '' ?>>
  <?= zoneErreur($erreurs, 'titre') ?>
</div>
<div>
  <label class="<?= e($classeLibelle) ?>" for="categorie">Catégorie</label>
  <select id="categorie" name="categorie"
          class="<?= e($classeCategorie) ?><?= !$dansAdmin && isset($erreurs['categorie']) ? ' is-invalid' : '' ?>"
          data-label="La catégorie" data-required<?= isset($erreurs['categorie']) ? ' aria-invalid="true"' : '' ?>>
    <option value="">Choisir une catégorie</option>
    <?php foreach (Publication::CATEGORIES as $code => $libelle): ?>
      <option value="<?= e($code) ?>"<?= ($old['categorie'] ?? '') === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
    <?php endforeach; ?>
  </select>
  <?= zoneErreur($erreurs, 'categorie') ?>
</div>
<?php if (!$dansAdmin): ?></div><?php endif; ?>
