<?php
/**
 * Controllers/AuthController.php — Module commun (toute l'équipe).
 * Authentification (mot de passe, Google, passkey), sessions, rôles, anti force brute et jeton CSRF.
 * Toutes les requêtes SQL sont préparées (protection contre l'injection SQL).
 */
class AuthController
{
    /** Anti force brute : au-delà de 5 échecs en 15 minutes, la connexion est bloquée temporairement. */
    public const MAX_ECHECS = 5;
    public const FENETRE_ECHECS = 900;

    /** Rôles qu'un visiteur peut choisir à l'inscription (jamais « admin » ni « ambassadeur »). */
    public const ROLES_INSCRIPTION = ['membre', 'aidant', 'professionnel'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // ÉTAT DE LA SESSION ET RÔLES
    // ==============================================================
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    /** Vrai si l'utilisateur connecté a l'un des rôles donnés. */
    /** Raccourci : l'utilisateur connecté est-il administrateur ? */
    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    public static function hasRole(string ...$roles): bool
    {
        return self::isAuthenticated() && in_array($_SESSION['role'] ?? '', $roles, true);
    }

    /** Arrête la page si personne n'est connecté (redirection vers la connexion). */
    public static function requireAuth(string $urlConnexion): void
    {
        if (!self::isAuthenticated()) {
            // Garde le message « session expirée » s'il existe déjà
            $_SESSION['flash'] = $_SESSION['flash'] ?? ['type' => 'info', 'message' => 'Connectez-vous pour accéder à cette page.'];
            header('Location: ' . $urlConnexion);
            exit;
        }
    }

    /**
     * Arrête la page si l'utilisateur n'a pas l'un des rôles exigés (erreur 403).
     * Ce contrôle est refait sur CHAQUE page sensible, jamais seulement à la connexion.
     */
    public static function requireRole(array $roles, string $urlConnexion, string $vue403): void
    {
        self::requireAuth($urlConnexion);
        if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
            http_response_code(403);
            $rolesExiges = $roles;
            require $vue403;
            exit;
        }
    }

    /** Relit le compte en base : un compte supprimé ou bloqué est déconnecté immédiatement. */
    public function rafraichirSession(): void
    {
        $user = $this->findById((int) $_SESSION['user_id']);
        if (!$user || $user->estBloque()) {
            $this->logout();
            session_start();
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Votre compte n’est plus accessible. Contactez l’administrateur.'];
            return;
        }
        $_SESSION['role']   = $user->getRole();
        $_SESSION['prenom'] = $user->getPrenom();
        $_SESSION['nom']    = $user->getNom();
    }

    // ==============================================================
    // ACCÈS AUX DONNÉES (requêtes préparées)
    // ==============================================================
    public function findById(int $id): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    public function findByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    /**
     * Compte relié à un numéro de téléphone (espaces, points et tirets ignorés : « +216 20 123 456 » = « +21620123456 »).
     * Si plusieurs comptes ont le même numéro, on refuse : il faut alors se connecter avec l'e-mail.
     */
    public function findByTelephone(string $telephone): ?Utilisateur
    {
        $numero = preg_replace('/[\s.\-]/', '', $telephone);
        if (!preg_match('/^\+?\d{8,15}$/', $numero)) {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT * FROM utilisateur WHERE REPLACE(REPLACE(REPLACE(telephone, ' ', ''), '.', ''), '-', '') IN (:n1, :n2) LIMIT 2"
        );
        // 20123456 et +21620123456 désignent le même numéro tunisien
        $stmt->execute(['n1' => $numero, 'n2' => str_starts_with($numero, '+') ? $numero : '+216' . $numero]);
        $rows = $stmt->fetchAll();
        return count($rows) === 1 ? Utilisateur::fromArray($rows[0]) : null;
    }

    /** Vrai si l'e-mail est déjà pris par un autre compte que $saufId. */
    public function emailExiste(string $email, int $saufId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM utilisateur WHERE email = :email AND id <> :id LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email)), 'id' => $saufId]);
        return (bool) $stmt->fetch();
    }

    // ==============================================================
    // INSCRIPTION (Front Office)
    // ==============================================================
    /**
     * Crée le compte (rôle choisi parmi ROLES_INSCRIPTION). L'id du nouveau compte est rangé dans $nouvelId.
     * Un Validator déjà préparé (champs du professionnel) peut être transmis pour réunir toutes les erreurs.
     * @return array<string,string> erreurs par champ (tableau vide = succès)
     */
    public function register(array $post, ?int &$nouvelId = null, ?Validator $v = null): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['_form' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }

        $v = $v ?? new Validator($post);
        $v->dansListe('role', self::ROLES_INSCRIPTION, 'Le type de compte')
          ->obligatoire('prenom', 'Le prénom')->nom('prenom', 'Le prénom')
          ->obligatoire('nom', 'Le nom')->nom('nom', 'Le nom')
          ->obligatoire('email', 'L’e-mail')->email('email')
          ->nom('ville', 'La ville')
          ->obligatoire('motDePasse', 'Le mot de passe')->motDePasse('motDePasse')
          ->identique('confirmation', 'motDePasse', 'Les deux mots de passe ne sont pas identiques.');
        if (!$v->echoue() && $this->emailExiste($v->valeur('email'))) {
            $v->erreur('email', 'Un compte existe déjà avec cet e-mail.');
        }
        if ($v->echoue()) {
            return $v->erreurs();
        }

        // Rôle limité à ROLES_INSCRIPTION : un visiteur ne peut jamais se créer un compte administrateur
        $stmt = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, motDePasse, ville, role, statut, points)
             VALUES (:nom, :prenom, :email, :motDePasse, :ville, :role, :statut, 0)'
        );
        $stmt->execute([
            'nom'        => $v->valeur('nom'),
            'prenom'     => $v->valeur('prenom'),
            'email'      => mb_strtolower($v->valeur('email')),
            'motDePasse' => password_hash($post['motDePasse'], PASSWORD_DEFAULT),
            'ville'      => $v->valeur('ville'),
            'role'       => $v->valeur('role') !== '' ? $v->valeur('role') : 'membre',
            'statut'     => 'actif',
        ]);
        $nouvelId = (int) $this->db->lastInsertId();
        return [];
    }

    // ==============================================================
    // CONNEXION / DÉCONNEXION
    // ==============================================================
    /** @return array<string,string> erreurs (tableau vide = succès) */
    public function login(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['_form' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $email = mb_strtolower(trim((string) ($post['email'] ?? '')));
        $motDePasse = (string) ($post['motDePasse'] ?? '');
        if ($email === '' || $motDePasse === '') {
            return ['_form' => 'Saisissez votre e-mail (ou téléphone) et votre mot de passe.'];
        }

        // Anti force brute : trop d'échecs récents pour cet e-mail ou cette adresse IP → on ne vérifie même pas
        $minutes = $this->minutesDeBlocage($email);
        if ($minutes > 0) {
            return ['_form' => 'Trop de tentatives échouées. Réessayez dans ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '') . '.'];
        }

        // Connexion avec l'e-mail ou le numéro de téléphone (idée du module 5 · Karim Bousetta)
        $user = str_contains($email, '@') ? $this->findByEmail($email) : $this->findByTelephone($email);
        // Message volontairement général : on ne dit jamais si c'est l'e-mail ou le mot de passe qui est faux
        if (!$user || !password_verify($motDePasse, $user->getMotDePasse())) {
            $this->enregistrerEchec($email);
            $restant = self::MAX_ECHECS - $this->nombreEchecs($email);
            return ['_form' => 'Identifiant ou mot de passe incorrect.'
                . ($restant > 0 && $restant <= 2 ? ' Encore ' . $restant . ' essai' . ($restant > 1 ? 's' : '') . ' avant un blocage de 15 minutes.' : '')];
        }
        if ($user->estBloque()) {
            return ['_form' => 'Ce compte est bloqué. Contactez l’administrateur.'];
        }

        // Mot de passe haché avec un algorithme plus récent ? On met le hachage à jour.
        if (password_needs_rehash($user->getMotDePasse(), PASSWORD_DEFAULT)) {
            $this->db->prepare('UPDATE utilisateur SET motDePasse = :m WHERE id = :id')
                ->execute(['m' => password_hash($motDePasse, PASSWORD_DEFAULT), 'id' => $user->getId()]);
        }
        $this->effacerEchecs($email);
        $this->ouvrirSession($user, 'motdepasse');
        return [];
    }

    /**
     * Ouvre la session après une authentification réussie (mot de passe, Google ou passkey).
     * Nouvel identifiant (anti fixation), empreinte du navigateur, heure de connexion, historique.
     */
    public function ouvrirSession(Utilisateur $user, string $methode): void
    {
        session_regenerate_id(true); // nouvel identifiant : protège contre la fixation de session
        $panier = $_SESSION['panier'] ?? null;
        $_SESSION = [];
        if ($panier) {
            $_SESSION['panier'] = $panier;
        }
        $_SESSION['user_id']       = $user->getId();
        $_SESSION['prenom']        = $user->getPrenom();
        $_SESSION['nom']           = $user->getNom();
        $_SESSION['role']          = $user->getRole();
        $_SESSION['methode']       = $methode;
        $_SESSION['login_time']    = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['regenere']      = time();
        $_SESSION['empreinte']     = empreinteNavigateur();

        $this->db->prepare(
            'INSERT INTO journalConnexion (utilisateurId, methode, ip, navigateur, dateConnexion)
             VALUES (:u, :m, :ip, :nav, :d)'
        )->execute([
            'u'   => $user->getId(),
            'm'   => $methode,
            'ip'  => self::adresseIp(),
            'nav' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'd'   => date('Y-m-d H:i:s'),
        ]);
    }

    /** Page d'accueil de chaque rôle après la connexion. */
    public static function accueilDuRole(): string
    {
        return match ($_SESSION['role'] ?? '') {
            'admin'         => 'index.php?page=admin/dashboard',
            'professionnel' => 'index.php?page=pro/tableau',
            default         => 'index.php?page=compte',
        };
    }

    // ==============================================================
    // ANTI FORCE BRUTE
    // ==============================================================
    public static function adresseIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    private function depuis(): string
    {
        return date('Y-m-d H:i:s', time() - self::FENETRE_ECHECS);
    }

    private function nombreEchecs(string $email): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tentativeConnexion WHERE email = :e AND dateTentative >= :d');
        $stmt->execute(['e' => $email, 'd' => $this->depuis()]);
        return (int) $stmt->fetchColumn();
    }

    /** Minutes d'attente restantes (0 = pas de blocage). Limite par e-mail (5 échecs) et par adresse IP (20 échecs). */
    public function minutesDeBlocage(string $email): int
    {
        $premier = null;
        foreach ([['email = :v', $email, self::MAX_ECHECS], ['ip = :v', self::adresseIp(), self::MAX_ECHECS * 4]] as [$condition, $valeur, $limite]) {
            $stmt = $this->db->prepare(
                'SELECT MIN(dateTentative) AS premier, COUNT(*) AS n FROM tentativeConnexion WHERE ' . $condition . ' AND dateTentative >= :d'
            );
            $stmt->execute(['v' => $valeur, 'd' => $this->depuis()]);
            $ligne = $stmt->fetch();
            if ((int) $ligne['n'] >= $limite) {
                $premier = $ligne['premier'];
                break;
            }
        }
        if ($premier === null) {
            return 0;
        }
        $reste = strtotime((string) $premier) + self::FENETRE_ECHECS - time();
        return max(1, (int) ceil($reste / 60));
    }

    private function enregistrerEchec(string $email): void
    {
        $this->db->prepare('INSERT INTO tentativeConnexion (email, ip, dateTentative) VALUES (:e, :ip, :d)')
            ->execute(['e' => mb_substr($email, 0, 150), 'ip' => self::adresseIp(), 'd' => date('Y-m-d H:i:s')]);
    }

    private function effacerEchecs(string $email): void
    {
        $this->db->prepare('DELETE FROM tentativeConnexion WHERE email = :e')->execute(['e' => $email]);
    }


    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    // ==============================================================
    // CSRF
    // ==============================================================
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ==============================================================
    // MESSAGES FLASH (affichés une seule fois après une redirection)
    // ==============================================================
    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function prendreFlash(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}
