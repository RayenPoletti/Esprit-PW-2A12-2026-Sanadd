<?php
$typeSaisi = $old['typePublication'] ?? 'texte';
$typeSaisi = isset(MediaPublication::TYPES[$typeSaisi]) ? $typeSaisi : 'texte';
?>
<details id="composer" class="sanad-composer"<?= isset($erreurs['titre']) || isset($erreurs['categorie']) || isset($erreurs['contenu']) || isset($erreurs['media']) || isset($erreurs['typePublication']) ? ' open' : '' ?>>
  <summary class="btn sanad-btn sanad-composer-bouton">
    <?= iconeCommunaute('ajouter') ?>
    <span class="sanad-composer-ouvrir">Ajouter une publication</span>
    <span class="sanad-composer-fermer">Fermer le formulaire</span>
  </summary>
  <form id="form-publication" class="sanad-card mt-3" action="index.php?page=communaute-publier" method="post" enctype="multipart/form-data" data-validate novalidate>
    <?= champCsrf($csrfToken) ?>
    <?php require __DIR__ . '/../../../communaute/Views/publication-champs.php'; ?>
    <fieldset>
      <legend class="h6 mb-2">Format de la publication</legend>
      <div class="sanad-formats">
        <?php foreach (MediaPublication::TYPES as $type => $libelle): ?>
          <label class="sanad-format">
            <input type="radio" name="typePublication" value="<?= e($type) ?>"<?= $typeSaisi === $type ? ' checked' : '' ?>>
            <span><?= iconeCommunaute($type) ?> <?= e($libelle) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= zoneErreur($erreurs, 'typePublication') ?>
    </fieldset>

    <div class="sanad-format-photo mb-3">
      <label class="form-label fw-semibold" for="photo-publication">Choisir une photo</label>
      <input class="form-control<?= $typeSaisi === 'photo' ? invalide($erreurs, 'media') : '' ?>" type="file" id="photo-publication" name="photo"
             accept="image/jpeg,image/png,image/webp" aria-describedby="aide-photo erreur-photo">
      <div class="sanad-apercu-media mt-2" data-apercu="photo" hidden>
        <img class="sanad-media-photo" alt="Aperçu de la photo sélectionnée">
        <button class="btn btn-outline-secondary btn-sm mt-2" type="button" data-retirer>Retirer la photo</button>
      </div>
      <div class="form-text" id="aide-photo">JPEG, PNG ou WebP · 2 Mo maximum</div>
      <div id="erreur-photo" class="sanad-erreur" data-error-for="photo"><?= $typeSaisi === 'photo' ? e($erreurs['media'] ?? '') : '' ?></div>
    </div>

    <div class="sanad-format-vocal mb-3">
      <div id="enregistreur-vocal" class="sanad-enregistreur" hidden>
        <button type="button" class="btn sanad-reaction" id="enregistrer-vocal"><?= iconeCommunaute('vocal') ?> <span>Enregistrer au micro</span></button>
        <p id="etat-vocal" class="form-text mb-0" role="status"></p>
      </div>
      <label class="form-label fw-semibold" for="vocal-publication">Choisir un fichier audio</label>
      <input class="form-control<?= $typeSaisi === 'vocal' ? invalide($erreurs, 'media') : '' ?>" type="file" id="vocal-publication" name="vocal"
             accept=".mp3,.m4a,.wav,.ogg,.webm" aria-describedby="aide-vocal erreur-vocal">
      <div class="sanad-apercu-media mt-2" data-apercu="vocal" hidden>
        <audio class="sanad-media-audio" controls aria-label="Écouter le vocal avant publication"></audio>
        <button class="btn btn-outline-secondary btn-sm mt-2" type="button" data-retirer>Retirer le vocal</button>
      </div>
      <div class="form-text" id="aide-vocal">MP3, M4A, WAV, OGG ou WebM · 2 Mo maximum</div>
      <div id="erreur-vocal" class="sanad-erreur" data-error-for="vocal"><?= $typeSaisi === 'vocal' ? e($erreurs['media'] ?? '') : '' ?></div>
    </div>

    <label class="form-label fw-semibold" for="contenu">
      <span class="sanad-format-texte">Votre publication</span>
      <span class="sanad-format-legende">Description facultative</span>
    </label>
    <textarea class="form-control<?= invalide($erreurs, 'contenu') ?>" id="contenu" name="contenu" rows="4"
              aria-describedby="aide-contenu erreur-contenu" data-label="Votre message"
              data-maxlength="2000" placeholder="Que souhaitez-vous partager ?"><?= e($old['contenu'] ?? '') ?></textarea>
    <div id="erreur-contenu"><?= zoneErreur($erreurs, 'contenu') ?></div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-2">
      <p id="aide-contenu" class="small text-muted mb-0">Gardez vos coordonnées et informations médicales personnelles privées.</p>
      <button class="btn sanad-btn ms-auto" type="submit">Publier</button>
    </div>
  </form>
</details>
