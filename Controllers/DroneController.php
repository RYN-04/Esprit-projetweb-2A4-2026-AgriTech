<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Drone.php';

// Requêtes SQL + validation pour la table Drone (gérée par l'admin).
// validate() retourne [champ => message] (tableau vide = valide).
class DroneController
{
    public const ETATS = ['Disponible', 'En mission', 'En maintenance', 'Hors service'];

    public const TYPES_MISSION = ['Surveillance', 'Cartographie', 'Pulvérisation'];

    public const TYPES_USAGE = ['Surveillance', 'Pulvérisation', 'Cartographie', 'Semis'];

    private const PHOTO_MAX = 2097152; // 2 Mo
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const PHOTO_DIR = __DIR__ . '/../Views/uploads/drones/';

    public function validateFiche(string $usage, string $description): array
    {
        $errors = [];
        if (!in_array($usage, self::TYPES_USAGE, true)) {
            $errors['type_usage'] = 'Choisissez un type d\'usage.';
        }
        if (mb_strlen($description) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }
        return $errors;
    }

    // Retourne '' si aucun fichier n'est envoyé ou s'il est valide, sinon le message d'erreur
    public function verifierPhoto(array $file): string
    {
        $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > self::PHOTO_MAX) {
            return 'L\'image est trop lourde (2 Mo maximum).';
        }
        if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return 'Le téléchargement a échoué. Réessayez.';
        }
        // Vrai type lu dans le fichier : le nom envoyé par le navigateur n'est pas fiable
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return 'Format non accepté (JPG, PNG ou WebP uniquement).';
        }
        return '';
    }

    // Ajoute ou remplace la photo (fichier déjà vérifié), ou la retire si $retirer
    public function changerPhoto(int $id, array $file, bool $retirer = false): bool
    {
        $envoi = ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        if (!$envoi && !$retirer) {
            return true;
        }
        $nom = null;
        if ($envoi) {
            if (!is_dir(self::PHOTO_DIR) && !@mkdir(self::PHOTO_DIR, 0755, true)) {
                return false;
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $nom = 'd' . $id . '_' . bin2hex(random_bytes(8)) . '.' . self::PHOTO_TYPES[$mime];
            if (!move_uploaded_file($file['tmp_name'], self::PHOTO_DIR . $nom)) {
                return false;
            }
        }
        $ancienne = $this->getDroneById($id)['photo'] ?? null;
        config::getConnexion()->prepare('UPDATE Drone SET photo = :photo WHERE id_drone = :id')
            ->execute(['photo' => $nom, 'id' => $id]);
        $this->effacerFichier($ancienne);
        return true;
    }

    private function effacerFichier(?string $nom): void
    {
        if ($nom !== null && $nom !== '' && is_file(self::PHOTO_DIR . basename($nom))) {
            @unlink(self::PHOTO_DIR . basename($nom));
        }
    }

    // Total, disponibles, en mission, indisponibles (maintenance ou hors service)
    public function compteurs(): array
    {
        $n = config::getConnexion()->query('SELECT etat, COUNT(*) FROM Drone GROUP BY etat')->fetchAll(PDO::FETCH_KEY_PAIR);
        return [
            'Total' => (int) array_sum($n),
            'Disponibles' => (int) ($n['Disponible'] ?? 0),
            'En mission' => (int) ($n['En mission'] ?? 0),
            'Indisponibles' => (int) ($n['En maintenance'] ?? 0) + (int) ($n['Hors service'] ?? 0),
        ];
    }

    // Types, surface par mission et seuil de révision (mêmes bornes que le formulaire)
    public function validateCapacites(array $types, string $surface, string $seuil): array
    {
        $errors = [];
        if ($types === [] || array_diff($types, self::TYPES_MISSION) !== []) {
            $errors['types_mission'] = 'Choisissez au moins un type de mission valide.';
        }
        if (!is_numeric($surface) || (float) $surface < 0.5 || (float) $surface > 1000) {
            $errors['surface_max_ha'] = 'La surface doit être entre 0,5 et 1000 ha.';
        }
        if (!ctype_digit($seuil) || (int) $seuil < 1 || (int) $seuil > 500) {
            $errors['seuil_revision'] = 'Le seuil doit être un entier entre 1 et 500.';
        }
        return $errors;
    }

    // Missions terminées depuis la dernière révision
    private const SQL_VOLS = "GREATEST(0, CAST((SELECT COUNT(*) FROM MissionDrone t WHERE t.id_drone = d.id_drone AND t.statut = 'Terminée') AS SIGNED) - CAST(d.vols_revision AS SIGNED))";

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
    public function listDrones(string $q = '', string $etat = '', string $usage = ''): array
    {
        $sql = 'SELECT d.id_drone, d.nom_drone, d.modele, d.etat, d.types_mission, d.surface_max_ha, d.seuil_revision,
                       d.type_usage, d.description, d.photo,
                       ' . self::SQL_VOLS . ' AS vols, COUNT(m.id_mission) AS nb_missions
                FROM Drone d
                LEFT JOIN MissionDrone m ON m.id_drone = d.id_drone
                WHERE (d.nom_drone LIKE :q OR d.modele LIKE :q2)';
        $params = ['q' => '%' . addcslashes($q, '%_\\') . '%', 'q2' => '%' . addcslashes($q, '%_\\') . '%'];
        if (in_array($etat, self::ETATS, true)) {
            $sql .= ' AND d.etat = :etat';
            $params['etat'] = $etat;
        }
        if (in_array($usage, self::TYPES_USAGE, true)) {
            $sql .= ' AND d.type_usage = :usage';
            $params['usage'] = $usage;
        }
        $sql .= ' GROUP BY d.id_drone, d.nom_drone, d.modele, d.etat, d.types_mission, d.surface_max_ha,
                           d.seuil_revision, d.vols_revision,
                           d.type_usage, d.description, d.photo ORDER BY d.nom_drone';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function getDroneById(int $id): ?array
    {
        $query = config::getConnexion()->prepare('SELECT d.*, ' . self::SQL_VOLS . ' AS vols FROM Drone d WHERE d.id_drone = :id');
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    public function addDrone(Drone $d): int
    {
        $query = config::getConnexion()->prepare(
            'INSERT INTO Drone (nom_drone, modele, etat, types_mission, surface_max_ha, seuil_revision, type_usage, description)
             VALUES (:nom, :modele, :etat, :types, :surface, :seuil, :usage, :description)'
        );
        $query->execute($this->parametres($d));
        return (int) config::getConnexion()->lastInsertId();
    }

    public function updateDrone(Drone $d, int $id): void
    {
        $query = config::getConnexion()->prepare(
            'UPDATE Drone SET nom_drone = :nom, modele = :modele, etat = :etat, types_mission = :types,
                    surface_max_ha = :surface, seuil_revision = :seuil,
                    type_usage = :usage, description = :description WHERE id_drone = :id'
        );
        $query->execute($this->parametres($d) + ['id' => $id]);
    }

    private function parametres(Drone $d): array
    {
        return [
            'nom' => $d->getNomDrone(), 'modele' => $d->getModele(), 'etat' => $d->getEtat(),
            'types' => implode(',', $d->getTypesMission()), 'surface' => $d->getSurfaceMaxHa(),
            'seuil' => $d->getSeuilRevision(),
            'usage' => $d->getTypeUsage(), 'description' => $d->getDescription() === '' ? null : $d->getDescription(),
        ];
    }

    // Révision faite : le compteur repart de zéro et le drone redevient disponible (sauf hors service)
    public function reviser(int $id): bool
    {
        $drone = $this->getDroneById($id);
        if ($drone === null || $drone['etat'] === 'Hors service') {
            return false;
        }
        $query = config::getConnexion()->prepare(
            "UPDATE Drone SET vols_revision = (SELECT COUNT(*) FROM MissionDrone WHERE id_drone = :a AND statut = 'Terminée'),
                    date_revision = CURDATE(),
                    etat = IF(EXISTS (SELECT 1 FROM MissionDrone WHERE id_drone = :b AND statut = 'En cours'), 'En mission', 'Disponible')
             WHERE id_drone = :c"
        );
        $query->execute(['a' => $id, 'b' => $id, 'c' => $id]);
        return true;
    }

    // Recommandation : drones compatibles, assez grands, libres à la date.
    // Tri : le plus petit drone suffisant d'abord, puis le moins utilisé depuis sa révision.
    public function recommander(string $type, float $surfaceHa, string $date, int $excludeMission = 0): array
    {
        if (!in_array($type, self::TYPES_MISSION, true)) {
            return [];
        }
        $query = config::getConnexion()->prepare(
            'SELECT d.id_drone, d.nom_drone, d.modele, d.surface_max_ha, ' . self::SQL_VOLS . " AS vols
             FROM Drone d
             WHERE d.etat NOT IN ('En maintenance', 'Hors service')
               AND FIND_IN_SET(:type, d.types_mission) > 0
               AND d.surface_max_ha >= :surface
               AND NOT EXISTS (SELECT 1 FROM MissionDrone m WHERE m.id_drone = d.id_drone
                               AND m.date_mission = :date AND m.statut <> 'Annulée' AND m.id_mission <> :id)
             ORDER BY d.surface_max_ha, vols, d.nom_drone LIMIT 3"
        );
        $query->execute(['type' => $type, 'surface' => $surfaceHa, 'date' => $date, 'id' => $excludeMission]);
        return $query->fetchAll();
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
        $drone = $this->getDroneById($id);
        if ($drone === null) {
            return 'introuvable';
        }
        if ($this->countMissions($id) > 0) {
            return 'utilise';
        }
        $query = config::getConnexion()->prepare('DELETE FROM Drone WHERE id_drone = :id');
        $query->execute(['id' => $id]);
        $this->effacerFichier($drone['photo']);
        return 'supprime';
    }
}
