<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Plante.php';
require_once __DIR__ . '/../Models/Traitement.php';

// Requêtes SQL + validation des tables Plante et Traitement (module Plantes).
// Un traitement appartient à UNE plante (1-N : Plante -> Traitement), une plante appartient à UN agriculteur.
//
// Règles métiers :
//   RP1  nom de plante : 2 à 150 caractères, unique parmi les plantes d'un même agriculteur
//   RP2  type dans la liste (légume, fruit, céréale, aromatique, autre) ; description facultative, 500 caractères max
//   RP3  une plante n'est accessible qu'à son propriétaire (l'admin peut tout gérer) ; le propriétaire vient de la session
//   RP4  traitement : description 3 à 500 caractères, statut dans la liste, date valide
//   RP5  un traitement « planifié » n'est pas dans le passé, un traitement « effectué » n'est pas dans le futur
//   RP6  au moins 7 jours entre deux traitements d'une même plante (les traitements annulés ne comptent pas)
//   RP7  un traitement « effectué » ne peut pas redevenir « planifié »
//   RP8  alerte : plante sans traitement effectué depuis 30 jours (ou jamais traitée)
//   RP9  supprimer une plante supprime ses traitements (ON DELETE CASCADE)
//
// $idUser = null signifie « administrateur » : pas de contrôle du propriétaire.
class PlanteController
{
    public const TYPES = [
        'legume'     => 'Légume',
        'fruit'      => 'Fruit',
        'cereale'    => 'Céréale',
        'aromatique' => 'Aromatique',
        'autre'      => 'Autre',
    ];
    public const STATUTS = ['planifie' => 'Planifié', 'effectue' => 'Effectué', 'annule' => 'Annulé'];

    public const NOM_MIN = 2;
    public const NOM_MAX = 150;
    public const DESC_PLANTE_MAX = 500;
    public const DESC_TRAITEMENT_MIN = 3;
    public const DESC_TRAITEMENT_MAX = 500;
    public const DELAI_MIN_JOURS = 7;  // RP6
    public const ALERTE_JOURS = 30;    // RP8

    // Colonnes de tri autorisées (liste blanche : jamais de nom de colonne venant de l'URL dans le SQL)
    private const TRI_PLANTES = [
        'nom'          => 'p.nom',
        'type'         => 'p.type',
        'traitements'  => 'nb_traitements',
        'dernier'      => 'dernier_traitement',
        'proprietaire' => 'u.prenom',
    ];
    private const TRI_TRAITEMENTS = [
        'date'         => 't.date_traitement',
        'plante'       => 'p.nom',
        'statut'       => 't.statut',
        'proprietaire' => 'u.prenom',
    ];

    // ===============================================================
    // Petits outils internes
    // ===============================================================

    private function run(string $sql, array $params = []): PDOStatement
    {
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query;
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    private function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row ?: null;
    }

    private function countRows(string $sql, array $params = []): int
    {
        return (int) $this->run($sql, $params)->fetchColumn();
    }

    // true si "AAAA-MM-JJ" est une vraie date (refuse 2026-02-30)
    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    // Motif LIKE sûr : les % et _ saisis sont échappés
    private function likePattern(string $text): string
    {
        return '%' . addcslashes($text, '%_\\') . '%';
    }

    private function direction(string $dir): string
    {
        return strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
    }

    // ===============================================================
    // Agriculteurs (liste déroulante du formulaire admin)
    // ===============================================================

    public function listOwners(): array
    {
        return $this->fetchAll(
            "SELECT id_user, nom, prenom, email FROM User WHERE role = 'agriculteur' AND statut = 'actif' ORDER BY prenom, nom"
        );
    }

    public function userExists(int $idUser): bool
    {
        return $this->countRows('SELECT COUNT(*) FROM User WHERE id_user = :id', ['id' => $idUser]) > 0;
    }

    // ===============================================================
    // PLANTES — validation (mêmes règles que Views/plantes/plantes.js, formulaire "plante")
    // ===============================================================

    // $idOwner : propriétaire de la plante (session pour l'agriculteur, liste déroulante pour l'admin)
    // $idPlante : null à l'ajout, id de la plante à la modification (pour ignorer la plante elle-même dans le doublon)
    public function validatePlante(array $d, int $idOwner, ?int $idPlante = null): array
    {
        $errors = [];
        $nom = (string) ($d['nom'] ?? '');
        $type = (string) ($d['type'] ?? '');
        $description = (string) ($d['description'] ?? '');

        if (!$this->userExists($idOwner)) {
            $errors['id_user'] = 'Choisissez un agriculteur valide.';
        }

        $length = mb_strlen($nom);
        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif ($length < self::NOM_MIN || $length > self::NOM_MAX) {
            $errors['nom'] = 'Le nom doit contenir entre ' . self::NOM_MIN . ' et ' . self::NOM_MAX . ' caractères.';
        } elseif ($this->countRows(
            'SELECT COUNT(*) FROM Plante WHERE id_user = :u AND nom = :n AND id_plante <> :id',
            ['u' => $idOwner, 'n' => $nom, 'id' => $idPlante ?? 0]
        ) > 0) {
            $errors['nom'] = 'Cet agriculteur a déjà une plante avec ce nom.'; // RP1
        }

        if ($type === '') {
            $errors['type'] = 'Le type est obligatoire.';
        } elseif (!array_key_exists($type, self::TYPES)) {
            $errors['type'] = 'Type invalide.';
        }

        if (mb_strlen($description) > self::DESC_PLANTE_MAX) {
            $errors['description'] = 'La description ne doit pas dépasser ' . self::DESC_PLANTE_MAX . ' caractères.';
        }
        return $errors;
    }

    // ===============================================================
    // PLANTES — CRUD
    // ===============================================================

    public function addPlante(Plante $p): void
    {
        $this->run(
            'INSERT INTO Plante (id_user, nom, description, type) VALUES (:u, :nom, :description, :type)',
            ['u' => $p->getIdUser(), 'nom' => $p->getNom(), 'description' => $p->getDescription(), 'type' => $p->getType()]
        );
    }

    // Liste des plantes avec propriétaire + nombre de traitements + dernier traitement effectué (JOIN + LEFT JOIN + GROUP BY).
    // $idUser = null : toutes les plantes (admin). $filters : q, type, id_user (admin), alerte ('1' = à traiter).
    public function listPlantes(?int $idUser, array $filters = [], string $sort = 'nom', string $dir = 'asc'): array
    {
        $sql = "SELECT p.id_plante, p.id_user, p.nom, p.type, p.description,
                       u.nom AS nom_user, u.prenom, u.email,
                       COUNT(t.id_traitement) AS nb_traitements,
                       SUM(CASE WHEN t.statut = 'planifie' THEN 1 ELSE 0 END) AS nb_planifies,
                       MAX(CASE WHEN t.statut = 'effectue' THEN t.date_traitement END) AS dernier_traitement
                FROM Plante p
                INNER JOIN User u ON u.id_user = p.id_user
                LEFT JOIN Traitement t ON t.id_plante = p.id_plante
                WHERE 1 = 1";
        $params = [];

        if ($idUser !== null) {
            $sql .= ' AND p.id_user = :u';
            $params['u'] = $idUser;
        } elseif (($filters['id_user'] ?? '') !== '' && ctype_digit((string) $filters['id_user'])) {
            $sql .= ' AND p.id_user = :owner';
            $params['owner'] = (int) $filters['id_user'];
        }

        $q = (string) ($filters['q'] ?? '');
        if ($q !== '') {
            if ($idUser === null) { // l'admin cherche aussi par nom d'agriculteur
                $sql .= ' AND (p.nom LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3)';
                $params['q1'] = $params['q2'] = $params['q3'] = $this->likePattern($q);
            } else {
                $sql .= ' AND p.nom LIKE :q1';
                $params['q1'] = $this->likePattern($q);
            }
        }

        $type = (string) ($filters['type'] ?? '');
        if ($type !== '' && array_key_exists($type, self::TYPES)) {
            $sql .= ' AND p.type = :type';
            $params['type'] = $type;
        }

        $sql .= ' GROUP BY p.id_plante, p.id_user, p.nom, p.type, p.description, u.nom, u.prenom, u.email';

        if (($filters['alerte'] ?? '') === '1') { // RP8
            $sql .= ' HAVING dernier_traitement IS NULL
                         OR dernier_traitement < DATE_SUB(CURDATE(), INTERVAL ' . self::ALERTE_JOURS . ' DAY)';
        }

        $column = self::TRI_PLANTES[$sort] ?? 'p.nom';
        return $this->fetchAll($sql . ' ORDER BY ' . $column . ' ' . $this->direction($dir) . ', p.nom ASC', $params);
    }

    // Une plante (+ propriétaire). $idUser non null : null si la plante n'est pas la sienne (RP3)
    public function getPlanteById(int $id, ?int $idUser = null): ?array
    {
        $sql = 'SELECT p.*, u.nom AS nom_user, u.prenom FROM Plante p INNER JOIN User u ON u.id_user = p.id_user WHERE p.id_plante = :id';
        $params = ['id' => $id];
        if ($idUser !== null) {
            $sql .= ' AND p.id_user = :u';
            $params['u'] = $idUser;
        }
        return $this->fetchOne($sql, $params);
    }

    // Le propriétaire ne change jamais à la modification. Retourne false si la plante n'existe pas / n'est pas à lui.
    public function updatePlante(Plante $p, int $id, ?int $idUser): bool
    {
        if ($this->getPlanteById($id, $idUser) === null) {
            return false;
        }
        $this->run(
            'UPDATE Plante SET nom = :nom, description = :description, type = :type WHERE id_plante = :id',
            ['nom' => $p->getNom(), 'description' => $p->getDescription(), 'type' => $p->getType(), 'id' => $id]
        );
        return true;
    }

    // RP9 : les traitements partent avec la plante (cascade)
    public function deletePlante(int $id, ?int $idUser): bool
    {
        if ($this->getPlanteById($id, $idUser) === null) {
            return false;
        }
        $this->run('DELETE FROM Plante WHERE id_plante = :id', ['id' => $id]);
        return true;
    }

    // RP8 : plantes sans traitement effectué depuis ALERTE_JOURS jours (ou jamais traitées)
    public function plantesATraiter(?int $idUser): array
    {
        $sql = "SELECT p.id_plante, p.nom, MAX(t.date_traitement) AS dernier
                FROM Plante p
                LEFT JOIN Traitement t ON t.id_plante = p.id_plante AND t.statut = 'effectue'
                WHERE 1 = 1";
        $params = [];
        if ($idUser !== null) {
            $sql .= ' AND p.id_user = :u';
            $params['u'] = $idUser;
        }
        $sql .= ' GROUP BY p.id_plante, p.nom
                  HAVING MAX(t.date_traitement) IS NULL
                      OR MAX(t.date_traitement) < DATE_SUB(CURDATE(), INTERVAL ' . self::ALERTE_JOURS . ' DAY)
                  ORDER BY p.nom';
        return $this->fetchAll($sql, $params);
    }

    // Compteurs de la page : plantes, traitements, traitements planifiés, plantes à traiter
    public function getStats(?int $idUser): array
    {
        $scope = $idUser === null ? '' : ' WHERE p.id_user = :u';
        $params = $idUser === null ? [] : ['u' => $idUser];
        $andScope = $idUser === null ? ' WHERE' : ' WHERE p.id_user = :u AND';

        return [
            'plantes'     => $this->countRows('SELECT COUNT(*) FROM Plante p' . $scope, $params),
            'traitements' => $this->countRows(
                'SELECT COUNT(*) FROM Traitement t INNER JOIN Plante p ON p.id_plante = t.id_plante' . $scope,
                $params
            ),
            'planifies'   => $this->countRows(
                "SELECT COUNT(*) FROM Traitement t INNER JOIN Plante p ON p.id_plante = t.id_plante" . $andScope . " t.statut = 'planifie'",
                $params
            ),
            'a_traiter'   => count($this->plantesATraiter($idUser)),
        ];
    }

    // ===============================================================
    // TRAITEMENTS — validation (mêmes règles que Views/plantes/plantes.js, formulaire "traitement")
    // ===============================================================

    // $d : id_plante, description, date_traitement, statut.
    // $idUser : propriétaire attendu de la plante (null = admin). $idTraitement / $ancienStatut : à la modification.
    public function validateTraitement(array $d, ?int $idUser, ?int $idTraitement = null, ?string $ancienStatut = null): array
    {
        $errors = [];
        $idPlante = (int) ($d['id_plante'] ?? 0);
        $description = (string) ($d['description'] ?? '');
        $date = (string) ($d['date_traitement'] ?? '');
        $statut = (string) ($d['statut'] ?? '');
        $today = date('Y-m-d');

        // RP3 : la plante doit exister et appartenir à l'utilisateur (sauf admin)
        if ($idPlante <= 0 || $this->getPlanteById($idPlante, $idUser) === null) {
            $errors['id_plante'] = 'Choisissez une plante valide.';
        }

        $length = mb_strlen($description);
        if ($description === '') {
            $errors['description'] = 'La description est obligatoire.';
        } elseif ($length < self::DESC_TRAITEMENT_MIN || $length > self::DESC_TRAITEMENT_MAX) {
            $errors['description'] = 'La description doit contenir entre ' . self::DESC_TRAITEMENT_MIN . ' et ' . self::DESC_TRAITEMENT_MAX . ' caractères.';
        }

        if ($statut === '') {
            $errors['statut'] = 'Le statut est obligatoire.';
        } elseif (!array_key_exists($statut, self::STATUTS)) {
            $errors['statut'] = 'Statut invalide.';
        } elseif ($ancienStatut === 'effectue' && $statut === 'planifie') {
            $errors['statut'] = 'Un traitement effectué ne peut pas redevenir « Planifié ».'; // RP7
        }

        if ($date === '') {
            $errors['date_traitement'] = 'La date est obligatoire.';
        } elseif (!$this->isValidDate($date)) {
            $errors['date_traitement'] = 'Date invalide.';
        } elseif ($statut === 'planifie' && $date < $today) {
            $errors['date_traitement'] = 'Un traitement planifié ne peut pas être dans le passé.'; // RP5
        } elseif ($statut === 'effectue' && $date > $today) {
            $errors['date_traitement'] = 'Un traitement effectué ne peut pas avoir une date future.'; // RP5
        }

        // RP6 : au moins DELAI_MIN_JOURS jours entre deux traitements de la même plante (hors annulés)
        if (!isset($errors['date_traitement']) && !isset($errors['id_plante']) && $date !== '' && $statut !== 'annule'
            && $this->countRows(
                "SELECT COUNT(*) FROM Traitement
                 WHERE id_plante = :p AND statut <> 'annule' AND id_traitement <> :id
                   AND ABS(DATEDIFF(date_traitement, :d)) < " . self::DELAI_MIN_JOURS,
                ['p' => $idPlante, 'id' => $idTraitement ?? 0, 'd' => $date]
            ) > 0) {
            $errors['date_traitement'] = 'Un autre traitement a lieu à moins de ' . self::DELAI_MIN_JOURS . ' jours de cette date.';
        }
        return $errors;
    }

    // ===============================================================
    // TRAITEMENTS — CRUD
    // ===============================================================

    public function addTraitement(Traitement $t): void
    {
        $this->run(
            'INSERT INTO Traitement (id_plante, description, date_traitement, statut) VALUES (:p, :description, :d, :s)',
            ['p' => $t->getIdPlante(), 'description' => $t->getDescription(), 'd' => $t->getDateTraitement(), 's' => $t->getStatut()]
        );
    }

    // Traitements avec plante + propriétaire (JOIN). $idUser = null : tous (admin).
    // $filters : q (description / plante), statut, id_plante, id_user (admin).
    public function listTraitements(?int $idUser, array $filters = [], string $sort = 'date', string $dir = 'desc'): array
    {
        $sql = 'SELECT t.id_traitement, t.id_plante, t.description, t.date_traitement, t.statut,
                       p.nom AS nom_plante, p.id_user, u.nom AS nom_user, u.prenom
                FROM Traitement t
                INNER JOIN Plante p ON p.id_plante = t.id_plante
                INNER JOIN User u ON u.id_user = p.id_user
                WHERE 1 = 1';
        $params = [];

        if ($idUser !== null) {
            $sql .= ' AND p.id_user = :u';
            $params['u'] = $idUser;
        } elseif (($filters['id_user'] ?? '') !== '' && ctype_digit((string) $filters['id_user'])) {
            $sql .= ' AND p.id_user = :owner';
            $params['owner'] = (int) $filters['id_user'];
        }

        if (($filters['id_plante'] ?? '') !== '' && ctype_digit((string) $filters['id_plante'])) {
            $sql .= ' AND t.id_plante = :plante';
            $params['plante'] = (int) $filters['id_plante'];
        }

        $statut = (string) ($filters['statut'] ?? '');
        if ($statut !== '' && array_key_exists($statut, self::STATUTS)) {
            $sql .= ' AND t.statut = :statut';
            $params['statut'] = $statut;
        }

        $q = (string) ($filters['q'] ?? '');
        if ($q !== '') {
            $sql .= ' AND (t.description LIKE :q1 OR p.nom LIKE :q2)';
            $params['q1'] = $params['q2'] = $this->likePattern($q);
        }

        $column = self::TRI_TRAITEMENTS[$sort] ?? 't.date_traitement';
        return $this->fetchAll(
            $sql . ' ORDER BY ' . $column . ' ' . $this->direction($dir) . ', t.id_traitement DESC',
            $params
        );
    }

    // Un traitement + sa plante et le propriétaire (id_user). $idUser non null : null si ce n'est pas le sien (RP3)
    public function getTraitementById(int $id, ?int $idUser = null): ?array
    {
        $sql = 'SELECT t.*, p.id_user, p.nom AS nom_plante
                FROM Traitement t INNER JOIN Plante p ON p.id_plante = t.id_plante
                WHERE t.id_traitement = :id';
        $params = ['id' => $id];
        if ($idUser !== null) {
            $sql .= ' AND p.id_user = :u';
            $params['u'] = $idUser;
        }
        return $this->fetchOne($sql, $params);
    }

    // La plante du traitement ne change pas à la modification
    public function updateTraitement(Traitement $t, int $id, ?int $idUser): bool
    {
        if ($this->getTraitementById($id, $idUser) === null) {
            return false;
        }
        $this->run(
            'UPDATE Traitement SET description = :description, date_traitement = :d, statut = :s WHERE id_traitement = :id',
            ['description' => $t->getDescription(), 'd' => $t->getDateTraitement(), 's' => $t->getStatut(), 'id' => $id]
        );
        return true;
    }

    public function deleteTraitement(int $id, ?int $idUser): bool
    {
        if ($this->getTraitementById($id, $idUser) === null) {
            return false;
        }
        $this->run('DELETE FROM Traitement WHERE id_traitement = :id', ['id' => $id]);
        return true;
    }
}
