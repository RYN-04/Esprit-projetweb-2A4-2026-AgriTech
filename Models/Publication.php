<?php
declare(strict_types=1);

// Classe entité de la table "Publication" (pas de SQL ici, voir PublicationController)
class Publication
{
    private ?int $idPublication;
    private int $idUser;
    private string $contenu;
    private ?string $datePub;  // NULL = la base met la date du jour
    private ?string $image;    // NULL = pas d'image

    public function __construct(?int $idPublication, int $idUser, string $contenu, ?string $datePub = null, ?string $image = null)
    {
        $this->idPublication = $idPublication;
        $this->idUser = $idUser;
        $this->contenu = $contenu;
        $this->datePub = $datePub;
        $this->image = $image;
    }

    public function getIdPublication(): ?int { return $this->idPublication; }
    public function getIdUser(): int { return $this->idUser; }
    public function getContenu(): string { return $this->contenu; }
    public function getDatePub(): ?string { return $this->datePub; }
    public function getImage(): ?string { return $this->image; }

    public function setContenu(string $contenu): void { $this->contenu = $contenu; }
    public function setImage(?string $image): void { $this->image = $image; }
}
