<?php
require_once __DIR__ . '/Controller.php';

/**
 * Module 1 · Rayen Poletti · AuditController (site ET administration, structure MVC unique).
 *
 * Règles métiers :
 *   - grille de 18 critères en 5 catégories + mesures (largeur de porte, marches, note d'accueil) + photo facultative ;
 *   - cohérence : une porte mesurée sous 90 cm ne peut pas être cochée « 90 cm ou plus » ;
 *   - un ambassadeur ne peut pas auditer le même lieu deux fois en moins de 30 jours ;
 *   - audit validé : +50 points pour l'ambassadeur, score du lieu recalculé (pondéré), contre-audit soldé,
 *     et travaux (Intervention) créés automatiquement pour chaque manque important ;
 *   - audit dévalidé ou supprimé : les points sont retirés et le score recalculé.
 */
class AuditController extends Controller
{
    /** Photos d'audit : formats acceptés (type MIME détecté → extension) et taille maximale */
    private const IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const TAILLE_MAX_PHOTO = 4 * 1024 * 1024;

    /** Audits par page dans l'administration */
    private const PAR_PAGE = 10;

    /** Mesures relevées sur place : champ => [min, max, libellé] */
    private const MESURES = [
        'largeurPorte' => [40, 250, 'La largeur de la porte (cm)'],
        'nbMarches'    => [0, 30, 'Le nombre de marches'],
        'noteAccueil'  => [1, 5, 'La note de l’accueil'],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // =====================================================================
    // Administration
    // =====================================================================
    public function gerer(): void
    {
        $this->page  = 'audits';
        $this->title = 'Audits d’accessibilité | Sanad Administration';
        $statut = (string) ($_GET['statut'] ?? '');
        if (!array_key_exists($statut, Audit::STATUTS)) {
            $statut = '';
        }
        // Jointure Audit → Lieu et Audit → Utilisateur (ambassadeur) + nombre de travaux générés
        $sql = 'SELECT a.*, l.nom AS lieuNom, l.ville AS lieuVille, u.prenom, u.nom,
                       (SELECT COUNT(*) FROM intervention i WHERE i.auditId = a.id) AS nbInterventions
                  FROM audit a INNER JOIN lieu l ON l.id = a.lieuId INNER JOIN utilisateur u ON u.id = a.utilisateurId';
        $params = [];
        if ($statut !== '') {
            $sql .= ' WHERE a.statut = :statut';
            $params['statut'] = $statut;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY a.dateAudit DESC, a.id DESC');
        $stmt->execute($params);
        $lignes = array_map(fn($r) => ['audit' => Audit::fromArray($r), 'lieu' => $r['lieuNom'] . ' · ' . $r['lieuVille'],
            'ambassadeur' => trim($r['prenom'] . ' ' . $r['nom']), 'nbInterventions' => (int) $r['nbInterventions']], $stmt->fetchAll());

        // Tri (le score est calculé en PHP, donc le tri aussi) puis pagination
        $tri = in_array($_GET['tri'] ?? '', ['date', 'date_asc', 'score', 'score_asc', 'lieu'], true) ? $_GET['tri'] : 'date';
        usort($lignes, fn($a, $b) => match ($tri) {
            'date_asc'  => strcmp((string) $a['audit']->getDateAudit(), (string) $b['audit']->getDateAudit()),
            'score'     => $b['audit']->score() <=> $a['audit']->score(),
            'score_asc' => $a['audit']->score() <=> $b['audit']->score(),
            'lieu'      => strcmp($a['lieu'], $b['lieu']),
            default     => strcmp((string) $b['audit']->getDateAudit(), (string) $a['audit']->getDateAudit()),
        });
        $total = count($lignes);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $pageCourante = min(max(1, (int) ($_GET['p'] ?? 1)), $nbPages);
        $lignes = array_slice($lignes, ($pageCourante - 1) * self::PAR_PAGE, self::PAR_PAGE);

        $this->render('audits', ['lignes' => $lignes, 'statut' => $statut, 'tri' => $tri, 'total' => $total,
            'pageCourante' => $pageCourante, 'nbPages' => $nbPages, 'csrfToken' => $this->csrf(), 'flash' => AuthController::prendreFlash()]);
    }

    // =====================================================================
    // Statistiques d'accessibilité (administration)
    // =====================================================================
    public function statistiques(): void
    {
        $this->page  = 'audits-stats';
        $this->title = 'Statistiques d’accessibilité | Sanad Administration';
        $valides = array_map(fn($r) => ['audit' => Audit::fromArray($r), 'ville' => $r['ville']],
            $this->db->query("SELECT a.*, l.ville FROM audit a INNER JOIN lieu l ON l.id = a.lieuId WHERE a.statut = 'valide' ORDER BY a.dateAudit")->fetchAll());

        // 1. Score moyen des audits validés, par mois (12 derniers mois)
        $mois = [];
        for ($i = 11; $i >= 0; $i--) {
            $mois[date('Y-m', strtotime("first day of -$i month"))] = [];
        }
        foreach ($valides as $v) {
            $cle = substr((string) $v['audit']->getDateAudit(), 0, 7);
            if (isset($mois[$cle])) {
                $mois[$cle][] = $v['audit']->score();
            }
        }
        $moisFr = ['01' => 'Janv.', '02' => 'Févr.', '03' => 'Mars', '04' => 'Avr.', '05' => 'Mai', '06' => 'Juin', '07' => 'Juil.', '08' => 'Août', '09' => 'Sept.', '10' => 'Oct.', '11' => 'Nov.', '12' => 'Déc.'];
        $evolution = ['labels' => [], 'scores' => [], 'nombres' => []];
        foreach ($mois as $cle => $scores) {
            $evolution['labels'][] = $moisFr[substr($cle, 5, 2)] . ' ' . substr($cle, 2, 2);
            $evolution['scores'][] = $scores ? round(array_sum($scores) / count($scores), 1) : null;
            $evolution['nombres'][] = count($scores);
        }

        // 2. Critères les plus souvent absents (dernier audit validé de chaque lieu)
        $dernierParLieu = [];
        foreach ($valides as $v) {
            $dernierParLieu[$v['audit']->getLieuId()] = $v['audit']; // trié par date : le dernier écrase les précédents
        }
        $manques = [];
        foreach (Audit::CRITERES as $c => $libelle) {
            $absents = count(array_filter($dernierParLieu, fn($a) => !$a->getCritere($c)));
            $manques[$libelle] = $dernierParLieu ? (int) round(100 * $absents / count($dernierParLieu)) : 0;
        }
        arsort($manques);

        // 3. Score moyen par ville
        $villes = [];
        foreach ($this->db->query('SELECT ville, scoreAccessibilite FROM lieu WHERE scoreAccessibilite IS NOT NULL')->fetchAll() as $r) {
            $villes[$r['ville']][] = (float) $r['scoreAccessibilite'];
        }
        $parVille = array_map(fn($s) => round(array_sum($s) / count($s), 1), $villes);
        arsort($parVille);

        // 4. Budget des travaux ouverts par type
        $budget = [];
        foreach ($this->db->query("SELECT * FROM intervention WHERE statut IN ('a_faire', 'planifiee', 'en_cours')")->fetchAll() as $r) {
            $it = Intervention::fromArray($r);
            $budget[$it->getLibelleType()] = ($budget[$it->getLibelleType()] ?? 0) + (float) $it->getCoutEstime();
        }
        arsort($budget);

        $kpi = [
            'lieux'     => (int) $this->db->query('SELECT COUNT(*) FROM lieu')->fetchColumn(),
            'audites'   => count($dernierParLieu),
            'moyenne'   => $dernierParLieu ? round(array_sum(array_map(fn($a) => $a->score(), $dernierParLieu)) / count($dernierParLieu), 1) : null,
            'accessibles' => count(array_filter($dernierParLieu, fn($a) => !$a->manquesIndispensables())),
        ];
        $this->render('audits_stats', ['evolution' => $evolution, 'manques' => array_slice($manques, 0, 8, true),
            'parVille' => $parVille, 'budget' => $budget, 'kpi' => $kpi], 'audits_stats_scripts');
    }

    public function create(): void
    {
        $this->formulaire(null);
    }

    public function edit(): void
    {
        $this->formulaire($this->trouver((int) ($_GET['id'] ?? 0)));
    }

    private function trouver(int $id): Audit
    {
        $stmt = $this->db->prepare('SELECT * FROM audit WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            AuthController::flash('danger', 'Audit introuvable.');
            $this->redirect('index.php?page=admin/audits');
        }
        return Audit::fromArray($row);
    }

    private function listeLieux(): array
    {
        $lieux = [];
        foreach ($this->db->query('SELECT id, nom, ville FROM lieu ORDER BY ville, nom')->fetchAll() as $r) {
            $lieux[(string) $r['id']] = $r['nom'] . ' · ' . $r['ville'];
        }
        return $lieux;
    }

    private function formulaire(?Audit $audit): void
    {
        $this->page  = $audit ? 'audits' : 'audit-form';
        $this->title = ($audit ? 'Modifier un audit' : 'Ajouter un audit') . ' | Sanad Administration';
        $lieux = $this->listeLieux();
        $ambassadeurs = [];
        foreach ($this->db->query("SELECT id, prenom, nom FROM utilisateur WHERE role = 'ambassadeur' ORDER BY prenom")->fetchAll() as $r) {
            $ambassadeurs[(string) $r['id']] = $r['prenom'] . ' ' . $r['nom'];
        }

        $old = $audit ? ['lieuId' => (string) $audit->getLieuId(), 'utilisateurId' => (string) $audit->getUtilisateurId(),
            'dateAudit' => $audit->getDateAudit(), 'statut' => $audit->getStatut(), 'commentaire' => $audit->getCommentaire(),
            'largeurPorte' => (string) ($audit->getLargeurPorte() ?? ''), 'nbMarches' => (string) ($audit->getNbMarches() ?? ''),
            'noteAccueil' => (string) ($audit->getNoteAccueil() ?? '')]
            : ['dateAudit' => date('Y-m-d'), 'statut' => 'en_attente'];
        $criteres = [];
        foreach (array_keys(Audit::CRITERES) as $c) {
            $criteres[$c] = $audit ? $audit->getCritere($c) : false;
        }
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['lieuId', 'utilisateurId', 'dateAudit', 'statut', 'commentaire', 'largeurPorte', 'nbMarches', 'noteAccueil']);
            $criteres = $this->criteresCoches();
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('lieuId', 'Le lieu')->dansListe('lieuId', array_map('strval', array_keys($lieux)), 'Le lieu')
                  ->obligatoire('utilisateurId', 'L’ambassadeur')->dansListe('utilisateurId', array_map('strval', array_keys($ambassadeurs)), 'L’ambassadeur')
                  ->obligatoire('dateAudit', 'La date de l’audit')->datePassee('dateAudit', 'La date de l’audit')
                  ->obligatoire('statut', 'Le statut')->dansListe('statut', array_keys(Audit::STATUTS), 'Le statut');
                $this->validerContenu($v, $criteres);
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    $message = $this->enregistrer($audit, $v, $criteres);
                    AuthController::flash('success', ($audit ? 'Audit modifié.' : 'Audit ajouté.') . $message);
                    $this->redirect('index.php?page=admin/audits');
                }
            }
        }
        $this->render('audit_form', ['audit' => $audit, 'old' => $old, 'criteres' => $criteres, 'erreurs' => $erreurs,
            'lieux' => $lieux, 'ambassadeurs' => $ambassadeurs, 'csrfToken' => $this->csrf()]);
    }

    /** Cases cochées du formulaire (seules les colonnes connues sont gardées). */
    private function criteresCoches(): array
    {
        $coches = array_intersect((array) ($_POST['criteres'] ?? []), array_keys(Audit::CRITERES));
        $criteres = [];
        foreach (array_keys(Audit::CRITERES) as $c) {
            $criteres[$c] = in_array($c, $coches, true);
        }
        return $criteres;
    }

    /** Règles communes au site et à l'administration : commentaire, mesures, cohérence mesures / cases cochées. */
    private function validerContenu(Validator $v, array $criteres): void
    {
        $v->obligatoire('commentaire', 'Le commentaire')->longueurMin('commentaire', 10, 'Le commentaire')->longueurMax('commentaire', 1000, 'Le commentaire');
        foreach (self::MESURES as $champ => [$min, $max, $libelle]) {
            $v->entier($champ, $min, $max, $libelle);
        }
        $essai = new Audit();
        foreach ($criteres as $c => $ok) {
            $essai->setCritere($c, $ok);
        }
        $essai->setLargeurPorte($v->valeur('largeurPorte') !== '' ? (int) $v->valeur('largeurPorte') : null);
        foreach ($essai->incoherences() as $champ => $message) {
            $v->erreur($champ, $message);
        }
        if (!in_array(true, $criteres, true) && trim($v->valeur('commentaire')) !== '' && mb_strlen($v->valeur('commentaire')) < 30) {
            $v->erreur('commentaire', 'Aucun critère coché : expliquez en au moins 30 caractères ce qui empêche l’accès.');
        }
    }

    /** Valeurs à enregistrer en base pour un audit (critères + mesures). */
    private function donnees(Validator $v, array $criteres): array
    {
        $d = ['commentaire' => $v->valeur('commentaire'), 'dateAudit' => $v->valeur('dateAudit')];
        foreach (array_keys(Audit::CRITERES) as $c) {
            $d[$c] = (int) ($criteres[$c] ?? false);
        }
        foreach (array_keys(self::MESURES) as $m) {
            $d[$m] = $v->valeur($m) !== '' ? (int) $v->valeur($m) : null;
        }
        return $d;
    }

    /** INSERT construit à partir des colonnes (identiques à Audit::CRITERES + mesures : noms fixés dans le code, jamais saisis). */
    private function inserer(array $d): int
    {
        $colonnes = array_keys($d);
        $this->db->prepare('INSERT INTO audit (' . implode(', ', $colonnes) . ') VALUES (:' . implode(', :', $colonnes) . ')')->execute($d);
        return (int) $this->db->lastInsertId();
    }

    private function enregistrer(?Audit $ancien, Validator $v, array $criteres): string
    {
        $d = $this->donnees($v, $criteres) + ['lieuId' => (int) $v->valeur('lieuId'), 'utilisateurId' => (int) $v->valeur('utilisateurId')];
        $this->db->beginTransaction();
        if ($ancien === null) {
            $ancien = $this->trouver($this->inserer($d + ['statut' => 'en_attente']));
        } else {
            $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($d)));
            $this->db->prepare("UPDATE audit SET $set WHERE id = :id")->execute($d + ['id' => $ancien->getId()]);
            $this->recalculerScore($ancien->getLieuId()); // l'audit a peut-être changé de lieu
            $ancien = $this->trouver($ancien->getId())->setStatut($ancien->getStatut());
        }
        $message = $this->changerStatut($ancien, $v->valeur('statut'));
        $this->recalculerScore((int) $v->valeur('lieuId'));
        $this->db->commit();
        return $message;
    }

    /** Valider ou refuser depuis la liste (POST + CSRF). */
    public function statut(): void
    {
        $this->exigerPostValide('index.php?page=admin/audits');
        $nouveau = (string) ($_POST['statut'] ?? '');
        if (!array_key_exists($nouveau, Audit::STATUTS)) {
            AuthController::flash('danger', 'Statut inconnu.');
            $this->redirect('index.php?page=admin/audits');
        }
        $audit = $this->trouver((int) ($_POST['id'] ?? 0));
        $this->db->beginTransaction();
        $message = $this->changerStatut($audit, $nouveau);
        $this->recalculerScore($audit->getLieuId());
        $this->db->commit();
        AuthController::flash('success', 'Audit ' . mb_strtolower(Audit::STATUTS[$nouveau]) . '.' . $message);
        $this->redirect('index.php?page=admin/audits');
    }

    public function delete(): void
    {
        $this->exigerPostValide('index.php?page=admin/audits');
        $audit = $this->trouver((int) ($_POST['id'] ?? 0));
        $this->db->beginTransaction();
        $this->changerStatut($audit, 'refuse'); // retire les points si l'audit était validé
        $this->db->prepare('DELETE FROM audit WHERE id = :id')->execute(['id' => $audit->getId()]);
        $this->recalculerScore($audit->getLieuId());
        $this->db->commit();
        $this->supprimerPhoto($audit->getPhoto());
        AuthController::flash('success', 'Audit supprimé.');
        $this->redirect('index.php?page=admin/audits');
    }

    /**
     * Change le statut et applique les règles métiers. Renvoie un message à afficher.
     *   → validé : +50 points, contre-audit soldé, travaux créés pour les manques importants
     *   → plus validé : points retirés
     */
    private function changerStatut(Audit $audit, string $nouveau): string
    {
        $etaitValide = $audit->getStatut() === 'valide';
        $this->db->prepare('UPDATE audit SET statut = :statut WHERE id = :id')->execute(['statut' => $nouveau, 'id' => $audit->getId()]);
        if (!$etaitValide && $nouveau === 'valide') {
            $this->db->prepare('UPDATE utilisateur SET points = points + :p WHERE id = :id')
                ->execute(['p' => Audit::POINTS_AUDIT, 'id' => $audit->getUtilisateurId()]);
            // Le lieu attendait un contre-audit après des travaux : cet audit le solde (badge « Contre-auditeur »)
            $attente = $this->db->prepare('SELECT aReverifier FROM lieu WHERE id = :id');
            $attente->execute(['id' => $audit->getLieuId()]);
            if ((int) $attente->fetchColumn() === 1) {
                $this->db->prepare('UPDATE audit SET contreAudit = 1 WHERE id = :id')->execute(['id' => $audit->getId()]);
            }
            $this->db->prepare('UPDATE lieu SET aReverifier = 0 WHERE id = :id')->execute(['id' => $audit->getLieuId()]);
            $n = $this->genererInterventions($audit);
            return ' +' . Audit::POINTS_AUDIT . ' points pour l’ambassadeur.'
                . ($n ? ' ' . $n . ' intervention' . ($n > 1 ? 's' : '') . ' ajoutée' . ($n > 1 ? 's' : '') . ' au plan de travaux du lieu.' : '');
        }
        if ($etaitValide && $nouveau !== 'valide') {
            $this->db->prepare('UPDATE utilisateur SET points = CASE WHEN points >= :p1 THEN points - :p2 ELSE 0 END WHERE id = :id')
                ->execute(['p1' => Audit::POINTS_AUDIT, 'p2' => Audit::POINTS_AUDIT, 'id' => $audit->getUtilisateurId()]);
            return ' Les ' . Audit::POINTS_AUDIT . ' points ont été retirés.';
        }
        return '';
    }

    /**
     * Règle avancée : pour chaque manque important relevé par l'audit, une intervention « à faire » est ajoutée
     * au plan de travaux du lieu — sauf si une intervention du même type est déjà ouverte (pas de doublon).
     * @return int nombre d'interventions créées
     */
    private function genererInterventions(Audit $audit): int
    {
        $ouvertes = $this->db->prepare("SELECT type FROM intervention WHERE lieuId = :l AND statut IN ('a_faire', 'planifiee', 'en_cours')");
        $ouvertes->execute(['l' => $audit->getLieuId()]);
        $typesOuverts = $ouvertes->fetchAll(PDO::FETCH_COLUMN);
        $ajout = $this->db->prepare(
            "INSERT INTO intervention (type, titre, description, priorite, statut, coutEstime, dateCreation, lieuId, auditId)
             VALUES (:type, :titre, :description, :priorite, 'a_faire', :cout, :d, :lieu, :audit)"
        );
        $n = 0;
        foreach (Intervention::SUGGESTIONS as $critere => [$type, $titre, $cout]) {
            $manque = !$audit->getCritere($critere);
            if ($critere === 'porteLarge' && $audit->getLargeurPorte() !== null) {
                $manque = $audit->getLargeurPorte() < Audit::LARGEUR_PORTE_MIN;
            }
            if (!$manque || in_array($type, $typesOuverts, true)) {
                continue;
            }
            $poids = Audit::POIDS[$critere];
            $details = 'Critère « ' . Audit::CRITERES[$critere] . ' » absent lors de l’audit du ' . date('d/m/Y', strtotime((string) $audit->getDateAudit())) . '.';
            if ($critere === 'porteLarge' && $audit->getLargeurPorte() !== null) {
                $details .= ' Largeur mesurée : ' . $audit->getLargeurPorte() . ' cm.';
            }
            if ($critere === 'rampe' && (int) $audit->getNbMarches() > 0) {
                $details .= ' ' . $audit->getNbMarches() . ' marche(s) à l’entrée.';
            }
            $ajout->execute([
                'type' => $type, 'titre' => $titre, 'description' => $details,
                // indispensable et bloquant à l'entrée → urgente ; indispensable → haute ; important → normale
                'priorite' => $poids === 3 ? (in_array($critere, ['rampe', 'porteLarge'], true) ? 'urgente' : 'haute') : 'normale',
                'cout' => $cout, 'd' => date('Y-m-d H:i:s'), 'lieu' => $audit->getLieuId(), 'audit' => $audit->getId(),
            ]);
            $typesOuverts[] = $type;
            $n++;
        }
        return $n;
    }

    /** Score du lieu = moyenne des scores pondérés de ses audits validés (NULL s'il n'y en a aucun). */
    private function recalculerScore(int $lieuId): void
    {
        $stmt = $this->db->prepare("SELECT * FROM audit WHERE lieuId = :id AND statut = 'valide'");
        $stmt->execute(['id' => $lieuId]);
        $scores = array_map(fn($r) => Audit::fromArray($r)->score(), $stmt->fetchAll());
        $this->db->prepare('UPDATE lieu SET scoreAccessibilite = :s WHERE id = :id')
            ->execute(['s' => $scores ? round(array_sum($scores) / count($scores), 1) : null, 'id' => $lieuId]);
    }

    /** Statistiques d'un ambassadeur (pour ses badges). */
    private function statsAmbassadeur(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS valides,
                    SUM(CASE WHEN a.contreAudit = 1 THEN 1 ELSE 0 END) AS contreAudits,
                    SUM(CASE WHEN a.photo <> '' THEN 1 ELSE 0 END) AS photos,
                    COUNT(DISTINCT l.ville) AS villes
               FROM audit a INNER JOIN lieu l ON l.id = a.lieuId
              WHERE a.utilisateurId = :u AND a.statut = 'valide'"
        );
        $stmt->execute(['u' => $id]);
        return array_map('intval', $stmt->fetch() ?: []);
    }

    // =====================================================================
    // Photo d'un audit (jamais servie directement : dossier uploads/ interdit d'accès)
    // =====================================================================
    public function photo(): void
    {
        $stmt = $this->db->prepare('SELECT photo, statut, utilisateurId FROM audit WHERE id = :id');
        $stmt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $a = $stmt->fetch();
        // Visible par tous si l'audit est validé ; sinon par son auteur et l'administrateur
        $autorise = $a && ($a['statut'] === 'valide' || AuthController::hasRole('admin')
            || (AuthController::isAuthenticated() && (int) $a['utilisateurId'] === (int) $_SESSION['user_id']));
        $chemin = $a ? DOSSIER_UPLOADS . '/audits/' . basename((string) $a['photo']) : '';
        $info = ($autorise && $a['photo'] !== '' && is_file($chemin)) ? @getimagesize($chemin) : false;
        if (!$info || !isset(self::IMAGES[$info['mime']])) {
            http_response_code(404);
            exit('Photo introuvable.');
        }
        header('Content-Type: ' . $info['mime']);
        header('Content-Length: ' . filesize($chemin));
        header('Cache-Control: private, max-age=3600');
        readfile($chemin);
        exit;
    }

    /**
     * Photo facultative envoyée avec l'audit (champ « photo ») : vraie image (contenu vérifié), 4 Mo maximum.
     * @return array{tmp: string, ext: string}|null
     */
    private function verifierPhoto(Validator $v): ?array
    {
        $f = $_FILES['photo'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int) $f['size'] > self::TAILLE_MAX_PHOTO) {
            $v->erreur('photo', 'La photo dépasse 4 Mo.');
            return null;
        }
        $info = ($f['error'] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name'])) ? @getimagesize($f['tmp_name']) : false;
        if (!$info || !isset(self::IMAGES[$info['mime']])) {
            $v->erreur('photo', 'Envoyez une photo JPEG, PNG ou WebP.');
            return null;
        }
        return ['tmp' => $f['tmp_name'], 'ext' => self::IMAGES[$info['mime']]];
    }

    private function enregistrerPhoto(array $photo): string
    {
        $dossier = DOSSIER_UPLOADS . '/audits';
        if (!is_dir($dossier) && !mkdir($dossier, 0750, true) && !is_dir($dossier)) {
            throw new RuntimeException('Dossier uploads/audits impossible à créer');
        }
        $nom = bin2hex(random_bytes(16)) . '.' . $photo['ext'];
        if (!move_uploaded_file($photo['tmp'], $dossier . '/' . $nom)) {
            throw new RuntimeException('Enregistrement de la photo impossible');
        }
        return $nom;
    }

    private function supprimerPhoto(string $nom): void
    {
        if ($nom !== '') {
            @unlink(DOSSIER_UPLOADS . '/audits/' . basename($nom));
        }
    }

    // =====================================================================
    // Site : espace ambassadeur
    // =====================================================================
    /**
     * L'ambassadeur envoie un audit (statut « en attente ») et suit ses audits.
     * Il voit aussi les lieux à revérifier en priorité et le classement des ambassadeurs.
     */
    public function index(): void
    {
        $moi = (int) $_SESSION['user_id'];
        $lieux = $this->listeLieux();
        $old = ['dateAudit' => date('Y-m-d'), 'lieuId' => (string) ($_GET['lieu'] ?? ''), 'commentaire' => '',
            'largeurPorte' => '', 'nbMarches' => '', 'noteAccueil' => ''];
        $criteres = array_fill_keys(array_keys(Audit::CRITERES), false);
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['lieuId', 'dateAudit', 'commentaire', 'largeurPorte', 'nbMarches', 'noteAccueil']);
            $criteres = $this->criteresCoches();
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('lieuId', 'Le lieu audité')->dansListe('lieuId', array_map('strval', array_keys($lieux)), 'Le lieu audité')
                  ->obligatoire('dateAudit', 'La date de la visite')->datePassee('dateAudit', 'La date de la visite');
                $this->validerContenu($v, $criteres);
                // Règle : pas deux audits du même lieu par le même ambassadeur en moins de 30 jours
                if ($v->valeur('lieuId') !== '' && !isset($v->erreurs()['lieuId'])) {
                    $recent = $this->db->prepare("SELECT MAX(dateAudit) FROM audit WHERE lieuId = :l AND utilisateurId = :u AND statut <> 'refuse'");
                    $recent->execute(['l' => (int) $v->valeur('lieuId'), 'u' => $moi]);
                    $dernier = $recent->fetchColumn();
                    if ($dernier && strtotime((string) $dernier) > strtotime('-' . Audit::DELAI_ENTRE_AUDITS . ' days')) {
                        $v->erreur('lieuId', 'Vous avez déjà audité ce lieu le ' . date('d/m/Y', strtotime((string) $dernier))
                            . '. Attendez ' . Audit::DELAI_ENTRE_AUDITS . ' jours, ou choisissez un lieu « à revérifier ».');
                    }
                }
                // Règle : un ambassadeur qui est aussi professionnel ne peut pas auditer son propre cabinet
                if ($v->valeur('lieuId') !== '' && !isset($v->erreurs()['lieuId'])) {
                    $sien = $this->db->prepare('SELECT COUNT(*) FROM professionnel WHERE utilisateurId = :u AND lieuId = :l');
                    $sien->execute(['u' => $moi, 'l' => (int) $v->valeur('lieuId')]);
                    if ((int) $sien->fetchColumn() > 0) {
                        $v->erreur('lieuId', 'Vous exercez dans ce lieu : un audit doit être fait par une personne extérieure.');
                    }
                }
                $photo = $this->verifierPhoto($v);
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    // L'auteur vient de la session, jamais du formulaire
                    $d = $this->donnees($v, $criteres) + ['lieuId' => (int) $v->valeur('lieuId'), 'utilisateurId' => $moi, 'statut' => 'en_attente'];
                    $d['photo'] = $photo ? $this->enregistrerPhoto($photo) : '';
                    $d['nbPhotos'] = $photo ? 1 : 0;
                    $this->inserer($d);
                    AuthController::flash('success', 'Merci ! Votre audit est envoyé. Il sera vérifié par l’équipe Sanad (+' . Audit::POINTS_AUDIT . ' points s’il est validé).');
                    $this->redirect('index.php?page=audits');
                }
            }
        }

        $stmt = $this->db->prepare('SELECT a.*, l.nom AS lieuNom FROM audit a INNER JOIN lieu l ON l.id = a.lieuId WHERE a.utilisateurId = :moi ORDER BY a.dateAudit DESC, a.id DESC');
        $stmt->execute(['moi' => $moi]);
        $mesAudits = array_map(fn($r) => ['audit' => Audit::fromArray($r), 'lieu' => $r['lieuNom']], $stmt->fetchAll());

        $stmt = $this->db->prepare('SELECT points FROM utilisateur WHERE id = :id');
        $stmt->execute(['id' => $moi]);

        // Lieux prioritaires : contre-audit demandé, jamais audité, ou dernier audit validé de plus d'un an
        $prioritaires = $this->db->query(
            "SELECT l.id, l.nom, l.ville, l.aReverifier, (SELECT COUNT(*) FROM audit a WHERE a.lieuId = l.id AND a.statut = 'valide') AS nb,
                    (SELECT MAX(a.dateAudit) FROM audit a WHERE a.lieuId = l.id AND a.statut = 'valide') AS dernier
               FROM lieu l ORDER BY l.aReverifier DESC, nb ASC, l.nom"
        )->fetchAll();
        $limite = date('Y-m-d', strtotime('-' . Audit::VALIDITE_JOURS . ' days'));
        foreach ($prioritaires as &$l) {
            $l['raison'] = (int) $l['aReverifier'] === 1 ? 'travaux' : ((int) $l['nb'] === 0 ? 'jamais' : ($l['dernier'] < $limite ? 'ancien' : ''));
        }
        unset($l);
        $prioritaires = array_values(array_filter($prioritaires, fn($l) => $l['raison'] !== ''));

        // Badges de l'ambassadeur
        $stats = $this->statsAmbassadeur($moi);

        // Classement des ambassadeurs (audits validés)
        $classement = $this->db->query(
            "SELECT u.id, u.prenom, SUBSTR(u.nom, 1, 1) AS initiale, u.points, COUNT(a.id) AS nb
               FROM utilisateur u INNER JOIN audit a ON a.utilisateurId = u.id AND a.statut = 'valide'
              GROUP BY u.id, u.prenom, u.nom, u.points ORDER BY nb DESC, u.points DESC LIMIT 5"
        )->fetchAll();
        foreach ($classement as &$c) {
            $c['badges'] = Badge::gagnes($this->statsAmbassadeur((int) $c['id']));
        }
        unset($c);

        $this->view('audits', ['lieux' => $lieux, 'old' => $old, 'criteres' => $criteres, 'erreurs' => $erreurs,
            'mesAudits' => $mesAudits, 'points' => (int) $stmt->fetchColumn(), 'prioritaires' => $prioritaires,
            'badges' => Badge::gagnes($stats), 'prochainBadge' => Badge::prochain($stats), 'stats' => $stats,
            'classement' => $classement, 'csrfToken' => $this->csrf(), 'scriptsPage' => ['audit']]);
    }
}
