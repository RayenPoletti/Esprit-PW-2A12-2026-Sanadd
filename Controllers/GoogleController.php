<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/WebAuthn.php';

/**
 * Module commun (sécurité) · connexion / inscription avec un compte Google (OAuth 2.0 + OpenID Connect).
 *
 *   1. ?page=google        : on envoie le visiteur chez Google avec un « state » et un « nonce » aléatoires ;
 *   2. ?page=google-retour : Google renvoie un code ; le serveur l'échange (en HTTPS, avec la clé secrète)
 *      contre un jeton d'identité, vérifie le state, l'audience, l'émetteur, l'expiration et le nonce,
 *      puis connecte le compte (création d'un compte « membre » s'il n'existe pas encore).
 *
 * Les clés se trouvent dans config.local.php (jamais sur GitHub). Voir le README pour les obtenir.
 */
class GoogleController extends Controller
{
    private const URL_AUTORISATION = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const URL_JETON = 'https://oauth2.googleapis.com/token';

    private PDO $db;
    private AuthController $auth;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->auth = new AuthController();
    }

    /**
     * Clés Google absentes : on affiche la page d'aide avec l'adresse de retour EXACTE à déclarer chez Google
     * (c'est l'erreur la plus fréquente : « redirect_uri_mismatch »).
     */
    private function nonConfigure(): never
    {
        $this->view('google_config', [
            'urlRetour'   => $this->urlRetour(),
            'fichierLocal' => is_file(__DIR__ . '/../config.local.php'),
            'curl'        => function_exists('curl_init'),
            'openssl'     => extension_loaded('openssl'),
        ]);
        exit;
    }

    /** Adresse de retour déclarée dans la console Google (par défaut : ce site + ?page=google-retour). */
    private function urlRetour(): string
    {
        if (GOOGLE_REDIRECT_URI !== '') {
            return GOOGLE_REDIRECT_URI;
        }
        $chemin = strtok((string) ($_SERVER['REQUEST_URI'] ?? '/index.php'), '?');
        return WebAuthn::origine() . $chemin . '?page=google-retour';
    }

    // ------------------------------------------------------------------ 1. Départ vers Google
    public function rediriger(): void
    {
        if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
            $this->nonConfigure();
        }
        $_SESSION['google'] = [
            'state'  => bin2hex(random_bytes(16)), // anti CSRF : la réponse doit renvoyer exactement cette valeur
            'nonce'  => bin2hex(random_bytes(16)), // anti rejeu : doit se retrouver dans le jeton d'identité
            'expire' => time() + 600,
        ];
        $this->redirect(self::URL_AUTORISATION . '?' . http_build_query([
            'client_id'     => GOOGLE_CLIENT_ID,
            'redirect_uri'  => $this->urlRetour(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $_SESSION['google']['state'],
            'nonce'         => $_SESSION['google']['nonce'],
            'prompt'        => 'select_account',
        ]));
    }

    // ------------------------------------------------------------------ 2. Retour de Google
    public function retour(): void
    {
        if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
            $this->nonConfigure();
        }
        $attendu = $_SESSION['google'] ?? null;
        unset($_SESSION['google']);
        try {
            if (isset($_GET['error'])) {
                throw new RuntimeException('connexion annulée.');
            }
            if (!$attendu || $attendu['expire'] < time() || !hash_equals($attendu['state'], (string) ($_GET['state'] ?? ''))) {
                throw new RuntimeException('réponse inattendue (state invalide). Recommencez.');
            }
            $code = (string) ($_GET['code'] ?? '');
            if ($code === '' || strlen($code) > 512) {
                throw new RuntimeException('code d’autorisation absent.');
            }
            $profil = $this->profilDepuisCode($code, $attendu['nonce']);
        } catch (Throwable $ex) {
            AuthController::flash('danger', 'Connexion Google impossible : ' . $ex->getMessage());
            $this->redirect('index.php?page=connexion');
        }

        $user = $this->trouverOuCreer($profil);
        if ($user->estBloque()) {
            AuthController::flash('danger', 'Ce compte est bloqué. Contactez l’administrateur.');
            $this->redirect('index.php?page=connexion');
        }
        $this->auth->ouvrirSession($user, 'google');
        AuthController::flash('success', 'Bienvenue ' . $user->getPrenom() . ' ! Vous êtes connecté(e) avec Google.');
        $this->redirect(AuthController::accueilDuRole());
    }

    /**
     * Échange le code contre le jeton d'identité (appel direct serveur → Google en HTTPS) et vérifie son contenu.
     * Le jeton venant directement de Google par une connexion TLS vérifiée, la norme OpenID Connect
     * (§3.1.3.7) permet de se passer de la vérification de sa signature ; on contrôle tous ses champs.
     * @return array{sub: string, email: string, prenom: string, nom: string}
     */
    private function profilDepuisCode(string $code, string $nonce): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('l’extension cURL de PHP est désactivée (php.ini).');
        }
        $ch = curl_init(self::URL_JETON);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri'  => $this->urlRetour(),
                'grant_type'    => 'authorization_code',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true, // certificat de Google vérifié
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        // XAMPP sous Windows n'a souvent pas de liste d'autorités de certification configurée (curl.cainfo vide) :
        // on fournit celle de Mozilla (cacert.pem à la racine du projet), sinon l'appel HTTPS à Google échoue.
        if (is_file(__DIR__ . '/../cacert.pem')) {
            curl_setopt($ch, CURLOPT_CAINFO, __DIR__ . '/../cacert.pem');
        }
        $reponse = curl_exec($ch);
        $statut = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreurReseau = curl_error($ch);
        curl_close($ch);
        if ($reponse === false) {
            throw new RuntimeException('Google injoignable (' . $erreurReseau . '). Vérifiez la connexion Internet du PC.');
        }
        $jeton = json_decode((string) $reponse, true);
        if ($statut !== 200 || empty($jeton['id_token'])) {
            $raison = (string) ($jeton['error'] ?? '');
            throw new RuntimeException(match ($raison) {
                'invalid_client'  => 'ID client ou code secret incorrect dans config.local.php.',
                'redirect_uri_mismatch' => 'l’adresse de retour ne correspond pas à celle déclarée dans la console Google : ' . $this->urlRetour(),
                'invalid_grant'   => 'code expiré ou déjà utilisé, recommencez.',
                default           => 'Google a refusé le code' . ($raison !== '' ? ' (' . $raison . ')' : '') . '.',
            });
        }

        $parties = explode('.', (string) $jeton['id_token']);
        if (count($parties) !== 3) {
            throw new RuntimeException('jeton d’identité mal formé.');
        }
        $infos = json_decode(base64_decode(strtr($parties[1], '-_', '+/')), true);
        if (!is_array($infos)
            || !in_array($infos['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            || ($infos['aud'] ?? '') !== GOOGLE_CLIENT_ID
            || (int) ($infos['exp'] ?? 0) < time()
            || !hash_equals($nonce, (string) ($infos['nonce'] ?? ''))) {
            throw new RuntimeException('jeton d’identité invalide.');
        }
        if (empty($infos['email']) || empty($infos['email_verified']) || empty($infos['sub'])) {
            throw new RuntimeException('adresse e-mail Google non vérifiée.');
        }
        return [
            'sub'    => (string) $infos['sub'],
            'email'  => mb_strtolower((string) $infos['email']),
            'prenom' => mb_substr((string) ($infos['given_name'] ?? 'Membre'), 0, 50),
            'nom'    => mb_substr((string) ($infos['family_name'] ?? 'Sanad'), 0, 50),
        ];
    }

    /** Compte déjà relié à Google, sinon compte avec le même e-mail (on le relie), sinon nouveau compte « membre ». */
    private function trouverOuCreer(array $profil): Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE googleId = :g LIMIT 1');
        $stmt->execute(['g' => $profil['sub']]);
        $row = $stmt->fetch();
        if ($row) {
            return Utilisateur::fromArray($row);
        }
        $existant = $this->auth->findByEmail($profil['email']);
        if ($existant) {
            $this->db->prepare('UPDATE utilisateur SET googleId = :g WHERE id = :id')
                ->execute(['g' => $profil['sub'], 'id' => $existant->getId()]);
            return $existant;
        }
        // Nouveau compte : mot de passe aléatoire inutilisable (l'utilisateur se connecte avec Google
        // ou pourra en définir un depuis « Mon compte »)
        $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, motDePasse, ville, role, statut, points, googleId)
             VALUES (:nom, :prenom, :email, :mdp, \'\', \'membre\', \'actif\', 0, :g)'
        )->execute([
            'nom' => $profil['nom'], 'prenom' => $profil['prenom'], 'email' => $profil['email'],
            'mdp' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), 'g' => $profil['sub'],
        ]);
        return $this->auth->findById((int) $this->db->lastInsertId());
    }
}

