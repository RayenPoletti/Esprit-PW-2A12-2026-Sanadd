<?php
/**
 * Inscription · Module commun. Variables : $erreurs, $old, $csrfToken, $googleActif, $flash
 * Le visiteur choisit son type de compte (membre, aidant, professionnel). Le rôle est revérifié côté serveur :
 * « admin » et « ambassadeur » ne peuvent jamais être choisis ici.
 * Professionnel : cabinet placé sur la carte + photo de la carte professionnelle (vérifiée par l'administrateur).
 */
$pageTitle   = 'Inscription';
$currentPage = 'inscription';
$estPro = ($old['role'] ?? '') === 'professionnel';
$types = [
    'membre'        => ['bi-person-heart', 'Membre', 'Je cherche des soins accessibles'],
    'aidant'        => ['bi-people', 'Aidant', 'J’accompagne un proche'],
    'professionnel' => ['bi-hospital', 'Professionnel', 'Je reçois des patients'],
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>

<?php require_once __DIR__ . '/includes/spinner.php'; ?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

  <main class="main" id="contenu">
    <div class="page-title">
      <div class="heading">
        <div class="container text-center">
          <h1>Créer mon compte</h1>
          <p class="mb-0">Gratuit, en moins d’une minute. Professionnel de santé ? Votre espace pro vous attend.</p>
        </div>
      </div>
    </div>

    <section class="section pt-2">
      <div class="container" style="max-width: 820px">
        <div class="sanad-card p-4 p-md-5">
          <?= bandeauFlash($flash) ?>
          <?php if (isset($erreurs['_form'])): ?><?= bandeauFlash(['type' => 'danger', 'message' => $erreurs['_form']]) ?><?php endif; ?>

          <a href="index.php?page=google" class="sn-btn sn-btn-google">
              <?php require __DIR__ . '/includes/logo_google.php'; ?>
              S’inscrire avec Google<?= $googleActif ? '' : ' <small class="fw-normal text-body-secondary">(à configurer)</small>' ?>
            </a>
            <div class="sn-separateur">ou avec votre e-mail</div>

          <form action="index.php?page=inscription" method="post" enctype="multipart/form-data" data-validate novalidate id="formInscription">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <!-- 1. Type de compte -->
            <fieldset>
              <legend class="form-label mb-2">Je crée un compte… *</legend>
              <div class="sn-choix">
                <?php foreach ($types as $valeur => [$icone, $titre, $texte]): ?>
                  <div>
                    <input type="radio" name="role" id="role-<?= e($valeur) ?>" value="<?= e($valeur) ?>"<?= ($old['role'] ?? 'membre') === $valeur ? ' checked' : '' ?>>
                    <label for="role-<?= e($valeur) ?>"><i class="bi <?= e($icone) ?>"></i><strong><?= e($titre) ?></strong><small><?= e($texte) ?></small></label>
                  </div>
                <?php endforeach; ?>
              </div>
              <?= zoneErreur($erreurs, 'role') ?>
            </fieldset>

            <!-- 2. Identité et connexion -->
            <h2 class="h5 mt-4">Mes informations</h2>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="prenom">Prénom *</label>
                <input type="text" class="form-control<?= invalide($erreurs, 'prenom') ?>" id="prenom" name="prenom" value="<?= e($old['prenom'] ?? '') ?>" autocomplete="given-name" data-label="Le prénom" data-required data-rule="nom">
                <?= zoneErreur($erreurs, 'prenom') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="nom">Nom *</label>
                <input type="text" class="form-control<?= invalide($erreurs, 'nom') ?>" id="nom" name="nom" value="<?= e($old['nom'] ?? '') ?>" autocomplete="family-name" data-label="Le nom" data-required data-rule="nom">
                <?= zoneErreur($erreurs, 'nom') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">E-mail *</label>
                <input type="email" class="form-control<?= invalide($erreurs, 'email') ?>" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" data-label="L’e-mail" data-required data-rule="email">
                <?= zoneErreur($erreurs, 'email') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="ville">Ville<span class="sn-si-pro"> *</span></label>
                <input type="text" class="form-control<?= invalide($erreurs, 'ville') ?>" id="ville" name="ville" value="<?= e($old['ville'] ?? '') ?>" autocomplete="address-level2" data-label="La ville" data-rule="nom">
                <?= zoneErreur($erreurs, 'ville') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="motDePasse">Mot de passe *</label>
                <input type="password" class="form-control<?= invalide($erreurs, 'motDePasse') ?>" id="motDePasse" name="motDePasse" autocomplete="new-password" data-label="Le mot de passe" data-required data-rule="motdepasse" aria-describedby="aideMdp">
                <?= zoneErreur($erreurs, 'motDePasse') ?>
                <small id="aideMdp" class="text-body-secondary">8 caractères minimum, avec au moins une lettre et un chiffre.</small>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="confirmation">Confirmer le mot de passe *</label>
                <input type="password" class="form-control<?= invalide($erreurs, 'confirmation') ?>" id="confirmation" name="confirmation" autocomplete="new-password" data-label="La confirmation" data-required data-match="motDePasse" data-match-msg="Les deux mots de passe ne sont pas identiques.">
                <?= zoneErreur($erreurs, 'confirmation') ?>
              </div>
            </div>

            <!-- 3. Professionnel : cabinet et carte professionnelle -->
            <div class="sn-bloc-pro<?= $estPro ? ' visible' : '' ?>" id="blocPro">
              <h2 class="h5 mt-4">Mon activité <span class="sn-pill ms-1"><i class="bi bi-shield-check"></i> vérifiée par Sanad</span></h2>
              <p class="text-body-secondary small">Votre profil n’apparaîtra aux patients qu’après la vérification de votre carte professionnelle par notre équipe.</p>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label" for="specialite">Spécialité *</label>
                  <select class="form-select<?= invalide($erreurs, 'specialite') ?>" id="specialite" name="specialite" data-label="La spécialité" data-required>
                    <option value="">Choisir…</option>
                    <?php foreach (CompteController::specialites() as $s): ?><option<?= ($old['specialite'] ?? '') === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                  </select>
                  <?= zoneErreur($erreurs, 'specialite') ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="numeroOrdre">N° d’inscription à l’Ordre *</label>
                  <input type="text" class="form-control<?= invalide($erreurs, 'numeroOrdre') ?>" id="numeroOrdre" name="numeroOrdre" value="<?= e($old['numeroOrdre'] ?? '') ?>" placeholder="CNOM-12345" data-label="Le numéro d’Ordre" data-required data-rule="ordre">
                  <?= zoneErreur($erreurs, 'numeroOrdre') ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="telephone">Téléphone du cabinet *</label>
                  <input type="tel" class="form-control<?= invalide($erreurs, 'telephone') ?>" id="telephone" name="telephone" value="<?= e($old['telephone'] ?? '') ?>" autocomplete="tel" placeholder="+216 71 000 000" data-label="Le téléphone" data-required data-rule="telephone">
                  <?= zoneErreur($erreurs, 'telephone') ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="adresse">Adresse du cabinet *</label>
                  <input type="text" class="form-control<?= invalide($erreurs, 'adresse') ?>" id="adresse" name="adresse" value="<?= e($old['adresse'] ?? '') ?>" autocomplete="street-address" placeholder="12 rue de Marseille" data-label="L’adresse" data-required data-minlength="5" data-maxlength="200">
                  <?= zoneErreur($erreurs, 'adresse') ?>
                </div>
                <div class="col-12">
                  <span class="form-label d-block">Emplacement du cabinet * <small class="text-body-secondary fw-normal">— cliquez sur la carte ou utilisez « Ma position »</small></span>
                  <div class="sn-carte petite" id="carteChoix" data-lat="<?= e($old['latitude'] ?? '') ?>" data-lng="<?= e($old['longitude'] ?? '') ?>">
                    <div class="sn-carte-vide">Chargement de la carte…</div>
                  </div>
                  <div class="row g-2 mt-1 align-items-start">
                    <div class="col-6 col-md-4">
                      <label class="visually-hidden" for="latitude">Latitude</label>
                      <input type="text" inputmode="decimal" class="form-control form-control-sm<?= invalide($erreurs, 'latitude') ?>" id="latitude" name="latitude" value="<?= e($old['latitude'] ?? '') ?>" placeholder="Latitude" data-label="La position du cabinet" data-required data-rule="decimal">
                      <?= zoneErreur($erreurs, 'latitude') ?>
                    </div>
                    <div class="col-6 col-md-4">
                      <label class="visually-hidden" for="longitude">Longitude</label>
                      <input type="text" inputmode="decimal" class="form-control form-control-sm<?= invalide($erreurs, 'longitude') ?>" id="longitude" name="longitude" value="<?= e($old['longitude'] ?? '') ?>" placeholder="Longitude" data-label="La position du cabinet" data-required data-rule="decimal">
                      <?= zoneErreur($erreurs, 'longitude') ?>
                    </div>
                    <div class="col-md-4"><button type="button" class="sn-btn sn-btn-light sn-btn-sm w-100" id="maPosition"><i class="bi bi-crosshair"></i> Ma position</button></div>
                  </div>
                </div>
                <div class="col-12">
                  <label class="form-label" for="description">Présentation <small class="text-body-secondary fw-normal">(facultatif)</small></label>
                  <textarea class="form-control<?= invalide($erreurs, 'description') ?>" id="description" name="description" rows="2" placeholder="Ex. : consultations adaptées aux personnes à mobilité réduite" data-label="La présentation" data-maxlength="500"><?= e($old['description'] ?? '') ?></textarea>
                  <?= zoneErreur($erreurs, 'description') ?>
                </div>
                <div class="col-12">
                  <span class="form-label d-block">Photo de ma carte professionnelle *</span>
                  <div class="sn-photo">
                    <i class="bi bi-person-vcard fs-1 text-body-secondary" aria-hidden="true"></i>
                    <p class="small text-body-secondary mb-3">Recto lisible, JPEG / PNG / WebP, 4 Mo maximum. Sur téléphone, l’appareil photo s’ouvre directement.</p>
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                      <label class="sn-btn sn-btn-primary sn-btn-sm mb-0" for="carte"><i class="bi bi-upload"></i> Choisir / photographier</label>
                      <button type="button" class="sn-btn sn-btn-light sn-btn-sm" id="ouvrirCamera"><i class="bi bi-camera"></i> Utiliser la webcam</button>
                    </div>
                    <input type="file" class="visually-hidden" id="carte" name="carte" accept="image/jpeg,image/png,image/webp" capture="environment" data-label="La photo de la carte" data-required data-rule="image">
                    <div class="sn-camera mt-3" id="zoneCamera" hidden>
                      <video id="videoCamera" autoplay playsinline muted></video>
                      <div class="d-flex gap-2 justify-content-center mt-2">
                        <button type="button" class="sn-btn sn-btn-primary sn-btn-sm" id="prendrePhoto"><i class="bi bi-camera-fill"></i> Prendre la photo</button>
                        <button type="button" class="sn-btn sn-btn-light sn-btn-sm" id="fermerCamera">Annuler</button>
                      </div>
                    </div>
                    <img id="apercuCarte" alt="Aperçu de la carte professionnelle" hidden>
                  </div>
                  <?= zoneErreur($erreurs, 'carte') ?>
                </div>
              </div>
            </div>

            <div class="mt-4 d-grid"><button type="submit">Créer mon compte</button></div>
            <p class="text-center mt-3 mb-0">Déjà inscrit(e) ? <a href="index.php?page=connexion">Se connecter</a></p>
          </form>
        </div>
      </div>
    </section>

  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
