<?php
declare(strict_types=1);

// Entité "Drone" (pas de SQL ici, voir DroneController)
class Drone
{
    public function __construct(
        private ?int $idDrone,
        private string $nomDrone,
        private string $modele,
        private string $etat
    ) {
    }

    public function getIdDrone(): ?int
    {
        return $this->idDrone;
    }

    public function getNomDrone(): string
    {
        return $this->nomDrone;
    }

    public function setNomDrone(string $nomDrone): void
    {
        $this->nomDrone = $nomDrone;
    }

    public function getModele(): string
    {
        return $this->modele;
    }

    public function setModele(string $modele): void
    {
        $this->modele = $modele;
    }

    public function getEtat(): string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): void
    {
        $this->etat = $etat;
    }
}
