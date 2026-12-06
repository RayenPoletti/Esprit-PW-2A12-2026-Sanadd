<?php

/**
 * Badge — Module 1 · Rayen Poletti
 * Récompenses des ambassadeurs, calculées à partir de leurs audits (aucune table : un badge se gagne,
 * il ne se saisit pas). Modèle « pur » : aucune requête SQL, le contrôleur fournit les statistiques.
 */
class Badge
{
    /** code => [icône, nom, description, condition (statistique => seuil minimal)] */
    public const BADGES = [
        'premier'     => ['bi-flag', 'Premier pas', 'Premier audit validé', ['valides' => 1]],
        'confirme'    => ['bi-award', 'Ambassadeur confirmé', '5 audits validés', ['valides' => 5]],
        'expert'      => ['bi-trophy', 'Expert de l’accessibilité', '10 audits validés', ['valides' => 10]],
        'contre'      => ['bi-arrow-repeat', 'Contre-auditeur', 'A revérifié un lieu après des travaux', ['contreAudits' => 1]],
        'photographe' => ['bi-camera', 'Photographe', '3 audits validés avec photo', ['photos' => 3]],
        'explorateur' => ['bi-map', 'Explorateur', 'Lieux audités dans 3 villes', ['villes' => 3]],
    ];

    private string $code;

    private function __construct(string $code)
    {
        $this->code = $code;
    }

    /**
     * Badges gagnés d'après les statistiques d'un ambassadeur.
     * @param array{valides:int, contreAudits:int, photos:int, villes:int} $stats
     * @return Badge[]
     */
    public static function gagnes(array $stats): array
    {
        $liste = [];
        foreach (self::BADGES as $code => [, , , $conditions]) {
            $ok = true;
            foreach ($conditions as $stat => $seuil) {
                if ((int) ($stats[$stat] ?? 0) < $seuil) {
                    $ok = false;
                }
            }
            if ($ok) {
                $liste[] = new self($code);
            }
        }
        return $liste;
    }

    /** Prochain badge à gagner et ce qu'il manque (pour motiver l'ambassadeur). */
    public static function prochain(array $stats): ?array
    {
        foreach (self::BADGES as $code => [$icone, $nom, $description, $conditions]) {
            foreach ($conditions as $stat => $seuil) {
                if ((int) ($stats[$stat] ?? 0) < $seuil) {
                    return ['badge' => new self($code), 'manque' => $seuil - (int) ($stats[$stat] ?? 0)];
                }
            }
        }
        return null;
    }

    public function getCode(): string { return $this->code; }
    public function getIcone(): string { return self::BADGES[$this->code][0]; }
    public function getNom(): string { return self::BADGES[$this->code][1]; }
    public function getDescription(): string { return self::BADGES[$this->code][2]; }
}
