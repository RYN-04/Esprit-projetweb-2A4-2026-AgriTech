<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/MissionDrone.php';
require_once __DIR__ . '/DroneController.php';
require_once __DIR__ . '/PlanteController.php';
require_once __DIR__ . '/../Services/ZoneGeo.php';
require_once __DIR__ . '/../Services/Meteo.php';

// Requêtes SQL + validation pour la table MissionDrone.
// Les listes utilisent un JOIN avec User et Drone.
class MissionDroneController
{
    public const STATUTS = ['Planifiée', 'En cours', 'Terminée', 'Annulée'];

    // ---------- Règles de statut ----------

    // Statuts que l'agriculteur peut choisir selon le statut actuel (null = nouvelle mission)
    public static function statutsAgriculteur(?string $actuel): array
    {
        return match ($actuel) {
            null       => ['Planifiée'],
            'Planifiée' => ['Planifiée', 'En cours', 'Terminée', 'Annulée'],
            'En cours' => ['En cours', 'Terminée', 'Annulée'],
            default    => [$actuel],
        };
    }

    // ---------- Validation (mêmes règles que le JS) ----------

    // $ancien = ligne actuelle en cas de modification
    public function validate(MissionDrone $m, ?array $ancien, bool $estAdmin): array
    {
        $errors = [];
        $statut = $m->getStatut();
        $date = $m->getDateMission();
        $zone = $m->getZone();
        $type = $m->getTypeMission();
        $today = date('Y-m-d');

        $query = config::getConnexion()->prepare('SELECT COUNT(*) FROM User WHERE id_user = :id');
        $query->execute(['id' => $m->getIdUser()]);
        if ((int) $query->fetchColumn() === 0) {
            $errors['id_user'] = 'Choisissez un agriculteur valide.';
        }

        if (!in_array($type, DroneController::TYPES_MISSION, true)) {
            $errors['type_mission'] = 'Type de mission invalide.';
        }

        if (!in_array($statut, self::STATUTS, true)) {
            $errors['statut'] = 'Statut invalide.';
        } elseif (!$estAdmin && !in_array($statut, self::statutsAgriculteur($ancien['statut'] ?? null), true)) {
            $errors['statut'] = 'Ce changement de statut n\'est pas autorisé.';
        }

        $d = DateTime::createFromFormat('!Y-m-d', $date);
        if ($date === '') {
            $errors['date_mission'] = 'La date est obligatoire.';
        } elseif ($d === false || $d->format('Y-m-d') !== $date) {
            $errors['date_mission'] = 'Date invalide.';
        } elseif ($date < '2020-01-01') {
            $errors['date_mission'] = 'La date ne peut pas être avant 2020.';
        } elseif ($statut === 'Planifiée' && $date < $today) {
            $errors['date_mission'] = 'Une mission planifiée ne peut pas être dans le passé.';
        } elseif ($statut === 'En cours' && $date !== $today) {
            $errors['statut'] = 'Une mission ne peut être « En cours » que le jour même.';
        } elseif ($statut === 'Terminée' && $date > $today) {
            $errors['statut'] = 'Une mission ne peut pas être « Terminée » avant sa date.';
        }

        if ($zone === '') {
            $errors['zone'] = 'La zone est obligatoire.';
        } elseif (mb_strlen($zone) < 2 || mb_strlen($zone) > 150) {
            $errors['zone'] = 'La zone doit contenir entre 2 et 150 caractères.';
        }

        $surface = null;
        if ($m->getPolygone() !== '') {
            $points = ZoneGeo::lire($m->getPolygone());
            $surface = $points === null ? null : ZoneGeo::surfaceHa($points);
            if ($surface === null || $surface <= 0 || $surface > ZoneGeo::SURFACE_MAX_HA) {
                $errors['polygone'] = 'Zone dessinée invalide (3 à 50 points, 1000 ha maximum).';
                $surface = null;
            }
        }

        // Drone : existence, état, capacités, disponibilité
        $drone = (new DroneController())->getDroneById($m->getIdDrone());
        $active = $statut === 'Planifiée' || $statut === 'En cours';
        if ($drone === null) {
            $errors['id_drone'] = 'Choisissez un drone valide.';
        } elseif ($active && in_array($drone['etat'], ['En maintenance', 'Hors service'], true)) {
            $errors['id_drone'] = 'Ce drone est ' . mb_strtolower($drone['etat']) . ' : impossible de lui assigner une mission.';
        } elseif ($statut !== 'Annulée') {
            if (!in_array($type, explode(',', $drone['types_mission']), true)) {
                $errors['id_drone'] = 'Ce drone ne fait pas ce type de mission.';
            } elseif ($surface !== null && $surface > (float) $drone['surface_max_ha']) {
                $errors['id_drone'] = 'Zone trop grande pour ce drone (maximum ' . (float) $drone['surface_max_ha'] . ' ha).';
            } elseif (!isset($errors['date_mission'])
                && $this->droneReserve($m->getIdDrone(), $date, (int) ($ancien['id_mission'] ?? 0))) {
                $errors['id_drone'] = 'Ce drone est déjà réservé à cette date.';
            }
        }

        if ($m->getIdPlante() !== null) {
            $q = config::getConnexion()->prepare('SELECT COUNT(*) FROM Plante WHERE id_plante = :p AND id_user = :u');
            $q->execute(['p' => $m->getIdPlante(), 'u' => $m->getIdUser()]);
            if ((int) $q->fetchColumn() === 0) {
                $errors['id_plante'] = 'Cette plante n\'appartient pas à cet agriculteur.';
            }
        }
        return $errors;
    }

    // Anti-conflit : un drone ne fait qu'une mission (non annulée) par jour
    public function droneReserve(int $idDrone, string $date, int $excludeId = 0): bool
    {
        $q = config::getConnexion()->prepare(
            "SELECT COUNT(*) FROM MissionDrone
             WHERE id_drone = :d AND date_mission = :date AND statut <> 'Annulée' AND id_mission <> :id"
        );
        $q->execute(['d' => $idDrone, 'date' => $date, 'id' => $excludeId]);
        return (int) $q->fetchColumn() > 0;
    }

    // Valide puis ajoute ($id = null) ou modifie. Retourne les erreurs (vide = enregistré).
    // La ligne du drone est verrouillée : deux réservations simultanées ne peuvent pas passer toutes les deux.
    public function enregistrer(MissionDrone $m, ?int $id, bool $estAdmin): array
    {
        $ancien = $id === null ? null : $this->getMissionById($id);
        $colonnes = $this->calculs($m, $ancien); // avant la transaction : l'appel météo peut durer

        $pdo = config::getConnexion();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id_drone FROM Drone WHERE id_drone = :id FOR UPDATE');
            $lock->execute(['id' => $m->getIdDrone()]);
            $errors = $this->validate($m, $ancien, $estAdmin);
            if ($errors !== []) {
                $pdo->rollBack();
                return $errors;
            }
            $valeurs = [
                'id_user' => $m->getIdUser(), 'id_drone' => $m->getIdDrone(), 'date_mission' => $m->getDateMission(),
                'zone' => $m->getZone(), 'statut' => $m->getStatut(), 'type_mission' => $m->getTypeMission(),
                'id_plante' => $m->getIdPlante(),
            ] + $colonnes;
            // les noms de colonnes viennent du code, jamais du formulaire
            if ($id === null) {
                $valeurs['code_qr'] = bin2hex(random_bytes(8));
                $noms = array_keys($valeurs);
                $sql = 'INSERT INTO MissionDrone (' . implode(', ', $noms) . ') VALUES (:' . implode(', :', $noms) . ')';
            } else {
                $set = implode(', ', array_map(fn ($n) => "$n = :$n", array_keys($valeurs)));
                $sql = "UPDATE MissionDrone SET $set WHERE id_mission = :id_mission";
                $valeurs['id_mission'] = $id;
            }
            $pdo->prepare($sql)->execute($valeurs);
            $this->syncDroneEtat($m->getIdDrone());
            if ($ancien !== null && (int) $ancien['id_drone'] !== $m->getIdDrone()) {
                $this->syncDroneEtat((int) $ancien['id_drone']); // la mission a changé de drone
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return [];
    }

    // Surface, durée, centre et météo calculés côté serveur (jamais repris du formulaire)
    private function calculs(MissionDrone $m, ?array $ancien): array
    {
        $vide = ['polygone' => null, 'surface_ha' => null, 'duree_min' => null, 'latitude' => null,
                 'longitude' => null, 'meteo_avis' => null, 'meteo_resume' => null];
        $points = ZoneGeo::lire($m->getPolygone());
        if ($points === null) {
            return $vide;
        }
        $surface = ZoneGeo::surfaceHa($points);
        if ($surface > ZoneGeo::SURFACE_MAX_HA) {
            return $vide; // refusée ensuite par validate()
        }
        [$lat, $lng] = ZoneGeo::centre($points);
        $meteo = Meteo::prevision($lat, $lng, $m->getDateMission(), $m->getTypeMission());
        // Pas de prévision (date passée, API en panne) : on garde l'ancienne si rien n'a changé
        $inchange = $ancien !== null && $ancien['date_mission'] === $m->getDateMission()
            && $ancien['type_mission'] === $m->getTypeMission()
            && $ancien['latitude'] !== null && (float) $ancien['latitude'] === $lat && (float) $ancien['longitude'] === $lng;
        return [
            'polygone' => json_encode($points), 'surface_ha' => $surface,
            'duree_min' => ZoneGeo::dureeMin($surface, $m->getTypeMission()),
            'latitude' => $lat, 'longitude' => $lng,
            'meteo_avis' => $meteo['avis'] ?? ($inchange ? $ancien['meteo_avis'] : null),
            'meteo_resume' => $meteo['resume'] ?? ($inchange ? $ancien['meteo_resume'] : null),
        ];
    }

    // ---------- CRUD ----------

    // Liste avec JOIN User + Drone. Recherche (zone, drone, agriculteur) + filtre statut + filtre drone.
    // $idUser > 0 : seulement les missions de cet agriculteur (Front Office)
    public function listMissions(string $q = '', string $statut = '', int $idDrone = 0, int $idUser = 0): array
    {
        $sql = 'SELECT m.id_mission, m.date_mission, m.zone, m.statut, m.type_mission, m.surface_ha, m.duree_min,
                       m.meteo_avis, m.id_traitement, m.id_plante,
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
    // sinon "En maintenance" si le seuil de révision est atteint, sinon "Disponible".
    // Un drone déjà "En maintenance" / "Hors service" n'est jamais modifié.
    public function syncDroneEtat(int $idDrone): void
    {
        $pdo = config::getConnexion();
        $drone = (new DroneController())->getDroneById($idDrone);
        if ($drone === null || !in_array($drone['etat'], ['Disponible', 'En mission'], true)) {
            return;
        }
        $q = $pdo->prepare("SELECT COUNT(*) FROM MissionDrone WHERE id_drone = :id AND statut = 'En cours'");
        $q->execute(['id' => $idDrone]);
        if ((int) $q->fetchColumn() > 0) {
            $etat = 'En mission';
        } else {
            $etat = (int) $drone['vols'] >= (int) $drone['seuil_revision'] ? 'En maintenance' : 'Disponible';
        }
        $pdo->prepare('UPDATE Drone SET etat = :etat WHERE id_drone = :id')->execute(['etat' => $etat, 'id' => $idDrone]);
    }

    // ---------- Calendrier, rapport, statistiques ----------

    // Missions non annulées d'un mois (format AAAA-MM), toutes les personnes (disponibilité)
    public function missionsDuMois(string $mois): array
    {
        $q = config::getConnexion()->prepare(
            "SELECT m.id_mission, m.id_user, m.date_mission, m.zone, m.statut, d.nom_drone, u.nom, u.prenom
             FROM MissionDrone m JOIN Drone d ON d.id_drone = m.id_drone JOIN User u ON u.id_user = m.id_user
             WHERE m.statut <> 'Annulée' AND m.date_mission >= :debut AND m.date_mission < :debut2 + INTERVAL 1 MONTH
             ORDER BY m.date_mission, d.nom_drone"
        );
        $q->execute(['debut' => $mois . '-01', 'debut2' => $mois . '-01']);
        return $q->fetchAll();
    }

    // Mission complète pour le rapport ; $idUser > 0 limite à son propriétaire
    public function getDetail(int $id, int $idUser = 0): ?array
    {
        $sql = 'SELECT m.*, d.nom_drone, d.modele, u.nom, u.prenom, u.email, p.nom AS nom_plante
                FROM MissionDrone m
                JOIN Drone d ON d.id_drone = m.id_drone
                JOIN User u ON u.id_user = m.id_user
                LEFT JOIN Plante p ON p.id_plante = m.id_plante
                WHERE m.id_mission = :id';
        $params = ['id' => $id];
        if ($idUser > 0) {
            $sql .= ' AND m.id_user = :moi';
            $params['moi'] = $idUser;
        }
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetch() ?: null;
    }

    // Vérification d'un rapport PDF par son code ; $idUser > 0 limite à son propriétaire
    public function getIdParCode(string $code, int $idUser = 0): ?int
    {
        if (!preg_match('/^[0-9a-f]{16}$/', $code)) {
            return null;
        }
        $sql = 'SELECT id_mission FROM MissionDrone WHERE code_qr = :code' . ($idUser > 0 ? ' AND id_user = :moi' : '');
        $q = config::getConnexion()->prepare($sql);
        $q->execute($idUser > 0 ? ['code' => $code, 'moi' => $idUser] : ['code' => $code]);
        $id = $q->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function statistiques(): array
    {
        $pdo = config::getConnexion();
        $paires = fn (string $sql) => $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);

        $mois = [];
        $premier = new DateTime('first day of this month');
        $premier->modify('-11 months');
        for ($i = 0; $i < 12; $i++) {
            $mois[$premier->format('Y-m')] = 0;
            $premier->modify('+1 month');
        }
        $lignes = $paires("SELECT DATE_FORMAT(date_mission, '%Y-%m') AS m, COUNT(*) FROM MissionDrone GROUP BY m");
        foreach ($mois as $cle => $v) {
            $mois[$cle] = (int) ($lignes[$cle] ?? 0);
        }
        $statuts = array_fill_keys(self::STATUTS, 0);
        foreach ($paires('SELECT statut, COUNT(*) FROM MissionDrone GROUP BY statut') as $s => $n) {
            $statuts[$s] = (int) $n;
        }
        $total = array_sum($statuts);
        return [
            'total' => $total,
            'taux_annulation' => $total === 0 ? 0 : round($statuts['Annulée'] * 100 / $total, 1),
            'surface' => (float) $pdo->query("SELECT COALESCE(SUM(surface_ha), 0) FROM MissionDrone WHERE statut = 'Terminée'")->fetchColumn(),
            'mois' => $mois,
            'statuts' => $statuts,
            'drones' => array_map('intval', $paires("SELECT d.nom_drone, COUNT(m.id_mission) FROM Drone d
                LEFT JOIN MissionDrone m ON m.id_drone = d.id_drone AND m.statut <> 'Annulée'
                GROUP BY d.id_drone, d.nom_drone ORDER BY COUNT(m.id_mission) DESC, d.nom_drone")),
            'types' => array_map('intval', $paires('SELECT type_mission, COUNT(*) FROM MissionDrone GROUP BY type_mission')),
        ];
    }

    // ---------- Lien avec le module Plantes ----------

    // Problème détecté pendant une mission terminée : crée un traitement planifié sur la plante surveillée.
    // Retourne les erreurs (vide = créé).
    public function creerTraitement(int $idMission, int $idUser, string $description, string $date): array
    {
        $m = $this->getMissionById($idMission, $idUser);
        if ($m === null || $m['statut'] !== 'Terminée' || $m['id_plante'] === null || $m['id_traitement'] !== null) {
            return ['general' => 'Cette mission ne permet pas de créer un traitement.'];
        }
        $plantes = new PlanteController();
        $errors = $plantes->validateTraitement(
            ['id_plante' => $m['id_plante'], 'description' => $description, 'date_traitement' => $date, 'statut' => 'planifie'],
            $idUser
        );
        if ($errors !== []) {
            return $errors;
        }
        $pdo = config::getConnexion();
        $pdo->beginTransaction();
        try {
            $plantes->addTraitement(new Traitement(null, (int) $m['id_plante'], $description, $date, 'planifie'));
            $q = $pdo->prepare('UPDATE MissionDrone SET id_traitement = :t WHERE id_mission = :m AND id_traitement IS NULL');
            $q->execute(['t' => (int) $pdo->lastInsertId(), 'm' => $idMission]);
            if ($q->rowCount() !== 1) {
                $pdo->rollBack();
                return ['general' => 'Un traitement existe déjà pour cette mission.'];
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return [];
    }

    // Plantes proposées dans le formulaire ($idUser = 0 : toutes, pour l'admin)
    public function listPlantesForSelect(int $idUser = 0): array
    {
        $sql = 'SELECT p.id_plante, p.nom, u.prenom, u.nom AS nom_user FROM Plante p JOIN User u ON u.id_user = p.id_user';
        if ($idUser > 0) {
            $sql .= ' WHERE p.id_user = :u';
        }
        $q = config::getConnexion()->prepare($sql . ' ORDER BY u.nom, p.nom');
        $q->execute($idUser > 0 ? ['u' => $idUser] : []);
        return $q->fetchAll();
    }

    // Pour les listes déroulantes du formulaire
    public function listUsersForSelect(): array
    {
        return config::getConnexion()->query('SELECT id_user, nom, prenom FROM User ORDER BY nom, prenom')->fetchAll();
    }
}
