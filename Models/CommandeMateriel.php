<?php
declare(strict_types=1);

// Entity class for the "CommandeMateriel" table: a purchase or a reservation of a material
// by a farmer who is not its owner (no SQL here, see CommandeMaterielController).
class CommandeMateriel
{
    private ?int $idCommande;
    private int $idMateriel;
    private int $idUser;              // buyer (from the session)
    private string $typeCommande;     // achat | reservation
    private int $quantite;
    private float $prixUnitaire;      // price copied at order time
    private ?string $dateReservation; // 'YYYY-MM-DD', reservation only
    private string $statut;           // confirmee | en_cours | annulee
    private ?string $dateCommande;    // set by the database

    public function __construct(
        ?int $idCommande,
        int $idMateriel,
        int $idUser,
        string $typeCommande,
        int $quantite,
        float $prixUnitaire,
        ?string $dateReservation,
        string $statut,
        ?string $dateCommande = null
    ) {
        $this->idCommande = $idCommande;
        $this->idMateriel = $idMateriel;
        $this->idUser = $idUser;
        $this->typeCommande = $typeCommande;
        $this->quantite = $quantite;
        $this->prixUnitaire = $prixUnitaire;
        $this->dateReservation = $dateReservation;
        $this->statut = $statut;
        $this->dateCommande = $dateCommande;
    }

    public function getIdCommande(): ?int
    {
        return $this->idCommande;
    }

    public function getIdMateriel(): int
    {
        return $this->idMateriel;
    }

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function getTypeCommande(): string
    {
        return $this->typeCommande;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function getPrixUnitaire(): float
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(float $prixUnitaire): void
    {
        $this->prixUnitaire = $prixUnitaire;
    }

    public function getDateReservation(): ?string
    {
        return $this->dateReservation;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getDateCommande(): ?string
    {
        return $this->dateCommande;
    }
}
