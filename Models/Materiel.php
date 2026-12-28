<?php
declare(strict_types=1);

// Entity class for the "Materiel" table (no SQL here, see MaterielController).
// Phase 2 (boutique): a material is also a listing with a price, a stock, a mode and a low-stock threshold.
class Materiel
{
    private ?int $idMateriel;
    private int $idUser;      // owner (always taken from the session, never from a form)
    private int $idCategorie; // FK -> CategorieMateriel
    private string $nom;
    private string $etat;
    private string $dateAcquisition; // 'YYYY-MM-DD'
    private float $prix;             // unit price (TND)
    private int $quantite;           // stock
    private string $modeOffre;       // vente | reservation | vente_reservation
    private int $seuilAlerte;        // owner notified when stock <= this value

    public function __construct(
        ?int $idMateriel,
        int $idUser,
        int $idCategorie,
        string $nom,
        string $etat,
        string $dateAcquisition,
        float $prix,
        int $quantite,
        string $modeOffre,
        int $seuilAlerte
    ) {
        $this->idMateriel = $idMateriel;
        $this->idUser = $idUser;
        $this->idCategorie = $idCategorie;
        $this->nom = $nom;
        $this->etat = $etat;
        $this->dateAcquisition = $dateAcquisition;
        $this->prix = $prix;
        $this->quantite = $quantite;
        $this->modeOffre = $modeOffre;
        $this->seuilAlerte = $seuilAlerte;
    }

    public function getIdMateriel(): ?int
    {
        return $this->idMateriel;
    }

    public function getIdUser(): int
    {
        return $this->idUser;
    }

    public function getIdCategorie(): int
    {
        return $this->idCategorie;
    }

    public function setIdCategorie(int $idCategorie): void
    {
        $this->idCategorie = $idCategorie;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function getEtat(): string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): void
    {
        $this->etat = $etat;
    }

    public function getDateAcquisition(): string
    {
        return $this->dateAcquisition;
    }

    public function setDateAcquisition(string $dateAcquisition): void
    {
        $this->dateAcquisition = $dateAcquisition;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): void
    {
        $this->prix = $prix;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): void
    {
        $this->quantite = $quantite;
    }

    public function getModeOffre(): string
    {
        return $this->modeOffre;
    }

    public function setModeOffre(string $modeOffre): void
    {
        $this->modeOffre = $modeOffre;
    }

    public function getSeuilAlerte(): int
    {
        return $this->seuilAlerte;
    }

    public function setSeuilAlerte(int $seuilAlerte): void
    {
        $this->seuilAlerte = $seuilAlerte;
    }
}
