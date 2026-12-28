<?php
declare(strict_types=1);

// Entity class for the "NotificationMateriel" table: a message for a farmer about one of their materials
// (new order, low stock, out of stock, cancelled reservation). No SQL here, see NotificationMaterielController.
class NotificationMateriel
{
    private ?int $idNotification;
    private int $idUser;       // recipient
    private ?int $idMateriel;  // NULL once the material is deleted
    private string $type;      // commande | stock_bas | rupture | annulation
    private string $message;
    private bool $lu;
    private ?string $dateNotif; // set by the database

    public function __construct(
        ?int $idNotification,
        int $idUser,
        ?int $idMateriel,
        string $type,
        string $message,
        bool $lu = false,
        ?string $dateNotif = null
    ) {
        $this->idNotification = $idNotification;
        $this->idUser = $idUser;
        $this->idMateriel = $idMateriel;
        $this->type = $type;
        $this->message = $message;
        $this->lu = $lu;
        $this->dateNotif = $dateNotif;
    }

    public function getIdNotification(): ?int
    {
        return $this->idNotification;
    }

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function getIdMateriel(): ?int
    {
        return $this->idMateriel;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function isLu(): bool
    {
        return $this->lu;
    }

    public function setLu(bool $lu): void
    {
        $this->lu = $lu;
    }

    public function getDateNotif(): ?string
    {
        return $this->dateNotif;
    }
}
