<?php
/**
 * Modèle de config.local.php — copiez ce fichier en « config.local.php » puis remplissez-le.
 * config.local.php est listé dans .gitignore : vos clés ne partent JAMAIS sur GitHub.
 *
 * Connexion avec Google (facultatif) — voir le README, section « Connexion avec Google » :
 *   1. https://console.cloud.google.com → créer un projet → « API et services » → « Identifiants » ;
 *   2. « Créer des identifiants » → « ID client OAuth » → type « Application Web » ;
 *   3. « URI de redirection autorisés » : http://localhost/Esprit-PW-2A12-2026-Sanad/index.php?page=google-retour
 *   4. copier l'ID client et le code secret ci-dessous.
 */
define('GOOGLE_CLIENT_ID', '');          // ex. : 1234567890-abcdef.apps.googleusercontent.com
define('GOOGLE_CLIENT_SECRET', '');      // ex. : GOCSPX-...
define('GOOGLE_REDIRECT_URI', '');       // vide = calculée automatiquement (…/index.php?page=google-retour)
