<?php

/**
 * Entité Tache — Module 2 · Aziz Kouki (liste de tâches de l'espace professionnel)
 * Modèle « pur » (workshop sécurité) : attributs privés, getters, aucune requête SQL.
 * Table SQL : tache (Professionnel 1 — 0..* Tache)
 */
class Tache
{
    public const PRIORITES = ['haute' => 'Haute', 'normale' => 'Normale', 'basse' => 'Basse'];

    private ?int $id = null;
    private ?string $titre = null;
    private ?string $echeance = null;
    private ?string $priorite = 'normale';
    private ?bool $faite = false;
    private ?string $dateCreation = null;
    private ?int $professionnelId = null;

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

    public function getId(): ?int { return $this->id; }
    public function getTitre(): string { return (string) $this->titre; }
    public function getEcheance(): ?string { return $this->echeance; }
    public function getPriorite(): string { return (string) $this->priorite; }
    public function isFaite(): bool { return (bool) $this->faite; }
    public function getProfessionnelId(): ?int { return $this->professionnelId; }

    /** Vrai si l'échéance est dépassée et la tâche n'est pas faite. */
    public function estEnRetard(): bool
    {
        return !$this->isFaite() && $this->echeance !== null && $this->echeance < date('Y-m-d');
    }
}
