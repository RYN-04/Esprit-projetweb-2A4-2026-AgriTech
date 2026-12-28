<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Drone.php';

// Requêtes SQL + validation pour la table Drone (gérée par l'admin).
// validate() retourne [champ => message] (tableau vide = valide).
class DroneController
{
    public const ETATS = ['Disponible', 'En mission', 'En maintenance', 'Hors service'];

    // ---------- Validation (mêmes règles que le JS des formulaires) ----------

    // $excludeId = drone en cours de modification (il peut garder son nom)
    public function validate(string $nom, string $modele, string $etat, ?int $excludeId = null): array
    {
        $errors = [];
        if ($nom === '') {
            $errors['nom_drone'] = 'Le nom du drone est obligatoire.';
        } elseif (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom_drone'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        } elseif ($this->nameExists($nom, $excludeId)) {
            $errors['nom_drone'] = 'Un drone porte déjà ce nom.'; // règle : nom unique
        }
        if ($modele === '') {
            $errors['modele'] = 'Le modèle est obligatoire.';
        } elseif (mb_strlen($modele) < 2 || mb_strlen($modele) > 100) {
            $errors['modele'] = 'Le modèle doit contenir entre 2 et 100 caractères.';
        }
        if (!in_array($etat, self::ETATS, true)) {
            $errors['etat'] = 'État invalide.';
        }
        return $errors;
    }

    public function nameExists(string $nom, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM Drone WHERE LOWER(TRIM(nom_drone)) = LOWER(TRIM(:nom))';
        $params = ['nom' => $nom];
        if ($excludeId !== null) {
            $sql .= ' AND id_drone <> :id';
            $params['id'] = $excludeId;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    // ---------- CRUD ----------

    // Liste des drones avec le nombre de missions (LEFT JOIN). Recherche + filtre par état.
    public function listDrones(string $q = '', string $etat = ''): array
    {
        $sql = 'SELECT d.id_drone, d.nom_drone, d.modele, d.etat, COUNT(m.id_mission) AS nb_missions
                FROM Drone d
                LEFT JOIN MissionDrone m ON m.id_drone = d.id_drone
                WHERE (d.nom_drone LIKE :q OR d.modele LIKE :q2)';
        $params = ['q' => '%' . addcslashes($q, '%_\\') . '%', 'q2' => '%' . addcslashes($q, '%_\\') . '%'];
        if (in_array($etat, self::ETATS, true)) {
            $sql .= ' AND d.etat = :etat';
            $params['etat'] = $etat;
        }
        $sql .= ' GROUP BY d.id_drone, d.nom_drone, d.modele, d.etat ORDER BY d.nom_drone';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function getDroneById(int $id): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM Drone WHERE id_drone = :id');
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    public function addDrone(Drone $d): void
    {
        $query = config::getConnexion()->prepare(
            'INSERT INTO Drone (nom_drone, modele, etat) VALUES (:nom, :modele, :etat)'
        );
        $query->execute(['nom' => $d->getNomDrone(), 'modele' => $d->getModele(), 'etat' => $d->getEtat()]);
    }

    public function updateDrone(Drone $d, int $id): void
    {
        $query = config::getConnexion()->prepare(
            'UPDATE Drone SET nom_drone = :nom, modele = :modele, etat = :etat WHERE id_drone = :id'
        );
        $query->execute(['nom' => $d->getNomDrone(), 'modele' => $d->getModele(), 'etat' => $d->getEtat(), 'id' => $id]);
    }

    public function countMissions(int $id): int
    {
        $query = config::getConnexion()->prepare('SELECT COUNT(*) FROM MissionDrone WHERE id_drone = :id');
        $query->execute(['id' => $id]);
        return (int) $query->fetchColumn();
    }

    // Règle : un drone qui a des missions ne peut pas être supprimé.
    // Retourne 'supprime', 'utilise' ou 'introuvable'.
    public function deleteDrone(int $id): string
    {
        if ($this->getDroneById($id) === null) {
            return 'introuvable';
        }
        if ($this->countMissions($id) > 0) {
            return 'utilise';
        }
        $query = config::getConnexion()->prepare('DELETE FROM Drone WHERE id_drone = :id');
        $query->execute(['id' => $id]);
        return 'supprime';
    }
}
