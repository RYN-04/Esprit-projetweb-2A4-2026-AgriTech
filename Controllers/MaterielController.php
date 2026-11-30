<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Materiel.php';
require_once __DIR__ . '/CategorieMaterielController.php';

// SQL queries + validation for the Materiel table (joined with CategorieMateriel and User).
// Farmer: only their own items (the owner is in every WHERE). Admin: every item, owner never changed on edit.
// Prepared statements only. validate() returns [field => message] (empty array = valid).
class MaterielController
{
    // RM3: allowed values for "etat"
    public const ETATS = ['Neuf', 'Bon état', 'Usé', 'En panne', 'En réparation'];
    public const NOM_MIN = 2;
    public const NOM_MAX = 150;           // VARCHAR(150)
    public const DATE_MIN = '1950-01-01'; // RM4: oldest accepted purchase date

    // Sortable columns: URL key => SQL column (never put user input in ORDER BY)
    private const SORT_COLUMNS = [
        'nom'              => 'm.nom',
        'categorie'        => 'c.nom_categorie',
        // condition order (best to worst), not alphabetical — fixed SQL, no user input
        'etat'             => "FIELD(m.etat, 'Neuf', 'Bon état', 'Usé', 'En réparation', 'En panne')",
        'date_acquisition' => 'm.date_acquisition',
        'proprietaire'     => 'u.nom',
    ];

    // ===============================================================
    // Validation (same rules as Views/materiel/materiel.js, form "materiel")
    // ===============================================================

    // true if $date is a real 'YYYY-MM-DD' date
    public function isValidDate(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    // $idOwner = owner of the item (session for a farmer, existing owner on an admin edit).
    // $excludeId = id of the item being edited.
    public function validate(int $idOwner, string $nom, int $idCategorie, string $etat, string $date, ?int $excludeId = null): array
    {
        $errors = [];

        $length = mb_strlen($nom);
        if ($nom === '') {
            $errors['nom'] = 'Le nom du matériel est obligatoire.';
        } elseif ($length < self::NOM_MIN || $length > self::NOM_MAX) {
            $errors['nom'] = 'Le nom doit contenir entre ' . self::NOM_MIN . ' et ' . self::NOM_MAX . ' caractères.';
        } elseif (!preg_match("/^[\\p{L}\\p{N} '\\-&,.()\\/]+$/u", $nom)) {
            $errors['nom'] = 'Le nom contient des caractères non autorisés.';
        }

        // The category must exist (foreign key)
        $categorieOk = $idCategorie > 0 && (new CategorieMaterielController())->getCategorieById($idCategorie) !== null;
        if (!$categorieOk) {
            $errors['id_categorie'] = 'Choisissez une catégorie valide.';
        }

        if (!in_array($etat, self::ETATS, true)) {
            $errors['etat'] = 'Choisissez un état valide.';
        }

        if ($date === '') {
            $errors['date_acquisition'] = "La date d'acquisition est obligatoire.";
        } elseif (!$this->isValidDate($date)) {
            $errors['date_acquisition'] = 'Date invalide.';
        } elseif ($date > date('Y-m-d')) {
            $errors['date_acquisition'] = "La date d'acquisition ne peut pas être dans le futur.";
        } elseif ($date < self::DATE_MIN) {
            $errors['date_acquisition'] = "La date d'acquisition doit être après le 01/01/1950.";
        }

        // RM5: no two items with the same name in the same category for the same owner
        if (!isset($errors['nom']) && $categorieOk && $this->nameExistsForUser($idOwner, $idCategorie, $nom, $excludeId)) {
            $errors['nom'] = 'Ce propriétaire a déjà un matériel portant ce nom dans cette catégorie.';
        }
        return $errors;
    }

    public function nameExistsForUser(int $idUser, int $idCategorie, string $nom, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM Materiel
                WHERE id_user = :user AND id_categorie = :cat AND LOWER(TRIM(nom)) = LOWER(TRIM(:nom))';
        $params = ['user' => $idUser, 'cat' => $idCategorie, 'nom' => $nom];
        if ($excludeId !== null) {
            $sql .= ' AND id_materiel <> :id';
            $params['id'] = $excludeId;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    // ===============================================================
    // Read (JOIN CategorieMateriel + User)
    // ===============================================================

    // WHERE clause shared by the lists and the stats. Invalid filter values are ignored.
    // $filters keys: q (name search), id_categorie, etat, id_user (admin only)
    private function buildWhere(?int $idUser, array $filters): array
    {
        $where = [];
        $params = [];
        if ($idUser !== null) {
            $where[] = 'm.id_user = :moi';
            $params['moi'] = $idUser;
        } elseif ((int) ($filters['id_user'] ?? 0) > 0) {
            $where[] = 'm.id_user = :owner';
            $params['owner'] = (int) $filters['id_user'];
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = 'm.nom LIKE :q';
            $params['q'] = '%' . $q . '%';
        }
        $idCategorie = (int) ($filters['id_categorie'] ?? 0);
        if ($idCategorie > 0) {
            $where[] = 'm.id_categorie = :cat';
            $params['cat'] = $idCategorie;
        }
        $etat = (string) ($filters['etat'] ?? '');
        if (in_array($etat, self::ETATS, true)) {
            $where[] = 'm.etat = :etat';
            $params['etat'] = $etat;
        }
        return [count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    // $idUser = null: every item (admin). Otherwise only this farmer's items.
    public function listMateriels(?int $idUser = null, array $filters = [], string $sort = '', string $dir = 'asc'): array
    {
        $orderBy = 'm.nom ASC, m.id_materiel ASC';
        if (isset(self::SORT_COLUMNS[$sort])) {
            $orderBy = self::SORT_COLUMNS[$sort] . ' ' . ($dir === 'desc' ? 'DESC' : 'ASC') . ', m.id_materiel ASC';
        }
        [$where, $params] = $this->buildWhere($idUser, $filters);
        $sql = 'SELECT m.id_materiel, m.id_user, m.id_categorie, m.nom, m.etat, m.date_acquisition,
                       c.nom_categorie, u.nom AS nom_user, u.prenom AS prenom_user, u.email AS email_user
                FROM Materiel m
                JOIN CategorieMateriel c ON c.id_categorie = m.id_categorie
                JOIN User u ON u.id_user = m.id_user'
             . $where . ' ORDER BY ' . $orderBy;
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // RM8: counters for the selection: ['total' => n, 'en_panne' => n, 'en_reparation' => n]
    public function getStats(?int $idUser = null, array $filters = []): array
    {
        [$where, $params] = $this->buildWhere($idUser, $filters);
        $sql = 'SELECT COUNT(*) AS total,
                       COALESCE(SUM(m.etat = \'En panne\'), 0) AS en_panne,
                       COALESCE(SUM(m.etat = \'En réparation\'), 0) AS en_reparation
                FROM Materiel m' . $where;
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        $row = $query->fetch() ?: [];
        return [
            'total'         => (int) ($row['total'] ?? 0),
            'en_panne'      => (int) ($row['en_panne'] ?? 0),
            'en_reparation' => (int) ($row['en_reparation'] ?? 0),
        ];
    }

    // Users who own at least one item (admin owner filter)
    public function listOwners(): array
    {
        $sql = 'SELECT DISTINCT u.id_user, u.nom, u.prenom
                FROM User u JOIN Materiel m ON m.id_user = u.id_user
                ORDER BY u.nom, u.prenom';
        $query = config::getConnexion()->prepare($sql);
        $query->execute();
        return $query->fetchAll();
    }

    // One item with its category and owner (admin)
    public function getMaterielById(int $id): ?array
    {
        $sql = 'SELECT m.*, c.nom_categorie, u.nom AS nom_user, u.prenom AS prenom_user
                FROM Materiel m
                JOIN CategorieMateriel c ON c.id_categorie = m.id_categorie
                JOIN User u ON u.id_user = m.id_user
                WHERE m.id_materiel = :id';
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // RM6: one item only if it belongs to this user (null otherwise, even if the id exists)
    public function getMaterielForUser(int $id, int $idUser): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM Materiel WHERE id_materiel = :id AND id_user = :moi');
        $query->execute(['id' => $id, 'moi' => $idUser]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // ===============================================================
    // Create / Update / Delete
    // ===============================================================

    public function addMateriel(Materiel $materiel): void
    {
        $sql = 'INSERT INTO Materiel (id_user, id_categorie, nom, etat, date_acquisition)
                VALUES (:user, :cat, :nom, :etat, :date)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'user' => $materiel->getIdUser(),
            'cat'  => $materiel->getIdCategorie(),
            'nom'  => $materiel->getNom(),
            'etat' => $materiel->getEtat(),
            'date' => $materiel->getDateAcquisition(),
        ]);
    }

    // The owner is never updated. $owner = id: farmer (only their item) — null: admin (any item).
    // Returns false if nothing matched.
    public function updateMateriel(Materiel $materiel, int $id, ?int $owner = null): bool
    {
        $exists = $owner === null ? $this->getMaterielById($id) !== null : $this->getMaterielForUser($id, $owner) !== null;
        if (!$exists) {
            return false;
        }
        $sql = 'UPDATE Materiel SET id_categorie = :cat, nom = :nom, etat = :etat, date_acquisition = :date
                WHERE id_materiel = :id';
        $params = [
            'cat'  => $materiel->getIdCategorie(),
            'nom'  => $materiel->getNom(),
            'etat' => $materiel->getEtat(),
            'date' => $materiel->getDateAcquisition(),
            'id'   => $id,
        ];
        if ($owner !== null) {
            $sql .= ' AND id_user = :moi';
            $params['moi'] = $owner;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return true;
    }

    // $owner as in updateMateriel. false = nothing deleted (not found or not yours)
    public function deleteMateriel(int $id, ?int $owner = null): bool
    {
        $sql = 'DELETE FROM Materiel WHERE id_materiel = :id';
        $params = ['id' => $id];
        if ($owner !== null) {
            $sql .= ' AND id_user = :moi';
            $params['moi'] = $owner;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->rowCount() > 0;
    }
}
