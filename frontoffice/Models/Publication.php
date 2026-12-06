<?php

/**
 * Entité Publication — Module 4 · Houssem Hafsi
 * Table SQL : publication (voir database/communaute.sql)
 */
class Publication
{
    public const STATUTS = ['publie' => 'Publié', 'signale' => 'Signalé', 'masque' => 'Masqué'];

    public const CATEGORIES = [
        'accessibilite' => 'Accessibilité',
        'sorties' => 'Sorties',
        'entraide' => 'Entraide',
        'consultations' => 'Consultations et spécialistes',
        'examens' => 'Examens et analyses',
        'prevention' => 'Prévention et dépistage',
        'reeducation' => 'Rééducation et suivi des soins',
        'acces_soins' => 'Accès aux soins et démarches',
        'soutien' => 'Témoignages et soutien',
        'autre' => 'Autre',
    ];

    private string $titre = '';
    private string $categorie = 'autre';

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function getLibelleCategorie(): string
    {
        return self::CATEGORIES[$this->categorie] ?? self::CATEGORIES['autre'];
    }

    private ?int $id = null;
    private ?string $contenu = null;
    private ?string $datePublication = null;
    private ?string $statut = null;
    private ?int $utilisateurId = null;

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

    public function getDatePublication(): ?string
    {
        return $this->datePublication;
    }

    public function setDatePublication(?string $datePublication): self
    {
        $this->datePublication = $datePublication;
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
