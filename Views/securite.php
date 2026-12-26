<?php
/**
 * Sécurité du compte · Module commun. Variables : $moi, $passkeys, $journal, $session, $csrfToken, $flash
 */
$pageTitle   = 'Sécurité';
$currentPage = 'securite';
$methodes = ['motdepasse' => ['bi-key', 'Mot de passe'], 'google' => ['bi-google', 'Google'], 'passkey' => ['bi-fingerprint', 'Face ID / empreinte']];
/** Nom lisible du navigateur à partir du User-Agent. */
$navigateur = function (string $ua): string {
    $nav = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Chrome/') ? 'Chrome' : (str_contains($ua, 'Firefox/') ? 'Firefox' : (str_contains($ua, 'Safari/') ? 'Safari' : 'Navigateur')));
    $os = str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') ? 'iOS' : (str_contains($ua, 'Mac OS') ? 'macOS' : (str_contains($ua, 'Linux') ? 'Linux' : ''))));
    return trim($nav . ($os ? ' · ' . $os : ''));
};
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
          <h1>Sécurité de mon compte</h1>
          <p class="mb-0">Face ID, compte Google, session en cours et dernières connexions.</p>
        </div>
      </div>
    </div>

    <section class="section pt-2">
      <div class="container">
        <?= bandeauFlash($flash) ?>
        <div class="row g-4">
          <!-- Passkeys -->
          <div class="col-lg-7">
            <div class="sanad-card h-100">
              <div class="d-flex align-items-center gap-3 mb-3">
                <span class="sn-icone m-0"><i class="bi bi-fingerprint"></i></span>
                <div>
                  <h2 class="h5 mb-0">Face ID / empreinte (passkeys)</h2>
                  <p class="text-body-secondary small mb-0">Connectez-vous sans mot de passe, avec le visage, le doigt ou le code de votre appareil.</p>
                </div>
              </div>
              <div id="diagnosticPasskey" role="status" hidden></div>
              <div class="alert alert-danger" id="erreurPasskey" role="alert" hidden></div>
              <ol class="small text-body-secondary ps-3">
                <li>Donnez un nom à cet appareil puis cliquez « Activer ».</li>
                <li>Votre appareil demande votre visage, votre empreinte ou votre code (Windows Hello).</li>
                <li>Ensuite, sur la page de connexion : « Se connecter avec Face ID / empreinte ».</li>
              </ol>
              <form id="formPasskey" class="row g-2 align-items-end mb-3">
                <div class="col-sm-7">
                  <label class="form-label" for="nomAppareil">Nom de cet appareil</label>
                  <input class="form-control" id="nomAppareil" name="nom" maxlength="60" placeholder="Ex. : iPhone de <?= e($moi->getPrenom()) ?>">
                </div>
                <div class="col-sm-5 d-grid"><button type="submit" class="sn-btn sn-btn-primary"><i class="bi bi-plus-lg"></i> Activer sur cet appareil</button></div>
              </form>
              <?php if (empty($passkeys)): ?>
                <p class="text-body-secondary mb-0"><i class="bi bi-info-circle"></i> Aucune passkey pour l’instant.</p>
              <?php else: ?>
                <ul class="list-unstyled mb-0">
                  <?php foreach ($passkeys as $p): ?>
                    <li class="d-flex align-items-center gap-3 py-2 border-top">
                      <i class="bi bi-phone fs-4 text-body-secondary"></i>
                      <div class="flex-grow-1">
                        <strong><?= e($p['nom']) ?></strong>
                        <div class="small text-body-secondary">Ajoutée le <?= e(dateFr($p['dateCreation'])) ?> · <?= $p['dernierUsage'] ? 'utilisée le ' . e(dateFr($p['dernierUsage'], true)) : 'jamais utilisée' ?></div>
                      </div>
                      <form action="index.php?page=passkey-supprimer" method="post" data-confirm="Retirer la passkey « <?= e($p['nom']) ?> » ?">
                        <?= champCsrf($csrfToken) ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="sn-btn sn-btn-danger sn-btn-sm" type="submit" aria-label="Retirer <?= e($p['nom']) ?>"><i class="bi bi-trash"></i></button>
                      </form>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
              <p class="small text-body-secondary mt-3 mb-0"><i class="bi bi-shield-lock"></i> Seule une clé publique est enregistrée chez nous : votre visage et vos empreintes ne quittent jamais votre appareil.</p>
            </div>
          </div>

          <!-- Session + Google -->
          <div class="col-lg-5">
            <div class="sanad-card mb-4">
              <h2 class="h5"><i class="bi bi-activity text-success"></i> Session en cours</h2>
              <dl class="row small mb-0">
                <dt class="col-6">Connecté(e) avec</dt><dd class="col-6"><i class="bi <?= e($methodes[$session['methode']][0] ?? 'bi-key') ?>"></i> <?= e($methodes[$session['methode']][1] ?? '') ?></dd>
                <dt class="col-6">Depuis</dt><dd class="col-6"><?= e(date('d/m/Y à H:i', $session['depuis'])) ?></dd>
                <dt class="col-6">Déconnexion automatique</dt><dd class="col-6">après <?= (int) $session['inactivite'] ?> min d’inactivité, et au plus tard le <?= e(date('d/m à H:i', $session['finMax'])) ?></dd>
              </dl>
            </div>
            <div class="sanad-card">
              <h2 class="h5"><i class="bi bi-google"></i> Compte Google</h2>
              <?php if ($moi->getGoogleId()): ?>
                <p class="mb-0"><span class="badge text-bg-success">Relié</span> Vous pouvez vous connecter avec Google (<?= e($moi->getEmail()) ?>).</p>
              <?php else: ?>
                <p class="mb-0 text-body-secondary">Non relié. Utilisez « Continuer avec Google » sur la page de connexion avec la même adresse (<?= e($moi->getEmail()) ?>) pour le relier.</p>
              <?php endif; ?>
            </div>
          </div>

          <!-- Historique -->
          <div class="col-12">
            <div class="sanad-card">
              <h2 class="h5">Dernières connexions</h2>
              <p class="small text-body-secondary">Une connexion que vous ne reconnaissez pas ? Changez votre mot de passe dans <a href="index.php?page=compte">Mon compte</a>.</p>
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead><tr><th scope="col">Date</th><th scope="col">Méthode</th><th scope="col">Appareil</th><th scope="col">Adresse IP</th></tr></thead>
                  <tbody>
                    <?php foreach ($journal as $j): ?>
                      <tr>
                        <td><?= e(dateFr($j['dateConnexion'], true)) ?></td>
                        <td><i class="bi <?= e($methodes[$j['methode']][0] ?? 'bi-key') ?>"></i> <?= e($methodes[$j['methode']][1] ?? $j['methode']) ?></td>
                        <td><?= e($navigateur((string) $j['navigateur'])) ?></td>
                        <td><code><?= e($j['ip']) ?></code></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
