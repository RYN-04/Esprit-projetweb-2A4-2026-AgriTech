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
        private string $statut,
        private string $typeMission = 'Surveillance',
        private string $polygone = '',
        private ?int $idPlante = null
    ) {
    }

    public function getIdMission(): ?int { return $this->idMission; }
    public function getIdUser(): int { return $this->idUser; }
    public function setIdUser(int $idUser): void { $this->idUser = $idUser; }
    public function getIdDrone(): int { return $this->idDrone; }
    public function setIdDrone(int $idDrone): void { $this->idDrone = $idDrone; }
    public function getDateMission(): string { return $this->dateMission; }
    public function setDateMission(string $dateMission): void { $this->dateMission = $dateMission; }
    public function getZone(): string { return $this->zone; }
    public function setZone(string $zone): void { $this->zone = $zone; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getTypeMission(): string { return $this->typeMission; }
    public function setTypeMission(string $type): void { $this->typeMission = $type; }
    // JSON [[lat,lng],...] ou '' si la zone n'est pas dessinée
    public function getPolygone(): string { return $this->polygone; }
    public function setPolygone(string $polygone): void { $this->polygone = $polygone; }
    public function getIdPlante(): ?int { return $this->idPlante; }
    public function setIdPlante(?int $idPlante): void { $this->idPlante = $idPlante; }
}
