<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/MissionDrone.php';
require_once __DIR__ . '/DroneController.php';

// Requêtes SQL + validation pour la table MissionDrone.
// Les listes utilisent un JOIN avec User et Drone.
class MissionDroneController
{
    public const STATUTS = ['Planifiée', 'En cours', 'Terminée', 'Annulée'];

    // ---------- Validation (mêmes règles que le JS) ----------

    public function validate(int $idUser, int $idDrone, string $date, string $zone, string $statut): array
    {
        $errors = [];

        // L'agriculteur doit exister
        $query = config::getConnexion()->prepare('SELECT COUNT(*) FROM User WHERE id_user = :id');
        $query->execute(['id' => $idUser]);
        if ((int) $query->fetchColumn() === 0) {
            $errors['id_user'] = 'Choisissez un agriculteur valide.';
        }

        // Le drone doit exister et être utilisable
        $drone = (new DroneController())->getDroneById($idDrone);
        if ($drone === null) {
            $errors['id_drone'] = 'Choisissez un drone valide.';
        } elseif (in_array($drone['etat'], ['En maintenance', 'Hors service'], true) && $statut !== 'Annulée' && $statut !== 'Terminée') {
            $errors['id_drone'] = 'Ce drone est ' . mb_strtolower($drone['etat']) . ' : impossible de lui assigner une mission.';
        }

        // Date réelle (AAAA-MM-JJ), pas avant 2020
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if ($date === '') {
            $errors['date_mission'] = 'La date est obligatoire.';
        } elseif ($d === false || $d->format('Y-m-d') !== $date) {
            $errors['date_mission'] = 'Date invalide.';
        } elseif ($date < '2020-01-01') {
            $errors['date_mission'] = 'La date ne peut pas être avant 2020.';
        }

        if ($zone === '') {
            $errors['zone'] = 'La zone est obligatoire.';
        } elseif (mb_strlen($zone) < 2 || mb_strlen($zone) > 150) {
            $errors['zone'] = 'La zone doit contenir entre 2 et 150 caractères.';
        }

        if (!in_array($statut, self::STATUTS, true)) {
            $errors['statut'] = 'Statut invalide.';
        }
        return $errors;
    }

    // ---------- CRUD ----------

    // Liste avec JOIN User + Drone. Recherche (zone, drone, agriculteur) + filtre statut + filtre drone.
    // $idUser > 0 : seulement les missions de cet agriculteur (Front Office)
    public function listMissions(string $q = '', string $statut = '', int $idDrone = 0, int $idUser = 0): array
    {
        $sql = 'SELECT m.id_mission, m.date_mission, m.zone, m.statut,
                       d.id_drone, d.nom_drone, u.id_user, u.nom, u.prenom
                FROM MissionDrone m
                JOIN Drone d ON d.id_drone = m.id_drone
                JOIN User u ON u.id_user = m.id_user
                WHERE (m.zone LIKE :q OR d.nom_drone LIKE :q2 OR u.nom LIKE :q3 OR u.prenom LIKE :q4)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $params = ['q' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        if (in_array($statut, self::STATUTS, true)) {
            $sql .= ' AND m.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($idDrone > 0) {
            $sql .= ' AND m.id_drone = :drone';
            $params['drone'] = $idDrone;
        }
        if ($idUser > 0) {
            $sql .= ' AND m.id_user = :moi';
            $params['moi'] = $idUser;
        }
        $sql .= ' ORDER BY m.date_mission DESC, m.id_mission DESC';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // $idUser > 0 : la mission doit appartenir à cet agriculteur (sinon null)
    public function getMissionById(int $id, int $idUser = 0): ?array
    {
        $sql = 'SELECT * FROM MissionDrone WHERE id_mission = :id';
        $params = ['id' => $id];
        if ($idUser > 0) {
            $sql .= ' AND id_user = :moi';
            $params['moi'] = $idUser;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        $row = $query->fetch();
        return $row ?: null;
    }

    public function addMission(MissionDrone $m): void
    {
        $query = config::getConnexion()->prepare(
            'INSERT INTO MissionDrone (id_user, id_drone, date_mission, zone, statut)
             VALUES (:user, :drone, :date, :zone, :statut)'
        );
        $query->execute([
            'user' => $m->getIdUser(), 'drone' => $m->getIdDrone(), 'date' => $m->getDateMission(),
            'zone' => $m->getZone(), 'statut' => $m->getStatut(),
        ]);
        $this->syncDroneEtat($m->getIdDrone());
    }

    public function updateMission(MissionDrone $m, int $id): void
    {
        $ancien = $this->getMissionById($id);
        $query = config::getConnexion()->prepare(
            'UPDATE MissionDrone SET id_user = :user, id_drone = :drone, date_mission = :date,
                    zone = :zone, statut = :statut WHERE id_mission = :id'
        );
        $query->execute([
            'user' => $m->getIdUser(), 'drone' => $m->getIdDrone(), 'date' => $m->getDateMission(),
            'zone' => $m->getZone(), 'statut' => $m->getStatut(), 'id' => $id,
        ]);
        $this->syncDroneEtat($m->getIdDrone());
        if ($ancien !== null && (int) $ancien['id_drone'] !== $m->getIdDrone()) {
            $this->syncDroneEtat((int) $ancien['id_drone']); // la mission a changé de drone
        }
    }

    public function deleteMission(int $id): void
    {
        $ancien = $this->getMissionById($id);
        $query = config::getConnexion()->prepare('DELETE FROM MissionDrone WHERE id_mission = :id');
        $query->execute(['id' => $id]);
        if ($ancien !== null) {
            $this->syncDroneEtat((int) $ancien['id_drone']);
        }
    }

    // Synchronise l'état du drone avec ses missions : "En mission" s'il a une mission "En cours",
    // sinon "Disponible". Un drone "En maintenance" / "Hors service" n'est jamais modifié.
    public function syncDroneEtat(int $idDrone): void
    {
        $pdo = config::getConnexion();
        $q = $pdo->prepare("SELECT COUNT(*) FROM MissionDrone WHERE id_drone = :id AND statut = 'En cours'");
        $q->execute(['id' => $idDrone]);
        $etat = ((int) $q->fetchColumn() > 0) ? 'En mission' : 'Disponible';

        $u = $pdo->prepare("UPDATE Drone SET etat = :etat WHERE id_drone = :id AND etat IN ('Disponible', 'En mission')");
        $u->execute(['etat' => $etat, 'id' => $idDrone]);
    }

    // Pour les listes déroulantes du formulaire
    public function listUsersForSelect(): array
    {
        return config::getConnexion()->query('SELECT id_user, nom, prenom FROM User ORDER BY nom, prenom')->fetchAll();
    }
}
