<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/DemandeFermeture.php';

// All SQL queries for the "DemandeFermeture" table (prepared statements only)
class DemandeFermetureController
{
    // Validation shared by the profile page (same rules as the JavaScript). Returns '' if OK.
    public function validateDescription(string $description): string
    {
        $length = mb_strlen($description);
        if ($description === '') {
            return 'La description est obligatoire.';
        }
        if ($length < 10 || $length > 500) {
            return 'La description doit contenir entre 10 et 500 caractères.';
        }
        return '';
    }

    public function addDemande(DemandeFermeture $demande): void
    {
        $sql = 'INSERT INTO DemandeFermeture (id_user, description) VALUES (:id_user, :description)';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id_user'     => $demande->getIdUser(),
            'description' => $demande->getDescription(),
        ]);
    }

    // true if this user already has a request waiting for the admin
    public function hasPending(int $idUser): bool
    {
        $sql = "SELECT COUNT(*) FROM DemandeFermeture WHERE id_user = :id AND statut = 'en_attente'";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['id' => $idUser]);
        return (int) $query->fetchColumn() > 0;
    }

    // Pending requests with the user's identity (newest first), for the admin dashboard
    public function listPending(): array
    {
        $sql = "SELECT d.id_demande, d.description, d.date_demande,
                       u.id_user, u.nom, u.prenom, u.email, u.photo
                FROM DemandeFermeture d
                JOIN User u ON u.id_user = d.id_user
                WHERE d.statut = 'en_attente'
                ORDER BY d.date_demande DESC";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute();
        return $query->fetchAll();
    }

    public function countPending(): int
    {
        $sql = "SELECT COUNT(*) FROM DemandeFermeture WHERE statut = 'en_attente'";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute();
        return (int) $query->fetchColumn();
    }

    public function markDone(int $idDemande): void
    {
        $sql = "UPDATE DemandeFermeture SET statut = 'traitee' WHERE id_demande = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['id' => $idDemande]);
    }
}
