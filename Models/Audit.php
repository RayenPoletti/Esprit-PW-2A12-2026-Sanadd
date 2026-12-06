<?php

/**
 * Entité Audit — Module 1 · Rayen Poletti
 * Modèle « pur » (workshop sécurité) : attributs privés, getters/setters, aucune requête SQL.
 * Les requêtes préparées sont écrites dans les contrôleurs.
 * Table SQL : audit (voir database/sanad.sql)
 */
class Audit
{
    public const STATUTS = ['en_attente' => 'En attente', 'valide' => 'Validé', 'refuse' => 'Refusé'];

    /**
     * Grille d'audit : 18 critères vérifiés sur place, rangés par catégorie (colonne => libellé).
     * Les 6 premiers existaient dès la v1 ; les autres enrichissent l'audit (v4).
     */
    public const CATEGORIES = [
        'Accès extérieur' => [
            'parkingPMR'  => 'Place de parking PMR',
            'cheminement' => 'Cheminement sans obstacle jusqu’à l’entrée',
            'rampe'       => 'Plain-pied ou rampe',
            'porteLarge'  => 'Porte de 90 cm ou plus',
            'porteAuto'   => 'Porte automatique ou facile à ouvrir',
        ],
        'Circulation intérieure' => [
            'ascenseur'       => 'Ascenseur (ou cabinet au rez-de-chaussée)',
            'couloirsLarges'  => 'Couloirs larges (fauteuil)',
            'solAntiderapant' => 'Sol antidérapant',
            'eclairage'       => 'Bon éclairage',
        ],
        'Sanitaires' => [
            'toilettesAdaptees' => 'Toilettes adaptées',
            'barresAppui'       => 'Barres d’appui',
        ],
        'Communication' => [
            'accueilLSF'       => 'Accueil en langue des signes',
            'boucleMagnetique' => 'Boucle magnétique (malentendants)',
            'signaletique'     => 'Signalétique en gros caractères ou braille',
            'personnelForme'   => 'Personnel formé au handicap',
        ],
        'Soins et attente' => [
            'tableReglable' => 'Table d’examen réglable en hauteur',
            'salleAttente'  => 'Place pour fauteuil en salle d’attente',
            'chienGuide'    => 'Chiens guides acceptés',
        ],
    ];

    /** Tous les critères (colonne => libellé), toutes catégories confondues */
    public const CRITERES = [
        'rampe' => 'Plain-pied ou rampe', 'porteLarge' => 'Porte de 90 cm ou plus',
        'ascenseur' => 'Ascenseur (ou cabinet au rez-de-chaussée)', 'toilettesAdaptees' => 'Toilettes adaptées',
        'parkingPMR' => 'Place de parking PMR', 'accueilLSF' => 'Accueil en langue des signes',
        'cheminement' => 'Cheminement sans obstacle jusqu’à l’entrée', 'porteAuto' => 'Porte automatique ou facile à ouvrir',
        'couloirsLarges' => 'Couloirs larges (fauteuil)', 'solAntiderapant' => 'Sol antidérapant', 'eclairage' => 'Bon éclairage',
        'barresAppui' => 'Barres d’appui', 'signaletique' => 'Signalétique en gros caractères ou braille',
        'boucleMagnetique' => 'Boucle magnétique (malentendants)', 'personnelForme' => 'Personnel formé au handicap',
        'tableReglable' => 'Table d’examen réglable en hauteur', 'salleAttente' => 'Place pour fauteuil en salle d’attente',
        'chienGuide' => 'Chiens guides acceptés',
    ];

    /**
     * Poids de chaque critère dans le score : 3 = indispensable pour entrer et être soigné,
     * 2 = important, 1 = confort. Un critère indispensable manquant fait baisser le score bien plus qu'un critère de confort.
     */
    public const POIDS = [
        'rampe' => 3, 'porteLarge' => 3, 'ascenseur' => 3, 'toilettesAdaptees' => 3,
        'parkingPMR' => 2, 'cheminement' => 2, 'barresAppui' => 2, 'accueilLSF' => 2, 'boucleMagnetique' => 2, 'tableReglable' => 2,
        'porteAuto' => 1, 'couloirsLarges' => 1, 'solAntiderapant' => 1, 'eclairage' => 1, 'signaletique' => 1,
        'personnelForme' => 1, 'salleAttente' => 1, 'chienGuide' => 1,
    ];

    /** Largeur minimale d'une porte pour un fauteuil roulant (cm) */
    public const LARGEUR_PORTE_MIN = 90;

    /** Délai minimal entre deux audits du même lieu par le même ambassadeur (jours) */
    public const DELAI_ENTRE_AUDITS = 30;

    /** Points solidaires gagnés par l'ambassadeur quand son audit est validé */
    public const POINTS_AUDIT = 50;

    private ?int $id = null;
    private ?string $dateAudit = null;
    private ?bool $rampe = null;
    private ?bool $porteLarge = null;
    private ?bool $ascenseur = null;
    private ?bool $toilettesAdaptees = null;
    private ?bool $parkingPMR = null;
    private ?bool $accueilLSF = null;
    private ?bool $cheminement = null;
    private ?bool $porteAuto = null;
    private ?bool $couloirsLarges = null;
    private ?bool $solAntiderapant = null;
    private ?bool $eclairage = null;
    private ?bool $barresAppui = null;
    private ?bool $signaletique = null;
    private ?bool $boucleMagnetique = null;
    private ?bool $personnelForme = null;
    private ?bool $tableReglable = null;
    private ?bool $salleAttente = null;
    private ?bool $chienGuide = null;
    private ?int $largeurPorte = null;
    private ?int $nbMarches = null;
    private ?int $noteAccueil = null;
    private ?string $photo = null;
    private ?bool $contreAudit = false;
    private ?string $commentaire = null;
    private ?int $nbPhotos = null;
    private ?string $statut = null;
    private ?int $lieuId = null;
    private ?int $utilisateurId = null;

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

    public function getDateAudit(): ?string
    {
        return $this->dateAudit;
    }

    public function setDateAudit(?string $dateAudit): self
    {
        $this->dateAudit = $dateAudit;
        return $this;
    }

    public function isRampe(): ?bool
    {
        return $this->rampe;
    }

    public function setRampe(?bool $rampe): self
    {
        $this->rampe = $rampe;
        return $this;
    }

    public function isPorteLarge(): ?bool
    {
        return $this->porteLarge;
    }

    public function setPorteLarge(?bool $porteLarge): self
    {
        $this->porteLarge = $porteLarge;
        return $this;
    }

    public function isAscenseur(): ?bool
    {
        return $this->ascenseur;
    }

    public function setAscenseur(?bool $ascenseur): self
    {
        $this->ascenseur = $ascenseur;
        return $this;
    }

    public function isToilettesAdaptees(): ?bool
    {
        return $this->toilettesAdaptees;
    }

    public function setToilettesAdaptees(?bool $toilettesAdaptees): self
    {
        $this->toilettesAdaptees = $toilettesAdaptees;
        return $this;
    }

    public function isParkingPMR(): ?bool
    {
        return $this->parkingPMR;
    }

    public function setParkingPMR(?bool $parkingPMR): self
    {
        $this->parkingPMR = $parkingPMR;
        return $this;
    }

    public function isAccueilLSF(): ?bool
    {
        return $this->accueilLSF;
    }

    public function setAccueilLSF(?bool $accueilLSF): self
    {
        $this->accueilLSF = $accueilLSF;
        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): self
    {
        $this->commentaire = $commentaire;
        return $this;
    }

    public function getNbPhotos(): ?int
    {
        return $this->nbPhotos;
    }

    public function setNbPhotos(?int $nbPhotos): self
    {
        $this->nbPhotos = $nbPhotos;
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

    public function getLieuId(): ?int
    {
        return $this->lieuId;
    }

    public function setLieuId(?int $lieuId): self
    {
        $this->lieuId = $lieuId;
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

    public function getCritere(string $critere): bool
    {
        return array_key_exists($critere, self::CRITERES) && (bool) $this->$critere;
    }

    public function setCritere(string $critere, bool $ok): self
    {
        if (array_key_exists($critere, self::CRITERES)) {
            $this->$critere = $ok;
        }
        return $this;
    }

    public function getLargeurPorte(): ?int { return $this->largeurPorte; }
    public function setLargeurPorte(?int $cm): self { $this->largeurPorte = $cm; return $this; }
    public function getNbMarches(): ?int { return $this->nbMarches; }
    public function setNbMarches(?int $n): self { $this->nbMarches = $n; return $this; }
    public function getNoteAccueil(): ?int { return $this->noteAccueil; }
    public function setNoteAccueil(?int $note): self { $this->noteAccueil = $note; return $this; }
    public function getPhoto(): string { return (string) $this->photo; }
    public function setPhoto(?string $photo): self { $this->photo = $photo; return $this; }

    public function estContreAudit(): bool { return (bool) $this->contreAudit; }

    /** Un lieu dont le dernier audit validé date de plus d'un an doit être revérifié */
    public const VALIDITE_JOURS = 365;

    /**
     * Différences entre cet audit et un audit plus ancien du même lieu (comparaison).
     * @return array<string, array{avant: bool, apres: bool}> critère => valeurs, seulement les critères qui ont changé
     */
    public function differences(Audit $ancien): array
    {
        $d = [];
        foreach (array_keys(self::CRITERES) as $c) {
            if ($ancien->getCritere($c) !== $this->getCritere($c)) {
                $d[$c] = ['avant' => $ancien->getCritere($c), 'apres' => $this->getCritere($c)];
            }
        }
        return $d;
    }

    /** Nombre de critères respectés */
    public function nbCriteresOK(): int
    {
        return count(array_filter(array_keys(self::CRITERES), fn($c) => $this->getCritere($c)));
    }

    /** Score de cet audit sur 5, pondéré par l'importance des critères (voir POIDS). */
    public function score(): float
    {
        $total = array_sum(self::POIDS);
        $obtenu = 0;
        foreach (self::POIDS as $c => $poids) {
            $obtenu += $this->getCritere($c) ? $poids : 0;
        }
        return round($obtenu * 5 / $total, 1);
    }

    /** Taux de réussite (0 à 100 %) d'une catégorie de la grille. */
    public function tauxCategorie(string $categorie): int
    {
        $criteres = array_keys(self::CATEGORIES[$categorie] ?? []);
        if (!$criteres) {
            return 0;
        }
        return (int) round(100 * count(array_filter($criteres, fn($c) => $this->getCritere($c))) / count($criteres));
    }

    /** Critères indispensables (poids 3) non respectés. */
    public function manquesIndispensables(): array
    {
        return array_keys(array_filter(self::POIDS, fn($p, $c) => $p === 3 && !$this->getCritere($c), ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Incohérences entre les mesures et les cases cochées (règle métier) :
     * une porte mesurée sous 90 cm ne peut pas être déclarée « large ».
     * @return array<string,string> champ => message
     */
    public function incoherences(): array
    {
        $e = [];
        if ($this->largeurPorte !== null && $this->largeurPorte < self::LARGEUR_PORTE_MIN && $this->getCritere('porteLarge')) {
            $e['largeurPorte'] = 'Vous avez mesuré ' . $this->largeurPorte . ' cm : la porte ne peut pas être cochée « 90 cm ou plus ».';
        }
        return $e;
    }

    public function getLibelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? (string) $this->statut;
    }

}
