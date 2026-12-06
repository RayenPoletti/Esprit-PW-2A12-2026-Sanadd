<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/WebAuthn.php';

/**
 * Module commun (sécurité) · connexion par passkey : Face ID, Touch ID, Windows Hello, empreinte digitale.
 *
 *   passkey-options-creation  (connecté) : défi + paramètres pour créer une passkey sur l'appareil
 *   passkey-enregistrer       (connecté) : vérifie la réponse de l'appareil et stocke la clé PUBLIQUE
 *   passkey-options-connexion (public)   : défi pour se connecter
 *   passkey-connexion         (public)   : vérifie la signature et ouvre la session
 *   passkey-supprimer         (connecté) : retire une passkey (formulaire classique)
 *
 * Les échanges se font en JSON (fetch). Chaque appel exige le jeton CSRF dans l'en-tête X-CSRF-Token.
 */
class PasskeyController extends Controller
{
    private PDO $db;
    private AuthController $auth;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->auth = new AuthController();
    }

    /** Requête JSON en POST avec un jeton CSRF valide ; renvoie le corps décodé. */
    private function lireRequete(): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !$this->auth->verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            $this->json(['erreur' => 'Requête refusée. Rechargez la page et réessayez.'], 403);
        }
        $brut = (string) file_get_contents('php://input', false, null, 0, 65536);
        $donnees = $brut === '' ? [] : json_decode($brut, true);
        if (!is_array($donnees)) {
            $this->json(['erreur' => 'Données invalides.'], 400);
        }
        return $donnees;
    }

    // ------------------------------------------------------------------ Enregistrer une passkey
    public function optionsCreation(): void
    {
        $this->lireRequete();
        $moi = $this->auth->findById((int) $_SESSION['user_id']);
        $existantes = $this->db->prepare('SELECT credentialId FROM passkey WHERE utilisateurId = :u');
        $existantes->execute(['u' => $moi->getId()]);

        $this->json([
            'challenge' => WebAuthn::nouveauDefi('creation'),
            'rp'        => ['name' => 'Sanad', 'id' => WebAuthn::rpId()],
            'user'      => [
                // Identifiant opaque (aucune donnée personnelle) : empreinte de l'id du compte
                'id'          => WebAuthn::b64urlEncode(hash('sha256', 'sanad-utilisateur-' . $moi->getId(), true)),
                'name'        => $moi->getEmail(),
                'displayName' => $moi->getNomComplet(),
            ],
            'pubKeyCredParams' => [['type' => 'public-key', 'alg' => -7], ['type' => 'public-key', 'alg' => -257]],
            // « preferred » : la clé est enregistrée sur l'appareil quand c'est possible (connexion sans taper l'e-mail),
            // sans bloquer les appareils qui ne savent pas le faire
            'authenticatorSelection' => ['userVerification' => 'required', 'residentKey' => 'preferred', 'requireResidentKey' => false],
            'attestation' => 'none',
            'timeout'     => 60000,
            'excludeCredentials' => array_map(fn($id) => ['type' => 'public-key', 'id' => $id], $existantes->fetchAll(PDO::FETCH_COLUMN)),
        ]);
    }

    public function enregistrer(): void
    {
        $d = $this->lireRequete();
        $nom = trim((string) ($d['nom'] ?? ''));
        if ($nom === '') {
            $nom = 'Mon appareil';
        }
        if (mb_strlen($nom) > 60) {
            $this->json(['erreur' => 'Le nom de l’appareil fait 60 caractères au maximum.'], 422);
        }
        try {
            $defi = WebAuthn::prendreDefi('creation');
            $clientData = WebAuthn::b64urlDecode((string) ($d['response']['clientDataJSON'] ?? ''));
            WebAuthn::verifierClientData($clientData, 'webauthn.create', $defi);

            $pos = 0;
            $attestation = WebAuthn::cbor(WebAuthn::b64urlDecode((string) ($d['response']['attestationObject'] ?? '')), $pos);
            if (!is_array($attestation) || !isset($attestation['authData'])) {
                throw new RuntimeException('Réponse de l’appareil incomplète.');
            }
            $auth = WebAuthn::lireAuthData($attestation['authData']);
            if (!isset($auth['credentialId'], $auth['cleCose']) || !is_array($auth['cleCose'])) {
                throw new RuntimeException('Clé absente de la réponse.');
            }
            $pem = WebAuthn::coseVersPem($auth['cleCose']);
            $credentialId = WebAuthn::b64urlEncode($auth['credentialId']);
        } catch (Throwable $ex) {
            error_log('Passkey (enregistrement) : ' . $ex->getMessage());
            $this->json(['erreur' => 'Enregistrement refusé : ' . $ex->getMessage()], 400);
        }

        $existe = $this->db->prepare('SELECT id FROM passkey WHERE credentialId = :c');
        $existe->execute(['c' => $credentialId]);
        if ($existe->fetch()) {
            $this->json(['erreur' => 'Cette passkey est déjà enregistrée.'], 409);
        }
        $this->db->prepare(
            'INSERT INTO passkey (utilisateurId, credentialId, clePublique, compteur, nom, dateCreation)
             VALUES (:u, :c, :pem, :n, :nom, :d)'
        )->execute([
            'u' => (int) $_SESSION['user_id'], 'c' => $credentialId, 'pem' => $pem,
            'n' => $auth['compteur'], 'nom' => $nom, 'd' => date('Y-m-d H:i:s'),
        ]);
        AuthController::flash('success', 'Face ID / empreinte activé sur « ' . $nom . ' ». Vous pourrez vous connecter sans mot de passe.');
        $this->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ Se connecter avec une passkey
    public function optionsConnexion(): void
    {
        $d = $this->lireRequete();
        // E-mail saisi (facultatif) : on indique à l'appareil les passkeys de ce compte.
        // Sans e-mail : passkeys « découvrables », l'appareil propose lui-même le bon compte.
        $autorisees = [];
        $email = mb_strtolower(trim((string) ($d['email'] ?? '')));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $this->db->prepare('SELECT p.credentialId FROM passkey p INNER JOIN utilisateur u ON u.id = p.utilisateurId WHERE u.email = :e');
            $stmt->execute(['e' => $email]);
            $autorisees = array_map(fn($id) => ['type' => 'public-key', 'id' => $id], $stmt->fetchAll(PDO::FETCH_COLUMN));
        }
        $this->json([
            'challenge'        => WebAuthn::nouveauDefi('connexion'),
            'rpId'             => WebAuthn::rpId(),
            'userVerification' => 'required',
            'timeout'          => 60000,
            'allowCredentials' => $autorisees,
        ]);
    }

    public function connexion(): void
    {
        $d = $this->lireRequete();
        try {
            $defi = WebAuthn::prendreDefi('connexion');
            $credentialId = (string) ($d['id'] ?? '');
            $stmt = $this->db->prepare('SELECT * FROM passkey WHERE credentialId = :c LIMIT 1');
            $stmt->execute(['c' => $credentialId]);
            $cle = $stmt->fetch();
            if (!$cle) {
                throw new RuntimeException('passkey inconnue sur ce site.');
            }
            $clientData = WebAuthn::b64urlDecode((string) ($d['response']['clientDataJSON'] ?? ''));
            $hash = WebAuthn::verifierClientData($clientData, 'webauthn.get', $defi);
            $authData = WebAuthn::b64urlDecode((string) ($d['response']['authenticatorData'] ?? ''));
            $info = WebAuthn::lireAuthData($authData);
            $signature = WebAuthn::b64urlDecode((string) ($d['response']['signature'] ?? ''));
            if (!WebAuthn::verifierSignature($authData, $hash, $signature, $cle['clePublique'])) {
                throw new RuntimeException('signature invalide.');
            }
            // Compteur : s'il recule, la clé a peut-être été clonée (les passkeys synchronisées restent à 0)
            if ((int) $cle['compteur'] > 0 && $info['compteur'] <= (int) $cle['compteur']) {
                throw new RuntimeException('compteur incohérent (clé clonée ?).');
            }
        } catch (Throwable $ex) {
            error_log('Passkey (connexion) : ' . $ex->getMessage());
            $this->json(['erreur' => 'Connexion refusée : ' . $ex->getMessage()
                . (str_contains($ex->getMessage(), 'inconnue') ? ' Activez d’abord Face ID dans « Sécurité » après une connexion par mot de passe.' : '')], 401);
        }

        $user = $this->auth->findById((int) $cle['utilisateurId']);
        if (!$user || $user->estBloque()) {
            $this->json(['erreur' => 'Ce compte est bloqué. Contactez l’administrateur.'], 403);
        }
        $this->db->prepare('UPDATE passkey SET compteur = :n, dernierUsage = :d WHERE id = :id')
            ->execute(['n' => $info['compteur'], 'd' => date('Y-m-d H:i:s'), 'id' => (int) $cle['id']]);
        $this->auth->ouvrirSession($user, 'passkey');
        AuthController::flash('success', 'Bienvenue ' . $user->getPrenom() . ' ! Connexion par ' . $cle['nom'] . '.');
        $this->json(['ok' => true, 'redirection' => AuthController::accueilDuRole()]);
    }

    // ------------------------------------------------------------------ Retirer une passkey
    public function supprimer(): void
    {
        $this->exigerPostValide('index.php?page=securite');
        $stmt = $this->db->prepare('DELETE FROM passkey WHERE id = :id AND utilisateurId = :u');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0), 'u' => (int) $_SESSION['user_id']]);
        AuthController::flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Passkey supprimée.' : 'Passkey introuvable.');
        $this->redirect('index.php?page=securite');
    }
}
