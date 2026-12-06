<?php
require_once __DIR__ . '/Controller.php';

/**
 * Module 1 · responsable : Rayen Poletti · jointures Lieu ↔ Audit et Lieu ↔ Intervention.
 *   Administration : CRUD des lieux (le score n'est jamais saisi : il est calculé à partir des audits validés).
 *   Site : liste publique des lieux (recherche instantanée) et fiche d'un lieu (score par catégorie, plan de travaux).
 */
class LieuController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $this->page  = 'lieux';
        $this->title = 'Lieux de soin | Sanad Administration';
        $q = trim((string) ($_GET['q'] ?? ''));

        // Jointures Lieu ↔ Audit et Lieu ↔ Intervention (sous-requêtes de comptage)
        $sql = "SELECT l.*,
                       (SELECT COUNT(*) FROM audit a WHERE a.lieuId = l.id) AS nbAudits,
                       (SELECT COUNT(*) FROM audit a WHERE a.lieuId = l.id AND a.statut = 'valide') AS nbValides,
                       (SELECT COUNT(*) FROM intervention i WHERE i.lieuId = l.id AND i.statut <> 'annulee') AS nbTravaux,
                       (SELECT COUNT(*) FROM intervention i WHERE i.lieuId = l.id AND i.statut = 'terminee') AS nbTermines,
                       (SELECT MAX(a.dateAudit) FROM audit a WHERE a.lieuId = l.id AND a.statut = 'valide') AS dernier
                  FROM lieu l";
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE l.nom LIKE :q1 OR l.ville LIKE :q2 OR l.adresse LIKE :q3';
            $params = ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY l.nom');
        $stmt->execute($params);
        $lignes = array_map(fn($r) => ['lieu' => Lieu::fromArray($r), 'nbAudits' => (int) $r['nbAudits'], 'nbValides' => (int) $r['nbValides'],
            'nbTravaux' => (int) $r['nbTravaux'], 'nbTermines' => (int) $r['nbTermines'],
            'ancien' => $r['dernier'] !== null && $r['dernier'] < date('Y-m-d', strtotime('-' . Audit::VALIDITE_JOURS . ' days'))], $stmt->fetchAll());

        // Alerte : interventions urgentes oubliées (plus de 30 jours)
        $oubliees = array_filter(array_map(fn($r) => Intervention::fromArray($r),
            $this->db->query("SELECT * FROM intervention WHERE priorite = 'urgente' AND statut IN ('a_faire', 'planifiee', 'en_cours')")->fetchAll()),
            fn($i) => $i->estUrgenceOubliee());

        $this->render('lieux', ['lignes' => $lignes, 'q' => $q, 'nbOubliees' => count($oubliees), 'csrfToken' => $this->csrf(), 'flash' => AuthController::prendreFlash()]);
    }

    public function create(): void
    {
        $this->formulaire(null);
    }

    public function edit(): void
    {
        $stmt = $this->db->prepare('SELECT * FROM lieu WHERE id = :id');
        $stmt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row) {
            AuthController::flash('danger', 'Lieu introuvable.');
            $this->redirect('index.php?page=admin/lieux');
        }
        $this->formulaire(Lieu::fromArray($row));
    }

    private function formulaire(?Lieu $lieu): void
    {
        $this->page  = $lieu ? 'lieux' : 'lieu-form';
        $this->title = ($lieu ? 'Modifier un lieu' : 'Ajouter un lieu') . ' | Sanad Administration';
        $champs = ['nom', 'adresse', 'ville', 'latitude', 'longitude'];
        $old = $lieu ? ['nom' => $lieu->getNom(), 'adresse' => $lieu->getAdresse(), 'ville' => $lieu->getVille(),
            'latitude' => (string) ($lieu->getLatitude() ?? ''), 'longitude' => (string) ($lieu->getLongitude() ?? '')] : [];
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie($champs);
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('nom', 'Le nom du lieu')->longueurMin('nom', 2, 'Le nom du lieu')->longueurMax('nom', 100, 'Le nom du lieu')
                  ->obligatoire('adresse', 'L’adresse')->longueurMin('adresse', 5, 'L’adresse')->longueurMax('adresse', 200, 'L’adresse')
                  ->obligatoire('ville', 'La ville')->nom('ville', 'La ville')
                  ->decimal('latitude', -90, 90, 'La latitude')
                  ->decimal('longitude', -180, 180, 'La longitude');
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    $l = $lieu ?? new Lieu();
                    $l->setNom($v->valeur('nom'))->setAdresse($v->valeur('adresse'))->setVille($v->valeur('ville'))
                      ->setLatitude($v->nombre('latitude'))->setLongitude($v->nombre('longitude'));
                    $donnees = ['nom' => $l->getNom(), 'adresse' => $l->getAdresse(), 'ville' => $l->getVille(),
                        'latitude' => $l->getLatitude(), 'longitude' => $l->getLongitude()];
                    if ($lieu === null) {
                        $this->db->prepare('INSERT INTO lieu (nom, adresse, ville, latitude, longitude) VALUES (:nom, :adresse, :ville, :latitude, :longitude)')->execute($donnees);
                    } else {
                        $this->db->prepare('UPDATE lieu SET nom = :nom, adresse = :adresse, ville = :ville, latitude = :latitude, longitude = :longitude WHERE id = :id')
                            ->execute($donnees + ['id' => $l->getId()]);
                    }
                    AuthController::flash('success', $lieu ? 'Lieu modifié.' : 'Lieu ajouté.');
                    $this->redirect('index.php?page=admin/lieux');
                }
            }
        }
        $this->render('lieu_form', ['lieu' => $lieu, 'old' => $old, 'erreurs' => $erreurs, 'csrfToken' => $this->csrf()]);
    }

    public function delete(): void
    {
        $this->exigerPostValide('index.php?page=admin/lieux');
        try {
            $this->db->prepare('DELETE FROM lieu WHERE id = :id')->execute(['id' => (int) ($_POST['id'] ?? 0)]);
            AuthController::flash('success', 'Lieu supprimé, avec ses audits et son plan de travaux.');
        } catch (PDOException $ex) {
            AuthController::flash('danger', 'Impossible de supprimer ce lieu : des professionnels y exercent. Changez d’abord leur lieu.');
        }
        $this->redirect('index.php?page=admin/lieux');
    }

    // =====================================================================
    // Site (public)
    // =====================================================================
    /** Liste des lieux : score, avancement des travaux, contre-audit demandé. Recherche instantanée côté navigateur. */
    public function liste(): void
    {
        $rows = $this->db->query(
            "SELECT l.*,
                    (SELECT COUNT(*) FROM audit a WHERE a.lieuId = l.id AND a.statut = 'valide') AS nbValides,
                    (SELECT COUNT(*) FROM intervention i WHERE i.lieuId = l.id AND i.statut <> 'annulee') AS nbTravaux,
                    (SELECT COUNT(*) FROM intervention i WHERE i.lieuId = l.id AND i.statut = 'terminee') AS nbTermines,
                    (SELECT MAX(a.dateAudit) FROM audit a WHERE a.lieuId = l.id AND a.statut = 'valide') AS dernier
               FROM lieu l ORDER BY CASE WHEN l.scoreAccessibilite IS NULL THEN 1 ELSE 0 END, l.scoreAccessibilite DESC, l.nom"
        )->fetchAll();
        $limite = date('Y-m-d', strtotime('-' . Audit::VALIDITE_JOURS . ' days'));
        $lieux = array_map(fn($r) => ['lieu' => Lieu::fromArray($r), 'nbValides' => (int) $r['nbValides'],
            'nbTravaux' => (int) $r['nbTravaux'], 'nbTermines' => (int) $r['nbTermines'],
            'ancien' => $r['dernier'] !== null && $r['dernier'] < $limite], $rows);
        $villes = array_values(array_unique(array_map(fn($x) => $x['lieu']->getVille(), $lieux)));
        sort($villes);
        $this->view('lieux', ['lieux' => $lieux, 'villes' => $villes, 'avecCarte' => true, 'scriptsPage' => ['lieux']]);
    }

    /** Fiche d'un lieu : score détaillé par catégorie, critères constatés, comparaison, plan de travaux, historique. */
    public function detail(): void
    {
        $donnees = $this->donneesFiche();
        if ($donnees === null) {
            http_response_code(404);
            $this->view('404');
            return;
        }
        $this->view('lieu', $donnees);
    }

    /** Rapport d'audit imprimable (ou à enregistrer en PDF avec le navigateur). */
    public function rapport(): void
    {
        $donnees = $this->donneesFiche();
        if ($donnees === null) {
            http_response_code(404);
            $this->view('404');
            return;
        }
        $this->view('lieu_rapport', $donnees + ['scriptsPage' => ['rapport']]);
    }

    /** Données de la fiche d'un lieu (null s'il n'existe pas). */
    private function donneesFiche(): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM lieu WHERE id = :id');
        $stmt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $lieu = Lieu::fromArray($row);

        $stmt = $this->db->prepare(
            "SELECT a.*, u.prenom FROM audit a INNER JOIN utilisateur u ON u.id = a.utilisateurId
              WHERE a.lieuId = :id AND a.statut = 'valide' ORDER BY a.dateAudit DESC"
        );
        $stmt->execute(['id' => $lieu->getId()]);
        $audits = array_map(fn($r) => ['audit' => Audit::fromArray($r), 'ambassadeur' => $r['prenom']], $stmt->fetchAll());

        // Un critère est « constaté » s'il l'a été lors du dernier audit validé
        $dernier = $audits[0]['audit'] ?? null;
        $categories = [];
        foreach (Audit::CATEGORIES as $nom => $criteres) {
            $categories[$nom] = ['taux' => $dernier ? $dernier->tauxCategorie($nom) : null, 'criteres' => []];
            foreach ($criteres as $c => $libelle) {
                $categories[$nom]['criteres'][$c] = ['libelle' => $libelle, 'ok' => $dernier ? $dernier->getCritere($c) : null];
            }
        }

        $stmt = $this->db->prepare(
            "SELECT * FROM intervention WHERE lieuId = :id AND statut <> 'annulee'
              ORDER BY CASE statut WHEN 'en_cours' THEN 0 WHEN 'planifiee' THEN 1 WHEN 'a_faire' THEN 2 ELSE 3 END,
                       CASE priorite WHEN 'urgente' THEN 0 WHEN 'haute' THEN 1 WHEN 'normale' THEN 2 ELSE 3 END"
        );
        $stmt->execute(['id' => $lieu->getId()]);
        $travaux = array_map([Intervention::class, 'fromArray'], $stmt->fetchAll());
        $termines = count(array_filter($travaux, fn($t) => $t->getStatut() === 'terminee'));

        // Comparaison des deux derniers audits validés : ce qui a changé sur place
        $comparaison = null;
        if (count($audits) >= 2) {
            [$recent, $ancien] = [$audits[0]['audit'], $audits[1]['audit']];
            $comparaison = ['recent' => $recent, 'ancien' => $ancien, 'differences' => $recent->differences($ancien),
                'ecart' => round($recent->score() - $ancien->score(), 1)];
        }
        return [
            'lieu' => $lieu, 'audits' => $audits, 'dernier' => $dernier, 'categories' => $categories, 'comparaison' => $comparaison,
            'ancien' => $dernier && $dernier->getDateAudit() < date('Y-m-d', strtotime('-' . Audit::VALIDITE_JOURS . ' days')),
            'travaux' => $travaux, 'avancement' => $travaux ? (int) round(100 * $termines / count($travaux)) : null,
        ];
    }
}
