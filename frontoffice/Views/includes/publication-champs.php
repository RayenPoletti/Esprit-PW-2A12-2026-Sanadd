<div class="sanad-metadonnees">
  <div>
    <label class="form-label fw-semibold" for="titre">Titre</label>
    <input id="titre" name="titre" type="text" class="form-control<?= invalide($erreurs, 'titre') ?>"
           value="<?= e($old['titre'] ?? '') ?>" maxlength="120" data-label="Le titre" data-required data-maxlength="120">
    <?= zoneErreur($erreurs, 'titre') ?>
  </div>
  <div>
    <label class="form-label fw-semibold" for="categorie">Catégorie</label>
    <select id="categorie" name="categorie" class="form-select<?= invalide($erreurs, 'categorie') ?>" data-label="La catégorie" data-required>
      <option value="">Choisir une catégorie</option>
      <?php foreach (Publication::CATEGORIES as $code => $libelle): ?>
        <option value="<?= e($code) ?>"<?= ($old['categorie'] ?? '') === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
      <?php endforeach; ?>
    </select>
    <?= zoneErreur($erreurs, 'categorie') ?>
  </div>
</div>
