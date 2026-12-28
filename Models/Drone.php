<?php
declare(strict_types=1);

// Entité "Drone" (pas de SQL ici, voir DroneController)
class Drone
{
    public function __construct(
        private ?int $idDrone,
        private string $nomDrone,
        private string $modele,
        private string $etat,
        private array $typesMission = ['Surveillance', 'Cartographie', 'Pulvérisation'],
        private float $surfaceMaxHa = 100.0,
        private int $seuilRevision = 5,
        private string $typeUsage = 'Surveillance',
        private string $description = ''
    ) {
    }

    public function getIdDrone(): ?int { return $this->idDrone; }
    public function getNomDrone(): string { return $this->nomDrone; }
    public function setNomDrone(string $nomDrone): void { $this->nomDrone = $nomDrone; }
    public function getModele(): string { return $this->modele; }
    public function setModele(string $modele): void { $this->modele = $modele; }
    public function getEtat(): string { return $this->etat; }
    public function setEtat(string $etat): void { $this->etat = $etat; }
    public function getTypesMission(): array { return $this->typesMission; }
    public function setTypesMission(array $types): void { $this->typesMission = $types; }
    public function getTypeUsage(): string { return $this->typeUsage; }
    public function setTypeUsage(string $type): void { $this->typeUsage = $type; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function getSurfaceMaxHa(): float { return $this->surfaceMaxHa; }
    public function setSurfaceMaxHa(float $surface): void { $this->surfaceMaxHa = $surface; }
    public function getSeuilRevision(): int { return $this->seuilRevision; }
    public function setSeuilRevision(int $seuil): void { $this->seuilRevision = $seuil; }
}
