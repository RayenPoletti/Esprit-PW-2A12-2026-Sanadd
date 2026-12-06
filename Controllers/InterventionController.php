<?php
require_once __DIR__ . '/Controller.php';

/**
 * Module 1 · Rayen Poletti · InterventionController : plan de travaux des cabinets (administration).
 *
 * Règles métiers :
 *   - statut « planifiée » → date prévue obligatoire, et pas dans le passé ;
 *   - statut « terminée » → date de réalisation obligatoire, pas dans le futur ; elle est interdite pour les autres statuts ;
 *   - depuis la liste, seuls les changements logiques sont proposés (à faire → planifiée → en cours → terminée) ;
 *   - une intervention terminée déclenche une demande de contre-audit sur le lieu (les ambassadeurs revérifient) ;
 *   - coût estimé entre 0 et 1 000 000 DT.
 */
class InterventionController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function lieux(): array
    {
        $l = [];
        foreach ($this->db->query('SELECT id, nom, ville FROM lieu ORDER BY ville, nom')->fetchAll() as $r) {
            $l[(string) $r['id']] = $r['nom'] . ' · ' . $r['ville'];
        }
        return $l;
    }

    public function index(): void
    {
        $this->page  = 'interventions';
        $this->title = 'Plan de travaux | Sanad Administration';
        $statut = array_key_exists($_GET['statut'] ?? '', Intervention::STATUTS) ? $_GET['statut'] : '';
        $lieuId = (int) ($_GET['lieu'] ?? 0);

        $sql = 'SELECT i.*, l.nom AS lieuNom, l.ville AS lieuVille FROM intervention i INNER JOIN lieu l ON l.id = i.lieuId WHERE 1 = 1';
        $params = [];
        if ($statut !== '') {
            $sql .= ' AND i.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($lieuId > 0) {
            $sql .= ' AND i.lieuId = :lieu';
            $params['lieu'] = $lieuId;
        }
        $sql .= " ORDER BY CASE i.statut WHEN 'en_cours' THEN 0 WHEN 'planifiee' THEN 1 WHEN 'a_faire' THEN 2 WHEN 'terminee' THEN 3 ELSE 4 END,
                          CASE i.priorite WHEN 'urgente' THEN 0 WHEN 'haute' THEN 1 WHEN 'normale' THEN 2 ELSE 3 END, i.dateCreation DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $lignes = array_map(fn($r) => ['intervention' => Intervention::fromArray($r), 'lieu' => $r['lieuNom'] . ' · ' . $r['lieuVille']], $stmt->fetchAll());

        // Indicateurs : nombre par statut et budget restant (interventions ouvertes)
        $kpi = ['a_faire' => 0, 'planifiee' => 0, 'en_cours' => 0, 'terminee' => 0, 'annulee' => 0, 'budget' => 0.0, 'retard' => 0, 'oubliees' => []];
        foreach ($this->db->query('SELECT * FROM intervention')->fetchAll() as $r) {
            $i = Intervention::fromArray($r);
            $kpi[$i->getStatut()]++;
            if ($i->estOuverte()) {
                $kpi['budget'] += (float) $i->getCoutEstime();
            }
            if ($i->estEnRetard()) {
                $kpi['retard']++;
            }
            if ($i->estUrgenceOubliee()) {
                $kpi['oubliees'][] = $i;
            }
        }
        $this->render('interventions', ['lignes' => $lignes, 'statut' => $statut, 'lieuId' => $lieuId, 'lieux' => $this->lieux(),
            'kpi' => $kpi, 'csrfToken' => $this->csrf(), 'flash' => AuthController::prendreFlash()]);
    }

    public function create(): void
    {
        $this->formulaire(null);
    }

    public function edit(): void
    {
        $this->formulaire($this->trouver((int) ($_GET['id'] ?? 0)));
    }

    private function trouver(int $id): Intervention
    {
        $stmt = $this->db->prepare('SELECT * FROM intervention WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            AuthController::flash('danger', 'Intervention introuvable.');
            $this->redirect('index.php?page=admin/interventions');
        }
        return Intervention::fromArray($row);
    }

    private function formulaire(?Intervention $it): void
    {
        $this->page  = $it ? 'interventions' : 'intervention-form';
        $this->title = ($it ? 'Modifier une intervention' : 'Ajouter une intervention') . ' | Sanad Administration';
        $lieux = $this->lieux();
        $champs = ['lieuId', 'type', 'titre', 'description', 'priorite', 'statut', 'coutEstime', 'datePrevue', 'dateRealisation', 'prestataire'];
        $old = $it ? ['lieuId' => (string) $it->getLieuId(), 'type' => $it->getType(), 'titre' => $it->getTitre(), 'description' => $it->getDescription(),
            'priorite' => $it->getPriorite(), 'statut' => $it->getStatut(), 'coutEstime' => $it->getCoutEstime() !== null ? (string) $it->getCoutEstime() : '',
            'datePrevue' => (string) $it->getDatePrevue(), 'dateRealisation' => (string) $it->getDateRealisation(), 'prestataire' => $it->getPrestataire()]
            : ['lieuId' => (string) ($_GET['lieu'] ?? ''), 'priorite' => 'normale', 'statut' => 'a_faire'];
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie($champs);
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('lieuId', 'Le lieu')->dansListe('lieuId', array_map('strval', array_keys($lieux)), 'Le lieu')
                  ->obligatoire('type', 'Le type de travaux')->dansListe('type', array_keys(Intervention::TYPES), 'Le type de travaux')
                  ->obligatoire('titre', 'Le titre')->longueurMin('titre', 5, 'Le titre')->longueurMax('titre', 120, 'Le titre')
                  ->obligatoire('description', 'La description')->longueurMin('description', 10, 'La description')->longueurMax('description', 2000, 'La description')
                  ->obligatoire('priorite', 'La priorité')->dansListe('priorite', array_keys(Intervention::PRIORITES), 'La priorité')
                  ->obligatoire('statut', 'Le statut')->dansListe('statut', array_keys(Intervention::STATUTS), 'Le statut')
                  ->decimal('coutEstime', 0, 1000000, 'Le coût estimé')
                  ->longueurMax('prestataire', 100, 'Le prestataire');
                $this->reglesDates($v, $it);
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    $termineeAvant = $it && $it->getStatut() === 'terminee';
                    $d = [
                        'lieuId' => (int) $v->valeur('lieuId'), 'type' => $v->valeur('type'), 'titre' => $v->valeur('titre'),
                        'description' => $v->valeur('description'), 'priorite' => $v->valeur('priorite'), 'statut' => $v->valeur('statut'),
                        'coutEstime' => $v->valeur('coutEstime') !== '' ? $v->nombre('coutEstime') : null,
                        'datePrevue' => $v->valeur('datePrevue') !== '' ? $v->valeur('datePrevue') : null,
                        'dateRealisation' => $v->valeur('dateRealisation') !== '' ? $v->valeur('dateRealisation') : null,
                        'prestataire' => $v->valeur('prestataire'),
                    ];
                    if ($it === null) {
                        $this->db->prepare(
                            'INSERT INTO intervention (lieuId, type, titre, description, priorite, statut, coutEstime, datePrevue, dateRealisation, prestataire, dateCreation)
                             VALUES (:lieuId, :type, :titre, :description, :priorite, :statut, :coutEstime, :datePrevue, :dateRealisation, :prestataire, :dateCreation)'
                        )->execute($d + ['dateCreation' => date('Y-m-d H:i:s')]);
                    } else {
                        $this->db->prepare(
                            'UPDATE intervention SET lieuId = :lieuId, type = :type, titre = :titre, description = :description, priorite = :priorite,
                             statut = :statut, coutEstime = :coutEstime, datePrevue = :datePrevue, dateRealisation = :dateRealisation, prestataire = :prestataire
                             WHERE id = :id'
                        )->execute($d + ['id' => $it->getId()]);
                    }
                    $message = ($it ? 'Intervention modifiée.' : 'Intervention ajoutée.');
                    if ($d['statut'] === 'terminee' && !$termineeAvant) {
                        $this->demanderContreAudit($d['lieuId']);
                        $message .= ' Travaux terminés : un contre-audit est demandé aux ambassadeurs.';
                    }
                    AuthController::flash('success', $message);
                    $this->redirect('index.php?page=admin/interventions');
                }
            }
        }
        $this->render('intervention_form', ['intervention' => $it, 'old' => $old, 'erreurs' => $erreurs, 'lieux' => $lieux, 'csrfToken' => $this->csrf()]);
    }

    /** Règles sur les dates selon le statut choisi. */
    private function reglesDates(Validator $v, ?Intervention $it): void
    {
        $statut = $v->valeur('statut');
        foreach (['datePrevue' => 'La date prévue', 'dateRealisation' => 'La date de réalisation'] as $champ => $libelle) {
            $val = $v->valeur($champ);
            if ($val !== '') {
                $d = DateTime::createFromFormat('!Y-m-d', $val);
                if (!$d || $d->format('Y-m-d') !== $val) {
                    $v->erreur($champ, $libelle . ' doit être une date valide.');
                }
            }
        }
        if (isset($v->erreurs()['datePrevue']) || isset($v->erreurs()['dateRealisation'])) {
            return;
        }
        $aujourdhui = date('Y-m-d');
        if ($statut === 'planifiee') {
            if ($v->valeur('datePrevue') === '') {
                $v->erreur('datePrevue', 'Une intervention planifiée doit avoir une date prévue.');
            } elseif ($v->valeur('datePrevue') < $aujourdhui && (!$it || $it->getDatePrevue() !== $v->valeur('datePrevue'))) {
                $v->erreur('datePrevue', 'La date prévue ne peut pas être dans le passé.');
            }
        }
        if ($statut === 'terminee') {
            if ($v->valeur('dateRealisation') === '') {
                $v->erreur('dateRealisation', 'Indiquez la date à laquelle les travaux ont été terminés.');
            } elseif ($v->valeur('dateRealisation') > $aujourdhui) {
                $v->erreur('dateRealisation', 'La date de réalisation ne peut pas être dans le futur.');
            }
        } elseif ($v->valeur('dateRealisation') !== '') {
            $v->erreur('dateRealisation', 'La date de réalisation se remplit seulement quand le statut est « Terminée ».');
        }
    }

    /** Changement de statut depuis la liste (boutons Planifier / Démarrer / Terminer / Annuler). */
    public function statut(): void
    {
        $this->exigerPostValide('index.php?page=admin/interventions');
        $it = $this->trouver((int) ($_POST['id'] ?? 0));
        $nouveau = (string) ($_POST['statut'] ?? '');
        if (!$it->peutPasserA($nouveau)) {
            AuthController::flash('danger', 'Passage de « ' . $it->getLibelleStatut() . ' » à « ' . (Intervention::STATUTS[$nouveau] ?? $nouveau) . ' » impossible.');
            $this->redirect('index.php?page=admin/interventions');
        }
        if ($nouveau === 'planifiee' && !$it->getDatePrevue()) {
            AuthController::flash('danger', 'Pour planifier, ouvrez l’intervention et indiquez la date prévue.');
            $this->redirect('index.php?page=admin/intervention-edit&id=' . $it->getId());
        }
        $this->db->prepare('UPDATE intervention SET statut = :s, dateRealisation = :d WHERE id = :id')->execute([
            's' => $nouveau, 'd' => $nouveau === 'terminee' ? date('Y-m-d') : null, 'id' => $it->getId(),
        ]);
        $message = 'Intervention : ' . mb_strtolower(Intervention::STATUTS[$nouveau]) . '.';
        if ($nouveau === 'terminee') {
            $this->demanderContreAudit((int) $it->getLieuId());
            $message .= ' Un contre-audit est demandé aux ambassadeurs.';
        }
        AuthController::flash('success', $message);
        $this->redirect('index.php?page=admin/interventions');
    }

    public function delete(): void
    {
        $this->exigerPostValide('index.php?page=admin/interventions');
        $it = $this->trouver((int) ($_POST['id'] ?? 0));
        $this->db->prepare('DELETE FROM intervention WHERE id = :id')->execute(['id' => $it->getId()]);
        AuthController::flash('success', 'Intervention supprimée.');
        $this->redirect('index.php?page=admin/interventions');
    }

    /** Règle avancée : des travaux terminés doivent être vérifiés sur place par un ambassadeur. */
    private function demanderContreAudit(int $lieuId): void
    {
        $this->db->prepare('UPDATE lieu SET aReverifier = 1 WHERE id = :id')->execute(['id' => $lieuId]);
    }
}
