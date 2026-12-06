<?php
require_once __DIR__ . '/Controller.php';

/**
 * Module 2 · Aziz Kouki · vérification des professionnels inscrits sur le site.
 *   admin/verifications         : liste des demandes (carte professionnelle, n° d'Ordre, cabinet)
 *   admin/verification-decision : valider (le professionnel apparaît sur le site) ou refuser avec un motif
 *   carte-pro                   : affiche la photo de la carte (administrateur, ou le professionnel lui-même)
 */
class VerificationController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $this->page  = 'verifications';
        $this->title = 'Vérification des professionnels | Sanad Administration';
        $filtre = in_array($_GET['statut'] ?? '', ['attente', 'refuse', 'valide'], true) ? $_GET['statut'] : 'attente';
        $condition = [
            'attente' => "p.valide = 0 AND p.motifRefus = ''",
            'refuse'  => "p.valide = 0 AND p.motifRefus <> ''",
            'valide'  => 'p.valide = 1',
        ][$filtre];
        $rows = $this->db->query(
            "SELECT p.*, l.adresse, l.ville, l.latitude, l.longitude, u.email, u.dateInscription
               FROM professionnel p
               INNER JOIN lieu l ON l.id = p.lieuId
               INNER JOIN utilisateur u ON u.id = p.utilisateurId
              WHERE $condition
              ORDER BY u.dateInscription DESC"
        )->fetchAll();
        $compteurs = $this->db->query(
            "SELECT SUM(CASE WHEN p.valide = 0 AND p.motifRefus = '' THEN 1 ELSE 0 END) AS attente,
                    SUM(CASE WHEN p.valide = 0 AND p.motifRefus <> '' THEN 1 ELSE 0 END) AS refuse,
                    SUM(CASE WHEN p.valide = 1 THEN 1 ELSE 0 END) AS valide
               FROM professionnel p WHERE p.utilisateurId IS NOT NULL"
        )->fetch();
        $this->render('verifications', [
            'demandes' => $rows, 'filtre' => $filtre, 'compteurs' => array_map('intval', $compteurs),
            'csrfToken' => $this->csrf(), 'flash' => AuthController::prendreFlash(),
        ]);
    }

    public function decider(): void
    {
        $this->exigerPostValide('index.php?page=admin/verifications');
        $id = (int) ($_POST['id'] ?? 0);
        $decision = (string) ($_POST['decision'] ?? '');
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $stmt = $this->db->prepare('SELECT * FROM professionnel WHERE id = :id AND utilisateurId IS NOT NULL');
        $stmt->execute(['id' => $id]);
        $pro = $stmt->fetch();
        if (!$pro || !in_array($decision, ['valider', 'refuser'], true)) {
            AuthController::flash('danger', 'Demande introuvable.');
            $this->redirect('index.php?page=admin/verifications');
        }
        if ($decision === 'refuser' && (mb_strlen($motif) < 5 || mb_strlen($motif) > 255)) {
            AuthController::flash('danger', 'Indiquez le motif du refus (5 à 255 caractères) : il sera affiché au professionnel.');
            $this->redirect('index.php?page=admin/verifications');
        }
        if ($decision === 'valider') {
            $this->db->prepare("UPDATE professionnel SET valide = 1, motifRefus = '' WHERE id = :id")->execute(['id' => $id]);
            AuthController::flash('success', 'Dr ' . $pro['prenom'] . ' ' . $pro['nom'] . ' est vérifié(e) et apparaît maintenant sur le site.');
        } else {
            $this->db->prepare('UPDATE professionnel SET valide = 0, motifRefus = :m WHERE id = :id')->execute(['m' => $motif, 'id' => $id]);
            AuthController::flash('success', 'Demande refusée. Le professionnel verra le motif dans son espace.');
        }
        $this->redirect('index.php?page=admin/verifications');
    }

    /** Photo de la carte : jamais servie directement (uploads/ est interdit d'accès), seulement par ce contrôleur. */
    public function carte(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare('SELECT carteProfessionnelle, utilisateurId FROM professionnel WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $pro = $stmt->fetch();
        $autorise = $pro && (AuthController::hasRole('admin') || (int) $pro['utilisateurId'] === (int) $_SESSION['user_id']);
        $nom = $pro ? basename((string) $pro['carteProfessionnelle']) : '';
        $chemin = DOSSIER_UPLOADS . '/cartes/' . $nom;
        if (!$autorise || $nom === '' || !is_file($chemin)) {
            http_response_code(404);
            exit('Carte introuvable.');
        }
        $info = @getimagesize($chemin);
        if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            http_response_code(404);
            exit('Carte illisible.');
        }
        header('Content-Type: ' . $info['mime']);
        header('Content-Length: ' . filesize($chemin));
        header('Content-Disposition: inline; filename="carte-professionnelle"');
        header('Cache-Control: private, no-store');
        readfile($chemin);
        exit;
    }
}
