<?php

/**
 * Entité Passkey — Module commun (sécurité) : clé d'accès WebAuthn (Face ID, Touch ID, Windows Hello, empreinte).
 * Seule la clé PUBLIQUE est stockée ; la clé privée et la biométrie restent sur l'appareil de l'utilisateur.
 * Table SQL : passkey (Utilisateur 1 — 0..* Passkey)
 */
class Passkey
{
    private ?int $id = null;
    private ?string $credentialId = null;
    private ?string $clePublique = null;
    private ?int $compteur = 0;
    private ?string $nom = null;
    private ?string $dateCreation = null;
    private ?string $dernierUsage = null;
    private ?int $utilisateurId = null;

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
    public function getCredentialId(): string { return (string) $this->credentialId; }
    public function getClePublique(): string { return (string) $this->clePublique; }
    public function getCompteur(): int { return (int) $this->compteur; }
    public function getNom(): string { return (string) $this->nom; }
    public function getDateCreation(): ?string { return $this->dateCreation; }
    public function getDernierUsage(): ?string { return $this->dernierUsage; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
}
