<?php
declare(strict_types=1);

// Classe entité de la table "Commentaire" (pas de SQL ici, voir CommentaireController)
class Commentaire
{
    private ?int $idCommentaire;
    private int $idUser;
    private int $idPublication;
    private string $contenu;
    private ?string $dateCom; // NULL = la base met la date du jour

    public function __construct(?int $idCommentaire, int $idUser, int $idPublication, string $contenu, ?string $dateCom = null)
    {
        $this->idCommentaire = $idCommentaire;
        $this->idUser = $idUser;
        $this->idPublication = $idPublication;
        $this->contenu = $contenu;
        $this->dateCom = $dateCom;
    }

    public function getIdCommentaire(): ?int { return $this->idCommentaire; }
    public function getIdUser(): int { return $this->idUser; }
    public function getIdPublication(): int { return $this->idPublication; }
    public function getContenu(): string { return $this->contenu; }
    public function getDateCom(): ?string { return $this->dateCom; }

    public function setContenu(string $contenu): void { $this->contenu = $contenu; }
}
