<?php
declare(strict_types=1);

// Entity class for the "DemandeFermeture" table (no SQL here, see DemandeFermetureController)
class DemandeFermeture
{
    private ?int $idDemande;
    private int $idUser;
    private string $description;

    public function __construct(?int $idDemande, int $idUser, string $description)
    {
        $this->idDemande = $idDemande;
        $this->idUser = $idUser;
        $this->description = $description;
    }

    public function getIdDemande(): ?int
    {
        return $this->idDemande;
    }

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function setIdUser(int $idUser): void
    {
        $this->idUser = $idUser;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }
}
