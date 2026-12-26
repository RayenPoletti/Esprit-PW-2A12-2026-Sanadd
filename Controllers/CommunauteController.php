<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/CommentaireController.php'; // modifierDiscussion() : verrou partagé avec la modération

/**
 * Module 4 · Houssem Hafsi · Publication ◆— Commentaire — communauté d'entraide du Front Office.
 * Lecture ouverte à tous ; publier, réagir, commenter, signaler et supprimer ses messages : membre connecté.
 * Les messages masqués par la modération (Back Office) n'apparaissent plus.
 */
class CommunauteController extends Controller
{
    private const REACTIONS = [
        'adore' => 'J’aime',
        'pas_daccord' => 'Pas d’accord',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function index(): void
    {
        $moi = AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : 0;
        $nomRecherche = $_GET['auteur'] ?? $_GET['docteur'] ?? '';
        $nomRecherche = is_string($nomRecherche) ? mb_substr(trim($nomRecherche), 0, 101) : '';
        $nomRecherche = mb_substr(trim(preg_replace('/\s+/u', ' ', $nomRecherche) ?? ''), 0, 100);
        $categorie = $_GET['categorie'] ?? '';
        $categorie = is_string($categorie) && isset(Publication::CATEGORIES[$categorie]) ? $categorie : '';
        $sansReponse = ($_GET['sans_reponse'] ?? '') === '1';
        $filtresActifs = $sansReponse || $nomRecherche !== '' || $categorie !== '';
        $pageRecherche = filter_var($_GET['resultats'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]) ?: 1;
        $sql = "SELECT p.id, p.titre, p.categorie, p.contenu, p.datePublication, p.statut, p.utilisateurId, p.typeMedia, p.reactions,
                     u.prenom, u.nom, u.role, solution.id AS solutionId FROM publication p
              INNER JOIN utilisateur u ON u.id = p.utilisateurId
              LEFT JOIN commentaire solution ON solution.id = p.solutionCommentaireId AND solution.publicationId = p.id
              WHERE p.statut <> 'masque'";
        $parametres = [];
        if ($sansReponse) {
            $sql .= " AND NOT EXISTS (
                SELECT 1 FROM commentaire c
                 WHERE c.publicationId = p.id AND c.parentId IS NULL AND c.statut <> 'masque'
            )";
        }
        if ($categorie !== '') {
            $sql .= ' AND p.categorie = ?';
            $parametres[] = $categorie;
        }
        if ($nomRecherche !== '') {
            $mots = explode(' ', $nomRecherche);
            $dernierMot = array_pop($mots);
            // Le fil abrège certains noms de famille, par exemple « Membre D. ».
            if (preg_match('/^(\p{L}\p{M}*)\.$/uD', $dernierMot, $initiale)) {
                $sql .= " AND u.nom LIKE ? ESCAPE '!'";
                $parametres[] = $initiale[1] . '%';
            } else {
                $mots[] = $dernierMot;
            }
            foreach ($mots as $mot) {
                $motif = '%' . strtr($mot, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $sql .= " AND (u.prenom LIKE ? ESCAPE '!' OR u.nom LIKE ? ESCAPE '!')";
                $parametres[] = $motif;
                $parametres[] = $motif;
            }
        }
        $sql .= ' ORDER BY p.datePublication DESC, p.id DESC';
        $sql .= $filtresActifs ? ' LIMIT 31 OFFSET ' . (($pageRecherche - 1) * 30) : ' LIMIT 30';
        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);
        $pubs = $requete->fetchAll();
        $pageSuivante = count($pubs) > 30;
        if ($pageSuivante) {
            array_pop($pubs);
        }
        $coms = $this->db->query(
            "SELECT c.*, u.prenom, u.nom FROM commentaire c
              INNER JOIN utilisateur u ON u.id = c.utilisateurId
              LEFT JOIN commentaire parent ON parent.id = c.parentId
              WHERE c.statut <> 'masque' AND (c.parentId IS NULL OR parent.statut <> 'masque')
              ORDER BY c.dateCommentaire, c.id"
        )->fetchAll();
        $parPublication = [];
        $reponses = [];
        $nbCommentaires = [];
        $commentairesVisibles = [];
        foreach ($coms as $c) {
            $ligne = [
                'commentaire' => Commentaire::fromArray($c),
                'auteur' => $c['prenom'] . ' ' . mb_substr($c['nom'], 0, 1) . '.',
                'initiale' => mb_strtoupper(mb_substr(trim($c['prenom']), 0, 1)) ?: '?',
            ];
            $commentairesVisibles[(int) $c['id']] = $ligne;
            $publicationId = (int) $c['publicationId'];
            $nbCommentaires[$publicationId] = ($nbCommentaires[$publicationId] ?? 0) + 1;
            if ($c['parentId'] === null) {
                $parPublication[$publicationId][] = $ligne;
            } else {
                $reponses[(int) $c['parentId']][] = $ligne;
            }
        }
        $publications = array_map(fn($p) => ['publication' => Publication::fromArray($p), 'auteur' => $p['prenom'] . ' ' . ($p['role'] === 'professionnel' ? $p['nom'] : mb_substr($p['nom'], 0, 1) . '.'),
            'initiale' => mb_strtoupper(mb_substr($p['prenom'], 0, 1)), 'typeMedia' => $p['typeMedia'], 'nbCommentaires' => $nbCommentaires[(int) $p['id']] ?? 0,
            'solutionId' => (int) $p['solutionId'], 'solution' => $commentairesVisibles[$p['solutionId'] ?? 0] ?? null,
            'commentaires' => $parPublication[(int) $p['id']] ?? []], $pubs);

        [$compteurs, $mesReactions] = $this->chargerReactions($pubs, $moi);

        // Chiffres du fil (en-tête) et nombre de publications par catégorie (barre de catégories)
        $stats = $this->db->query(
            "SELECT COUNT(*) AS publications, COUNT(DISTINCT utilisateurId) AS membres,
                    SUM(CASE WHEN solutionCommentaireId IS NOT NULL THEN 1 ELSE 0 END) AS resolues
               FROM publication WHERE statut <> 'masque'"
        )->fetch();
        $parCategorie = [];
        foreach ($this->db->query("SELECT categorie, COUNT(*) AS nb FROM publication WHERE statut <> 'masque' GROUP BY categorie")->fetchAll() as $r) {
            $parCategorie[$r['categorie']] = (int) $r['nb'];
        }
        $this->view('communaute', [
            'publications' => $publications,
            'categorie' => $categorie,
            'sansReponse' => $sansReponse,
            'filtresActifs' => $filtresActifs,
            'nomRecherche' => $nomRecherche,
            'pageRecherche' => $pageRecherche,
            'pageSuivante' => $pageSuivante,
            'discussionOuverte' => filter_var($_GET['discussion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
            'reponses' => $reponses,
            'erreurs' => $_SESSION['erreurs_communaute'] ?? [],
            'old' => $_SESSION['old_communaute'] ?? [],
            'moi' => $moi,
            'reactions' => self::REACTIONS,
            'compteurs' => $compteurs,
            'mesReactions' => $mesReactions,
            'csrfToken' => $this->csrf(),
            'stats' => array_map('intval', $stats ?: []),
            'parCategorie' => $parCategorie,
        ]);
        unset($_SESSION['erreurs_communaute'], $_SESSION['old_communaute']);
    }

    private function chargerReactions(array $publications, int $moi): array
    {
        $compteurs = [];
        $mesReactions = [];
        foreach ($publications as $publication) {
            $id = (int) $publication['id'];
            $reactions = json_decode($publication['reactions'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
            foreach ($reactions as $utilisateur => $type) {
                $compteurs[$id][$type] = ($compteurs[$id][$type] ?? 0) + 1;
                if ((int) $utilisateur === $moi) {
                    $mesReactions[$id] = $type;
                }
            }
        }
        return [$compteurs, $mesReactions];
    }

    public function reagir(): void
    {
        $retour = 'index.php?page=communaute';
        $this->exigerPostValide($retour);

        $publicationId = filter_var($_POST['publicationId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $type = $_POST['typeReaction'] ?? null;
        $action = $_POST['actionReaction'] ?? null;
        if (!$publicationId || !is_string($type) || !isset(self::REACTIONS[$type])
            || !in_array($action, ['choisir', 'retirer'], true)) {
            AuthController::flash('danger', 'Réaction invalide.');
            $this->redirect($retour);
        }

        // Une clé JSON par membre. L'UPDATE n'affecte que cette clé.
        $chemin = '$."' . (int) $_SESSION['user_id'] . '"';
        if ($action === 'retirer') {
            $sql = "UPDATE publication SET reactions = JSON_REMOVE(reactions, ?)
                    WHERE id = ? AND statut <> 'masque' AND JSON_UNQUOTE(JSON_EXTRACT(reactions, ?)) = ?";
            $parametres = [$chemin, $publicationId, $chemin, $type];
        } else {
            $sql = "UPDATE publication SET reactions = JSON_SET(COALESCE(reactions, JSON_OBJECT()), ?, ?)
                    WHERE id = ? AND statut <> 'masque'";
            $parametres = [$chemin, $type, $publicationId];
        }
        $this->db->prepare($sql)->execute($parametres);
        $this->redirect($retour . '#pub-' . $publicationId);
    }

    /** Erreurs gardées le temps d'une redirection (motif Post/Redirect/Get). */
    private function retourAvecErreurs(array $erreurs, array $old, string $retour): never
    {
        $_SESSION['erreurs_communaute'] = $erreurs;
        $_SESSION['old_communaute'] = $old;
        $this->redirect($retour);
    }

    public function publier(): void
    {
        $retour = 'index.php?page=communaute';
        $this->exigerPostValide($retour);
        $v = new Validator($_POST + ['typePublication' => 'texte']);
        $v->metadonneesPublication()->dansListe('typePublication', array_keys(MediaPublication::TYPES), 'Le format')
          ->longueurMax('contenu', 2000, 'Le texte');
        $type = $v->valeur('typePublication');
        $media = null;
        if ($type === 'texte') {
            $v->obligatoire('contenu', 'Votre message')->longueurMin('contenu', 10, 'Votre message');
        } elseif (isset(MediaPublication::TYPES[$type])) {
            $fichier = $_FILES[$type] ?? [];
            $media = MediaPublication::lire($type, $fichier);
            if (is_string($media)) {
                $v->erreur('media', $media);
            }
        }
        if ($v->echoue()) {
            $this->retourAvecErreurs($v->erreurs(), ['titre' => $v->valeur('titre'), 'categorie' => $v->valeur('categorie'),
                'contenu' => $v->valeur('contenu'), 'typePublication' => $type], $retour . '#composer');
        }

        $requete = $this->db->prepare(
            'INSERT INTO publication (contenu, utilisateurId, typeMedia, mime, donnees, titre, categorie) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $requete->bindValue(1, $v->valeur('contenu'));
        $requete->bindValue(2, (int) $_SESSION['user_id'], PDO::PARAM_INT);
        $requete->bindValue(3, $media === null ? null : $type);
        $requete->bindValue(4, $media['mime'] ?? null);
        $requete->bindValue(5, $media['donnees'] ?? null, PDO::PARAM_LOB);
        $requete->bindValue(6, $v->valeur('titre'));
        $requete->bindValue(7, $v->valeur('categorie'));
        $requete->execute();
        AuthController::flash('success', 'Votre publication est en ligne.');
        $this->redirect($retour);
    }

    public function modifier(): void
    {
        $retour = 'index.php?page=communaute';
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $auteur = (int) $_SESSION['user_id'];
        $requete = $this->db->prepare(
            "SELECT p.titre, p.categorie, p.contenu, p.typeMedia FROM publication p
              WHERE p.id = :id AND p.utilisateurId = :auteur AND p.statut <> 'masque'"
        );
        $requete->execute(['id' => $id ?: 0, 'auteur' => $auteur]);
        $publication = $requete->fetch();
        if (!$publication) {
            http_response_code(404);
            echo 'Publication introuvable.';
            return;
        }

        $formulaire = 'index.php?page=communaute-modifier&id=' . $id;
        $old = $publication;
        $contenu = $publication['contenu'];
        $typeMedia = $publication['typeMedia'];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigerPostValide($formulaire);
            $v = new Validator($_POST);
            if (!$typeMedia) {
                $v->obligatoire('contenu', 'Votre message')->longueurMin('contenu', 10, 'Votre message');
            }
            $v->metadonneesPublication()->longueurMax('contenu', 2000, 'Le texte');
            $contenu = $v->valeur('contenu');
            $old = ['titre' => $v->valeur('titre'), 'categorie' => $v->valeur('categorie')];
            $erreurs = $v->erreurs();
            if (!$erreurs) {
                $this->db->prepare(
                    "UPDATE publication SET contenu = :contenu, titre = :titre, categorie = :categorie
                      WHERE id = :id AND utilisateurId = :auteur AND statut <> 'masque'"
                )->execute($old + ['contenu' => $contenu, 'id' => $id, 'auteur' => $auteur]);
                $this->redirect($retour . '#pub-' . $id);
            }
        }

        $this->view('communaute_modifier', [
            'formulaire' => $formulaire,
            'old' => $old,
            'retour' => $retour . '#pub-' . $id,
            'contenu' => $contenu,
            'typeMedia' => $typeMedia,
            'idMedia' => $id,
            'erreurs' => $erreurs,
            'csrfToken' => $this->csrf(),
        ]);
    }

    public function media(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $requete = $this->db->prepare(
            "SELECT p.mime, p.donnees FROM publication p
              WHERE p.id = ? AND p.typeMedia IS NOT NULL AND (p.statut <> 'masque' OR ? = 1)"
        );
        $requete->execute([$id ?: 0, (int) AuthController::isAdmin()]);
        $media = $requete->fetch();
        if (!$media) {
            http_response_code(404);
            return;
        }

        session_write_close();
        header('Content-Type: ' . $media['mime']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Accept-Ranges: bytes');

        $donnees = $media['donnees'];
        $taille = strlen($donnees);
        $plage = $_SERVER['HTTP_RANGE'] ?? '';
        if ($plage !== '') {
            if (!preg_match('/^bytes=(\d*)-(\d*)$/D', $plage, $bornes) || ($bornes[1] === '' && $bornes[2] === '')) {
                http_response_code(416);
                header("Content-Range: bytes */$taille");
                return;
            }
            $debut = $bornes[1] === '' ? max(0, $taille - (int) $bornes[2]) : (int) $bornes[1];
            $fin = $bornes[1] === '' || $bornes[2] === '' ? $taille - 1 : min((int) $bornes[2], $taille - 1);
            if ($debut > $fin || $debut >= $taille) {
                http_response_code(416);
                header("Content-Range: bytes */$taille");
                return;
            }
            http_response_code(206);
            header("Content-Range: bytes $debut-$fin/$taille");
            $donnees = substr($donnees, $debut, $fin - $debut + 1);
        }
        header('Content-Length: ' . strlen($donnees));
        if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
            echo $donnees;
        }
    }

    public function resoudre(): void
    {
        $retour = 'index.php?page=communaute';
        $this->exigerPostValide($retour);
        $publicationId = filter_var($_POST['publicationId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commentaireId = filter_var($_POST['commentaireId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $auteur = (int) $_SESSION['user_id'];
        $resolue = $publicationId && $commentaireId && CommentaireController::modifierDiscussion($this->db, $publicationId, function () use ($publicationId, $commentaireId, $auteur) {
            $requete = $this->db->prepare(
                "UPDATE publication p
                   JOIN commentaire c ON c.publicationId = p.id
                   LEFT JOIN commentaire parent ON parent.id = c.parentId
                   LEFT JOIN commentaire deja ON deja.id = p.solutionCommentaireId AND deja.publicationId = p.id
                    SET p.solutionCommentaireId = c.id
                  WHERE p.id = ? AND c.id = ? AND p.utilisateurId = ?
                    AND c.utilisateurId <> p.utilisateurId AND c.statut <> 'masque'
                    AND (c.parentId IS NULL OR parent.statut <> 'masque') AND deja.id IS NULL"
            );
            $requete->execute([$publicationId, $commentaireId, $auteur]);
            return $requete->rowCount() > 0;
        });
        AuthController::flash($resolue ? 'success' : 'danger',
            $resolue ? 'La réponse a été mise en avant. La discussion est fermée.' : 'Cette réponse ne peut pas être choisie comme solution.');
        $this->redirect($retour . ($publicationId ? '#pub-' . $publicationId : ''));
    }

    public function modifierCommentaire(): void
    {
        $retour = 'index.php?page=communaute';
        $this->exigerPostValide($retour);
        $id = filter_var($_POST['commentaireId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $auteur = (int) $_SESSION['user_id'];
        $requete = $this->db->prepare(
            "SELECT c.publicationId, p.solutionCommentaireId
               FROM commentaire c
               JOIN publication p ON p.id = c.publicationId
               LEFT JOIN commentaire parent ON parent.id = c.parentId
              WHERE c.id = ? AND c.utilisateurId = ? AND c.statut <> 'masque'
                AND p.statut <> 'masque' AND (c.parentId IS NULL OR parent.statut <> 'masque')"
        );
        $requete->execute([$id ?: 0, $auteur]);
        $commentaire = $requete->fetch();
        if (!$commentaire || (int) $commentaire['solutionCommentaireId'] === $id) {
            AuthController::flash('danger', 'Ce commentaire ne peut pas être modifié.');
            $this->redirect($retour);
        }

        $publicationId = (int) $commentaire['publicationId'];
        $urlDiscussion = $retour . '&discussion=' . $publicationId . '#commentaire-' . $id;
        $champ = 'modifier_commentaire_' . $id;
        $v = new Validator($_POST);
        $v->obligatoire('commentaire', 'Votre commentaire')
            ->longueurMin('commentaire', 2, 'Votre commentaire')
            ->longueurMax('commentaire', 500, 'Votre commentaire');
        if ($v->echoue()) {
            $this->retourAvecErreurs([$champ => $v->erreurs()['commentaire']], [$champ => $v->valeur('commentaire')], $urlDiscussion);
        }

        CommentaireController::modifierDiscussion($this->db, $publicationId, function () use ($v, $id, $auteur) {
            $requete = $this->db->prepare(
                "UPDATE commentaire c
                  JOIN publication p ON p.id = c.publicationId
                  LEFT JOIN commentaire parent ON parent.id = c.parentId
                   SET c.contenu = ?
                 WHERE c.id = ? AND c.utilisateurId = ? AND c.statut <> 'masque'
                   AND (c.parentId IS NULL OR parent.statut <> 'masque')
                   AND (p.solutionCommentaireId IS NULL OR p.solutionCommentaireId <> ?)"
            );
            $requete->execute([$v->valeur('commentaire'), $id, $auteur, $id]);
            return $requete->rowCount() > 0;
        });
        $this->redirect($urlDiscussion);
    }

    public function commenter(): void
    {
        $retour = 'index.php?page=communaute';
        $this->exigerPostValide($retour);
        $pubId = filter_var($_POST['publicationId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $parentId = filter_var($_POST['parentId'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (!$pubId || $parentId === false) {
            AuthController::flash('danger', 'Cette discussion n’est plus disponible.');
            $this->redirect($retour);
        }

        $champ = $parentId ? 'reponse_' . $parentId : 'commentaire_' . $pubId;
        $ancre = $parentId ? '#commentaire-' . $parentId : '#discussion-' . $pubId;
        $urlDiscussion = $retour . '&discussion=' . $pubId . $ancre;
        $libelle = $parentId ? 'Votre réponse' : 'Votre commentaire';
        $v = new Validator($_POST);
        $v->obligatoire('commentaire', $libelle)->longueurMin('commentaire', 2, $libelle)->longueurMax('commentaire', 500, $libelle);
        if ($v->echoue()) {
            $this->retourAvecErreurs([$champ => $v->erreurs()['commentaire']], [$champ => $v->valeur('commentaire')], $urlDiscussion);
        }

        $ajoute = CommentaireController::ajouter($this->db, $pubId, (int) $_SESSION['user_id'], $v->valeur('commentaire'), $parentId);
        if (!$ajoute) {
            AuthController::flash('danger', 'Cette discussion est fermée ou indisponible.');
            $this->redirect($retour . '#pub-' . $pubId);
        }
        AuthController::flash('success', $parentId ? 'Réponse ajoutée.' : 'Commentaire ajouté.');
        $this->redirect($urlDiscussion);
    }

    /** Signaler une publication ou un commentaire d'un autre membre : il passe en « signalé » pour la modération. */
    public function signaler(): void
    {
        $this->exigerPostValide('index.php?page=communaute');
        $table = ($_POST['type'] ?? '') === 'commentaire' ? 'commentaire' : 'publication'; // liste blanche : jamais de nom de table venant du formulaire
        $stmt = $this->db->prepare("UPDATE $table SET statut = 'signale' WHERE id = :id AND statut = 'publie' AND utilisateurId <> :moi");
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0), 'moi' => (int) $_SESSION['user_id']]);
        AuthController::flash('success', $stmt->rowCount() ? 'Merci, le message a été signalé à l’équipe de modération.' : 'Ce message a déjà été signalé.');
        $this->redirect('index.php?page=communaute');
    }

    /** Supprimer SON message (l'auteur est vérifié dans la requête SQL). */
    public function supprimer(): void
    {
        $this->exigerPostValide('index.php?page=communaute');
        $table = ($_POST['type'] ?? '') === 'commentaire' ? 'commentaire' : 'publication';
        $stmt = $this->db->prepare("DELETE FROM $table WHERE id = :id AND utilisateurId = :moi");
        $stmt->execute(['id' => (int) ($_POST['id'] ?? 0), 'moi' => (int) $_SESSION['user_id']]);
        AuthController::flash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Message supprimé.' : 'Vous ne pouvez supprimer que vos propres messages.');
        $this->redirect('index.php?page=communaute');
    }
}
