<?php

/**
 * Entité Commentaire — Module 4 · Houssem Hafsi
 * Table SQL : commentaire (voir database/communaute.sql)
 */
class Commentaire
{
    public const STATUTS = ['publie' => 'Publié', 'signale' => 'Signalé', 'masque' => 'Masqué'];

    private ?int $id = null;
    private ?string $contenu = null;
    private ?string $dateCommentaire = null;
    private ?string $statut = null;
    private ?int $publicationId = null;
    private ?int $parentId = null;
    private ?int $utilisateurId = null;

    public static function ajouter(PDO $db, int $pubId, int $auteur, string $contenu, int $parentId = 0): bool
    {
        return Publication::modifierDiscussion($db, $pubId, static function () use ($db, $contenu, $auteur, $parentId, $pubId) {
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

    /** Crée l'objet à partir d'une ligne de la base (tableau associatif). */
    public static function fromArray(array $row): self
    {
        $o = new self();
        foreach ($row as $key => $value) {
            if (property_exists($o, $key) && $value !== null) {
                $o->$key = $value;
            }
        }
        return $o;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(?string $contenu): self
    {
        $this->contenu = $contenu;
        return $this;
    }

    public function getDateCommentaire(): ?string
    {
        return $this->dateCommentaire;
    }

    public function setDateCommentaire(?string $dateCommentaire): self
    {
        $this->dateCommentaire = $dateCommentaire;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): self
    {
        $this->statut = $statut;
        return $this;
    }

    public function getPublicationId(): ?int
    {
        return $this->publicationId;
    }

    public function setPublicationId(?int $publicationId): self
    {
        $this->publicationId = $publicationId;
        return $this;
    }

    public function getParentId(): ?int
    {
        return $this->parentId;
    }

    public function getUtilisateurId(): ?int
    {
        return $this->utilisateurId;
    }

    public function setUtilisateurId(?int $utilisateurId): self
    {
        $this->utilisateurId = $utilisateurId;
        return $this;
    }

    public function getLibelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? (string) $this->statut;
    }

}
