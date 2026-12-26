<?php
/**
 * Connexion · Module commun. Variables : $erreurs, $email, $csrfToken, $googleActif, $flash
 * Trois façons de se connecter : e-mail + mot de passe, compte Google, Face ID / empreinte (passkey).
 */
$pageTitle   = 'Connexion';
$currentPage = 'connexion';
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
          <h1>Bon retour parmi nous</h1>
          <p class="mb-0">Connectez-vous pour gérer votre passeport, vos rendez-vous ou votre espace professionnel.</p>
        </div>
      </div>
    </div>

    <section class="section pt-2">
      <div class="container sanad-auth">
        <div class="sanad-card p-4 p-md-5">
          <?= bandeauFlash($flash) ?>
          <?php if (isset($erreurs['_form'])): ?><?= bandeauFlash(['type' => 'danger', 'message' => $erreurs['_form']]) ?><?php endif; ?>
          <div class="alert alert-danger" id="erreurPasskey" role="alert" hidden></div>
          <div class="alert alert-warning small" id="passkeyIndisponible" role="status" hidden></div>

          <div class="d-grid gap-2">
            <button type="button" class="sn-btn sn-btn-passkey" id="connexionPasskey" hidden>
              <i class="bi bi-fingerprint"></i> Se connecter avec Face ID / empreinte
            </button>
            <!-- Toujours cliquable : sans clés, la page d'aide explique comment les créer -->
            <a href="index.php?page=google" class="sn-btn sn-btn-google"><?php require __DIR__ . '/includes/logo_google.php'; ?> Continuer avec Google<?= $googleActif ? '' : ' <small class="fw-normal text-body-secondary">(à configurer)</small>' ?></a>
          </div>
          <div class="sn-separateur">ou avec votre e-mail</div>

          <form action="index.php?page=connexion" method="post" data-validate novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="mb-3">
              <label class="form-label" for="email">E-mail ou téléphone *</label>
              <input type="text" class="form-control<?= invalide($erreurs, 'email') ?>" id="email" name="email" value="<?= e($email) ?>" autocomplete="username webauthn" inputmode="email" placeholder="nom@exemple.tn ou +216 20 123 456" data-label="L’e-mail ou le téléphone" data-required data-minlength="8" data-maxlength="150">
              <?= zoneErreur($erreurs, 'email') ?>
            </div>
            <div class="mb-3">
              <label class="form-label" for="motDePasse">Mot de passe *</label>
              <input type="password" class="form-control<?= invalide($erreurs, 'motDePasse') ?>" id="motDePasse" name="motDePasse" autocomplete="current-password" data-label="Le mot de passe" data-required>
              <?= zoneErreur($erreurs, 'motDePasse') ?>
            </div>
            <div class="d-grid mt-4"><button type="submit">Se connecter</button></div>
            <p class="text-center mt-3 mb-0">Pas encore de compte ? <a href="index.php?page=inscription">S’inscrire</a></p>
          </form>
          <p class="small text-body-secondary text-center mt-4 mb-0"><i class="bi bi-fingerprint"></i> Face ID / empreinte : à activer d’abord dans « Sécurité » après une connexion par mot de passe.<br><i class="bi bi-shield-lock"></i> Après 5 essais incorrects, la connexion est bloquée 15 minutes.</p>
        </div>
      </div>
    </section>

  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
