<?php
require_once __DIR__ . '/Controller.php';

/**
 * ProfessionnelController : une seule classe pour le site ET l'administration (structure MVC unique).
 * Les méthodes de gestion (préfixe de route « admin/ ») sont réservées au rôle admin par index.php.
 */
class ProfessionnelController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function gerer(): void
    {
        $this->page  = 'professionnels';
        $this->title = 'Professionnels | Sanad Back Office';
        $q = trim((string) ($_GET['q'] ?? ''));
        // Jointure avec le lieu d'exercice + nombre de rendez-vous (Professionnel 1 — 0..* RendezVous)
        $sql = 'SELECT p.*, l.nom AS lieuNom, l.ville AS lieuVille,
                       (SELECT COUNT(*) FROM rendez_vous r WHERE r.professionnelId = p.id) AS nbRdv
                  FROM professionnel p INNER JOIN lieu l ON l.id = p.lieuId';
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE p.nom LIKE :q1 OR p.prenom LIKE :q2 OR p.specialite LIKE :q3 OR l.ville LIKE :q4';
            $params = ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%", 'q4' => "%$q%"];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY p.nom, p.prenom');
        $stmt->execute($params);
        $lignes = array_map(fn($r) => ['pro' => Professionnel::fromArray($r), 'lieu' => $r['lieuNom'] . ' · ' . $r['lieuVille'], 'nbRdv' => (int) $r['nbRdv']], $stmt->fetchAll());
        $this->render('professionnels', ['lignes' => $lignes, 'q' => $q, 'csrfToken' => $this->csrf(), 'flash' => AuthController::prendreFlash()]);
    }

    public function create(): void
    {
        $this->formulaire(null);
    }

    public function edit(): void
    {
        $stmt = $this->db->prepare('SELECT * FROM professionnel WHERE id = :id');
        $stmt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row) {
            AuthController::flash('danger', 'Professionnel introuvable.');
            $this->redirect('index.php?page=admin/professionnels');
        }
        $this->formulaire(Professionnel::fromArray($row));
    }

    private function formulaire(?Professionnel $pro): void
    {
        $this->page  = $pro ? 'professionnels' : 'professionnel-form';
        $this->title = ($pro ? 'Modifier un professionnel' : 'Ajouter un professionnel') . ' | Sanad Back Office';
        $lieux = [];
        foreach ($this->db->query('SELECT id, nom, ville FROM lieu ORDER BY ville, nom')->fetchAll() as $r) {
            $lieux[$r['id']] = $r['nom'] . ' · ' . $r['ville'];
        }
        $old = $pro ? ['nom' => $pro->getNom(), 'prenom' => $pro->getPrenom(), 'specialite' => $pro->getSpecialite(),
            'telephone' => $pro->getTelephone(), 'lieuId' => (string) $pro->getLieuId()] : [];
        $valide = $pro ? (bool) $pro->isValide() : false;
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['nom', 'prenom', 'specialite', 'telephone', 'lieuId']);
            $valide = isset($_POST['valide']);
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('nom', 'Le nom')->nom('nom', 'Le nom')
                  ->obligatoire('prenom', 'Le prénom')->nom('prenom', 'Le prénom')
                  ->obligatoire('specialite', 'La spécialité')->dansListe('specialite', Professionnel::SPECIALITES, 'La spécialité')
                  ->obligatoire('telephone', 'Le téléphone')->telephone('telephone')
                  ->obligatoire('lieuId', 'Le lieu d’exercice')->dansListe('lieuId', array_map('strval', array_keys($lieux)), 'Le lieu d’exercice');
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    $p = $pro ?? new Professionnel();
                    $p->setNom($v->valeur('nom'))->setPrenom($v->valeur('prenom'))->setSpecialite($v->valeur('specialite'))
                      ->setTelephone($v->valeur('telephone'))->setLieuId((int) $v->valeur('lieuId'))->setValide($valide);
                    $donnees = ['nom' => $p->getNom(), 'prenom' => $p->getPrenom(), 'specialite' => $p->getSpecialite(),
                        'telephone' => $p->getTelephone(), 'lieuId' => $p->getLieuId(), 'valide' => (int) $p->isValide()];
                    if ($pro === null) {
                        $this->db->prepare('INSERT INTO professionnel (nom, prenom, specialite, telephone, lieuId, valide) VALUES (:nom, :prenom, :specialite, :telephone, :lieuId, :valide)')->execute($donnees);
                    } else {
                        $this->db->prepare('UPDATE professionnel SET nom = :nom, prenom = :prenom, specialite = :specialite, telephone = :telephone, lieuId = :lieuId, valide = :valide WHERE id = :id')
                            ->execute($donnees + ['id' => $p->getId()]);
                    }
                    AuthController::flash('success', $pro ? 'Professionnel modifié.' : 'Professionnel ajouté.');
                    $this->redirect('index.php?page=admin/professionnels');
                }
            }
        }
        $this->render('professionnel_form', ['pro' => $pro, 'old' => $old, 'valide' => $valide, 'erreurs' => $erreurs, 'lieux' => $lieux, 'csrfToken' => $this->csrf()]);
    }

    /** Valider / retirer la validation (le professionnel apparaît ou disparaît du site). */
    public function toggle(): void
    {
        $this->exigerPostValide('index.php?page=admin/professionnels');
        $this->db->prepare('UPDATE professionnel SET valide = 1 - valide WHERE id = :id')->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        AuthController::flash('success', 'Statut de validation modifié.');
        $this->redirect('index.php?page=admin/professionnels');
    }

    public function delete(): void
    {
        $this->exigerPostValide('index.php?page=admin/professionnels');
        try {
            $this->db->prepare('DELETE FROM professionnel WHERE id = :id')->execute(['id' => (int) ($_POST['id'] ?? 0)]);
            AuthController::flash('success', 'Professionnel supprimé.');
        } catch (PDOException $ex) {
            AuthController::flash('danger', 'Impossible de supprimer ce professionnel : il a des rendez-vous. Retirez plutôt sa validation.');
        }
        $this->redirect('index.php?page=admin/professionnels');
    }

    // =====================================================================
    // Partie site (Front Office)
    // =====================================================================
    /**
     * Module 2 · Aziz Kouki · Professionnel ↔ RendezVous — Front Office.
     *  - ?page=professionnels : professionnels validés, filtrés par spécialité, ville et selon le passeport du membre
     *    (les critères viennent des audits VALIDÉS du lieu, pas des déclarations des cabinets) ;
     *  - ?page=rendezvous : prise de rendez-vous (membre connecté), liste et annulation de ses rendez-vous.
     */

    public const CRENEAUX = ['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30'];

    /** Critères d'audit exigés par chaque besoin du passeport */
    private const BESOINS_CRITERES = [
        'fauteuilRoulant' => ['rampe', 'porteLarge', 'ascenseur', 'toilettesAdaptees'],
        'mobiliteReduite' => ['rampe', 'ascenseur'],
        'surdite'         => ['accueilLSF'],
    ];



    /**
     * Critères d'accessibilité (modèle Audit du module 1).
     * Tableau vide tant que le module 1 n'est pas dans le dépôt : la page Professionnels fonctionne quand même,
     * sans les badges de critères (travail en équipe : chaque module peut être testé avec le socle seul).
     */
    private static function criteres(): array
    {
        return class_exists('Audit') ? Audit::CRITERES : [];
    }

    /**
     * Recherche des professionnels validés (utilisée par la page ET par la recherche dynamique en JSON).
     * Filtres : texte libre q (nom, spécialité, ville, cabinet), spécialité, ville, passeport du membre.
     * @return array{resultats: array, specialite: string, ville: string, q: string, villes: array, aPasseport: bool, appliquer: bool, exiges: array}
     */
    private function chercher(array $filtres): array
    {
        $specialite = is_string($filtres['specialite'] ?? null) ? $filtres['specialite'] : '';
        $ville = is_string($filtres['ville'] ?? null) ? $filtres['ville'] : '';
        $q = is_string($filtres['q'] ?? null) ? mb_substr(trim($filtres['q']), 0, 60) : '';
        $villes = $this->db->query('SELECT DISTINCT l.ville FROM lieu l INNER JOIN professionnel p ON p.lieuId = l.id WHERE p.valide = 1 ORDER BY l.ville')->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($specialite, Professionnel::SPECIALITES, true)) {
            $specialite = '';
        }
        if (!in_array($ville, $villes, true)) {
            $ville = '';
        }

        // Pour chaque critère : 1 si au moins un audit validé du lieu l'a constaté
        $sousRequetes = [];
        foreach (array_keys(self::criteres()) as $c) {
            $sousRequetes[] = "(SELECT MAX(a.$c) FROM audit a WHERE a.lieuId = l.id AND a.statut = 'valide') AS $c";
        }
        $sql = 'SELECT p.*, l.nom AS lieuNom, l.adresse, l.ville, l.latitude, l.longitude, l.scoreAccessibilite,
                       (SELECT COUNT(*) FROM audit a WHERE a.lieuId = l.id AND a.statut = \'valide\') AS nbAudits'
            . ($sousRequetes ? ', ' . implode(', ', $sousRequetes) : '') . '
                  FROM professionnel p INNER JOIN lieu l ON l.id = p.lieuId
                 WHERE p.valide = 1';
        $params = [];
        if ($specialite !== '') {
            $sql .= ' AND p.specialite = :specialite';
            $params['specialite'] = $specialite;
        }
        if ($ville !== '') {
            $sql .= ' AND l.ville = :ville';
            $params['ville'] = $ville;
        }
        if ($q !== '') {
            // Un marqueur distinct par colonne (requêtes préparées réelles : EMULATE_PREPARES = false)
            $sql .= ' AND (p.nom LIKE :q1 OR p.prenom LIKE :q2 OR p.specialite LIKE :q3 OR l.ville LIKE :q4 OR l.nom LIKE :q5)';
            $motif = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $cle) {
                $params[$cle] = $motif;
            }
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY l.scoreAccessibilite DESC, p.nom');
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Filtre « Appliquer mon passeport » (membre connecté qui a un passeport)
        $passeport = null;
        $exiges = [];
        if (AuthController::isAuthenticated()) {
            $s = $this->db->prepare('SELECT * FROM passeport WHERE utilisateurId = :id');
            $s->execute(['id' => (int) $_SESSION['user_id']]);
            $row = $s->fetch();
            $passeport = ($row && class_exists('Passeport')) ? Passeport::fromArray($row) : null;
        }
        $appliquer = $passeport && ($filtres['passeport'] ?? (isset($filtres['specialite']) ? '' : '1')) === '1';
        if ($appliquer) {
            foreach (self::BESOINS_CRITERES as $besoin => $criteres) {
                if ($passeport->getBesoin($besoin)) {
                    $exiges = array_merge($exiges, $criteres);
                }
            }
            $exiges = array_values(array_unique($exiges));
            $rows = array_filter($rows, function ($r) use ($exiges) {
                foreach ($exiges as $c) {
                    if (empty($r[$c])) {
                        return false;
                    }
                }
                return true;
            });
        }

        $resultats = array_map(fn($r) => ['pro' => Professionnel::fromArray($r), 'lieu' => $r['lieuNom'] . ' · ' . $r['ville'],
            'adresse' => $r['adresse'] . ', ' . $r['ville'],
            'lat' => $r['latitude'] !== null ? (float) $r['latitude'] : null, 'lng' => $r['longitude'] !== null ? (float) $r['longitude'] : null,
            'score' => $r['scoreAccessibilite'] !== null ? (float) $r['scoreAccessibilite'] : null, 'nbAudits' => (int) $r['nbAudits'],
            'criteres' => array_keys(array_filter(array_intersect_key($r, self::criteres())))], $rows);

        return ['resultats' => array_values($resultats), 'specialite' => $specialite, 'ville' => $ville, 'q' => $q, 'villes' => $villes,
            'aPasseport' => $passeport !== null, 'appliquer' => $appliquer, 'exiges' => $exiges];
    }

    /** Page « Professionnels » : liste + carte des cabinets. Sans JavaScript, le formulaire de filtres reste utilisable. */
    public function index(): void
    {
        $this->view('professionnels', $this->chercher($_GET));
    }

    /** Recherche dynamique : ?page=api/professionnels&q=...&specialite=...&ville=...&passeport=1 → JSON. */
    public function rechercher(): void
    {
        $r = $this->chercher($_GET);
        $liste = array_map(fn($x) => [
            'id'         => $x['pro']->getId(),
            'lieuId'     => $x['pro']->getLieuId(),
            'initiales'  => mb_strtoupper(mb_substr((string) $x['pro']->getPrenom(), 0, 1) . mb_substr((string) $x['pro']->getNom(), 0, 1)),
            'nom'        => $x['pro']->getNomComplet(),
            'specialite' => $x['pro']->getSpecialite(),
            'telephone'  => $x['pro']->getTelephone(),
            'lieu'       => $x['lieu'],
            'adresse'    => $x['adresse'],
            'lat'        => $x['lat'],
            'lng'        => $x['lng'],
            'score'      => $x['score'],
            'nbAudits'   => $x['nbAudits'],
            'criteres'   => array_map(fn($c) => self::criteres()[$c], $x['criteres']),
        ], $r['resultats']);
        $this->json([
            'total' => count($liste), 'resultats' => $liste, 'appliquer' => $r['appliquer'],
            'exiges' => array_map(fn($c) => self::criteres()[$c], $r['exiges']),
            'peutAuditer' => AuthController::hasRole('ambassadeur', 'admin'),
        ]);
    }

    // =================================================================
    // Prendre rendez-vous (membre connecté)
    // =================================================================
    public function rendezvous(): void
    {
        $moi = (int) $_SESSION['user_id'];
        $pros = [];
        foreach ($this->db->query('SELECT p.id, p.prenom, p.nom, p.specialite, l.ville FROM professionnel p INNER JOIN lieu l ON l.id = p.lieuId WHERE p.valide = 1 ORDER BY p.specialite, p.nom')->fetchAll() as $r) {
            $pros[$r['id']] = $r['specialite'] . ' · Dr ' . $r['prenom'] . ' ' . $r['nom'] . ' (' . $r['ville'] . ')';
        }
        $s = $this->db->prepare('SELECT partageAutorise FROM passeport WHERE utilisateurId = :id');
        $s->execute(['id' => $moi]);
        $passeport = $s->fetchColumn(); // false = pas de passeport
        $old = ['professionnelId' => (string) ($_GET['pro'] ?? '')];
        $transmettre = $passeport !== false && (bool) $passeport;
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['professionnelId', 'date', 'heure', 'motif']);
            $transmettre = $passeport !== false && isset($_POST['passeportTransmis']);
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('professionnelId', 'Le professionnel')->dansListe('professionnelId', array_map('strval', array_keys($pros)), 'Le professionnel')
                  ->obligatoire('date', 'La date')->dateFuture('date', 'La date')
                  ->obligatoire('heure', 'L’heure')->dansListe('heure', self::CRENEAUX, 'L’heure')
                  ->obligatoire('motif', 'Le motif')->longueurMin('motif', 3, 'Le motif')->longueurMax('motif', 150, 'Le motif');
                $dateHeure = $v->valeur('date') . ' ' . $v->valeur('heure') . ':00';
                if (empty($v->erreurs())) {
                    $c = $this->db->prepare("SELECT COUNT(*) FROM rendez_vous WHERE professionnelId = :p AND dateHeure = :d AND statut <> 'annule'");
                    $c->execute(['p' => (int) $v->valeur('professionnelId'), 'd' => $dateHeure]);
                    if ((int) $c->fetchColumn() > 0) {
                        $v->erreur('heure', 'Ce créneau est déjà pris. Choisissez une autre heure.');
                    }
                }
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    $r = (new RendezVous())->setUtilisateurId($moi)->setProfessionnelId((int) $v->valeur('professionnelId'))
                        ->setDateHeure($dateHeure)->setMotif($v->valeur('motif'))->setStatut('en_attente')->setPasseportTransmis($transmettre);
                    $this->db->prepare('INSERT INTO rendez_vous (utilisateurId, professionnelId, dateHeure, motif, statut, passeportTransmis) VALUES (:u, :p, :d, :m, :s, :t)')
                        ->execute(['u' => $r->getUtilisateurId(), 'p' => $r->getProfessionnelId(), 'd' => $r->getDateHeure(), 'm' => $r->getMotif(),
                            's' => $r->getStatut(), 't' => (int) $r->isPasseportTransmis()]);
                    AuthController::flash('success', 'Votre demande de rendez-vous est envoyée. Le cabinet va la confirmer.');
                    $this->redirect('index.php?page=rendezvous');
                }
            }
        }

        $stmt = $this->db->prepare('SELECT r.*, p.prenom, p.nom, p.specialite, l.nom AS lieuNom, l.adresse, l.ville
                                      FROM rendez_vous r INNER JOIN professionnel p ON p.id = r.professionnelId INNER JOIN lieu l ON l.id = p.lieuId
                                     WHERE r.utilisateurId = :moi ORDER BY r.dateHeure DESC');
        $stmt->execute(['moi' => $moi]);
        $mesRdv = array_map(fn($r) => ['rdv' => RendezVous::fromArray($r), 'pro' => 'Dr ' . $r['prenom'] . ' ' . $r['nom'] . ' · ' . $r['specialite'],
            'lieu' => $r['lieuNom'] . ', ' . $r['adresse'] . ', ' . $r['ville']], $stmt->fetchAll());

        $this->view('rendezvous', ['pros' => $pros, 'creneaux' => self::CRENEAUX, 'old' => $old, 'erreurs' => $erreurs, 'transmettre' => $transmettre,
            'aPasseport' => $passeport !== false, 'mesRdv' => $mesRdv, 'csrfToken' => $this->csrf()]);
    }

    /** Le membre annule SON rendez-vous (POST + CSRF ; l'id du propriétaire est vérifié dans la requête). */
    public function annuler(): void
    {
        $this->exigerPostValide('index.php?page=rendezvous');
        $stmt = $this->db->prepare("UPDATE rendez_vous SET statut = 'annule' WHERE id = :id AND utilisateurId = :moi AND statut <> 'annule' AND dateHeure > :maintenant");
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0), 'moi' => (int) $_SESSION['user_id'], 'maintenant' => date('Y-m-d H:i:s')]);
        AuthController::flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Rendez-vous annulé.' : 'Ce rendez-vous ne peut pas être annulé.');
        $this->redirect('index.php?page=rendezvous');
    }
}
