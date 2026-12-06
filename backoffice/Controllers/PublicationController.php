<?php

class PublicationController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $this->page = 'publications';
        $this->title = 'Publications | Sanad Back Office';
        $statut = is_string($_GET['statut'] ?? null) ? $_GET['statut'] : '';
        if (!isset(Publication::STATUTS[$statut])) {
            $statut = '';
        }
        $sql = 'SELECT p.id, p.titre, p.categorie, p.contenu, p.datePublication, p.statut, p.utilisateurId, u.prenom, u.nom, p.typeMedia,
                  (SELECT COUNT(*) FROM commentaire c WHERE c.publicationId = p.id) AS nbCommentaires
                FROM publication p INNER JOIN utilisateur u ON u.id = p.utilisateurId';
        $params = [];
        if ($statut !== '') {
            $sql .= ' WHERE p.statut = :statut';
            $params['statut'] = $statut;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY p.datePublication DESC, p.id DESC');
        $stmt->execute($params);
        $lignes = array_map(static fn($r) => [
            'publication' => Publication::fromArray($r),
            'auteur' => trim($r['prenom'] . ' ' . $r['nom']),
            'nbCommentaires' => (int) $r['nbCommentaires'],
            'typeMedia' => $r['typeMedia'],
        ], $stmt->fetchAll());
        $this->render('publications', [
            'lignes' => $lignes,
            'statut' => $statut,
            'csrfToken' => $this->csrf(),
            'flash' => AuthController::prendreFlash(),
        ]);
    }

    public function create(): void
    {
        $this->formulaire(null);
    }

    public function edit(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $stmt = $this->db->prepare(
            'SELECT p.id, p.titre, p.categorie, p.contenu, p.datePublication, p.statut, p.utilisateurId, p.typeMedia
             FROM publication p WHERE p.id = :id'
        );
        $stmt->execute(['id' => $id ?: 0]);
        $row = $stmt->fetch();
        if (!$row) {
            AuthController::flash('danger', 'Publication introuvable.');
            $this->redirect('index.php?page=publications');
        }
        $this->formulaire(Publication::fromArray($row), $row['typeMedia']);
    }

    private function formulaire(?Publication $pub, ?string $typeMedia = null): void
    {
        $this->page = $pub ? 'publications' : 'publication-form';
        $this->title = ($pub ? 'Modifier une publication' : 'Ajouter une publication') . ' | Sanad Back Office';
        $old = [
            'titre' => $pub?->getTitre() ?? '',
            'categorie' => $pub?->getCategorie() ?? '',
            'contenu' => $pub?->getContenu() ?? '',
            'statut' => $pub?->getStatut() ?? 'publie',
        ];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->saisie(['titre', 'categorie', 'contenu', 'statut']);
            if (!(new AuthController())->verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
                $erreurs['_form'] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            } else {
                $v = new Validator($old);
                $v->metadonneesPublication()->longueurMax('contenu', 2000, 'Le contenu')
                  ->obligatoire('statut', 'Le statut')
                  ->dansListe('statut', array_keys(Publication::STATUTS), 'Le statut');
                if ($typeMedia === null) {
                    $v->obligatoire('contenu', 'Le contenu')->longueurMin('contenu', 10, 'Le contenu');
                }
                $erreurs = $v->erreurs();
                if (!$erreurs) {
                    $params = ['titre' => $v->valeur('titre'), 'categorie' => $v->valeur('categorie'), 'contenu' => $v->valeur('contenu'), 'statut' => $v->valeur('statut')];
                    if ($pub) {
                        $this->db->prepare('UPDATE publication SET titre = :titre, categorie = :categorie, contenu = :contenu, statut = :statut WHERE id = :id')
                            ->execute($params + ['id' => $pub->getId()]);
                    } else {
                        $this->db->prepare('INSERT INTO publication (titre, categorie, contenu, statut, utilisateurId) VALUES (:titre, :categorie, :contenu, :statut, :auteur)')
                            ->execute($params + ['auteur' => (int) $_SESSION['user_id']]);
                    }
                    AuthController::flash('success', $pub ? 'Publication modifiée.' : 'Publication ajoutée.');
                    $this->redirect('index.php?page=publications');
                }
            }
        }
        $this->render('publication_form', [
            'publication' => $pub,
            'typeMedia' => $typeMedia,
            'old' => $old,
            'erreurs' => $erreurs,
            'csrfToken' => $this->csrf(),
        ]);
    }

    public function statut(): void
    {
        $retour = 'index.php?page=publications';
        $this->exigerPostValide($retour);
        $statut = $_POST['statut'] ?? null;
        if (!is_string($statut) || !isset(Publication::STATUTS[$statut])) {
            AuthController::flash('danger', 'Statut inconnu.');
            $this->redirect($retour);
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            AuthController::flash('danger', 'Publication introuvable.');
            $this->redirect($retour);
        }
        $this->db->prepare('UPDATE publication SET statut = :statut WHERE id = :id')->execute(['statut' => $statut, 'id' => $id]);
        AuthController::flash('success', 'Statut enregistré.');
        $this->redirect($retour);
    }

    public function delete(): void
    {
        $retour = 'index.php?page=publications';
        $this->exigerPostValide($retour);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $stmt = $this->db->prepare('DELETE FROM publication WHERE id = :id');
        $stmt->execute(['id' => $id ?: 0]);
        $supprimee = $stmt->rowCount() > 0;
        AuthController::flash($supprimee ? 'success' : 'danger', $supprimee
            ? 'Publication supprimée avec ses médias, commentaires et réactions.'
            : 'Publication introuvable.');
        $this->redirect($retour);
    }
}
