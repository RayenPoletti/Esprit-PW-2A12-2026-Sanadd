<?php

/**
 * Entité Intervention — Module 1 · Rayen Poletti
 * Travaux d'accessibilité à réaliser dans un cabinet (Lieu 1 — 0..* Intervention).
 * Une intervention peut être créée automatiquement à la validation d'un Audit qui révèle un manque
 * (Audit 0..1 — 0..* Intervention), ou ajoutée à la main par l'administrateur.
 * Modèle « pur » : attributs privés, getters/setters, aucune requête SQL.
 */
class Intervention
{
    public const TYPES = [
        'rampe' => 'Rampe d’accès', 'porte' => 'Élargissement de porte', 'ascenseur' => 'Ascenseur / élévateur',
        'sanitaires' => 'Sanitaires adaptés', 'parking' => 'Parking PMR', 'cheminement' => 'Cheminement extérieur',
        'signaletique' => 'Signalétique', 'boucle_magnetique' => 'Boucle magnétique', 'formation' => 'Formation du personnel',
        'equipement' => 'Équipement médical adapté', 'autre' => 'Autre',
    ];
    public const PRIORITES = ['urgente' => 'Urgente', 'haute' => 'Haute', 'normale' => 'Normale', 'basse' => 'Basse'];
    public const STATUTS = ['a_faire' => 'À faire', 'planifiee' => 'Planifiée', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];

    /** Changements de statut autorisés depuis la liste (statut actuel => statuts suivants) */
    public const TRANSITIONS = [
        'a_faire'   => ['planifiee', 'en_cours', 'annulee'],
        'planifiee' => ['en_cours', 'annulee'],
        'en_cours'  => ['terminee', 'annulee'],
        'terminee'  => [],
        'annulee'   => ['a_faire'],
    ];

    /**
     * Ce qu'un audit validé déclenche : critère manquant => [type, titre, coût estimé en dinars].
     * Seuls les critères indispensables et importants créent des travaux.
     */
    public const SUGGESTIONS = [
        'rampe'             => ['rampe', 'Installer une rampe d’accès', 1500],
        'porteLarge'        => ['porte', 'Élargir la porte d’entrée à 90 cm', 800],
        'ascenseur'         => ['ascenseur', 'Installer un élévateur ou déplacer les consultations au rez-de-chaussée', 25000],
        'toilettesAdaptees' => ['sanitaires', 'Aménager des toilettes accessibles', 3000],
        'barresAppui'       => ['sanitaires', 'Poser des barres d’appui aux toilettes', 450],
        'parkingPMR'        => ['parking', 'Créer une place de parking PMR', 300],
        'cheminement'       => ['cheminement', 'Dégager le cheminement jusqu’à l’entrée', 1000],
        'accueilLSF'        => ['formation', 'Former l’accueil à la langue des signes', 500],
        'boucleMagnetique'  => ['boucle_magnetique', 'Installer une boucle magnétique à l’accueil', 600],
        'tableReglable'     => ['equipement', 'Acheter une table d’examen réglable en hauteur', 2500],
    ];

    private ?int $id = null;
    private ?string $type = null;
    private ?string $titre = null;
    private ?string $description = null;
    private ?string $priorite = 'normale';
    private ?string $statut = 'a_faire';
    private ?float $coutEstime = null;
    private ?string $datePrevue = null;
    private ?string $dateRealisation = null;
    private ?string $prestataire = null;
    private ?string $dateCreation = null;
    private ?int $lieuId = null;
    private ?int $auditId = null;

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
    public function getType(): string { return (string) $this->type; }
    public function setType(string $type): self { $this->type = $type; return $this; }
    public function getTitre(): string { return (string) $this->titre; }
    public function setTitre(string $titre): self { $this->titre = $titre; return $this; }
    public function getDescription(): string { return (string) $this->description; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }
    public function getPriorite(): string { return (string) $this->priorite; }
    public function setPriorite(string $priorite): self { $this->priorite = $priorite; return $this; }
    public function getStatut(): string { return (string) $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }
    public function getCoutEstime(): ?float { return $this->coutEstime !== null ? (float) $this->coutEstime : null; }
    public function setCoutEstime(?float $cout): self { $this->coutEstime = $cout; return $this; }
    public function getDatePrevue(): ?string { return $this->datePrevue; }
    public function setDatePrevue(?string $date): self { $this->datePrevue = $date; return $this; }
    public function getDateRealisation(): ?string { return $this->dateRealisation; }
    public function setDateRealisation(?string $date): self { $this->dateRealisation = $date; return $this; }
    public function getPrestataire(): string { return (string) $this->prestataire; }
    public function setPrestataire(string $prestataire): self { $this->prestataire = $prestataire; return $this; }
    public function getDateCreation(): ?string { return $this->dateCreation; }
    public function getLieuId(): ?int { return $this->lieuId; }
    public function setLieuId(int $id): self { $this->lieuId = $id; return $this; }
    public function getAuditId(): ?int { return $this->auditId; }
    public function setAuditId(?int $id): self { $this->auditId = $id; return $this; }

    public function getLibelleType(): string { return self::TYPES[$this->getType()] ?? $this->getType(); }
    public function getLibelleStatut(): string { return self::STATUTS[$this->getStatut()] ?? $this->getStatut(); }
    public function getLibellePriorite(): string { return self::PRIORITES[$this->getPriorite()] ?? $this->getPriorite(); }

    /** Vrai si l'intervention reste à réaliser (ni terminée, ni annulée). */
    public function estOuverte(): bool
    {
        return in_array($this->getStatut(), ['a_faire', 'planifiee', 'en_cours'], true);
    }

    /** Vrai si la date prévue est dépassée alors que les travaux ne sont pas terminés. */
    public function estEnRetard(): bool
    {
        return $this->estOuverte() && $this->datePrevue !== null && $this->datePrevue < date('Y-m-d');
    }

    /** Délai au-delà duquel des travaux urgents non réalisés déclenchent une alerte (jours) */
    public const ALERTE_URGENCE_JOURS = 30;

    /**
     * Règle métier : travaux « urgents » toujours ouverts plus de 30 jours après la date prévue
     * (ou après leur création s'ils n'ont pas de date) → alerte dans l'administration.
     */
    public function estUrgenceOubliee(): bool
    {
        if (!$this->estOuverte() || $this->getPriorite() !== 'urgente') {
            return false;
        }
        $reference = $this->datePrevue ?? substr((string) $this->dateCreation, 0, 10);
        return $reference !== '' && $reference < date('Y-m-d', strtotime('-' . self::ALERTE_URGENCE_JOURS . ' days'));
    }

    public function peutPasserA(string $statut): bool
    {
        return in_array($statut, self::TRANSITIONS[$this->getStatut()] ?? [], true);
    }
}
