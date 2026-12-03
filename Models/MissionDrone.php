<?php
declare(strict_types=1);

// Entité "MissionDrone" (pas de SQL ici, voir MissionDroneController)
class MissionDrone
{
    public function __construct(
        private ?int $idMission,
        private int $idUser,
        private int $idDrone,
        private string $dateMission,
        private string $zone,
        private string $statut
    ) {
    }

    public function getIdMission(): ?int
    {
        return $this->idMission;
    }

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function setIdUser(int $idUser): void
    {
        $this->idUser = $idUser;
    }

    public function getIdDrone(): int
    {
        return $this->idDrone;
    }

    public function setIdDrone(int $idDrone): void
    {
        $this->idDrone = $idDrone;
    }

    public function getDateMission(): string
    {
        return $this->dateMission;
    }

    public function setDateMission(string $dateMission): void
    {
        $this->dateMission = $dateMission;
    }

    public function getZone(): string
    {
        return $this->zone;
    }

    public function setZone(string $zone): void
    {
        $this->zone = $zone;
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
