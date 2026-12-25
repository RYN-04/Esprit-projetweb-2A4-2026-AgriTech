<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/User.php';

// All SQL queries for the "User" table (prepared statements only)
class UserController
{
    // Add a user. The password is hashed here, never stored in plain text.
    public function addUser(User $user): void
    {
        $sql = 'INSERT INTO User (nom, prenom, email, password, role, statut, face_descriptor)
                VALUES (:nom, :prenom, :email, :password, :role, :statut, :face)';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'nom'      => $user->getNom(),
            'prenom'   => $user->getPrenom(),
            'email'    => $user->getEmail(),
            'password' => password_hash($user->getPassword(), PASSWORD_DEFAULT),
            'role'     => $user->getRole(),
            'statut'   => $user->getStatut(),
            'face'     => $user->getFaceDescriptor(),
        ]);
    }

    // List all users
    public function listUsers(): array
    {
        $sql = 'SELECT id_user, nom, prenom, email, role, statut FROM User ORDER BY nom, prenom';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute();
        return $query->fetchAll();
    }

    // Search users by email (partial match, case-insensitive)
    public function searchUsersByEmail(string $email): array
    {
        $sql = 'SELECT id_user, nom, prenom, email, role, statut FROM User
                WHERE email LIKE :email ORDER BY nom, prenom';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['email' => '%' . addcslashes($email, '%_\\') . '%']);
        return $query->fetchAll();
    }

    // List users with optional search (nom / prénom / email), role filter, status filter and sort.
    // The sort column and direction come from a whitelist (never put user input in ORDER BY).
    // Archived accounts are hidden, except with $statut = 'archive'. nb_contrats: RM25 (contracts as buyer or seller).
    // a_des_points: RM32 (history of points, or reservation holding points).
    public function listUsersFiltered(string $q, string $role, string $statut, string $sort, string $dir): array
    {
        $columns = ['nom' => 'nom', 'prenom' => 'prenom', 'email' => 'email', 'role' => 'role', 'statut' => 'statut'];
        $orderBy = 'nom ASC, prenom ASC';
        if (isset($columns[$sort])) {
            $direction = ($dir === 'desc') ? 'DESC' : 'ASC';
            $orderBy = $columns[$sort] . ' ' . $direction . ', nom ASC, prenom ASC';
        }

        $where = [$statut === 'archive' ? 'archive = 1' : 'archive = 0'];
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(nom LIKE :q1 OR prenom LIKE :q2 OR email LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if ($role === 'admin' || $role === 'agriculteur') {
            $where[] = 'role = :role';
            $params['role'] = $role;
        }
        if ($statut === 'actif' || $statut === 'inactif') {
            $where[] = 'statut = :statut';
            $params['statut'] = $statut;
        }

        $sql = "SELECT id_user, nom, prenom, email, role, statut, archive,
                       (SELECT COUNT(*) FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel
                        WHERE (c.id_user = User.id_user OR m.id_user = User.id_user) AND c.statut IN ('confirmee', 'terminee')) AS nb_contrats,
                       (EXISTS (SELECT 1 FROM MouvementSolde s WHERE s.id_user = User.id_user)
                        OR EXISTS (SELECT 1 FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel
                                   WHERE c.paiement = 'bloque' AND m.id_user = User.id_user)) AS a_des_points
                FROM User"
             . ' WHERE ' . implode(' AND ', $where)
             . ' ORDER BY ' . $orderBy;
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // Enable / disable an account ('actif' or 'inactif')
    public function updateStatut(int $id, string $statut): void
    {
        $sql = 'UPDATE User SET statut = :statut WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['statut' => $statut, 'id' => $id]);
    }

    // Archive an account: disabled and hidden from the list, nothing is deleted.
    // Restored accounts stay disabled: the admin enables them with « Activer ».
    public function archiverUser(int $id, bool $archiver): void
    {
        $sql = $archiver ? "UPDATE User SET archive = 1, statut = 'inactif' WHERE id_user = :id" : 'UPDATE User SET archive = 0 WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['id' => $id]);
    }

    // One user by id (returns null if not found)
    public function getUserById(int $id): ?array
    {
        $sql = 'SELECT * FROM User WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['id' => $id]);
        $user = $query->fetch();
        return $user ?: null;
    }

    // One user by email (used by the login)
    public function getUserByEmail(string $email): ?array
    {
        $sql = 'SELECT * FROM User WHERE email = :email';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['email' => $email]);
        $user = $query->fetch();
        return $user ?: null;
    }

    // true if the email is already used (optionally ignoring one user, for the edit form)
    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM User WHERE email = :email AND id_user <> :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['email' => $email, 'id' => $exceptId ?? 0]);
        return (int) $query->fetchColumn() > 0;
    }

    // Update a user's information (not the password)
    public function updateUser(User $user, int $id): void
    {
        $sql = 'UPDATE User
                SET nom = :nom, prenom = :prenom, email = :email, role = :role, statut = :statut
                WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'nom'    => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'email'  => $user->getEmail(),
            'role'   => $user->getRole(),
            'statut' => $user->getStatut(),
            'id'     => $id,
        ]);
    }

    // Delete a user (their data is deleted too: ON DELETE CASCADE)
    public function deleteUser(int $id): void
    {
        $user = $this->getUserById($id);
        $sql = 'DELETE FROM User WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['id' => $id]);
        if ($user !== null) {
            $this->deletePhotoFile($user['photo'] ?? null);
        }
    }

    // ---------- Profile picture ----------

    private const AVATAR_MAX_SIZE = 2097152; // 2 Mo
    private const AVATAR_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private function avatarDir(): string
    {
        return __DIR__ . '/../Views/uploads/avatars/';
    }

    private function deletePhotoFile(?string $file): void
    {
        if ($file === null || $file === '') {
            return;
        }
        $path = $this->avatarDir() . basename($file); // basename : pas de ../
        if (is_file($path)) {
            @unlink($path);
        }
    }

    // Validates and stores a new profile picture. Returns '' on success, otherwise the error message.
    public function changePhoto(int $id, array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Choisissez une image.';
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            || ($file['size'] ?? 0) > self::AVATAR_MAX_SIZE) {
            return "L'image est trop lourde (2 Mo maximum).";
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return "Le téléchargement a échoué. Réessayez.";
        }

        // Vrai type MIME lu dans le fichier (le nom et le type envoyés par le navigateur ne sont pas fiables)
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::AVATAR_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return 'Format non accepté (JPG, PNG ou WebP uniquement).';
        }

        if (!is_dir($this->avatarDir()) && !@mkdir($this->avatarDir(), 0755, true)) {
            error_log('AgriTech - impossible de creer ' . $this->avatarDir());
            return "Impossible d'enregistrer l'image.";
        }
        $name = 'u' . $id . '_' . bin2hex(random_bytes(8)) . '.' . self::AVATAR_TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $this->avatarDir() . $name)) {
            error_log('AgriTech - move_uploaded_file a echoue pour ' . $name);
            return "Impossible d'enregistrer l'image.";
        }

        $user = $this->getUserById($id);
        $this->setPhoto($id, $name);
        $this->deletePhotoFile($user['photo'] ?? null); // on remplace l'ancienne
        return '';
    }

    // Removes the profile picture (file + database)
    public function removePhoto(int $id): void
    {
        $user = $this->getUserById($id);
        $this->setPhoto($id, null);
        $this->deletePhotoFile($user['photo'] ?? null);
    }

    private function setPhoto(int $id, ?string $name): void
    {
        $sql = 'UPDATE User SET photo = :photo WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['photo' => $name, 'id' => $id]);
    }

    // Change a user's password (hashed here, never stored in plain text)
    public function updatePassword(int $id, string $newPassword): void
    {
        $sql = 'UPDATE User SET password = :password WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id'       => $id,
        ]);
    }

    // Number of administrators (used to protect the last admin)
    public function countAdmins(): int
    {
        $sql = "SELECT COUNT(*) FROM User WHERE role = 'admin'";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute();
        return (int) $query->fetchColumn();
    }

    // ---------- Face ID ----------
    // The browser (face-api.js) turns a face into 128 numbers; only these numbers are stored, never the picture.
    // Two descriptors of the same person are close (small Euclidean distance).

    public const FACE_MATCH_DISTANCE = 0.5;  // below = same person
    public const FACE_MARGIN = 0.08;         // the best match must beat the second one by this much

    // Reads the descriptor sent by a form. Returns the 128 numbers, or null if the data is not valid.
    public function parseFaceDescriptor(string $json): ?array
    {
        if ($json === '' || strlen($json) > 8000) {
            return null;
        }
        $data = json_decode($json, true);
        if (!is_array($data) || count($data) !== 128) {
            return null;
        }
        $values = [];
        foreach ($data as $n) {
            if (!is_int($n) && !is_float($n) || !is_finite((float) $n) || abs((float) $n) > 5) {
                return null;
            }
            $values[] = round((float) $n, 6);
        }
        return $values;
    }

    private function faceDistance(array $a, array $b): float
    {
        $sum = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $d = $a[$i] - $b[$i];
            $sum += $d * $d;
        }
        return sqrt($sum);
    }

    // Closest enrolled user to this face: ['user' => row, 'distance' => float, 'second' => ?float], or null
    private function nearestFace(array $descriptor, ?int $exceptId = null): ?array
    {
        $db = config::getConnexion();
        $query = $db->prepare('SELECT id_user, face_descriptor FROM User WHERE face_descriptor IS NOT NULL AND id_user <> :id');
        $query->execute(['id' => $exceptId ?? 0]);

        $best = null;
        $bestDist = INF;
        $second = INF;
        foreach ($query->fetchAll() as $row) {
            $stored = json_decode((string) $row['face_descriptor'], true);
            if (!is_array($stored) || count($stored) !== 128) {
                continue;
            }
            $dist = $this->faceDistance($descriptor, $stored);
            if ($dist < $bestDist) {
                $second = $bestDist;
                $bestDist = $dist;
                $best = (int) $row['id_user'];
            } elseif ($dist < $second) {
                $second = $dist;
            }
        }
        return $best === null ? null : ['id' => $best, 'distance' => $bestDist, 'second' => is_finite($second) ? $second : null];
    }

    // Face ID login: the user whose stored face matches, or null (no match / ambiguous)
    public function findUserByFace(array $descriptor): ?array
    {
        $near = $this->nearestFace($descriptor);
        if ($near === null || $near['distance'] > self::FACE_MATCH_DISTANCE) {
            return null;
        }
        if ($near['second'] !== null && $near['second'] - $near['distance'] < self::FACE_MARGIN) {
            return null; // two people look alike: refuse rather than guess
        }
        return $this->getUserById($near['id']);
    }

    // true if this face already belongs to another account
    public function faceExists(array $descriptor, ?int $exceptId = null): bool
    {
        $near = $this->nearestFace($descriptor, $exceptId);
        return $near !== null && $near['distance'] <= self::FACE_MATCH_DISTANCE;
    }

    // Saves (or replaces) the face of a user
    public function setFaceDescriptor(int $id, array $descriptor): void
    {
        $sql = 'UPDATE User SET face_descriptor = :face WHERE id_user = :id';
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute(['face' => json_encode($descriptor), 'id' => $id]);
    }
}
