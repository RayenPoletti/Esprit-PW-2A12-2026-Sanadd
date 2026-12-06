<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/ProfessionnelController.php';

/**
 * Module 2 · Aziz Kouki · espace professionnel (rôle « professionnel », préfixe de route pro/).
 *
 *   pro/tableau     : tableau de bord (chiffres du jour, demandes à traiter, prochains rendez-vous, tâches)
 *   pro/rendezvous  : demandes de rendez-vous à accepter / refuser, rendez-vous à venir et passés
 *   pro/rdv-statut  : changement de statut d'un rendez-vous (formulaire ou requête fetch → JSON)
 *   pro/agenda      : agenda de la semaine
 *   pro/taches      : liste de tâches (ajouter, cocher, supprimer)
 *   pro/cabinet     : profil public et emplacement du cabinet sur la carte
 *
 * Le professionnel ne voit et ne modifie QUE ses propres données : son id vient de la session, jamais du formulaire.
 */
class EspaceProController extends Controller
{
    /** Changements de statut autorisés pour un rendez-vous : statut actuel → statuts possibles */
    private const TRANSITIONS = [
        'en_attente' => ['confirme', 'refuse'],
        'confirme'   => ['termine', 'annule'],
    ];

    private PDO $db;
    private ?array $pro = null;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $stmt = $this->db->prepare(
            'SELECT p.*, l.nom AS lieuNom, l.adresse, l.ville, l.latitude, l.longitude
               FROM professionnel p INNER JOIN lieu l ON l.id = p.lieuId
              WHERE p.utilisateurId = :u LIMIT 1'
        );
        $stmt->execute(['u' => (int) $_SESSION['user_id']]);
        $this->pro = $stmt->fetch() ?: null;
    }

    /** Arrête la page si le compte n'a pas de fiche, ou (si $valide) si la carte n'est pas encore vérifiée. */
    private function exigerProfil(bool $valide = true): array
    {
        if ($this->pro === null) {
            $this->vue('sans_fiche', []);
            exit;
        }
        if ($valide && (int) $this->pro['valide'] !== 1) {
            $this->vue('attente', []);
            exit;
        }
        return $this->pro;
    }

    /** Affiche une vue de l'espace pro avec les données communes (fiche, badge des demandes en attente). */
    private function vue(string $nom, array $data): void
    {
        $nbDemandes = 0;
        if ($this->pro) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM rendez_vous WHERE professionnelId = :p AND statut = 'en_attente' AND dateHeure >= :maintenant");
            $stmt->execute(['p' => (int) $this->pro['id'], 'maintenant' => date('Y-m-d H:i:s')]);
            $nbDemandes = (int) $stmt->fetchColumn();
        }
        $this->view('pro_' . $nom, $data + [
            'pro' => $this->pro ? Professionnel::fromArray($this->pro) : null,
            'cabinet' => $this->pro, 'nbDemandes' => $nbDemandes, 'csrfToken' => $this->csrf(),
        ]);
    }

    private function estFetch(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }

    /** Rendez-vous du professionnel avec le patient et son passeport (si le patient a accepté de le transmettre). */
    private function listeRendezVous(string $condition, array $params, string $ordre = 'r.dateHeure ASC', int $limite = 200): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.prenom, u.nom, u.telephone, u.email,
                    pa.fauteuilRoulant, pa.mobiliteReduite, pa.malvoyance, pa.surdite, pa.accompagneAidant, pa.precisions
               FROM rendez_vous r
               INNER JOIN utilisateur u ON u.id = r.utilisateurId
               LEFT JOIN passeport pa ON pa.utilisateurId = r.utilisateurId AND r.passeportTransmis = 1
              WHERE r.professionnelId = :pro AND $condition
              ORDER BY $ordre LIMIT $limite"
        );
        $stmt->execute(['pro' => (int) $this->pro['id']] + $params);
        return array_map(function ($r) {
            $besoins = [];
            // Besoins du passeport (module commun de Karim) : ignorés si ce modèle n'est pas encore dans le dépôt
            foreach ((class_exists('Passeport') ? Passeport::BESOINS : []) as $cle => $libelle) {
                if (!empty($r[$cle])) {
                    $besoins[] = $libelle;
                }
            }
            $r['besoins'] = $besoins;
            return $r;
        }, $stmt->fetchAll());
    }

    // ------------------------------------------------------------------ Tableau de bord
    public function tableau(): void
    {
        $pro = $this->exigerProfil();
        $maintenant = date('Y-m-d H:i:s');
        $debutJour = date('Y-m-d 00:00:00');
        $finJour = date('Y-m-d 00:00:00', strtotime('+1 day'));
        $dans7Jours = date('Y-m-d H:i:s', strtotime('+7 days'));

        $compter = function (string $sql, array $p): int {
            $s = $this->db->prepare($sql);
            $s->execute($p);
            return (int) $s->fetchColumn();
        };
        $id = (int) $pro['id'];
        $kpi = [
            'attente'      => $compter("SELECT COUNT(*) FROM rendez_vous WHERE professionnelId = :p AND statut = 'en_attente' AND dateHeure >= :m", ['p' => $id, 'm' => $maintenant]),
            'aujourdhui'   => $compter("SELECT COUNT(*) FROM rendez_vous WHERE professionnelId = :p AND statut = 'confirme' AND dateHeure >= :d AND dateHeure < :f", ['p' => $id, 'd' => $debutJour, 'f' => $finJour]),
            'semaine'      => $compter("SELECT COUNT(*) FROM rendez_vous WHERE professionnelId = :p AND statut = 'confirme' AND dateHeure >= :m AND dateHeure < :f", ['p' => $id, 'm' => $maintenant, 'f' => $dans7Jours]),
            'patients'     => $compter("SELECT COUNT(DISTINCT utilisateurId) FROM rendez_vous WHERE professionnelId = :p AND statut IN ('confirme', 'termine')", ['p' => $id]),
            'taches'       => $compter('SELECT COUNT(*) FROM tache WHERE professionnelId = :p AND faite = 0', ['p' => $id]),
        ];
        $stmt = $this->db->prepare('SELECT * FROM tache WHERE professionnelId = :p AND faite = 0 ORDER BY CASE WHEN echeance IS NULL THEN 1 ELSE 0 END, echeance LIMIT 5');
        $stmt->execute(['p' => $id]);

        $this->vue('tableau', [
            'kpi'       => $kpi,
            'demandes'  => $this->listeRendezVous("r.statut = 'en_attente' AND r.dateHeure >= :m", ['m' => $maintenant], 'r.dateHeure ASC', 5),
            'prochains' => $this->listeRendezVous("r.statut = 'confirme' AND r.dateHeure >= :m", ['m' => $maintenant], 'r.dateHeure ASC', 5),
            'taches'    => array_map([Tache::class, 'fromArray'], $stmt->fetchAll()),
        ]);
    }

    // ------------------------------------------------------------------ Rendez-vous
    public function rendezvous(): void
    {
        $this->exigerProfil();
        $onglet = in_array($_GET['onglet'] ?? '', ['attente', 'avenir', 'passes', 'tous'], true) ? $_GET['onglet'] : 'attente';
        $m = ['m' => date('Y-m-d H:i:s')];
        [$condition, $params, $ordre] = match ($onglet) {
            'attente' => ["r.statut = 'en_attente' AND r.dateHeure >= :m", $m, 'r.dateHeure ASC'],
            'avenir'  => ["r.statut = 'confirme' AND r.dateHeure >= :m", $m, 'r.dateHeure ASC'],
            'passes'  => ['r.dateHeure < :m', $m, 'r.dateHeure DESC'],
            default   => ['1 = 1', [], 'r.dateHeure DESC'],
        };
        $this->vue('rendezvous', ['onglet' => $onglet, 'liste' => $this->listeRendezVous($condition, $params, $ordre)]);
    }

    public function changerStatut(): void
    {
        $this->exigerProfil();
        $fetch = $this->estFetch();
        $retour = 'index.php?page=' . (($_POST['retour'] ?? '') === 'tableau' ? 'pro/tableau' : 'pro/rendezvous');
        $echec = function (string $message) use ($fetch, $retour): never {
            if ($fetch) {
                $this->json(['erreur' => $message], 422);
            }
            AuthController::flash('danger', $message);
            $this->redirect($retour);
        };
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $echec('Action refusée : requête invalide. Rechargez la page.');
        }
        $stmt = $this->db->prepare('SELECT * FROM rendez_vous WHERE id = :id AND professionnelId = :p');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0), 'p' => (int) $this->pro['id']]);
        $rdv = $stmt->fetch();
        $nouveau = (string) ($_POST['statut'] ?? '');
        if (!$rdv) {
            $echec('Rendez-vous introuvable.');
        }
        if (!in_array($nouveau, self::TRANSITIONS[$rdv['statut']] ?? [], true)) {
            $echec('Ce changement de statut n’est pas possible.');
        }
        if ($nouveau === 'termine' && $rdv['dateHeure'] > date('Y-m-d H:i:s')) {
            $echec('Un rendez-vous ne peut être terminé qu’après son heure.');
        }
        if ($nouveau === 'confirme') {
            // Pas deux rendez-vous confirmés sur le même créneau
            $conflit = $this->db->prepare("SELECT COUNT(*) FROM rendez_vous WHERE professionnelId = :p AND dateHeure = :d AND statut = 'confirme' AND id <> :id");
            $conflit->execute(['p' => (int) $this->pro['id'], 'd' => $rdv['dateHeure'], 'id' => (int) $rdv['id']]);
            if ((int) $conflit->fetchColumn() > 0) {
                $echec('Vous avez déjà un rendez-vous confirmé sur ce créneau.');
            }
        }
        $this->db->prepare('UPDATE rendez_vous SET statut = :s WHERE id = :id')->execute(['s' => $nouveau, 'id' => (int) $rdv['id']]);
        $message = [
            'confirme' => 'Rendez-vous accepté : le patient le voit confirmé.',
            'refuse'   => 'Demande refusée.',
            'termine'  => 'Rendez-vous marqué comme terminé.',
            'annule'   => 'Rendez-vous annulé.',
        ][$nouveau];
        if ($fetch) {
            $this->json(['ok' => true, 'message' => $message, 'statut' => $nouveau, 'libelle' => RendezVous::STATUTS[$nouveau]]);
        }
        AuthController::flash('success', $message);
        $this->redirect($retour);
    }

    // ------------------------------------------------------------------ Agenda de la semaine
    public function agenda(): void
    {
        $this->exigerProfil();
        $jour = strtotime((string) ($_GET['semaine'] ?? '')) ?: time();
        $lundi = strtotime('monday this week', $jour);
        $dimanche = strtotime('+7 days', $lundi);
        $liste = $this->listeRendezVous("r.statut IN ('confirme', 'en_attente') AND r.dateHeure >= :d AND r.dateHeure < :f",
            ['d' => date('Y-m-d 00:00:00', $lundi), 'f' => date('Y-m-d 00:00:00', $dimanche)]);
        $grille = [];
        foreach ($liste as $r) {
            $grille[substr($r['dateHeure'], 0, 10)][substr($r['dateHeure'], 11, 5)][] = $r;
        }
        $this->vue('agenda', [
            'lundi' => $lundi, 'grille' => $grille, 'creneaux' => ProfessionnelController::CRENEAUX,
            'precedente' => date('Y-m-d', strtotime('-7 days', $lundi)), 'suivante' => date('Y-m-d', strtotime('+7 days', $lundi)),
        ]);
    }

    // ------------------------------------------------------------------ Tâches
    public function taches(array $erreurs = [], array $old = []): void
    {
        $pro = $this->exigerProfil(false);
        $stmt = $this->db->prepare('SELECT * FROM tache WHERE professionnelId = :p ORDER BY faite, CASE WHEN echeance IS NULL THEN 1 ELSE 0 END, echeance, id DESC');
        $stmt->execute(['p' => (int) $pro['id']]);
        $this->vue('taches', [
            'taches' => array_map([Tache::class, 'fromArray'], $stmt->fetchAll()),
            'erreurs' => $erreurs, 'old' => $old + ['titre' => '', 'echeance' => '', 'priorite' => 'normale'],
        ]);
    }

    public function ajouterTache(): void
    {
        $pro = $this->exigerProfil(false);
        $this->exigerPostValide('index.php?page=pro/taches');
        $v = new Validator($_POST);
        $v->obligatoire('titre', 'Le titre')->longueurMin('titre', 3, 'Le titre')->longueurMax('titre', 120, 'Le titre')
          ->dansListe('priorite', array_keys(Tache::PRIORITES), 'La priorité');
        $echeance = $v->valeur('echeance');
        if ($echeance !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $echeance);
            if (!$d || $d->format('Y-m-d') !== $echeance) {
                $v->erreur('echeance', 'L’échéance doit être une date valide.');
            } elseif ($echeance < date('Y-m-d')) {
                $v->erreur('echeance', 'L’échéance ne peut pas être dans le passé.');
            }
        }
        if ($v->echoue()) {
            $this->taches($v->erreurs(), $this->saisie(['titre', 'echeance', 'priorite']));
            return;
        }
        $this->db->prepare('INSERT INTO tache (titre, echeance, priorite, faite, dateCreation, professionnelId) VALUES (:t, :e, :p, 0, :d, :pro)')
            ->execute(['t' => $v->valeur('titre'), 'e' => $echeance !== '' ? $echeance : null, 'p' => $v->valeur('priorite'),
                'd' => date('Y-m-d H:i:s'), 'pro' => (int) $pro['id']]);
        AuthController::flash('success', 'Tâche ajoutée.');
        $this->redirect('index.php?page=pro/taches');
    }

    public function basculerTache(): void
    {
        $pro = $this->exigerProfil(false);
        if (!$this->estFetch()) {
            $this->exigerPostValide('index.php?page=pro/taches');
        } elseif (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->json(['erreur' => 'Requête invalide.'], 403);
        }
        $stmt = $this->db->prepare('UPDATE tache SET faite = 1 - faite WHERE id = :id AND professionnelId = :p');
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0), 'p' => (int) $pro['id']]);
        if ($this->estFetch()) {
            $this->json(['ok' => $stmt->rowCount() === 1]);
        }
        $this->redirect('index.php?page=pro/taches');
    }

    public function supprimerTache(): void
    {
        $pro = $this->exigerProfil(false);
        $this->exigerPostValide('index.php?page=pro/taches');
        $this->db->prepare('DELETE FROM tache WHERE id = :id AND professionnelId = :p')
            ->execute(['id' => (int) ($_POST['id'] ?? 0), 'p' => (int) $pro['id']]);
        AuthController::flash('success', 'Tâche supprimée.');
        $this->redirect('index.php?page=pro/taches');
    }

    // ------------------------------------------------------------------ Mon cabinet (profil public + carte)
    public function cabinet(): void
    {
        $pro = $this->exigerProfil(false);
        $champs = ['telephone', 'specialite', 'description', 'adresse', 'ville', 'latitude', 'longitude'];
        $old = array_intersect_key($pro, array_flip($champs));
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigerPostValide('index.php?page=pro/cabinet');
            $old = $this->saisie($champs);
            $v = new Validator($_POST);
            $v->obligatoire('telephone', 'Le téléphone')->telephone('telephone')
              ->obligatoire('specialite', 'La spécialité')->dansListe('specialite', Professionnel::SPECIALITES, 'La spécialité')
              ->longueurMax('description', 500, 'La présentation')
              ->obligatoire('adresse', 'L’adresse')->longueurMin('adresse', 5, 'L’adresse')->longueurMax('adresse', 200, 'L’adresse')
              ->obligatoire('ville', 'La ville')->nom('ville', 'La ville')
              ->obligatoire('latitude', 'La position')->coordonnee('latitude', 30, 38, 'La latitude')
              ->obligatoire('longitude', 'La position')->coordonnee('longitude', 7, 12, 'La longitude');
            $erreurs = $v->erreurs();
            if (empty($erreurs)) {
                $this->db->beginTransaction();
                $this->db->prepare('UPDATE professionnel SET telephone = :t, specialite = :s, description = :d WHERE id = :id')
                    ->execute(['t' => $v->valeur('telephone'), 's' => $v->valeur('specialite'), 'd' => $v->valeur('description'), 'id' => (int) $pro['id']]);
                $this->db->prepare('UPDATE lieu SET adresse = :a, ville = :v, latitude = :la, longitude = :lo WHERE id = :id')
                    ->execute(['a' => $v->valeur('adresse'), 'v' => $v->valeur('ville'),
                        'la' => (float) str_replace(',', '.', $v->valeur('latitude')), 'lo' => (float) str_replace(',', '.', $v->valeur('longitude')),
                        'id' => (int) $pro['lieuId']]);
                $this->db->commit();
                AuthController::flash('success', 'Votre cabinet est mis à jour.');
                $this->redirect('index.php?page=pro/cabinet');
            }
        }
        $this->vue('cabinet', ['old' => $old, 'erreurs' => $erreurs, 'avecCarte' => true, 'scriptsPage' => ['espace-pro']]);
    }
}
