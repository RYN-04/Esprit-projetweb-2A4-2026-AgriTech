<?php
declare(strict_types=1);

// Classe entité pour la table "Traitement" (pas de SQL ici, voir le controller du module)
class Traitement
{
    private ?int $idTraitement;
    private int $idPlante;
    private string $description;
    private string $dateTraitement;
    private string $statut;

    public function __construct(
        ?int $idTraitement,
        int $idPlante,
        string $description,
        string $dateTraitement,
        string $statut
    ) {
        $this->idTraitement = $idTraitement;
        $this->idPlante = $idPlante;
        $this->description = $description;
        $this->dateTraitement = $dateTraitement;
        $this->statut = $statut;
    }

    public function getIdTraitement(): ?int
    {
        return $this->idTraitement;
    }

    public function getIdPlante(): int
    {
        return $this->idPlante;
    }

    public function setIdPlante(int $idPlante): void
    {
        $this->idPlante = $idPlante;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getDateTraitement(): string
    {
        return $this->dateTraitement;
    }

    public function setDateTraitement(string $dateTraitement): void
    {
        $this->dateTraitement = $dateTraitement;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }
}
