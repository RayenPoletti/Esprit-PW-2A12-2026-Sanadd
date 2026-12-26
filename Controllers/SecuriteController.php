<?php
require_once __DIR__ . '/Controller.php';

/**
 * Module commun (sécurité) · page « Sécurité » du compte :
 * passkeys (Face ID / empreinte), compte Google relié, session en cours, historique des connexions.
 */
class SecuriteController extends Controller
{
    public function index(): void
    {
        $db = Database::getConnexion();
        $id = (int) $_SESSION['user_id'];
        $moi = (new AuthController())->findById($id);

        $stmt = $db->prepare('SELECT id, nom, dateCreation, dernierUsage FROM passkey WHERE utilisateurId = :u ORDER BY dateCreation DESC');
        $stmt->execute(['u' => $id]);
        $passkeys = $stmt->fetchAll();

        $stmt = $db->prepare('SELECT methode, ip, navigateur, dateConnexion FROM journalConnexion WHERE utilisateurId = :u ORDER BY id DESC LIMIT 8');
        $stmt->execute(['u' => $id]);
        $journal = $stmt->fetchAll();

        $this->view('securite', [
            'moi'      => $moi,
            'passkeys' => $passkeys,
            'journal'  => $journal,
            'session'  => [
                'methode'    => $_SESSION['methode'] ?? 'motdepasse',
                'depuis'     => (int) ($_SESSION['login_time'] ?? time()),
                'finMax'     => (int) ($_SESSION['login_time'] ?? time()) + SESSION_DUREE_MAX,
                'inactivite' => SESSION_INACTIVITE / 60,
            ],
            'csrfToken'   => $this->csrf(),
            'scriptsPage' => ['passkey'],
        ]);
    }
}
