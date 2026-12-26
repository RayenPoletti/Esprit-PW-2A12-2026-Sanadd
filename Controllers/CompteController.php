<?php
require_once __DIR__ . '/Controller.php';

/**
 * Module commun (toute l'équipe) · comptes des membres dans le Front Office :
 * inscription, connexion, déconnexion, modification du profil, changement de mot de passe.
 */
class CompteController extends Controller
{
    private AuthController $auth;
    private PDO $db;

    public function __construct()
    {
        $this->auth = new AuthController();
        $this->db   = Database::getConnexion();
    }

    // ---------------------------------------------------------------- Inscription
    /** Formats acceptés pour la photo de la carte professionnelle (type MIME détecté → extension). */
    private const IMAGES_CARTE = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const TAILLE_MAX_CARTE = 4 * 1024 * 1024; // 4 Mo

    /** Spécialités (modèle Professionnel du module 2 ; liste vide tant que ce module n'est pas fusionné). */
    public static function specialites(): array
    {
        return class_exists('Professionnel') ? Professionnel::SPECIALITES : [];
    }

    private const CHAMPS_INSCRIPTION = ['role', 'prenom', 'nom', 'email', 'ville', 'telephone', 'specialite', 'numeroOrdre',
        'adresse', 'latitude', 'longitude', 'description'];

    /**
     * Inscription : le visiteur choisit « membre », « aidant » ou « professionnel ».
     * Un professionnel remplit en plus son cabinet (adresse + position sur la carte) et envoie la photo de sa carte
     * professionnelle : son compte est créé mais il n'apparaît sur le site qu'après vérification par l'administrateur.
     */
    public function inscription(): void
    {
        if (AuthController::isAuthenticated()) {
            $this->redirect(AuthController::accueilDuRole());
        }
        $erreurs = [];
        $old = array_fill_keys(self::CHAMPS_INSCRIPTION, '');
        $old['role'] = in_array($_GET['role'] ?? '', AuthController::ROLES_INSCRIPTION, true) ? $_GET['role'] : 'membre';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(self::CHAMPS_INSCRIPTION);
            $v = new Validator($_POST);
            $estPro = ($_POST['role'] ?? '') === 'professionnel';
            $carte = null;
            if ($estPro) {
                $v->obligatoire('telephone', 'Le téléphone du cabinet')->telephone('telephone')
                  ->obligatoire('specialite', 'La spécialité')->dansListe('specialite', self::specialites(), 'La spécialité')
                  ->obligatoire('numeroOrdre', 'Le numéro d’inscription à l’Ordre')
                  ->format('numeroOrdre', '/^[A-Za-z0-9-]{4,20}$/', 'Le numéro d’Ordre contient 4 à 20 lettres, chiffres ou tirets (exemple : CNOM-12345).')
                  ->obligatoire('adresse', 'L’adresse du cabinet')->longueurMin('adresse', 5, 'L’adresse du cabinet')->longueurMax('adresse', 200, 'L’adresse du cabinet')
                  ->obligatoire('ville', 'La ville du cabinet')
                  ->obligatoire('latitude', 'La position du cabinet')->coordonnee('latitude', 30, 38, 'La latitude')
                  ->obligatoire('longitude', 'La position du cabinet')->coordonnee('longitude', 7, 12, 'La longitude')
                  ->longueurMax('description', 500, 'La présentation');
                $carte = $this->verifierCarte($v);
            }

            // Compte + cabinet + fiche professionnelle : tout est créé, ou rien (transaction)
            $this->db->beginTransaction();
            $fichier = null;
            try {
                $erreurs = $this->auth->register($_POST, $nouvelId, $v);
                if (empty($erreurs) && $estPro) {
                    $fichier = $this->enregistrerCarte($carte);
                    $this->creerFichePro((int) $nouvelId, $v, $fichier);
                }
                empty($erreurs) ? $this->db->commit() : $this->db->rollBack();
            } catch (Throwable $ex) {
                $this->db->rollBack();
                if ($fichier) {
                    @unlink(DOSSIER_UPLOADS . '/cartes/' . $fichier);
                }
                error_log($ex->getMessage());
                $erreurs['_form'] = 'Une erreur technique a empêché la création du compte. Réessayez.';
            }
            if (empty($erreurs)) {
                AuthController::flash('success', $estPro
                    ? 'Votre compte professionnel est créé. Votre carte est en cours de vérification : vous pouvez déjà vous connecter et préparer votre espace.'
                    : 'Votre compte est créé. Vous pouvez vous connecter.');
                $this->redirect('index.php?page=connexion');
            }
        }
        $this->view('inscription', [
            'erreurs' => $erreurs, 'old' => $old, 'csrfToken' => $this->auth->getCsrfToken(),
            'googleActif' => GOOGLE_CLIENT_ID !== '', 'avecCarte' => true, 'scriptsPage' => ['inscription'],
        ]);
    }

    /**
     * Contrôle de la photo de la carte professionnelle (champ « carte ») : présente, image réelle, 4 Mo maximum.
     * Le type est vérifié sur le CONTENU du fichier (getimagesize), jamais sur son nom ou sur ce qu'annonce le navigateur.
     * @return array{tmp: string, ext: string}|null
     */
    private function verifierCarte(Validator $v): ?array
    {
        $f = $_FILES['carte'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $v->erreur('carte', 'La photo de votre carte professionnelle est obligatoire.');
            return null;
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || (int) $f['size'] > self::TAILLE_MAX_CARTE) {
            $v->erreur('carte', 'La photo dépasse 4 Mo. Prenez-la en plus petite taille.');
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $v->erreur('carte', 'L’envoi de la photo a échoué. Réessayez.');
            return null;
        }
        $info = @getimagesize($f['tmp_name']);
        $mime = $info['mime'] ?? '';
        if (!isset(self::IMAGES_CARTE[$mime]) || $info[0] < 200 || $info[1] < 120) {
            $v->erreur('carte', 'Envoyez une photo lisible de la carte (JPEG, PNG ou WebP, au moins 200 × 120 pixels).');
            return null;
        }
        return ['tmp' => $f['tmp_name'], 'ext' => self::IMAGES_CARTE[$mime]];
    }

    /** Déplace la photo dans uploads/cartes/ sous un nom aléatoire (impossible à deviner) et renvoie ce nom. */
    private function enregistrerCarte(array $carte): string
    {
        $dossier = DOSSIER_UPLOADS . '/cartes';
        if (!is_dir($dossier) && !mkdir($dossier, 0750, true) && !is_dir($dossier)) {
            throw new RuntimeException('Dossier uploads/cartes impossible à créer');
        }
        $nom = bin2hex(random_bytes(16)) . '.' . $carte['ext'];
        if (!move_uploaded_file($carte['tmp'], $dossier . '/' . $nom)) {
            throw new RuntimeException('Déplacement de la carte impossible');
        }
        return $nom;
    }

    /** Crée le cabinet (Lieu, avec sa position GPS) et la fiche Professionnel, non validée, reliée au compte. */
    private function creerFichePro(int $utilisateurId, Validator $v, string $fichierCarte): void
    {
        $this->db->prepare('UPDATE utilisateur SET telephone = :t WHERE id = :id')
            ->execute(['t' => $v->valeur('telephone'), 'id' => $utilisateurId]);
        $this->db->prepare(
            'INSERT INTO lieu (nom, adresse, ville, latitude, longitude) VALUES (:nom, :adresse, :ville, :lat, :lng)'
        )->execute([
            'nom'     => 'Cabinet ' . $v->valeur('nom'),
            'adresse' => $v->valeur('adresse'),
            'ville'   => $v->valeur('ville'),
            'lat'     => (float) str_replace(',', '.', $v->valeur('latitude')),
            'lng'     => (float) str_replace(',', '.', $v->valeur('longitude')),
        ]);
        $lieuId = (int) $this->db->lastInsertId();
        $this->db->prepare(
            'INSERT INTO professionnel (nom, prenom, specialite, telephone, valide, numeroOrdre, carteProfessionnelle, description, lieuId, utilisateurId)
             VALUES (:nom, :prenom, :specialite, :telephone, 0, :numero, :carte, :description, :lieu, :u)'
        )->execute([
            'nom' => $v->valeur('nom'), 'prenom' => $v->valeur('prenom'), 'specialite' => $v->valeur('specialite'),
            'telephone' => $v->valeur('telephone'), 'numero' => mb_strtoupper($v->valeur('numeroOrdre')),
            'carte' => $fichierCarte, 'description' => $v->valeur('description'), 'lieu' => $lieuId, 'u' => $utilisateurId,
        ]);
    }

    // ---------------------------------------------------------------- Connexion
    public function connexion(): void
    {
        if (AuthController::isAuthenticated()) {
            $this->redirect(AuthController::accueilDuRole());
        }
        $erreurs = [];
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = (string) ($_POST['email'] ?? '');
            $erreurs = $this->auth->login($_POST);
            if (empty($erreurs)) {
                // Redirection selon le rôle : administration, espace professionnel ou compte du membre
                AuthController::flash('success', 'Bienvenue ' . $_SESSION['prenom'] . ' !');
                $this->redirect(AuthController::accueilDuRole());
            }
        }
        $this->view('connexion', [
            'erreurs' => $erreurs, 'email' => $email, 'csrfToken' => $this->auth->getCsrfToken(),
            'googleActif' => GOOGLE_CLIENT_ID !== '', 'scriptsPage' => ['passkey'],
        ]);
    }

    // ---------------------------------------------------------------- Déconnexion
    public function deconnexion(): void
    {
        $this->auth->logout();
        session_start();
        AuthController::flash('success', 'Vous êtes déconnecté(e). À bientôt !');
        $this->redirect('index.php?page=accueil');
    }

    // ---------------------------------------------------------------- Mon compte (profil)
    public function profil(): void
    {
        $moi = $this->auth->findById((int) $_SESSION['user_id']);
        $erreurs = [];
        $old = ['prenom' => $moi->getPrenom(), 'nom' => $moi->getNom(), 'email' => $moi->getEmail(), 'telephone' => $moi->getTelephone(), 'ville' => $moi->getVille()];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (array_keys($old) as $champ) {
                $old[$champ] = trim((string) ($_POST[$champ] ?? ''));
            }
            if (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('prenom', 'Le prénom')->nom('prenom', 'Le prénom')
                  ->obligatoire('nom', 'Le nom')->nom('nom', 'Le nom')
                  ->obligatoire('email', 'L’e-mail')->email('email')
                  ->telephone('telephone')
                  ->nom('ville', 'La ville');
                if (!isset($v->erreurs()['email']) && $this->auth->emailExiste($v->valeur('email'), $moi->getId())) {
                    $v->erreur('email', 'Un autre compte utilise déjà cet e-mail.');
                }
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    // Le membre ne peut modifier QUE ses informations : ni son rôle, ni son statut, ni ses points
                    $this->db->prepare(
                        'UPDATE utilisateur SET prenom = :prenom, nom = :nom, email = :email, telephone = :telephone, ville = :ville WHERE id = :id'
                    )->execute([
                        'prenom' => $v->valeur('prenom'), 'nom' => $v->valeur('nom'), 'email' => mb_strtolower($v->valeur('email')),
                        'telephone' => $v->valeur('telephone'), 'ville' => $v->valeur('ville'), 'id' => $moi->getId(),
                    ]);
                    $_SESSION['prenom'] = $v->valeur('prenom');
                    $_SESSION['nom'] = $v->valeur('nom');
                    AuthController::flash('success', 'Votre profil est mis à jour.');
                    $this->redirect('index.php?page=compte');
                }
            }
        }

        $this->view('compte', [
            'moi' => $moi, 'old' => $old, 'erreurs' => $erreurs, 'erreursMdp' => [],
            'csrfToken' => $this->auth->getCsrfToken(),
        ]);
    }

    // ---------------------------------------------------------------- Changer le mot de passe
    public function motDePasse(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?page=compte');
        }
        $moi = $this->auth->findById((int) $_SESSION['user_id']);
        $erreursMdp = [];
        if (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $erreursMdp['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
        } else {
            $v = new Validator($_POST);
            $v->obligatoire('actuel', 'Le mot de passe actuel')
              ->obligatoire('motDePasse', 'Le nouveau mot de passe')->motDePasse('motDePasse')
              ->identique('confirmation', 'motDePasse', 'Les deux mots de passe ne sont pas identiques.');
            if (!isset($v->erreurs()['actuel']) && !password_verify((string) $_POST['actuel'], $moi->getMotDePasse())) {
                $v->erreur('actuel', 'Le mot de passe actuel est incorrect.');
            }
            $erreursMdp = $v->erreurs();
        }
        if (empty($erreursMdp)) {
            $this->db->prepare('UPDATE utilisateur SET motDePasse = :mdp WHERE id = :id')
                ->execute(['mdp' => password_hash((string) $_POST['motDePasse'], PASSWORD_DEFAULT), 'id' => $moi->getId()]);
            session_regenerate_id(true);
            AuthController::flash('success', 'Votre mot de passe est modifié.');
            $this->redirect('index.php?page=compte');
        }
        $this->view('compte', [
            'moi' => $moi, 'erreurs' => [], 'erreursMdp' => $erreursMdp, 'csrfToken' => $this->auth->getCsrfToken(),
            'old' => ['prenom' => $moi->getPrenom(), 'nom' => $moi->getNom(), 'email' => $moi->getEmail(), 'telephone' => $moi->getTelephone(), 'ville' => $moi->getVille()],
        ]);
    }
}
