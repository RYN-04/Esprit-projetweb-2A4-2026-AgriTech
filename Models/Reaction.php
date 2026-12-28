<?php
declare(strict_types=1);

// Classe entité de la table "Reaction" (pas de SQL ici, voir ReactionController)
class Reaction
{
    private int $idPublication;
    private int $idUser;
    private string $type;

    public function __construct(int $idPublication, int $idUser, string $type)
    {
        $this->idPublication = $idPublication;
        $this->idUser = $idUser;
        $this->type = $type;
    }

    public function getIdPublication(): int { return $this->idPublication; }
    public function getIdUser(): int { return $this->idUser; }
    public function getType(): string { return $this->type; }
}
