<?php
declare(strict_types=1);

// Entity class for the "Categorie_Energie" table (no SQL here, see EnergieController)
class CategorieEnergie
{
    private ?int $idCategorie;
    private string $nomCategorie;

    public function __construct(?int $idCategorie, string $nomCategorie)
    {
        $this->idCategorie = $idCategorie;
        $this->nomCategorie = $nomCategorie;
    }

    public function getIdCategorie(): ?int
    {
        return $this->idCategorie;
    }

    public function getNomCategorie(): string
    {
        return $this->nomCategorie;
    }

    public function setNomCategorie(string $nomCategorie): void
    {
        $this->nomCategorie = $nomCategorie;
    }
}
