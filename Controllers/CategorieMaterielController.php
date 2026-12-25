<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/CategorieMateriel.php';

// SQL queries + validation for the CategorieMateriel table (managed by the admin only).
// Prepared statements only. validate() returns [field => message] (empty array = valid).
class CategorieMaterielController
{
    public const NOM_MIN = 2;
    public const NOM_MAX = 100;         // VARCHAR(100)
    public const DESCRIPTION_MAX = 255; // VARCHAR(255)

    // ===============================================================
    // Validation (same rules as Views/materiel/materiel.js, form "categorie")
    // ===============================================================

    // $excludeId = id of the category being edited (it may keep its own name)
    public function validate(string $nom, string $description, ?int $excludeId = null): array
    {
        $errors = [];
        $length = mb_strlen($nom);
        if ($nom === '') {
            $errors['nom_categorie'] = 'Le nom de la catégorie est obligatoire.';
        } elseif ($length < self::NOM_MIN || $length > self::NOM_MAX) {
            $errors['nom_categorie'] = 'Le nom doit contenir entre ' . self::NOM_MIN . ' et ' . self::NOM_MAX . ' caractères.';
        } elseif (!preg_match("/^[\\p{L}\\p{N} '\\-&,.()\\/]+$/u", $nom)) {
            $errors['nom_categorie'] = 'Le nom contient des caractères non autorisés.';
        } elseif ($this->nameExists($nom, $excludeId)) {
            // RM1: a category name is unique (case-insensitive)
            $errors['nom_categorie'] = 'Une catégorie porte déjà ce nom.';
        }
        if (mb_strlen($description) > self::DESCRIPTION_MAX) {
            $errors['description'] = 'La description doit contenir au maximum ' . self::DESCRIPTION_MAX . ' caractères.';
        }
        return $errors;
    }

    // true if another category already has this name (comparison ignores case and outer spaces)
    public function nameExists(string $nom, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM CategorieMateriel WHERE LOWER(TRIM(nom_categorie)) = LOWER(TRIM(:nom))';
        $params = ['nom' => $nom];
        if ($excludeId !== null) {
            $sql .= ' AND id_categorie <> :id';
            $params['id'] = $excludeId;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    // ===============================================================
    // CRUD
    // ===============================================================

    // Sortable columns: URL key => SQL expression (never put user input in ORDER BY)
    private const SORT_COLUMNS = [
        'nom'       => 'c.nom_categorie',
        'materiels' => 'nb_materiels',
        'panne'     => 'nb_en_panne',
    ];

    // All categories with the number of equipment items using them (LEFT JOIN: empty categories too).
    // $idUser = null: count every item (admin). Otherwise: count only this farmer's items (archived ones excluded).
    // $q: search in the name and the description. Default order: name A → Z.
    public function listCategories(?int $idUser = null, string $sort = '', string $dir = 'asc', string $q = ''): array
    {
        $join = 'LEFT JOIN Materiel m ON m.id_categorie = c.id_categorie';
        $params = [];
        if ($idUser !== null) {
            $join .= ' AND m.id_user = :moi AND m.archive = 0';
            $params['moi'] = $idUser;
        }
        $where = '';
        $q = trim($q);
        if ($q !== '') {
            $where = ' WHERE c.nom_categorie LIKE :q OR c.description LIKE :q2';
            $params['q'] = '%' . addcslashes($q, '%_\\') . '%';
            $params['q2'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $orderBy = 'c.nom_categorie ASC';
        if (isset(self::SORT_COLUMNS[$sort])) {
            $orderBy = self::SORT_COLUMNS[$sort] . ' ' . ($dir === 'desc' ? 'DESC' : 'ASC') . ', c.nom_categorie ASC';
        }
        $sql = 'SELECT c.id_categorie, c.nom_categorie, c.description, COUNT(m.id_materiel) AS nb_materiels,
                       COALESCE(SUM(m.etat = \'En panne\'), 0) AS nb_en_panne
                FROM CategorieMateriel c ' . $join . $where . '
                GROUP BY c.id_categorie, c.nom_categorie, c.description
                ORDER BY ' . $orderBy;
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function getCategorieById(int $id): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM CategorieMateriel WHERE id_categorie = :id');
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // Number of equipment items in this category (all owners)
    public function countMateriels(int $id): int
    {
        $query = config::getConnexion()->prepare('SELECT COUNT(*) FROM Materiel WHERE id_categorie = :id');
        $query->execute(['id' => $id]);
        return (int) $query->fetchColumn();
    }

    public function addCategorie(CategorieMateriel $categorie): void
    {
        $sql = 'INSERT INTO CategorieMateriel (nom_categorie, description) VALUES (:nom, :description)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'nom'         => $categorie->getNomCategorie(),
            'description' => $categorie->getDescription(),
        ]);
    }

    // false if the category does not exist
    public function updateCategorie(CategorieMateriel $categorie, int $id): bool
    {
        if ($this->getCategorieById($id) === null) {
            return false;
        }
        $sql = 'UPDATE CategorieMateriel SET nom_categorie = :nom, description = :description WHERE id_categorie = :id';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'nom'         => $categorie->getNomCategorie(),
            'description' => $categorie->getDescription(),
            'id'          => $id,
        ]);
        return true;
    }

    // RM2: a category used by equipment cannot be deleted.
    // Returns 'supprimee', 'utilisee' or 'introuvable'.
    public function deleteCategorie(int $id): string
    {
        if ($this->getCategorieById($id) === null) {
            return 'introuvable';
        }
        if ($this->countMateriels($id) > 0) {
            return 'utilisee';
        }
        try {
            $query = config::getConnexion()->prepare('DELETE FROM CategorieMateriel WHERE id_categorie = :id');
            $query->execute(['id' => $id]);
            return $query->rowCount() > 0 ? 'supprimee' : 'introuvable';
        } catch (PDOException $e) {
            // FK RESTRICT: an item was added in the meantime
            if ($e->getCode() === '23000') {
                return 'utilisee';
            }
            throw $e;
        }
    }
}
