<?php
/**
 * Page affichée quand une partie du site n'a pas encore été ajoutée au dépôt par son responsable
 * (travail en équipe : chaque module arrive par sa propre branche Git).
 * Variables disponibles : $page (route demandée), $controller (contrôleur attendu)
 */
$responsables = [
    'Lieu' => 'Module 1 · Rayen Poletti', 'Audit' => 'Module 1 · Rayen Poletti', 'Intervention' => 'Module 1 · Rayen Poletti',
    'Professionnel' => 'Module 2 · Aziz Kouki', 'RendezVous' => 'Module 2 · Aziz Kouki', 'EspacePro' => 'Module 2 · Aziz Kouki',
    'Verification' => 'Module 2 · Aziz Kouki', 'FicheMedicale' => 'Module 2 · Aziz Kouki',
    'Programme' => 'Module 3 · Rayen Marzougi', 'Seance' => 'Module 3 · Rayen Marzougi', 'Securite' => 'Commun · Rayen Marzougi',
    'Publication' => 'Module 4 · Houssem Hafsi', 'Commentaire' => 'Module 4 · Houssem Hafsi', 'Communaute' => 'Module 4 · Houssem Hafsi',
    'Utilisateur' => 'Commun · Houssem Hafsi',
    'Produit' => 'Module 5 · Karim Bousetta', 'Commande' => 'Module 5 · Karim Bousetta', 'Boutique' => 'Module 5 · Karim Bousetta',
    'Passeport' => 'Commun · Karim Bousetta', 'Passkey' => 'Commun · Karim Bousetta', 'Google' => 'Commun · Karim Bousetta',
];
$qui = $responsables[str_replace('Controller', '', $controller)] ?? 'un membre de l’équipe';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Partie en cours d’ajout · Sanad</title>
  <link href="Views/assets/lib/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="Views/assets/css/main.css" rel="stylesheet">
</head>
<body>
  <main class="container py-5 text-center" style="max-width: 640px">
    <img src="Views/assets/img/sanad-icon.svg" alt="" width="64" height="64" class="mb-3">
    <h1 class="h3">Cette partie n’est pas encore dans le dépôt</h1>
    <p class="text-body-secondary">La page « <?= e($page) ?> » fait partie du <strong><?= e($qui) ?></strong>.
      Elle apparaîtra dès que sa branche sera fusionnée dans <code>main</code>.</p>
    <a class="sn-btn sn-btn-primary" href="index.php?page=accueil">Retour à l’accueil</a>
  </main>
</body>
</html>
