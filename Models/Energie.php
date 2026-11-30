<?php
declare(strict_types=1);

// Entity class for the "Energie" table (no SQL here, see EnergieController)
class Energie
{
    private ?int $idEnergie;
    private ?int $idUser; // NULL = source created by an admin (shared)
    private int $idCategorie;
    private string $nomEnergie;
    private string $type;

    public function __construct(?int $idEnergie, int $idCategorie, string $nomEnergie, string $type, ?int $idUser = null)
    {
        $this->idEnergie = $idEnergie;
        $this->idUser = $idUser;
        $this->idCategorie = $idCategorie;
        $this->nomEnergie = $nomEnergie;
        $this->type = $type;
    }

    public function getIdEnergie(): ?int
    {
        return $this->idEnergie;
    }

    public function getIdUser(): ?int
    {
        return $this->idUser;
    }

    public function getIdCategorie(): int
    {
        return $this->idCategorie;
    }

    public function setIdCategorie(int $idCategorie): void
    {
        $this->idCategorie = $idCategorie;
    }

    public function getNomEnergie(): string
    {
        return $this->nomEnergie;
    }

    public function setNomEnergie(string $nomEnergie): void
    {
        $this->nomEnergie = $nomEnergie;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }
}
