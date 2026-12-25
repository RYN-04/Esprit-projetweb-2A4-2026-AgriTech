<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Materiel.php';
require_once __DIR__ . '/CategorieMaterielController.php';

// SQL queries + validation for the Materiel table (joined with CategorieMateriel and User).
// Front Office: every user (farmer or admin) manages only their own listings (the owner is in every WHERE).
// Back Office: the admin moderates every item (owner never changed on edit) but does not add from there (RM18).
// Phase 2: a material is also a shop listing (price, stock, mode, threshold).
// Prepared statements only. validate() returns [field => message] (empty array = valid).
class MaterielController
{
    // RM3: allowed values for "etat"
    public const ETATS = ['Neuf', 'Bon état', 'Usé', 'En panne', 'En réparation'];
    // RM13: a material in one of these conditions cannot be ordered
    public const ETATS_INDISPONIBLES = ['En panne', 'En réparation'];
    // RM9: shop modes (value => label)
    public const MODES = [
        'vente'             => 'Vente',
        'reservation'       => 'Réservation',
        'vente_reservation' => 'Vente et réservation',
    ];
    public const NOM_MIN = 2;
    public const NOM_MAX = 150;           // VARCHAR(150)
    public const DATE_MIN = '1950-01-01'; // RM4: oldest accepted purchase date
    public const PRIX_MAX = 9999999.99;   // DECIMAL(10,2)
    public const QUANTITE_MAX = 9999;
    public const SEUIL_MAX = 999;

    // Sortable columns: URL key => SQL expression (never put user input in ORDER BY)
    private const SORT_COLUMNS = [
        'nom'              => 'm.nom',
        'categorie'        => 'c.nom_categorie',
        // condition order (best to worst), not alphabetical — fixed SQL, no user input
        'etat'             => "FIELD(m.etat, 'Neuf', 'Bon état', 'Usé', 'En réparation', 'En panne')",
        'date_acquisition' => 'm.date_acquisition',
        'proprietaire'     => 'u.nom',
        'prix'             => 'm.prix',
        'stock'            => 'm.quantite',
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

    // '1200', '1 200,5' or '1200.50' -> 1200.5 ; null if not a price > 0 with at most 2 decimals
    public function parsePrix(string $raw): ?float
    {
        $raw = str_replace([' ', ','], ['', '.'], trim($raw));
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $raw)) {
            return null;
        }
        $value = (float) $raw;
        return ($value > 0 && $value <= self::PRIX_MAX) ? $value : null;
    }

    // Whole number between $min and $max, null otherwise ('3' ok, '3.5', '-1', 'abc' refused)
    public function parseEntier(string $raw, int $min, int $max): ?int
    {
        $raw = trim($raw);
        if (!preg_match('/^\d{1,6}$/', $raw)) {
            return null;
        }
        $value = (int) $raw;
        return ($value >= $min && $value <= $max) ? $value : null;
    }

    // $data keys: nom, id_categorie, etat, date_acquisition, prix, quantite, mode_offre, seuil_alerte (raw strings).
    // $idOwner = owner of the item (session for a farmer, existing owner on an admin edit).
    // $excludeId = id of the item being edited.
    public function validate(int $idOwner, array $data, ?int $excludeId = null): array
    {
        $errors = [];
        $nom = (string) ($data['nom'] ?? '');
        $idCategorie = (int) ($data['id_categorie'] ?? 0);
        $etat = (string) ($data['etat'] ?? '');
        $date = (string) ($data['date_acquisition'] ?? '');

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

        // RM9: shop fields
        if ($this->parsePrix((string) ($data['prix'] ?? '')) === null) {
            $errors['prix'] = 'Le prix doit être un nombre supérieur à 0 (2 décimales maximum).';
        }
        if ($this->parseEntier((string) ($data['quantite'] ?? ''), 0, self::QUANTITE_MAX) === null) {
            $errors['quantite'] = 'Le stock doit être un nombre entier entre 0 et ' . self::QUANTITE_MAX . '.';
        }
        if (!array_key_exists((string) ($data['mode_offre'] ?? ''), self::MODES)) {
            $errors['mode_offre'] = 'Choisissez « Vente », « Réservation » ou « Vente et réservation ».';
        }
        if ($this->parseEntier((string) ($data['seuil_alerte'] ?? ''), 0, self::SEUIL_MAX) === null) {
            $errors['seuil_alerte'] = "Le seuil d'alerte doit être un nombre entier entre 0 et " . self::SEUIL_MAX . '.';
        }

        // RM5: no two items with the same name in the same category for the same owner
        if (!isset($errors['nom']) && $categorieOk && $this->nameExistsForUser($idOwner, $idCategorie, $nom, $excludeId)) {
            $errors['nom'] = 'Ce propriétaire a déjà un matériel portant ce nom dans cette catégorie.';
        }
        return $errors;
    }

    // Builds the Model from validated form data (call validate() first)
    public function fromForm(?int $id, int $idOwner, array $data): Materiel
    {
        return new Materiel(
            $id,
            $idOwner,
            (int) $data['id_categorie'],
            (string) $data['nom'],
            (string) $data['etat'],
            (string) $data['date_acquisition'],
            (float) $this->parsePrix((string) $data['prix']),
            (int) $this->parseEntier((string) $data['quantite'], 0, self::QUANTITE_MAX),
            (string) $data['mode_offre'],
            (int) $this->parseEntier((string) $data['seuil_alerte'], 0, self::SEUIL_MAX)
        );
    }

    public function nameExistsForUser(int $idUser, int $idCategorie, string $nom, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM Materiel
                WHERE id_user = :user AND id_categorie = :cat AND LOWER(TRIM(nom)) = LOWER(TRIM(:nom)) AND archive = 0';
        $params = ['user' => $idUser, 'cat' => $idCategorie, 'nom' => $nom];
        if ($excludeId !== null) {
            $sql .= ' AND id_materiel <> :id';
            $params['id'] = $excludeId;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    // RM11 + RM13: can this listing be bought / reserved right now?
    public function peutAcheter(array $m): bool
    {
        return $this->estDisponible($m) && in_array($m['mode_offre'], ['vente', 'vente_reservation'], true);
    }

    public function peutReserver(array $m): bool
    {
        return $this->estDisponible($m) && in_array($m['mode_offre'], ['reservation', 'vente_reservation'], true);
    }

    public function estDisponible(array $m): bool
    {
        return (int) $m['archive'] === 0 && (int) $m['quantite'] > 0 && !in_array($m['etat'], self::ETATS_INDISPONIBLES, true);
    }

    // ===============================================================
    // Read (JOIN CategorieMateriel + User)
    // ===============================================================

    // WHERE clause shared by the lists and the stats. Invalid filter values are ignored.
    // $filters keys: q (name search), id_categorie, etat, id_user (admin only), mode (achat|reservation), dispo ('1'),
    // archive ('1' = only archived items; otherwise they are hidden, and the shop never shows them)
    // $exclude = user id whose items are hidden (the shop never shows your own items)
    private function buildWhere(?int $idUser, array $filters, ?int $exclude = null): array
    {
        $archive = $exclude === null && ($filters['archive'] ?? '') === '1';
        $where = [$archive ? 'm.archive = 1' : 'm.archive = 0'];
        $params = [];
        if ($idUser !== null) {
            $where[] = 'm.id_user = :moi';
            $params['moi'] = $idUser;
        } elseif ((int) ($filters['id_user'] ?? 0) > 0) {
            $where[] = 'm.id_user = :owner';
            $params['owner'] = (int) $filters['id_user'];
        }
        if ($exclude !== null) {
            $where[] = 'm.id_user <> :exclu';
            $where[] = "u.statut = 'actif'"; // listings of disabled accounts are hidden from the shop
            $params['exclu'] = $exclude;
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = 'm.nom LIKE :q';
            $params['q'] = '%' . addcslashes($q, '%_\\') . '%';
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
        $mode = (string) ($filters['mode'] ?? '');
        if ($mode === 'achat') {
            $where[] = "m.mode_offre IN ('vente', 'vente_reservation')";
        } elseif ($mode === 'reservation') {
            $where[] = "m.mode_offre IN ('reservation', 'vente_reservation')";
        }
        if (($filters['dispo'] ?? '') === '1') {
            $where[] = "m.quantite > 0 AND m.etat NOT IN ('En panne', 'En réparation')";
        }
        // Exact mode of the listing (vente | reservation | vente_reservation)
        $modeOffre = (string) ($filters['mode_offre'] ?? '');
        if (array_key_exists($modeOffre, self::MODES)) {
            $where[] = 'm.mode_offre = :mode_offre';
            $params['mode_offre'] = $modeOffre;
        }
        // Stock state: rupture (0), bas (1 to the alert threshold), ok (above the threshold)
        $stock = (string) ($filters['stock'] ?? '');
        if ($stock === 'rupture') {
            $where[] = 'm.quantite = 0';
        } elseif ($stock === 'bas') {
            $where[] = 'm.quantite > 0 AND m.quantite <= m.seuil_alerte';
        } elseif ($stock === 'ok') {
            $where[] = 'm.quantite > m.seuil_alerte';
        }
        // Number of units: between stock_min and stock_max (each optional, whole numbers only)
        $min = $this->parseEntier((string) ($filters['stock_min'] ?? ''), 0, self::QUANTITE_MAX);
        if ($min !== null) {
            $where[] = 'm.quantite >= :stock_min';
            $params['stock_min'] = $min;
        }
        $max = $this->parseEntier((string) ($filters['stock_max'] ?? ''), 0, self::QUANTITE_MAX);
        if ($max !== null) {
            $where[] = 'm.quantite <= :stock_max';
            $params['stock_max'] = $max;
        }
        return [' WHERE ' . implode(' AND ', $where), $params];
    }

    private function orderBy(string $sort, string $dir): string
    {
        if (isset(self::SORT_COLUMNS[$sort])) {
            return self::SORT_COLUMNS[$sort] . ' ' . ($dir === 'desc' ? 'DESC' : 'ASC') . ', m.id_materiel ASC';
        }
        return 'm.nom ASC, m.id_materiel ASC';
    }

    private const SELECT_LIST = 'SELECT m.id_materiel, m.id_user, m.id_categorie, m.nom, m.etat, m.date_acquisition,
                       m.prix, m.quantite, m.mode_offre, m.seuil_alerte, m.archive,
                       (SELECT COUNT(*) FROM CommandeMateriel k WHERE k.id_materiel = m.id_materiel AND k.statut IN (\'confirmee\', \'terminee\')) AS nb_contrats,
                       c.nom_categorie, u.nom AS nom_user, u.prenom AS prenom_user, u.email AS email_user
                FROM Materiel m
                JOIN CategorieMateriel c ON c.id_categorie = m.id_categorie
                JOIN User u ON u.id_user = m.id_user';

    // $idUser = null: every item (admin). Otherwise only this farmer's items ("Mes annonces").
    public function listMateriels(?int $idUser = null, array $filters = [], string $sort = '', string $dir = 'asc'): array
    {
        [$where, $params] = $this->buildWhere($idUser, $filters);
        $query = config::getConnexion()->prepare(self::SELECT_LIST . $where . ' ORDER BY ' . $this->orderBy($sort, $dir));
        $query->execute($params);
        return $query->fetchAll();
    }

    // Shop: the listings of the OTHER active farmers. Available items first by default.
    public function listBoutique(int $me, array $filters = [], string $sort = '', string $dir = 'asc'): array
    {
        [$where, $params] = $this->buildWhere(null, ['id_user' => ''] + $filters, $me);
        $order = isset(self::SORT_COLUMNS[$sort])
            ? $this->orderBy($sort, $dir)
            : "(m.quantite > 0 AND m.etat NOT IN ('En panne', 'En réparation')) DESC, m.nom ASC, m.id_materiel ASC";
        $query = config::getConnexion()->prepare(self::SELECT_LIST . $where . ' ORDER BY ' . $order);
        $query->execute($params);
        return $query->fetchAll();
    }

    // RM8 + shop counters for the selection
    public function getStats(?int $idUser = null, array $filters = []): array
    {
        [$where, $params] = $this->buildWhere($idUser, $filters);
        $sql = 'SELECT COUNT(*) AS total,
                       COALESCE(SUM(m.etat = \'En panne\'), 0) AS en_panne,
                       COALESCE(SUM(m.etat = \'En réparation\'), 0) AS en_reparation,
                       COALESCE(SUM(m.quantite = 0), 0) AS rupture,
                       COALESCE(SUM(m.quantite > 0 AND m.quantite <= m.seuil_alerte), 0) AS stock_bas,
                       COALESCE(SUM(m.quantite), 0) AS unites
                FROM Materiel m JOIN User u ON u.id_user = m.id_user' . $where;
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        $row = $query->fetch() ?: [];
        $stats = [];
        foreach (['total', 'en_panne', 'en_reparation', 'rupture', 'stock_bas', 'unites'] as $key) {
            $stats[$key] = (int) ($row[$key] ?? 0);
        }
        return $stats;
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

    // One item with its category and owner
    public function getMaterielById(int $id): ?array
    {
        $sql = 'SELECT m.*, c.nom_categorie, u.nom AS nom_user, u.prenom AS prenom_user, u.statut AS statut_user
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

    // RM17: reservations still running on this item
    public function countReservationsEnCours(int $id): int
    {
        $sql = "SELECT COUNT(*) FROM CommandeMateriel WHERE id_materiel = :id AND type_commande = 'reservation' AND statut IN ('en_cours', 'confirmee')";
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $id]);
        return (int) $query->fetchColumn();
    }

    // RM25: deals with a PDF contract on this item (purchases, accepted or finished reservations)
    public function countContrats(int $id): int
    {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM CommandeMateriel WHERE id_materiel = :id AND statut IN ('confirmee', 'terminee')");
        $query->execute(['id' => $id]);
        return (int) $query->fetchColumn();
    }

    // ===============================================================
    // Create / Update / Delete
    // ===============================================================

    // The owner (from the session) must be an active account. Returns false (nothing inserted) otherwise.
    public function addMateriel(Materiel $materiel): bool
    {
        $query = config::getConnexion()->prepare('SELECT statut FROM User WHERE id_user = :id');
        $query->execute(['id' => $materiel->getIdUser()]);
        if ($query->fetchColumn() !== 'actif') {
            return false;
        }
        $sql = 'INSERT INTO Materiel (id_user, id_categorie, nom, etat, date_acquisition, prix, quantite, mode_offre, seuil_alerte)
                VALUES (:user, :cat, :nom, :etat, :date, :prix, :quantite, :mode, :seuil)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'user'     => $materiel->getIdUser(),
            'cat'      => $materiel->getIdCategorie(),
            'nom'      => $materiel->getNom(),
            'etat'     => $materiel->getEtat(),
            'date'     => $materiel->getDateAcquisition(),
            'prix'     => number_format($materiel->getPrix(), 2, '.', ''),
            'quantite' => $materiel->getQuantite(),
            'mode'     => $materiel->getModeOffre(),
            'seuil'    => $materiel->getSeuilAlerte(),
        ]);
        return true;
    }

    // The owner is never updated. $owner = id: farmer (only their item) — null: admin (any item).
    // Returns false if nothing matched.
    public function updateMateriel(Materiel $materiel, int $id, ?int $owner = null): bool
    {
        $exists = $owner === null ? $this->getMaterielById($id) !== null : $this->getMaterielForUser($id, $owner) !== null;
        if (!$exists) {
            return false;
        }
        $sql = 'UPDATE Materiel SET id_categorie = :cat, nom = :nom, etat = :etat, date_acquisition = :date,
                       prix = :prix, quantite = :quantite, mode_offre = :mode, seuil_alerte = :seuil
                WHERE id_materiel = :id';
        $params = [
            'cat'      => $materiel->getIdCategorie(),
            'nom'      => $materiel->getNom(),
            'etat'     => $materiel->getEtat(),
            'date'     => $materiel->getDateAcquisition(),
            'prix'     => number_format($materiel->getPrix(), 2, '.', ''),
            'quantite' => $materiel->getQuantite(),
            'mode'     => $materiel->getModeOffre(),
            'seuil'    => $materiel->getSeuilAlerte(),
            'id'       => $id,
        ];
        if ($owner !== null) {
            $sql .= ' AND id_user = :moi';
            $params['moi'] = $owner;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return true;
    }

    // RM26: archive (hidden from the shop and the lists) or restore an item. Orders and contracts are kept.
    // $owner as in updateMateriel. Returns 'archive', 'restaure', 'introuvable'
    // or 'doublon' (restore refused: the owner has a listing with the same name and category again).
    public function archiverMateriel(int $id, bool $archiver, ?int $owner = null): string
    {
        $materiel = $owner === null ? $this->getMaterielById($id) : $this->getMaterielForUser($id, $owner);
        if ($materiel === null) {
            return 'introuvable';
        }
        if (!$archiver && $this->nameExistsForUser((int) $materiel['id_user'], (int) $materiel['id_categorie'], $materiel['nom'], $id)) {
            return 'doublon';
        }
        $query = config::getConnexion()->prepare('UPDATE Materiel SET archive = :archive WHERE id_materiel = :id');
        $query->execute(['archive' => $archiver ? 1 : 0, 'id' => $id]);
        return $archiver ? 'archive' : 'restaure';
    }

    // $owner as in updateMateriel. Returns 'supprime', 'introuvable', 'reservations' (RM17) or 'contrats' (RM25:
    // deleting the item would delete its orders, and genuine contracts would then be reported as fake).
    public function deleteMateriel(int $id, ?int $owner = null): string
    {
        $exists = $owner === null ? $this->getMaterielById($id) !== null : $this->getMaterielForUser($id, $owner) !== null;
        if (!$exists) {
            return 'introuvable';
        }
        if ($this->countReservationsEnCours($id) > 0) {
            return 'reservations';
        }
        if ($this->countContrats($id) > 0) {
            return 'contrats';
        }
        $sql = 'DELETE FROM Materiel WHERE id_materiel = :id';
        $params = ['id' => $id];
        if ($owner !== null) {
            $sql .= ' AND id_user = :moi';
            $params['moi'] = $owner;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->rowCount() > 0 ? 'supprime' : 'introuvable';
    }
}
