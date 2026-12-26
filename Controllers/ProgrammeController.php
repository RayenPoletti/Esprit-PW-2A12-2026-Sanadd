<?php
require_once __DIR__ . '/Controller.php';

/**
 * ProgrammeController : une seule classe pour le site ET l'administration (structure MVC unique).
 * Les méthodes de gestion (préfixe de route « admin/ ») sont réservées au rôle admin par index.php.
 */
class ProgrammeController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function gerer(): void
    {
        $this->page  = 'programmes';
        $this->title = 'Programmes | Sanad Back Office';
        $q = trim((string) ($_GET['q'] ?? ''));
        $sql = 'SELECT pr.*,
                       (SELECT COUNT(*) FROM seance s WHERE s.programmeId = pr.id) AS nbSeances,
                       (SELECT COALESCE(SUM(s.dureeMin), 0) FROM seance s WHERE s.programmeId = pr.id) AS dureeTotale,
                       (SELECT COUNT(*) FROM inscription i WHERE i.programmeId = pr.id) AS nbInscrits
                  FROM programme pr';
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE pr.titre LIKE :q1 OR pr.description LIKE :q2';
            $params = ['q1' => "%$q%", 'q2' => "%$q%"];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY pr.titre');
        $stmt->execute($params);
        $lignes = array_map(fn($r) => ['programme' => Programme::fromArray($r), 'nbSeances' => (int) $r['nbSeances'],
            'duree' => (int) $r['dureeTotale'], 'nbInscrits' => (int) $r['nbInscrits']], $stmt->fetchAll());
        $this->render('programmes', ['lignes' => $lignes, 'q' => $q, 'csrfToken' => $this->csrf(), 'flash' => AuthController::prendreFlash()]);
    }

    public function create(): void
    {
        $this->formulaire(null);
    }

    public function edit(): void
    {
        $stmt = $this->db->prepare('SELECT * FROM programme WHERE id = :id');
        $stmt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row) {
            AuthController::flash('danger', 'Programme introuvable.');
            $this->redirect('index.php?page=admin/programmes');
        }
        $this->formulaire(Programme::fromArray($row));
    }

    private function formulaire(?Programme $programme): void
    {
        $this->page  = $programme ? 'programmes' : 'programme-form';
        $this->title = ($programme ? 'Modifier un programme' : 'Ajouter un programme') . ' | Sanad Back Office';
        $old = $programme ? ['titre' => $programme->getTitre(), 'description' => $programme->getDescription(), 'niveau' => $programme->getNiveau()] : [];
        $formats = $programme ? array_filter(explode(',', (string) $programme->getFormats())) : [];
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['titre', 'description', 'niveau']);
            $formats = array_values(array_intersect((array) ($_POST['formats'] ?? []), array_keys(Programme::FORMATS)));
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('titre', 'Le titre')->longueurMin('titre', 3, 'Le titre')->longueurMax('titre', 100, 'Le titre')
                  ->obligatoire('niveau', 'Le niveau')->dansListe('niveau', Programme::NIVEAUX, 'Le niveau')
                  ->obligatoire('description', 'La description')->longueurMin('description', 10, 'La description')->longueurMax('description', 1000, 'La description');
                if (!$formats) {
                    $v->erreur('formats', 'Choisissez au moins un format accessible.');
                }
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    $p = $programme ?? new Programme();
                    $p->setTitre($v->valeur('titre'))->setDescription($v->valeur('description'))->setNiveau($v->valeur('niveau'))->setFormats(implode(',', $formats));
                    $donnees = ['titre' => $p->getTitre(), 'description' => $p->getDescription(), 'niveau' => $p->getNiveau(), 'formats' => $p->getFormats()];
                    if ($programme === null) {
                        $this->db->prepare('INSERT INTO programme (titre, description, niveau, formats) VALUES (:titre, :description, :niveau, :formats)')->execute($donnees);
                        AuthController::flash('success', 'Programme ajouté. Ajoutez-lui au moins une séance pour qu’il apparaisse sur le site.');
                        $this->redirect('index.php?page=admin/seance-form&programme=' . (int) $this->db->lastInsertId());
                    }
                    $this->db->prepare('UPDATE programme SET titre = :titre, description = :description, niveau = :niveau, formats = :formats WHERE id = :id')
                        ->execute($donnees + ['id' => $p->getId()]);
                    AuthController::flash('success', 'Programme modifié.');
                    $this->redirect('index.php?page=admin/programmes');
                }
            }
        }
        $this->render('programme_form', ['programme' => $programme, 'old' => $old, 'formats' => $formats, 'erreurs' => $erreurs, 'csrfToken' => $this->csrf()]);
    }

    public function delete(): void
    {
        $this->exigerPostValide('index.php?page=admin/programmes');
        // Composition : les séances et les inscriptions sont supprimées avec le programme (ON DELETE CASCADE)
        $this->db->prepare('DELETE FROM programme WHERE id = :id')->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        AuthController::flash('success', 'Programme supprimé, avec ses séances et ses inscriptions.');
        $this->redirect('index.php?page=admin/programmes');
    }

    // =====================================================================
    // Partie site (Front Office)
    // =====================================================================
    /**
     * Module 3 · Rayen Marzougi · Programme ◆— Séance, classe d'association Inscription (Utilisateur ↔ Programme).
     *  - ?page=programmes : programmes ayant au moins une séance ;
     *  - ?page=programme&id= : détail et séances ; le membre connecté s'inscrit, avance séance par séance, ou quitte.
     */



    public function index(): void
    {
        $moi = AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : 0;
        $stmt = $this->db->prepare(
            'SELECT pr.*, COUNT(s.id) AS nbSeances, SUM(s.dureeMin) AS dureeTotale,
                    (SELECT COUNT(*) FROM inscription i WHERE i.programmeId = pr.id AND i.utilisateurId = :moi) AS inscrit
               FROM programme pr INNER JOIN seance s ON s.programmeId = pr.id
              GROUP BY pr.id, pr.titre, pr.description, pr.niveau, pr.formats
              ORDER BY pr.titre'
        );
        $stmt->execute(['moi' => $moi]);
        $programmes = array_map(fn($r) => ['programme' => Programme::fromArray($r), 'nbSeances' => (int) $r['nbSeances'],
            'duree' => (int) $r['dureeTotale'], 'inscrit' => (bool) $r['inscrit']], $stmt->fetchAll());
        $this->view('programmes', ['programmes' => $programmes]);
    }

    public function detail(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare('SELECT * FROM programme WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        $s = $this->db->prepare('SELECT * FROM seance WHERE programmeId = :id ORDER BY ordre, id');
        $s->execute(['id' => $id]);
        $seances = array_map([Seance::class, 'fromArray'], $s->fetchAll());
        if (!$row || !$seances) {
            AuthController::flash('danger', 'Programme introuvable.');
            $this->redirect('index.php?page=programmes');
        }
        $inscription = null;
        if (AuthController::isAuthenticated()) {
            $i = $this->db->prepare('SELECT * FROM inscription WHERE programmeId = :p AND utilisateurId = :u');
            $i->execute(['p' => $id, 'u' => (int) $_SESSION['user_id']]);
            $inscription = $i->fetch() ?: null;
        }
        $this->view('programme', ['programme' => Programme::fromArray($row), 'seances' => $seances, 'inscription' => $inscription, 'csrfToken' => $this->csrf()]);
    }

    /** Programme existant ayant des séances, sinon retour à la liste. Renvoie le nombre de séances. */
    private function verifierProgramme(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM seance WHERE programmeId = :id');
        $stmt->execute(['id' => $id]);
        $nb = (int) $stmt->fetchColumn();
        if ($nb === 0) {
            AuthController::flash('danger', 'Programme introuvable.');
            $this->redirect('index.php?page=programmes');
        }
        return $nb;
    }

    public function inscrire(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->exigerPostValide('index.php?page=programme&id=' . $id);
        $this->verifierProgramme($id);
        $existe = $this->db->prepare('SELECT COUNT(*) FROM inscription WHERE programmeId = :p AND utilisateurId = :u');
        $existe->execute(['p' => $id, 'u' => (int) $_SESSION['user_id']]);
        if ((int) $existe->fetchColumn() === 0) {
            $this->db->prepare('INSERT INTO inscription (utilisateurId, programmeId, dateInscription, progression) VALUES (:u, :p, :d, 0)')
                ->execute(['u' => (int) $_SESSION['user_id'], 'p' => $id, 'd' => date('Y-m-d')]);
        }
        AuthController::flash('success', 'Vous êtes inscrit(e) ! Commencez par la première séance.');
        $this->redirect('index.php?page=programme&id=' . $id);
    }

    /** « J'ai terminé cette séance » : la progression avance d'une séance (sans dépasser le total). */
    public function avancer(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->exigerPostValide('index.php?page=programme&id=' . $id);
        $nb = $this->verifierProgramme($id);
        $this->db->prepare('UPDATE inscription SET progression = CASE WHEN progression < :nb1 THEN progression + 1 ELSE :nb2 END WHERE programmeId = :p AND utilisateurId = :u')
            ->execute(['nb1' => $nb, 'nb2' => $nb, 'p' => $id, 'u' => (int) $_SESSION['user_id']]);
        AuthController::flash('success', 'Bravo, séance terminée !');
        $this->redirect('index.php?page=programme&id=' . $id);
    }

    public function quitter(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->exigerPostValide('index.php?page=programme&id=' . $id);
        $this->db->prepare('DELETE FROM inscription WHERE programmeId = :p AND utilisateurId = :u')->execute(['p' => $id, 'u' => (int) $_SESSION['user_id']]);
        AuthController::flash('success', 'Vous avez quitté ce programme.');
        $this->redirect('index.php?page=programmes');
    }
}
