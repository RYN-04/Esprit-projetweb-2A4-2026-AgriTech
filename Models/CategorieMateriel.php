<?php
declare(strict_types=1);

// Entity class for the "CategorieMateriel" table (no SQL here, see CategorieMaterielController)
class CategorieMateriel
{
    private ?int $idCategorie;
    private string $nomCategorie;
    private ?string $description; // NULL = no description

    public function __construct(?int $idCategorie, string $nomCategorie, ?string $description = null)
    {
        $this->idCategorie = $idCategorie;
        $this->nomCategorie = $nomCategorie;
        $this->description = $description;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }
}
