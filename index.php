<?php
/**
 * Point d'entrée UNIQUE de l'application (structure MVC unique : site + espace professionnel + administration).
 *
 *   index.php?page=accueil              → site (Views/accueil.php)
 *   index.php?page=pro/tableau          → espace professionnel (Views/pro_tableau.php)
 *   index.php?page=admin/dashboard      → administration (Views/admin_dashboard.php)
 *   index.php?page=api/professionnels   → réponses JSON (recherche dynamique, carte)
 *
 * Sécurité (workshop « Session & Sécurité ») :
 *   - session sécurisée, expirations, empreinte, en-têtes HTTP : config.php
 *   - contrôle d'accès : la table $acces et les préfixes admin/ et pro/ sont vérifiés AVANT d'appeler le contrôleur.
 */
declare(strict_types=1);

// Configuration (base de données, session, sécurité)
require_once __DIR__ . '/config.php';

// Modèles : une classe par entité du diagramme de classes
foreach (glob(__DIR__ . '/Models/*.php') as $modele) {
    require_once $modele;
}
// Contrôleurs communs
require_once __DIR__ . '/Controllers/Validator.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/Controller.php';

$routes = [
    // ------------------------------------------------------------------ Site public et membres
    'accueil'             => ['HomeController', 'index'],
    '404'                 => ['HomeController', 'introuvable'],
    'professionnels'      => ['ProfessionnelController', 'index'],
    'programmes'          => ['ProgrammeController', 'index'],
    'programme'           => ['ProgrammeController', 'detail'],
    'programme-inscrire'  => ['ProgrammeController', 'inscrire'],
    'programme-avancer'   => ['ProgrammeController', 'avancer'],
    'programme-quitter'   => ['ProgrammeController', 'quitter'],
    'communaute'           => ['CommunauteController', 'index'],
    'communaute-publier'   => ['CommunauteController', 'publier'],
    'communaute-commenter' => ['CommunauteController', 'commenter'],
    'communaute-signaler'  => ['CommunauteController', 'signaler'],
    'communaute-supprimer' => ['CommunauteController', 'supprimer'],
    'communaute-modifier'  => ['CommunauteController', 'modifier'],
    'communaute-reagir'    => ['CommunauteController', 'reagir'],
    'communaute-resoudre'  => ['CommunauteController', 'resoudre'],
    'communaute-modifier-commentaire' => ['CommunauteController', 'modifierCommentaire'],
    'media-publication'    => ['CommunauteController', 'media'],
    'boutique'            => ['BoutiqueController', 'index'],
    'photo-produit'       => ['BoutiqueController', 'photo'],
    'panier'              => ['BoutiqueController', 'panier'],
    'panier-ajouter'      => ['BoutiqueController', 'ajouter'],
    'panier-modifier'     => ['BoutiqueController', 'modifierPanier'],
    'panier-commander'    => ['BoutiqueController', 'commander'],
    'commande-annuler'    => ['BoutiqueController', 'annuler'],
    'rendezvous'          => ['ProfessionnelController', 'rendezvous'],
    'rendezvous-annuler'  => ['ProfessionnelController', 'annuler'],
    'audits'              => ['AuditController', 'index'],
    'lieux'               => ['LieuController', 'liste'],
    'lieu'                => ['LieuController', 'detail'],
    'lieu-rapport'        => ['LieuController', 'rapport'],
    'photo-audit'         => ['AuditController', 'photo'],

    // ------------------------------------------------------------------ Module commun : comptes, sécurité, passeport
    'connexion'           => ['CompteController', 'connexion'],
    'inscription'         => ['CompteController', 'inscription'],
    'deconnexion'         => ['CompteController', 'deconnexion'],
    'compte'              => ['CompteController', 'profil'],
    'compte-motdepasse'   => ['CompteController', 'motDePasse'],
    'securite'            => ['SecuriteController', 'index'],
    'google'              => ['GoogleController', 'rediriger'],
    'google-retour'       => ['GoogleController', 'retour'],
    'passkey-options-creation'  => ['PasskeyController', 'optionsCreation'],
    'passkey-enregistrer'       => ['PasskeyController', 'enregistrer'],
    'passkey-options-connexion' => ['PasskeyController', 'optionsConnexion'],
    'passkey-connexion'         => ['PasskeyController', 'connexion'],
    'passkey-supprimer'         => ['PasskeyController', 'supprimer'],
    'passeport'           => ['PasseportController', 'index'],
    'passeport-supprimer' => ['PasseportController', 'supprimer'],
    'carte-pro'           => ['VerificationController', 'carte'],

    // ------------------------------------------------------------------ Recherche dynamique (réponses JSON)
    'api/professionnels'  => ['ProfessionnelController', 'rechercher'],

    // ------------------------------------------------------------------ Espace professionnel (module 2)
    'pro/tableau'         => ['EspaceProController', 'tableau'],
    'pro/rendezvous'      => ['EspaceProController', 'rendezvous'],
    'pro/rdv-statut'      => ['EspaceProController', 'changerStatut'],
    'pro/agenda'          => ['EspaceProController', 'agenda'],
    'pro/taches'          => ['EspaceProController', 'taches'],
    'pro/tache-ajouter'   => ['EspaceProController', 'ajouterTache'],
    'pro/tache-basculer'  => ['EspaceProController', 'basculerTache'],
    'pro/tache-supprimer' => ['EspaceProController', 'supprimerTache'],
    'pro/cabinet'         => ['EspaceProController', 'cabinet'],
    'fiche'                 => ['FicheMedicaleController', 'maFiche'],
    'patients'              => ['FicheMedicaleController', 'patients'],
    'dossier'               => ['FicheMedicaleController', 'dossier'],
    'consultation-modifier' => ['FicheMedicaleController', 'modifierConsultation'],

    // ------------------------------------------------------------------ Administration (rôle admin)
    'admin/dashboard' => ['DashboardController', 'index'],
    // Module commun · Utilisateur ↔ Passeport
    'admin/utilisateurs'       => ['UtilisateurController', 'index'],
    'admin/utilisateur-form'   => ['UtilisateurController', 'create'],
    'admin/utilisateur-edit'   => ['UtilisateurController', 'edit'],
    'admin/utilisateur-delete' => ['UtilisateurController', 'delete'],
    'admin/utilisateur-toggle' => ['UtilisateurController', 'toggle'],
    'admin/passeports'         => ['PasseportController', 'gerer'],
    'admin/verifications'      => ['VerificationController', 'index'],
    'admin/verification-decision' => ['VerificationController', 'decider'],
    // Module 1 · Rayen Poletti · Lieu ↔ Audit
    'admin/lieux'        => ['LieuController', 'index'],
    'admin/lieu-form'    => ['LieuController', 'create'],
    'admin/lieu-edit'    => ['LieuController', 'edit'],
    'admin/lieu-delete'  => ['LieuController', 'delete'],
    'admin/audits'       => ['AuditController', 'gerer'],
    'admin/audit-form'   => ['AuditController', 'create'],
    'admin/audit-edit'   => ['AuditController', 'edit'],
    'admin/audit-statut' => ['AuditController', 'statut'],
    'admin/audit-delete' => ['AuditController', 'delete'],
    'admin/audits-stats' => ['AuditController', 'statistiques'],
    'admin/interventions'       => ['InterventionController', 'index'],
    'admin/intervention-form'   => ['InterventionController', 'create'],
    'admin/intervention-edit'   => ['InterventionController', 'edit'],
    'admin/intervention-statut' => ['InterventionController', 'statut'],
    'admin/intervention-delete' => ['InterventionController', 'delete'],
    // Module 2 · Aziz Kouki · Professionnel ↔ RendezVous
    'admin/professionnels'       => ['ProfessionnelController', 'gerer'],
    'admin/professionnel-form'   => ['ProfessionnelController', 'create'],
    'admin/professionnel-edit'   => ['ProfessionnelController', 'edit'],
    'admin/professionnel-toggle' => ['ProfessionnelController', 'toggle'],
    'admin/professionnel-delete' => ['ProfessionnelController', 'delete'],
    'admin/rendezvous'        => ['RendezVousController', 'index'],
    'admin/rendezvous-form'   => ['RendezVousController', 'create'],
    'admin/rendezvous-edit'   => ['RendezVousController', 'edit'],
    'admin/rendezvous-statut' => ['RendezVousController', 'statut'],
    'admin/rendezvous-delete' => ['RendezVousController', 'delete'],
    // Module 3 · Rayen Marzougi · Programme ↔ Séance
    'admin/programmes'       => ['ProgrammeController', 'gerer'],
    'admin/programme-form'   => ['ProgrammeController', 'create'],
    'admin/programme-edit'   => ['ProgrammeController', 'edit'],
    'admin/programme-delete' => ['ProgrammeController', 'delete'],
    'admin/seances'          => ['SeanceController', 'index'],
    'admin/seance-form'      => ['SeanceController', 'create'],
    'admin/seance-edit'      => ['SeanceController', 'edit'],
    'admin/seance-delete'    => ['SeanceController', 'delete'],
    // Module 4 · Houssem Hafsi · Publication ↔ Commentaire
    'admin/publications'       => ['PublicationController', 'index'],
    'admin/publication-form'   => ['PublicationController', 'create'],
    'admin/publication-edit'   => ['PublicationController', 'edit'],
    'admin/publication-statut' => ['PublicationController', 'statut'],
    'admin/publication-delete' => ['PublicationController', 'delete'],
    'admin/commentaires'       => ['CommentaireController', 'index'],
    'admin/commentaire-form'   => ['CommentaireController', 'create'],
    'admin/commentaire-edit'   => ['CommentaireController', 'edit'],
    'admin/commentaire-statut' => ['CommentaireController', 'statut'],
    'admin/commentaire-delete' => ['CommentaireController', 'delete'],
    // Module 5 · Karim Bousetta · Produit ↔ Commande
    'admin/produits'        => ['ProduitController', 'index'],
    'admin/produit-form'    => ['ProduitController', 'create'],
    'admin/produit-edit'    => ['ProduitController', 'edit'],
    'admin/produit-delete'  => ['ProduitController', 'delete'],
    'admin/commandes'       => ['CommandeController', 'index'],
    'admin/commande-statut' => ['CommandeController', 'statut'],
    'admin/commande-delete' => ['CommandeController', 'delete'],
    'admin/404'             => ['ErrorController', 'notFound'],
];

/**
 * Contrôle d'accès selon le rôle (en plus des préfixes : admin/ → admin, pro/ → professionnel).
 *   absent      → page publique
 *   'connecte'  → il faut être connecté (tous les rôles)
 *   [rôles...]  → il faut avoir l'un de ces rôles (sinon erreur 403)
 */
$acces = [
    'compte'              => 'connecte',
    'compte-motdepasse'   => 'connecte',
    'securite'            => 'connecte',
    'passkey-options-creation' => 'connecte',
    'passkey-enregistrer'      => 'connecte',
    'passkey-supprimer'        => 'connecte',
    'passeport'           => 'connecte',
    'passeport-supprimer' => 'connecte',
    'carte-pro'           => ['admin', 'professionnel'],
    'rendezvous'          => 'connecte',
    'rendezvous-annuler'  => 'connecte',
    'programme-inscrire'  => 'connecte',
    'programme-avancer'   => 'connecte',
    'programme-quitter'   => 'connecte',
    'communaute-publier'   => 'connecte',
    'communaute-commenter' => 'connecte',
    'communaute-signaler'  => 'connecte',
    'communaute-supprimer' => 'connecte',
    'communaute-modifier'  => 'connecte',
    'communaute-reagir'    => 'connecte',
    'communaute-resoudre'  => 'connecte',
    'communaute-modifier-commentaire' => 'connecte',
    'panier'               => 'connecte',
    'panier-ajouter'       => 'connecte',
    'panier-modifier'      => 'connecte',
    'panier-commander'     => 'connecte',
    'commande-annuler'     => 'connecte',
    'audits'              => ['ambassadeur', 'admin'],
    'fiche'                 => 'connecte',
    'patients'              => ['professionnel'],
    'dossier'               => ['professionnel'],
    'consultation-modifier' => ['professionnel'],
];

$page = (string) ($_GET['page'] ?? 'accueil');
$espaceAdmin = str_starts_with($page, 'admin/');
if (!isset($routes[$page])) {
    if ($espaceAdmin) {
        http_response_code(404);
        $page = 'admin/404';
    } else {
        $page = '404';
    }
}

// Politique de sécurité du contenu (CSP) : chaque espace n'autorise que ce dont il a besoin.
if ($espaceAdmin) {
    // L'administration charge Alpine.js (jsDelivr), qui a besoin de 'unsafe-eval' pour ses expressions x-data.
    $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; "
         . "img-src 'self' data: blob:; media-src 'self' blob:; connect-src 'self'; form-action 'self'; frame-ancestors 'none'";
} else {
    // Le site n'exécute que des scripts locaux + Leaflet (carte) ; tuiles de carte OpenStreetMap.
    $csp = "default-src 'self'; script-src 'self' https://unpkg.com; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://unpkg.com; "
         . "font-src 'self' https://fonts.gstatic.com data:; "
         . "img-src 'self' data: blob: https://*.tile.openstreetmap.org https://unpkg.com; "
         . "connect-src 'self'; media-src 'self' blob:; form-action 'self'; frame-ancestors 'none'";
}
demarrerApplication($csp);

// Fonctions d'affichage propres à chaque espace
require_once __DIR__ . ($espaceAdmin ? '/Views/includes/admin_helpers.php' : '/Views/includes/helpers.php');

$regle = $acces[$page] ?? null;
if ($espaceAdmin) {
    $regle = ['admin'];
} elseif (str_starts_with($page, 'pro/')) {
    $regle = ['professionnel'];
}
$vue403 = __DIR__ . ($espaceAdmin ? '/Views/admin_403.php' : '/Views/403.php');
if ($regle === 'connecte') {
    AuthController::requireAuth('index.php?page=connexion');
} elseif (is_array($regle)) {
    AuthController::requireRole($regle, 'index.php?page=connexion', $vue403);
}

[$controller, $action] = $routes[$page];
// Travail en équipe : tant que le responsable d'un module n'a pas fusionné sa branche,
// son contrôleur n'existe pas encore → page d'information au lieu d'une erreur fatale.
if (!is_file(__DIR__ . '/Controllers/' . $controller . '.php')) {
    http_response_code(503);
    require __DIR__ . '/Views/module_absent.php';
    exit;
}
require_once __DIR__ . '/Controllers/' . $controller . '.php';
(new $controller())->$action();
