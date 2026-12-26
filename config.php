<?php
/**
 * config.php — configuration unique de l'application (site + espace professionnel + administration).
 *   1. connexion à la base : classe Database (Singleton PDO)
 *   2. session sécurisée (workshop « Session & Sécurité », renforcé) et en-têtes HTTP
 *   3. clés des services externes (connexion Google) lues dans config.local.php, jamais envoyé sur GitHub
 *   4. fonctions utilitaires e() (anti-XSS) et rediriger()
 * Seules les constantes HOST, DBNAME, USER et PASSWORD sont à adapter à votre XAMPP / WAMP.
 */

// =====================================================================
// 1. Connexion à la base de données
// =====================================================================
class Database
{
    // --- À adapter à votre installation locale (XAMPP / WAMP) ---
    private const HOST     = 'localhost';
    private const DBNAME   = 'sanad';
    private const USER     = 'root';
    private const PASSWORD = '';

    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . self::HOST . ';dbname=' . self::DBNAME . ';charset=utf8mb4',
                    self::USER,
                    self::PASSWORD,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // une erreur SQL lève une exception
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées (anti injection SQL)
                    ]
                );
            } catch (PDOException $e) {
                // On n'affiche pas le détail technique à l'utilisateur
                error_log($e->getMessage());
                http_response_code(500);
                die('Erreur : connexion à la base de données impossible. Vérifiez config.php et que MySQL est démarré.');
            }
        }
        return self::$pdo;
    }
}

// =====================================================================
// 2. Clés des services externes (facultatives)
// =====================================================================
// config.local.php est listé dans .gitignore : les secrets ne partent jamais sur GitHub.
// Copiez config.local.exemple.php en config.local.php puis remplissez-le (voir README).
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}
defined('GOOGLE_CLIENT_ID')     || define('GOOGLE_CLIENT_ID', '');
defined('GOOGLE_CLIENT_SECRET') || define('GOOGLE_CLIENT_SECRET', '');
defined('GOOGLE_REDIRECT_URI')  || define('GOOGLE_REDIRECT_URI', '');

/** Dossier des cartes professionnelles envoyées à l'inscription (hors de Views/, interdit d'accès direct). */
const DOSSIER_UPLOADS = __DIR__ . '/uploads';

// =====================================================================
// 3. Session sécurisée et en-têtes HTTP
// =====================================================================
const SESSION_INACTIVITE  = 1800;  // 30 min sans activité → déconnexion
const SESSION_DUREE_MAX   = 28800; // 8 h après la connexion → déconnexion, même si l'utilisateur est actif
const SESSION_REGENERER   = 600;   // nouvel identifiant de session toutes les 10 min

/** Vrai si la page est servie en HTTPS. */
function estHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
}

/** Empreinte du navigateur : si l'identifiant de session est volé et utilisé ailleurs, l'empreinte ne correspond plus. */
function empreinteNavigateur(): string
{
    return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
}

/** Termine la session courante et en ouvre une nouvelle, vide, avec un message. */
function reinitialiserSession(string $type, string $message): void
{
    $_SESSION = [];
    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * @param string $csp politique Content-Security-Policy propre à l'espace (l'administration charge Alpine.js depuis un CDN)
 */
function demarrerApplication(string $csp): void
{
    // 1. Session sécurisée (les ini_set doivent précéder session_start)
    session_name('SANADSESSID');                    // nom neutre : ne révèle pas « PHP »
    ini_set('session.use_strict_mode', '1');        // refuse un identifiant de session inventé (fixation de session)
    ini_set('session.use_only_cookies', '1');       // jamais d'identifiant dans l'URL
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');        // cookie invisible pour JavaScript (vol de session via XSS)
    ini_set('session.cookie_samesite', 'Lax');      // cookie non envoyé par les formulaires d'un site tiers (CSRF)
    ini_set('session.cookie_secure', estHttps() ? '1' : '0'); // en HTTPS, le cookie ne circule jamais en clair
    ini_set('session.gc_maxlifetime', (string) SESSION_INACTIVITE);
    session_start();

    $maintenant = time();

    // 2. Expiration par inactivité (30 min)
    if (isset($_SESSION['last_activity']) && $maintenant - $_SESSION['last_activity'] > SESSION_INACTIVITE) {
        reinitialiserSession('info', 'Votre session a expiré après 30 minutes d’inactivité. Reconnectez-vous.');
    }
    // 3. Durée maximale d'une connexion (8 h)
    if (isset($_SESSION['login_time']) && $maintenant - $_SESSION['login_time'] > SESSION_DUREE_MAX) {
        reinitialiserSession('info', 'Par sécurité, reconnectez-vous (connexion ouverte depuis plus de 8 heures).');
    }
    // 4. Empreinte du navigateur : une session utilisée depuis un autre navigateur est détruite (vol de cookie)
    if (isset($_SESSION['empreinte']) && !hash_equals($_SESSION['empreinte'], empreinteNavigateur())) {
        reinitialiserSession('danger', 'Session interrompue par sécurité. Reconnectez-vous.');
    }
    // 5. Nouvel identifiant de session à intervalle régulier (limite la durée de vie d'un identifiant volé)
    if (!isset($_SESSION['regenere'])) {
        $_SESSION['regenere'] = $maintenant;
    } elseif ($maintenant - $_SESSION['regenere'] > SESSION_REGENERER) {
        session_regenerate_id(true);
        $_SESSION['regenere'] = $maintenant;
    }
    $_SESSION['last_activity'] = $maintenant;

    // 6. En-têtes HTTP de sécurité
    header('X-Frame-Options: DENY');                               // anti clickjacking
    header('X-Content-Type-Options: nosniff');                     // pas de devinette du type MIME
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Permissions-Policy: camera=(self), geolocation=(self), microphone=(), payment=(), '
        . 'publickey-credentials-get=(self), publickey-credentials-create=(self)');
    header('Content-Security-Policy: ' . $csp);                    // seconde barrière contre le XSS
    if (estHttps()) {
        header('Strict-Transport-Security: max-age=31536000');     // le navigateur n'utilisera plus que HTTPS
    }
    if (!empty($_SESSION['user_id'])) {
        // Pages personnelles : jamais gardées en cache (bouton « retour » après déconnexion)
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
    }

    // 7. Le rôle et le statut sont relus en base à chaque requête :
    //    un compte bloqué ou supprimé perd immédiatement l'accès.
    if (AuthController::isAuthenticated()) {
        (new AuthController())->rafraichirSession();
    }
}

// =====================================================================
// 4. Fonctions utilitaires
// =====================================================================
/** Échappe une valeur avant affichage (protection XSS). */
if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

/** Redirige puis arrête le script. */
function rediriger(string $url): void
{
    header('Location: ' . $url);
    exit;
}
