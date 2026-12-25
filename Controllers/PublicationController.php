<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Publication.php';

// Requêtes SQL + validation de la table Publication (module Forum).
// Requêtes préparées uniquement. validate() retourne [champ => message] (tableau vide = valide).
//
// Règles métiers :
//  Simples
//   RF1  contenu obligatoire, 10 à 2000 caractères
//   RF2  image facultative : jpg / png / webp, 2 Mo max, type MIME réel vérifié, fichier renommé
//   RF3  seul l'auteur modifie ou supprime sa publication (l'admin peut tout modérer)
//  Avancées
//   RF4  anti-spam : 5 publications maximum par heure et par utilisateur
//   RF5  anti-doublon : on ne peut pas publier deux fois exactement le même texte
//   RF6  filtre de mots interdits (insultes) : la publication est refusée
//   RF7  suppression d'une publication = suppression de ses commentaires (FK CASCADE) et de son image
//   RF8  filtre « sans réponse » + tri « plus commentées » pour aider les questions restées sans réponse
class PublicationController
{
    public const CONTENU_MIN = 10;
    public const CONTENU_MAX = 2000;
    public const IMAGE_MAX = 2097152;      // 2 Mo
    public const MAX_PAR_HEURE = 5;        // RF4
    // RF6 : liste simple (le JavaScript reçoit la même liste via un attribut data-)
    public const MOTS_INTERDITS = ['idiot', 'imbecile', 'imbécile', 'stupide', 'connard', 'merde', 'escroc'];

    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    // Colonnes triables : clé URL => expression SQL (jamais d'entrée utilisateur dans ORDER BY)
    private const SORTS = [
        'recent'    => 'p.date_pub DESC',
        'ancien'    => 'p.date_pub ASC',
        'commentees' => 'nb_commentaires DESC, p.date_pub DESC',
    ];

    // ===============================================================
    // Validation (mêmes règles que Views/forum/forum.js, formulaire "publication")
    // ===============================================================

    // $idUser + $excludeId : à l'ajout ($excludeId = null) on contrôle aussi RF4 et RF5.
    // $file = $_FILES['image'] ou null
    public function validate(string $contenu, ?array $file, ?int $idUser = null, ?int $excludeId = null): array
    {
        $errors = [];
        $length = mb_strlen($contenu);
        if ($contenu === '') {
            $errors['contenu'] = 'Le contenu est obligatoire.';
        } elseif ($length < self::CONTENU_MIN || $length > self::CONTENU_MAX) {
            $errors['contenu'] = 'Le contenu doit contenir entre ' . self::CONTENU_MIN . ' et ' . self::CONTENU_MAX . ' caractères.';
        } elseif (self::hasBannedWord($contenu)) {
            $errors['contenu'] = 'Votre texte contient un mot interdit. Merci de rester respectueux.';
        } elseif ($excludeId === null && $idUser !== null) {
            if ($this->countRecent($idUser) >= self::MAX_PAR_HEURE) {
                $errors['contenu'] = 'Limite atteinte : ' . self::MAX_PAR_HEURE . ' publications par heure. Réessayez plus tard.';
            } elseif ($this->duplicateExists($idUser, $contenu)) {
                $errors['contenu'] = 'Vous avez déjà publié exactement ce texte.';
            }
        }

        $imageError = $this->validateImage($file);
        if ($imageError !== '') {
            $errors['image'] = $imageError;
        }
        return $errors;
    }

    // true si le texte contient un mot interdit (mot entier, sans tenir compte de la casse)
    public static function hasBannedWord(string $text): bool
    {
        $text = mb_strtolower($text);
        foreach (self::MOTS_INTERDITS as $word) {
            if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/u', $text) === 1) {
                return true;
            }
        }
        return false;
    }

    // Contrôle de l'image envoyée : '' si OK ou si aucune image n'a été choisie
    private function validateImage(?array $file): string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return 'L\'image est trop lourde (2 Mo maximum).';
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return 'L\'envoi de l\'image a échoué. Réessayez.';
        }
        if ((int) $file['size'] > self::IMAGE_MAX) {
            return 'L\'image est trop lourde (2 Mo maximum).';
        }
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::IMAGE_EXTENSIONS, true)) {
            return 'Format refusé : utilisez une image JPG, PNG ou WEBP.';
        }
        // type MIME réel (lu dans le fichier, pas celui annoncé par le navigateur)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file((string) $file['tmp_name']);
        if (!isset(self::IMAGE_TYPES[$mime])) {
            return 'Ce fichier n\'est pas une image JPG, PNG ou WEBP valide.';
        }
        return '';
    }

    // Enregistre l'image validée sous un nom généré (le nom du client n'est jamais utilisé)
    private function saveImage(array $file): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $extension = self::IMAGE_TYPES[$finfo->file((string) $file['tmp_name'])];
        $dir = self::uploadDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . $name)) {
            throw new RuntimeException('Impossible d\'enregistrer l\'image.');
        }
        return $name;
    }

    private static function uploadDir(): string
    {
        return __DIR__ . '/../Views/uploads/forum/';
    }

    private function deleteImageFile(?string $name): void
    {
        if ($name !== null && $name !== '') {
            $path = self::uploadDir() . basename($name);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    // RF4 : nombre de publications de cet utilisateur dans la dernière heure
    public function countRecent(int $idUser): int
    {
        $query = config::getConnexion()->prepare(
            'SELECT COUNT(*) FROM Publication WHERE id_user = :id AND date_pub >= (NOW() - INTERVAL 1 HOUR)'
        );
        $query->execute(['id' => $idUser]);
        return (int) $query->fetchColumn();
    }

    // RF5 : cet utilisateur a-t-il déjà publié exactement ce texte ?
    public function duplicateExists(int $idUser, string $contenu): bool
    {
        $query = config::getConnexion()->prepare(
            'SELECT COUNT(*) FROM Publication WHERE id_user = :id AND TRIM(contenu) = :contenu'
        );
        $query->execute(['id' => $idUser, 'contenu' => trim($contenu)]);
        return (int) $query->fetchColumn() > 0;
    }

    // ===============================================================
    // CRUD
    // ===============================================================

    // Liste avec JOIN (auteur) + LEFT JOIN (nombre de commentaires).
    // $filters : q (texte ou auteur), id_user (ses publications), sans_reponse ('1')
    public function listPublications(array $filters = [], string $order = 'recent'): array
    {
        $where = [];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(p.contenu LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3)';
            $params['q1'] = '%' . addcslashes($q, '%_\\') . '%';
            $params['q2'] = '%' . addcslashes($q, '%_\\') . '%';
            $params['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $idUser = (int) ($filters['id_user'] ?? 0);
        if ($idUser > 0) {
            $where[] = 'p.id_user = :id_user';
            $params['id_user'] = $idUser;
        }
        $having = (($filters['sans_reponse'] ?? '') === '1') ? ' HAVING nb_commentaires = 0' : '';
        $orderBy = self::SORTS[$order] ?? self::SORTS['recent'];

        $sql = 'SELECT p.id_publication, p.id_user, p.contenu, p.date_pub, p.image,
                       u.nom, u.prenom, u.photo, COUNT(c.id_commentaire) AS nb_commentaires
                FROM Publication p
                JOIN User u ON u.id_user = p.id_user
                LEFT JOIN Commentaire c ON c.id_publication = p.id_publication'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . '
                GROUP BY p.id_publication, p.id_user, p.contenu, p.date_pub, p.image, u.nom, u.prenom, u.photo'
             . $having . ' ORDER BY ' . $orderBy;
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // Une publication avec son auteur et son nombre de commentaires (null si introuvable)
    public function getPublicationById(int $id): ?array
    {
        $sql = 'SELECT p.id_publication, p.id_user, p.contenu, p.date_pub, p.image,
                       u.nom, u.prenom, u.photo, COUNT(c.id_commentaire) AS nb_commentaires
                FROM Publication p
                JOIN User u ON u.id_user = p.id_user
                LEFT JOIN Commentaire c ON c.id_publication = p.id_publication
                WHERE p.id_publication = :id
                GROUP BY p.id_publication, p.id_user, p.contenu, p.date_pub, p.image, u.nom, u.prenom, u.photo';
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // RF3 : la publication d'un autre utilisateur est traitée comme introuvable
    public function getPublicationForUser(int $id, int $idUser): ?array
    {
        $row = $this->getPublicationById($id);
        return ($row !== null && (int) $row['id_user'] === $idUser) ? $row : null;
    }

    // Retourne l'id créé. $file = $_FILES['image'] (déjà validé) ou null
    public function addPublication(Publication $publication, ?array $file = null): int
    {
        $image = null;
        if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $image = $this->saveImage($file);
        }
        $sql = 'INSERT INTO Publication (id_user, contenu, image) VALUES (:id_user, :contenu, :image)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'id_user' => $publication->getIdUser(),
            'contenu' => $publication->getContenu(),
            'image'   => $image,
        ]);
        return (int) config::getConnexion()->lastInsertId();
    }

    // $idUser = null : admin (modère tout). Sinon l'auteur est dans le WHERE (RF3).
    // $removeImage = true : supprime l'image actuelle. Un nouveau fichier remplace l'ancien.
    // false si la publication n'existe pas (ou n'est pas à cet utilisateur).
    public function updatePublication(Publication $publication, int $id, ?int $idUser, ?array $file = null, bool $removeImage = false): bool
    {
        $current = $this->getPublicationById($id);
        if ($current === null || ($idUser !== null && (int) $current['id_user'] !== $idUser)) {
            return false;
        }
        $image = $current['image'];
        if ($removeImage) {
            $image = null;
        }
        if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $image = $this->saveImage($file);
        }
        $query = config::getConnexion()->prepare(
            'UPDATE Publication SET contenu = :contenu, image = :image WHERE id_publication = :id'
        );
        $query->execute(['contenu' => $publication->getContenu(), 'image' => $image, 'id' => $id]);
        if ($image !== $current['image']) {
            $this->deleteImageFile($current['image']); // ancienne image devenue inutile
        }
        return true;
    }

    // RF7 : les commentaires partent avec la publication (ON DELETE CASCADE), l'image aussi.
    // $idUser = null : admin. false si introuvable (ou pas la sienne).
    public function deletePublication(int $id, ?int $idUser): bool
    {
        $current = $this->getPublicationById($id);
        if ($current === null || ($idUser !== null && (int) $current['id_user'] !== $idUser)) {
            return false;
        }
        $query = config::getConnexion()->prepare('DELETE FROM Publication WHERE id_publication = :id');
        $query->execute(['id' => $id]);
        $this->deleteImageFile($current['image']);
        return $query->rowCount() > 0;
    }

    // Compteurs pour l'en-tête des pages
    public function getStats(?int $idUser = null): array
    {
        $params = [];
        $where = '';
        if ($idUser !== null) {
            $where = ' WHERE p.id_user = :id';
            $params['id'] = $idUser;
        }
        $sql = 'SELECT COUNT(*) AS total, COALESCE(SUM(t.nb = 0), 0) AS sans_reponse
                FROM (SELECT p.id_publication, COUNT(c.id_commentaire) AS nb
                      FROM Publication p LEFT JOIN Commentaire c ON c.id_publication = p.id_publication'
             . $where . ' GROUP BY p.id_publication) t';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        $row = $query->fetch();
        return ['total' => (int) $row['total'], 'sans_reponse' => (int) $row['sans_reponse']];
    }
}
