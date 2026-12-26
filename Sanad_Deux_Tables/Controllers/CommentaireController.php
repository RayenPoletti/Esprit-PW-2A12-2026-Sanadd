<?php

/**
 * Module 4 · responsable : Houssem Hafsi · composition Publication ◆— Commentaire.
 * Modération des commentaires (écrits par les membres sur le site) : liste, modification, publier / masquer, suppression.
 */
class CommentaireController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public static function ajouter(PDO $db, int $pubId, int $auteur, string $contenu, int $parentId = 0): bool
    {
        return self::modifierDiscussion($db, $pubId, static function () use ($db, $contenu, $auteur, $parentId, $pubId) {
            $requete = $db->prepare(
                "INSERT INTO commentaire (contenu, publicationId, utilisateurId, parentId)
                 SELECT ?, p.id, ?, c.id
                   FROM publication p
                   LEFT JOIN commentaire c ON c.id = ? AND c.publicationId = p.id AND c.parentId IS NULL AND c.statut <> 'masque'
                   LEFT JOIN commentaire solution ON solution.id = p.solutionCommentaireId AND solution.publicationId = p.id
                  WHERE p.id = ? AND solution.id IS NULL AND (? = 0 OR c.id IS NOT NULL)"
            );
            $requete->execute([$contenu, $auteur, $parentId, $pubId, $parentId]);
            return $requete->rowCount() > 0;
        });
    }

    /** Sérialise la clôture et l'envoi de commentaires pour une même publication. */
    public static function modifierDiscussion(PDO $db, int $publicationId, callable $action): bool
    {
        $db->beginTransaction();
        try {
            $verrou = $db->prepare("SELECT id FROM publication WHERE id = ? AND statut <> 'masque' FOR UPDATE");
            $verrou->execute([$publicationId]);
            $modifiee = $verrou->fetchColumn() && $action();
            $db->commit();
            return $modifiee;
        } finally {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
    }

    public function index(): void
    {
        $this->page  = 'commentaires';
        $this->title = 'Commentaires | Sanad Back Office';
        $statut = (string) ($_GET['statut'] ?? '');
        if (!array_key_exists($statut, Commentaire::STATUTS)) {
            $statut = '';
        }
        // Jointure Commentaire → Publication et Commentaire → Utilisateur
        $sql = 'SELECT c.*, u.prenom, u.nom, p.titre AS publicationTitre
                  FROM commentaire c INNER JOIN sanad_comptes.utilisateur u ON u.id = c.utilisateurId INNER JOIN publication p ON p.id = c.publicationId';
        $params = [];
        if ($statut !== '') {
            $sql .= ' WHERE c.statut = :statut';
            $params['statut'] = $statut;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY c.dateCommentaire DESC');
        $stmt->execute($params);
        $lignes = array_map(fn($r) => ['commentaire' => Commentaire::fromArray($r), 'auteur' => trim($r['prenom'] . ' ' . $r['nom']),
            'publication' => trim($r['publicationTitre']) !== '' ? $r['publicationTitre'] : 'Publication sans titre #' . $r['publicationId']], $stmt->fetchAll());
        $this->render('commentaires', ['lignes' => $lignes, 'statut' => $statut, 'csrfToken' => $this->csrf(), 'flash' => AuthController::prendreFlash()]);
    }

    public function create(): void
    {
        $this->page = 'commentaires';
        $this->title = 'Ajouter un commentaire | Sanad Back Office';
        $publications = [];
        $lignes = $this->db->query(
            "SELECT p.id, p.titre FROM publication p
               LEFT JOIN commentaire solution ON solution.id = p.solutionCommentaireId AND solution.publicationId = p.id
              WHERE p.statut <> 'masque' AND solution.id IS NULL
              ORDER BY p.datePublication DESC, p.id DESC"
        );
        foreach ($lignes as $ligne) {
            $publications[$ligne['id']] = trim($ligne['titre']) !== '' ? $ligne['titre'] : 'Publication sans titre #' . $ligne['id'];
        }

        $old = [];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['publicationId', 'contenu']);
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($old);
                $v->obligatoire('contenu', 'Le commentaire')->longueurMin('contenu', 2, 'Le commentaire')
                    ->longueurMax('contenu', 500, 'Le commentaire');
                $publicationId = filter_var($old['publicationId'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $erreurs = $v->erreurs();
                if (!$publicationId || !isset($publications[$publicationId])) {
                    $erreurs['publicationId'] = 'Choisissez une publication dont la discussion est ouverte.';
                }

                if (!$erreurs) {
                    if (self::ajouter($this->db, $publicationId, (int) $_SESSION['user_id'], $v->valeur('contenu'))) {
                        AuthController::flash('success', 'Commentaire ajouté.');
                        $this->redirect('index.php?page=admin/commentaires');
                    }
                    $erreurs['publicationId'] = 'Cette discussion est fermée ou indisponible.';
                }
            }
        }

        $this->render('commentaire_form', [
            'commentaire' => null,
            'publications' => $publications,
            'old' => $old,
            'erreurs' => $erreurs,
            'csrfToken' => $this->csrf(),
        ]);
    }

    public function edit(): void
    {
        $this->page  = 'commentaires';
        $this->title = 'Modifier un commentaire | Sanad Back Office';
        $stmt = $this->db->prepare('SELECT * FROM commentaire WHERE id = :id');
        $stmt->execute(['id' => (int) ($_GET['id'] ?? 0)]);
        $row = $stmt->fetch();
        if (!$row) {
            AuthController::flash('danger', 'Commentaire introuvable.');
            $this->redirect('index.php?page=admin/commentaires');
        }
        $com = Commentaire::fromArray($row);
        $old = ['contenu' => $com->getContenu(), 'statut' => $com->getStatut()];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['contenu', 'statut']);
            if (!(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($_POST);
                $v->obligatoire('contenu', 'Le commentaire')->longueurMin('contenu', 2, 'Le commentaire')->longueurMax('contenu', 500, 'Le commentaire')
                  ->obligatoire('statut', 'Le statut')->dansListe('statut', array_keys(Commentaire::STATUTS), 'Le statut');
                $erreurs = $v->erreurs();
                if (empty($erreurs)) {
                    $com->setContenu($v->valeur('contenu'))->setStatut($v->valeur('statut'));
                    $this->db->prepare('UPDATE commentaire SET contenu = :c, statut = :s WHERE id = :id')
                        ->execute(['c' => $com->getContenu(), 's' => $com->getStatut(), 'id' => $com->getId()]);
                    AuthController::flash('success', 'Commentaire modifié.');
                    $this->redirect('index.php?page=admin/commentaires');
                }
            }
        }
        $this->render('commentaire_form', ['commentaire' => $com, 'old' => $old, 'erreurs' => $erreurs, 'csrfToken' => $this->csrf()]);
    }

    public function statut(): void
    {
        $this->exigerPostValide('index.php?page=admin/commentaires');
        $nouveau = (string) ($_POST['statut'] ?? '');
        if (!array_key_exists($nouveau, Commentaire::STATUTS)) {
            AuthController::flash('danger', 'Statut inconnu.');
            $this->redirect('index.php?page=admin/commentaires');
        }
        $this->db->prepare('UPDATE commentaire SET statut = :s WHERE id = :id')->execute(['s' => $nouveau, 'id' => (int) ($_POST['id'] ?? 0)]);
        AuthController::flash('success', 'Commentaire : ' . mb_strtolower(Commentaire::STATUTS[$nouveau]) . '.');
        $this->redirect('index.php?page=admin/commentaires');
    }

    public function delete(): void
    {
        $this->exigerPostValide('index.php?page=admin/commentaires');
        $this->db->prepare('DELETE FROM commentaire WHERE id = :id')->execute(['id' => (int) ($_POST['id'] ?? 0)]);
        AuthController::flash('success', 'Commentaire supprimé avec ses réponses éventuelles.');
        $this->redirect('index.php?page=admin/commentaires');
    }
}
