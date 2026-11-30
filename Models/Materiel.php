<?php
declare(strict_types=1);

// Entity class for the "Materiel" table (no SQL here, see MaterielController)
class Materiel
{
    private ?int $idMateriel;
    private int $idUser;      // owner (always taken from the session, never from a form)
    private int $idCategorie; // FK -> CategorieMateriel
    private string $nom;
    private string $etat;
    private string $dateAcquisition; // 'YYYY-MM-DD'

    public function __construct(?int $idMateriel, int $idUser, int $idCategorie, string $nom, string $etat, string $dateAcquisition)
    {
        $this->idMateriel = $idMateriel;
        $this->idUser = $idUser;
        $this->idCategorie = $idCategorie;
        $this->nom = $nom;
        $this->etat = $etat;
        $this->dateAcquisition = $dateAcquisition;
    }

    public function getIdMateriel(): ?int
    {
        return $this->idMateriel;
    }

    public function getIdUser(): int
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

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function getEtat(): string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): void
    {
        $this->etat = $etat;
    }

    public function getDateAcquisition(): string
    {
        return $this->dateAcquisition;
    }

    public function setDateAcquisition(string $dateAcquisition): void
    {
        $this->dateAcquisition = $dateAcquisition;
    }
}
