<?php
/**
 * Aide à la configuration de la connexion Google (affichée tant que config.local.php n'a pas les clés).
 * Variables : $urlRetour (adresse exacte à déclarer chez Google), $fichierLocal, $curl, $openssl
 */
$pageTitle   = 'Configurer la connexion Google';
$currentPage = 'connexion';
$flash = $flash ?? null;
$etapes = [
    ['Créer un projet', 'Ouvrez <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">console.cloud.google.com</a> avec votre compte Gmail, puis en haut « Sélectionner un projet » → <b>Nouveau projet</b> → nom : <code>Sanad</code> → Créer.'],
    ['Écran de consentement', 'Menu ☰ → <b>API et services</b> → <b>Écran de consentement OAuth</b> (ou « Google Auth Platform ») → <b>Commencer</b>. Nom de l’application : <code>Sanad</code>, e-mail d’assistance : le vôtre, type d’audience : <b>Externe</b>. Dans <b>Audience → Utilisateurs test</b>, ajoutez les adresses Gmail de l’équipe (sinon Google refuse : « accès bloqué »).'],
    ['Créer l’ID client', '<b>API et services → Identifiants → Créer des identifiants → ID client OAuth</b>. Type : <b>Application Web</b>. Dans <b>URI de redirection autorisés</b>, cliquez « Ajouter un URI » et collez EXACTEMENT l’adresse ci-dessous. Créez : Google affiche l’<b>ID client</b> et le <b>Code secret du client</b>.'],
    ['Coller les clés', 'Dans le dossier du projet, copiez <code>config.local.exemple.php</code> et renommez la copie <code>config.local.php</code>. Ouvrez-la et collez l’ID client entre les apostrophes de <code>GOOGLE_CLIENT_ID</code>, et le code secret dans <code>GOOGLE_CLIENT_SECRET</code>. Enregistrez.'],
    ['Tester', 'Rechargez la page de connexion et cliquez « Continuer avec Google ». La première fois, Google peut afficher « Google n’a pas validé cette application » : cliquez <b>Continuer</b> (c’est normal en mode test).'],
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
          <h1>Activer « Continuer avec Google »</h1>
          <p class="mb-0">Google exige des clés propres à votre site. Il faut les créer une seule fois (5 minutes).</p>
        </div>
      </div>
    </div>

    <section class="section pt-2">
      <div class="container" style="max-width: 860px">
        <div class="sanad-card mb-4">
          <h2 class="h5">État de ce serveur</h2>
          <ul class="list-unstyled mb-0">
            <li><?= $fichierLocal ? '✅' : '❌' ?> Fichier <code>config.local.php</code> <?= $fichierLocal ? 'présent, mais les clés sont vides' : 'absent' ?></li>
            <li><?= $curl ? '✅' : '❌' ?> Extension PHP <code>curl</code> <?= $curl ? 'activée' : '— activez « extension=curl » dans php.ini puis redémarrez Apache' ?></li>
            <li><?= $openssl ? '✅' : '❌' ?> Extension PHP <code>openssl</code> <?= $openssl ? 'activée' : '— activez « extension=openssl » dans php.ini puis redémarrez Apache' ?></li>
          </ul>
        </div>

        <div class="sanad-card mb-4">
          <h2 class="h5">Adresse de retour à coller chez Google</h2>
          <p class="small text-body-secondary">Elle doit être <b>identique caractère pour caractère</b> (http, localhost, nom du dossier). Sinon Google affiche « Erreur 400 : redirect_uri_mismatch ».</p>
          <div class="input-group">
            <input class="form-control font-monospace" id="urlRetour" value="<?= e($urlRetour) ?>" readonly aria-label="Adresse de retour">
            <button class="sn-btn sn-btn-primary" type="button" data-copier="#urlRetour"><i class="bi bi-clipboard"></i> Copier</button>
          </div>
        </div>

        <ol class="list-unstyled d-grid gap-3 sn-etapes">
          <?php foreach ($etapes as [$titre, $texte]): ?>
            <li class="sanad-card sn-etape"><h3 class="h6"><?= e($titre) ?></h3><p class="mb-0 text-body-secondary"><?= $texte /* texte fixe écrit ci-dessus, aucune donnée saisie */ ?></p></li>
          <?php endforeach; ?>
        </ol>

        <p class="text-center mt-4"><a class="sn-btn sn-btn-light" href="index.php?page=connexion"><i class="bi bi-arrow-left"></i> Retour à la connexion</a></p>
      </div>
    </section>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
