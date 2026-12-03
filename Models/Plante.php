<?php
declare(strict_types=1);

// Classe entité pour la table "Plante" (pas de SQL ici, voir le controller du module)
class Plante
{
    private ?int $idPlante;
    private int $idUser;
    private string $nom;
    private ?string $description;
    private string $type;

    public function __construct(
        ?int $idPlante,
        int $idUser,
        string $nom,
        ?string $description,
        string $type
    ) {
        $this->idPlante = $idPlante;
        $this->idUser = $idUser;
        $this->nom = $nom;
        $this->description = $description;
        $this->type = $type;
    }

    public function getIdPlante(): ?int
    {
        return $this->idPlante;
    }

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function setIdUser(int $idUser): void
    {
        $this->idUser = $idUser;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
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
