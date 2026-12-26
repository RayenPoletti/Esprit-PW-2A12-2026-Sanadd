<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
foreach (glob(__DIR__ . '/Models/*.php') as $file) {
    require_once $file;
}
foreach (['Controller', 'Validator', 'AuthController', 'CommunauteController', 'PublicationController', 'CommentaireController'] as $class) {
    require_once __DIR__ . '/Controllers/' . $class . '.php';
}
require_once __DIR__ . '/Views/includes/helpers.php';
require_once __DIR__ . '/Views/includes/admin_helpers.php';

$routes = [
    'connexion' => [AuthController::class, 'connexion'],
    'deconnexion' => [AuthController::class, 'deconnexion'],
    'communaute'           => ['CommunauteController', 'index'],
    'communaute-modifier'  => [CommunauteController::class, 'modifier'],
    'communaute-publier'   => ['CommunauteController', 'publier'],
    'media-publication'    => ['CommunauteController', 'media'],
    'communaute-reagir'    => ['CommunauteController', 'reagir'],
    'communaute-resoudre'  => [CommunauteController::class, 'resoudre'],
    'communaute-modifier-commentaire' => [CommunauteController::class, 'modifierCommentaire'],
    'communaute-commenter' => ['CommunauteController', 'commenter'],
    'communaute-signaler'  => ['CommunauteController', 'signaler'],
    'communaute-supprimer' => ['CommunauteController', 'supprimer'],
    'admin/publications'       => ['PublicationController', 'index'],
    'admin/publication-form'   => ['PublicationController', 'create'],
    'admin/publication-edit'   => ['PublicationController', 'edit'],
    'admin/publication-statut' => ['PublicationController', 'statut'],
    'admin/publication-delete' => ['PublicationController', 'delete'],
    'admin/commentaires'       => ['CommentaireController', 'index'],
    'admin/commentaire-form'   => [CommentaireController::class, 'create'],
    'admin/commentaire-edit'   => ['CommentaireController', 'edit'],
    'admin/commentaire-statut' => ['CommentaireController', 'statut'],
    'admin/commentaire-delete' => ['CommentaireController', 'delete'],
];

$page = $_GET['page'] ?? 'communaute';
if (!is_string($page) || !isset($routes[$page])) {
    http_response_code(404);
    exit('Page introuvable.');
}
$backOffice = str_starts_with($page, 'admin/');
if (($backOffice || str_starts_with($page, 'communaute-')) && !AuthController::isAuthenticated()) {
    header('Location: index.php?page=connexion');
    exit;
}
if ($backOffice && !AuthController::isAdmin()) {
    http_response_code(403);
    exit('Cette action est réservée à l’administration.');
}

[$controller, $action] = $routes[$page];
try {
    (new $controller())->$action();
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(503);
    exit('Base de données indisponible. Vérifiez MySQL et suivez les étapes du README.');
}
