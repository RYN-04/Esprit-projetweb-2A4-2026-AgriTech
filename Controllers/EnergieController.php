<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Energie.php';
require_once __DIR__ . '/../Models/CategorieEnergie.php';
require_once __DIR__ . '/../Models/ProductionConsommation.php';
require_once __DIR__ . '/../Models/NotificationMateriel.php';
require_once __DIR__ . '/NotificationMaterielController.php';

// All SQL queries + validation for the Energie module:
// Categorie_Energie (admin: full CRUD; farmer: can create one through the "Autres" choice), Energie and Production_Consommation.
// Energie.id_user: NULL = source created by an admin (visible to everyone), otherwise private to that farmer.
// Prepared statements only. Validate methods return an array [field => message] (empty = valid).
class EnergieController
{
    public const TYPES_OPERATION = ['Production', 'Consommation'];
    public const QUANTITE_MAX = 99999999.99; // DECIMAL(10,2)
    public const AUTRES = 'autres'; // valeur du choix « Autres » dans la liste des catégories

    // false if the database was not updated yet (columns Production_Consommation.quantite / Energie.id_user missing)
    public function schemaIsUpToDate(): bool
    {
        try {
            $db = config::getConnexion();
            $db->query('SELECT quantite FROM Production_Consommation LIMIT 0');
            $db->query('SELECT id_user FROM Energie LIMIT 0');
            return true;
        } catch (PDOException $e) {
            error_log('AgriTech - base energie pas a jour : ' . $e->getMessage());
            return false;
        }
    }

    // ===============================================================
    // Validation (same rules as Views/assets/js/energie.js)
    // ===============================================================

    // Name of 2 to 100 characters (max = column size)
    private function validateNom(string $nom, int $max = 100): string
    {
        $length = mb_strlen($nom);
        if ($nom === '') {
            return 'Le nom est obligatoire.';
        }
        if ($length < 2 || $length > $max) {
            return "Le nom doit contenir entre 2 et $max caractères.";
        }
        return '';
    }

    // true if $date is a real 'YYYY-MM-DD' date
    public function isValidDate(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    // '12,5' or '12.50' -> 12.5 ; null if not a positive number with at most 2 decimals
    public function parseQuantite(string $raw): ?float
    {
        $raw = str_replace(',', '.', trim($raw));
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw)) {
            return null;
        }
        $value = (float) $raw;
        return ($value > 0 && $value <= self::QUANTITE_MAX) ? $value : null;
    }

    // $choixCategorie = valeur de la liste : un id (« 3 ») ou « autres ».
    // Avec « autres », $nouvelleCategorie doit contenir le nom de la nouvelle catégorie.
    public function validateEnergie(string $nom, string $choixCategorie, string $nouvelleCategorie, string $type): array
    {
        $errors = [];
        $msg = $this->validateNom($nom);
        if ($msg !== '') {
            $errors['nom_energie'] = $msg;
        }

        if ($choixCategorie === self::AUTRES) {
            $msg = $this->validateNom($nouvelleCategorie);
            if ($msg !== '') {
                $errors['nouvelle_categorie'] = str_replace('Le nom', 'Le nom de la catégorie', $msg);
            }
        } elseif ((int) $choixCategorie <= 0 || $this->getCategorieById((int) $choixCategorie) === null) {
            $errors['id_categorie'] = 'Choisissez une catégorie valide.';
        }

        $msg = $this->validateNom($type, 50);
        if ($msg !== '') {
            $errors['type'] = str_replace('Le nom', 'Le type', $msg);
        }
        return $errors;
    }

    // Nom de catégorie : 2 à 100 caractères et unique ($exceptId = la catégorie qu'on modifie)
    public function validateCategorie(string $nom, ?int $exceptId = null): array
    {
        $errors = [];
        $msg = $this->validateNom($nom);
        if ($msg !== '') {
            $errors['nom_categorie'] = $msg;
        } else {
            $existing = $this->getCategorieByNom($nom);
            if ($existing !== null && (int) $existing['id_categorie'] !== $exceptId) {
                $errors['nom_categorie'] = 'Cette catégorie existe déjà.';
            }
        }
        return $errors;
    }

    // $quantite is the raw string sent by the form. The energy must be visible to $idUser (shared or their own).
    public function validateRecord(int $idUser, string $typeOperation, int $idEnergie, string $quantite, string $date): array
    {
        $errors = [];
        if (!in_array($typeOperation, self::TYPES_OPERATION, true)) {
            $errors['type_operation'] = "Choisissez « Production » ou « Consommation ».";
        }
        if ($idEnergie <= 0 || $this->getEnergieVisible($idEnergie, $idUser) === null) {
            $errors['id_energie'] = 'Choisissez une source d\'énergie valide.';
        }
        if ($this->parseQuantite($quantite) === null) {
            $errors['quantite'] = 'La quantité doit être un nombre supérieur à 0 (2 décimales maximum).';
        }
        if ($date === '') {
            $errors['date_operation'] = 'La date est obligatoire.';
        } elseif (!$this->isValidDate($date)) {
            $errors['date_operation'] = 'Date invalide.';
        } elseif ($date > date('Y-m-d')) {
            $errors['date_operation'] = 'La date ne peut pas être dans le futur.';
        }
        return $errors;
    }

    // ===============================================================
    // Categorie_Energie (admin: CRUD — farmer: creates one with « Autres »)
    // ===============================================================

    // All categories with the number of energies that use them
    public function listCategories(): array
    {
        $sql = 'SELECT c.id_categorie, c.nom_categorie, COUNT(e.id_energie) AS nb_energies
                FROM Categorie_Energie c
                LEFT JOIN Energie e ON e.id_categorie = c.id_categorie
                GROUP BY c.id_categorie, c.nom_categorie
                ORDER BY c.nom_categorie';
        $query = config::getConnexion()->prepare($sql);
        $query->execute();
        return $query->fetchAll();
    }

    public function getCategorieById(int $id): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM Categorie_Energie WHERE id_categorie = :id');
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // La comparaison suit la collation de la base (insensible à la casse), comme la clé unique du nom
    public function getCategorieByNom(string $nom): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM Categorie_Energie WHERE nom_categorie = :nom');
        $query->execute(['nom' => $nom]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // Returns the id of the new category
    public function addCategorie(CategorieEnergie $categorie): int
    {
        $db = config::getConnexion();
        $query = $db->prepare('INSERT INTO Categorie_Energie (nom_categorie) VALUES (:nom)');
        $query->execute(['nom' => $categorie->getNomCategorie()]);
        return (int) $db->lastInsertId();
    }

    // false if the category does not exist
    public function updateCategorie(CategorieEnergie $categorie, int $id): bool
    {
        $query = config::getConnexion()->prepare('UPDATE Categorie_Energie SET nom_categorie = :nom WHERE id_categorie = :id');
        $query->execute(['nom' => $categorie->getNomCategorie(), 'id' => $id]);
        // rowCount() is 0 when the name is unchanged, so check existence explicitly
        return $this->getCategorieById($id) !== null;
    }

    // false = not deleted (not found / still used by an energy: FK RESTRICT)
    public function deleteCategorie(int $id): bool
    {
        try {
            $query = config::getConnexion()->prepare('DELETE FROM Categorie_Energie WHERE id_categorie = :id');
            $query->execute(['id' => $id]);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    // Transforme le choix du formulaire en id de catégorie.
    // « Autres » : on réutilise la catégorie si elle existe déjà (même nom), sinon on la crée.
    // À appeler seulement après validateEnergie(). Retourne ['id' => int, 'creee' => bool].
    public function resolveCategorie(string $choix, string $nouvelle): array
    {
        if ($choix !== self::AUTRES) {
            return ['id' => (int) $choix, 'creee' => false];
        }
        $existing = $this->getCategorieByNom($nouvelle);
        if ($existing !== null) {
            return ['id' => (int) $existing['id_categorie'], 'creee' => false];
        }
        return ['id' => $this->addCategorie(new CategorieEnergie(null, $nouvelle)), 'creee' => true];
    }

    // ===============================================================
    // Energie (admin: all sources — farmer: shared sources + their own)
    // ===============================================================

    // $idUser = null: every source (admin). Otherwise: the shared ones (id_user NULL) + the ones of this farmer.
    public function listEnergies(?int $idUser = null): array
    {
        $sql = 'SELECT e.id_energie, e.id_categorie, e.id_user, e.nom_energie, e.type, c.nom_categorie,
                       u.prenom AS prenom_user, u.nom AS nom_user
                FROM Energie e
                JOIN Categorie_Energie c ON c.id_categorie = e.id_categorie
                LEFT JOIN User u ON u.id_user = e.id_user';
        $params = [];
        if ($idUser !== null) {
            $sql .= ' WHERE e.id_user IS NULL OR e.id_user = :moi';
            $params['moi'] = $idUser;
        }
        $sql .= ' ORDER BY c.nom_categorie, e.nom_energie';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function getEnergieById(int $id): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM Energie WHERE id_energie = :id');
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // The source only if this farmer may use it (shared or their own)
    public function getEnergieVisible(int $id, int $idUser): ?array
    {
        $sql = 'SELECT * FROM Energie WHERE id_energie = :id AND (id_user IS NULL OR id_user = :moi)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $id, 'moi' => $idUser]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // The source only if it was created by this farmer (they may edit / delete it)
    public function getEnergieOwned(int $id, int $idUser): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM Energie WHERE id_energie = :id AND id_user = :moi');
        $query->execute(['id' => $id, 'moi' => $idUser]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // The owner comes from the Model: an admin passes null (shared source), a farmer passes their id
    public function addEnergie(Energie $energie): void
    {
        $sql = 'INSERT INTO Energie (id_user, id_categorie, nom_energie, type) VALUES (:user, :cat, :nom, :type)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'user' => $energie->getIdUser(),
            'cat'  => $energie->getIdCategorie(),
            'nom'  => $energie->getNomEnergie(),
            'type' => $energie->getType(),
        ]);
    }

    // $owner = null: admin (any source). $owner = id: farmer, only a source they created.
    // Returns false if nothing matched.
    public function updateEnergie(Energie $energie, int $id, ?int $owner = null): bool
    {
        $sql = 'UPDATE Energie SET id_categorie = :cat, nom_energie = :nom, type = :type WHERE id_energie = :id';
        $params = [
            'cat'  => $energie->getIdCategorie(),
            'nom'  => $energie->getNomEnergie(),
            'type' => $energie->getType(),
            'id'   => $id,
        ];
        if ($owner !== null) {
            $sql .= ' AND id_user = :moi';
            $params['moi'] = $owner;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        // rowCount() is 0 when the values are unchanged, so check existence explicitly
        return ($owner === null) ? $this->getEnergieById($id) !== null : $this->getEnergieOwned($id, $owner) !== null;
    }

    // $owner as in updateEnergie. false = not deleted (not found / not yours / records still use it: FK RESTRICT)
    public function deleteEnergie(int $id, ?int $owner = null): bool
    {
        $sql = 'DELETE FROM Energie WHERE id_energie = :id';
        $params = ['id' => $id];
        if ($owner !== null) {
            $sql .= ' AND id_user = :moi';
            $params['moi'] = $owner;
        }
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($params);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    // ===============================================================
    // Production_Consommation (farmer: own records only)
    // ===============================================================

    // WHERE clause shared by the list and the totals. Invalid filter values are ignored.
    // $filters keys: type_operation, id_energie, date_debut, date_fin
    private function recordsWhere(int $idUser, array $filters): array
    {
        $where = ['pc.id_user = :user'];
        $params = ['user' => $idUser];

        $type = (string) ($filters['type_operation'] ?? '');
        if (in_array($type, self::TYPES_OPERATION, true)) {
            $where[] = 'pc.type_operation = :type';
            $params['type'] = $type;
        }
        $idEnergie = (int) ($filters['id_energie'] ?? 0);
        if ($idEnergie > 0) {
            $where[] = 'pc.id_energie = :energie';
            $params['energie'] = $idEnergie;
        }
        $debut = (string) ($filters['date_debut'] ?? '');
        if ($debut !== '' && $this->isValidDate($debut)) {
            $where[] = 'pc.date_operation >= :debut';
            $params['debut'] = $debut;
        }
        $fin = (string) ($filters['date_fin'] ?? '');
        if ($fin !== '' && $this->isValidDate($fin)) {
            $where[] = 'pc.date_operation <= :fin';
            $params['fin'] = $fin;
        }
        return [' WHERE ' . implode(' AND ', $where), $params];
    }

    // The user's records with optional filters and sort.
    // The sort column and direction come from a whitelist (never put user input in ORDER BY).
    public function listRecords(int $idUser, array $filters = [], string $sort = '', string $dir = 'desc'): array
    {
        $columns = [
            'date_operation' => 'pc.date_operation',
            'type_operation' => 'pc.type_operation',
            'nom_energie'    => 'e.nom_energie',
            'quantite'       => 'pc.quantite',
        ];
        $orderBy = 'pc.date_operation DESC, pc.id_pc DESC';
        if (isset($columns[$sort])) {
            $direction = ($dir === 'asc') ? 'ASC' : 'DESC';
            $orderBy = $columns[$sort] . ' ' . $direction . ', pc.id_pc DESC';
        }

        [$where, $params] = $this->recordsWhere($idUser, $filters);
        $sql = 'SELECT pc.id_pc, pc.id_energie, pc.type_operation, pc.quantite, pc.date_operation,
                       e.nom_energie, c.nom_categorie
                FROM Production_Consommation pc
                JOIN Energie e ON e.id_energie = pc.id_energie
                JOIN Categorie_Energie c ON c.id_categorie = e.id_categorie'
             . $where . ' ORDER BY ' . $orderBy;
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // Totals (kWh) of the same filtered selection: ['production' => x, 'consommation' => y, 'solde' => x - y]
    public function getTotals(int $idUser, array $filters = []): array
    {
        [$where, $params] = $this->recordsWhere($idUser, $filters);
        $sql = 'SELECT pc.type_operation, COALESCE(SUM(pc.quantite), 0) AS total
                FROM Production_Consommation pc'
             . $where . ' GROUP BY pc.type_operation';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);

        $totals = ['production' => 0.0, 'consommation' => 0.0];
        foreach ($query->fetchAll() as $row) {
            $totals[strtolower($row['type_operation'])] = (float) $row['total'];
        }
        $totals['solde'] = $totals['production'] - $totals['consommation'];
        return $totals;
    }

    // One record, only if it belongs to this user (null otherwise, even if the id exists)
    public function getRecordForUser(int $idPc, int $idUser): ?array
    {
        $sql = 'SELECT * FROM Production_Consommation WHERE id_pc = :id AND id_user = :moi';
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $idPc, 'moi' => $idUser]);
        $row = $query->fetch();
        return $row ?: null;
    }

    public function addRecord(ProductionConsommation $pc): void
    {
        $sql = 'INSERT INTO Production_Consommation (id_user, id_energie, type_operation, quantite, date_operation)
                VALUES (:user, :energie, :type, :quantite, :date)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'user'     => $pc->getIdUser(),
            'energie'  => $pc->getIdEnergie(),
            'type'     => $pc->getTypeOperation(),
            'quantite' => number_format($pc->getQuantite(), 2, '.', ''),
            'date'     => $pc->getDateOperation(),
        ]);
    }

    // The owner is in the WHERE: nobody can change another user's record. Returns false if nothing matched.
    public function updateRecord(ProductionConsommation $pc, int $idPc, int $idUser): bool
    {
        $sql = 'UPDATE Production_Consommation
                SET id_energie = :energie, type_operation = :type, quantite = :quantite, date_operation = :date
                WHERE id_pc = :id AND id_user = :moi';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'energie'  => $pc->getIdEnergie(),
            'type'     => $pc->getTypeOperation(),
            'quantite' => number_format($pc->getQuantite(), 2, '.', ''),
            'date'     => $pc->getDateOperation(),
            'id'       => $idPc,
            'moi'      => $idUser,
        ]);
        // rowCount() is 0 when the values are unchanged, so check ownership explicitly
        return $this->getRecordForUser($idPc, $idUser) !== null;
    }

    // The owner is in the WHERE. Returns false if no row was deleted (not found or not yours).
    public function deleteRecord(int $idPc, int $idUser): bool
    {
        $query = config::getConnexion()->prepare('DELETE FROM Production_Consommation WHERE id_pc = :id AND id_user = :moi');
        $query->execute(['id' => $idPc, 'moi' => $idUser]);
        return $query->rowCount() > 0;
    }

    // ===============================================================
    // Limite mensuelle de consommation
    // ===============================================================

    // null = aucune limite (ou table pas encore importée)
    public function getLimite(int $idUser): ?float
    {
        try {
            $query = config::getConnexion()->prepare('SELECT limite FROM Limite_Energie WHERE id_user = :moi');
            $query->execute(['moi' => $idUser]);
            $value = $query->fetchColumn();
            return $value === false ? null : (float) $value;
        } catch (PDOException $e) {
            error_log('AgriTech - limite energie : ' . $e->getMessage());
            return null;
        }
    }

    // $limite = null : supprime la limite
    public function setLimite(int $idUser, ?float $limite): bool
    {
        try {
            $db = config::getConnexion();
            if ($limite === null) {
                $db->prepare('DELETE FROM Limite_Energie WHERE id_user = :moi')->execute(['moi' => $idUser]);
            } else {
                $db->prepare('REPLACE INTO Limite_Energie (id_user, limite) VALUES (:moi, :limite)')
                   ->execute(['moi' => $idUser, 'limite' => number_format($limite, 2, '.', '')]);
            }
            return true;
        } catch (PDOException $e) {
            error_log('AgriTech - limite energie : ' . $e->getMessage());
            return false;
        }
    }

    // État du mois en cours : null si aucune limite
    public function getEtatLimite(int $idUser): ?array
    {
        $limite = $this->getLimite($idUser);
        if ($limite === null || $limite <= 0) {
            return null;
        }
        $total = $this->getTotals($idUser, ['date_debut' => date('Y-m-01'), 'date_fin' => date('Y-m-t')])['consommation'];
        $pct = round($total / $limite * 100, 2);
        $couleur = $pct >= 80 ? 'rouge' : ($pct >= 50 ? 'orange' : 'vert');
        return ['limite' => $limite, 'total' => $total, 'pct' => $pct, 'couleur' => $couleur];
    }

    // Notification quand un enregistrement fait franchir 80 % ou 100 %
    public function alerterLimite(int $idUser, ?array $avant): void
    {
        $apres = $this->getEtatLimite($idUser);
        if ($apres === null) {
            return;
        }
        $ancien = $avant['pct'] ?? 0;
        foreach ([100, 80] as $seuil) {
            if ($ancien < $seuil && $apres['pct'] >= $seuil) {
                $this->notifyUser($idUser, "Attention : vous avez atteint $seuil % de votre limite mensuelle de consommation.");
                return;
            }
        }
    }

    // ===============================================================
    // Notifications (table NotificationMateriel, type « energie »)
    // Un souci de notification ne doit jamais bloquer l'action principale : on log et on continue.
    // ===============================================================

    public function notifyUser(int $idUser, string $message): void
    {
        $this->sendNotifications([$idUser], $message);
    }

    public function notifyAdmins(string $message): void
    {
        $this->sendNotifications($this->userIdsByRole('admin'), $message);
    }

    public function notifyFarmers(string $message): void
    {
        $this->sendNotifications($this->userIdsByRole('agriculteur'), $message);
    }

    private function userIdsByRole(string $role): array
    {
        $query = config::getConnexion()->prepare("SELECT id_user FROM User WHERE role = :role AND statut = 'actif'");
        $query->execute(['role' => $role]);
        return array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    }

    private function sendNotifications(array $idUsers, string $message): void
    {
        try {
            $notifications = new NotificationMaterielController();
            foreach ($idUsers as $idUser) {
                $notifications->addNotification(new NotificationMateriel(null, (int) $idUser, null, 'energie', $message));
            }
        } catch (PDOException $e) {
            error_log('AgriTech - notification energie : ' . $e->getMessage());
        }
    }
}
