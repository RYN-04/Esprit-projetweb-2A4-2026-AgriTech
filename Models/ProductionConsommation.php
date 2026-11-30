<?php
declare(strict_types=1);

// Entity class for the "Production_Consommation" table (no SQL here, see EnergieController)
class ProductionConsommation
{
    private ?int $idPc;
    private int $idUser;
    private int $idEnergie;
    private string $typeOperation;
    private float $quantite;
    private string $dateOperation;

    // $typeOperation: 'Production' | 'Consommation' — $quantite in kWh — $dateOperation: 'YYYY-MM-DD'
    public function __construct(
        ?int $idPc,
        int $idUser,
        int $idEnergie,
        string $typeOperation,
        float $quantite,
        string $dateOperation
    ) {
        $this->idPc = $idPc;
        $this->idUser = $idUser;
        $this->idEnergie = $idEnergie;
        $this->typeOperation = $typeOperation;
        $this->quantite = $quantite;
        $this->dateOperation = $dateOperation;
    }

    public function getIdPc(): ?int
    {
        return $this->idPc;
    }

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function setIdUser(int $idUser): void
    {
        $this->idUser = $idUser;
    }

    public function getIdEnergie(): int
    {
        return $this->idEnergie;
    }

    public function setIdEnergie(int $idEnergie): void
    {
        $this->idEnergie = $idEnergie;
    }

    public function getTypeOperation(): string
    {
        return $this->typeOperation;
    }

    public function setTypeOperation(string $typeOperation): void
    {
        $this->typeOperation = $typeOperation;
    }

    public function getQuantite(): float
    {
        return $this->quantite;
    }

    public function setQuantite(float $quantite): void
    {
        $this->quantite = $quantite;
    }

    public function getDateOperation(): string
    {
        return $this->dateOperation;
    }

    public function setDateOperation(string $dateOperation): void
    {
        $this->dateOperation = $dateOperation;
    }
}
