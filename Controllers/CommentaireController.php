<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Commentaire.php';
require_once __DIR__ . '/PublicationController.php';

// Requêtes SQL + validation de la table Commentaire (module Forum).
// Un commentaire appartient à UNE publication (1-N : Publication -> Commentaire).
//
// Règles métiers :
//   RC1  contenu obligatoire, 2 à 500 caractères
//   RC2  la publication commentée doit exister
//   RC3  seul l'auteur modifie ou supprime son commentaire (l'admin peut tout modérer)
//   RC4  anti-spam : 10 commentaires maximum par 10 minutes et par utilisateur
//   RC5  filtre de mots interdits (même liste que les publications)
class CommentaireController
{
    public const CONTENU_MIN = 2;
    public const CONTENU_MAX = 500;
    public const MAX_PAR_10MIN = 10; // RC4

    // ===============================================================
    // Validation (mêmes règles que Views/forum/forum.js, formulaire "commentaire")
    // ===============================================================

    // $idUser : à l'ajout, sert au contrôle RC4. $idPublication = 0 : pas de contrôle de publication (modification)
    public function validate(string $contenu, int $idPublication, ?int $idUser = null, bool $isNew = true): array
    {
        $errors = [];
        $length = mb_strlen($contenu);
        if ($contenu === '') {
            $errors['contenu'] = 'Le commentaire est obligatoire.';
        } elseif ($length < self::CONTENU_MIN || $length > self::CONTENU_MAX) {
            $errors['contenu'] = 'Le commentaire doit contenir entre ' . self::CONTENU_MIN . ' et ' . self::CONTENU_MAX . ' caractères.';
        } elseif (PublicationController::hasBannedWord($contenu)) {
            $errors['contenu'] = 'Votre texte contient un mot interdit. Merci de rester respectueux.';
        } elseif ($isNew && $idUser !== null && $this->countRecent($idUser) >= self::MAX_PAR_10MIN) {
            $errors['contenu'] = 'Trop de commentaires en peu de temps. Patientez quelques minutes.';
        }
        if ($isNew && (new PublicationController())->getPublicationById($idPublication) === null) {
            $errors['id_publication'] = 'Choisissez une publication valide.'; // RC2
        }
        return $errors;
    }

    // RC4 : commentaires de cet utilisateur dans les 10 dernières minutes
    public function countRecent(int $idUser): int
    {
        $query = config::getConnexion()->prepare(
            'SELECT COUNT(*) FROM Commentaire WHERE id_user = :id AND date_com >= (NOW() - INTERVAL 10 MINUTE)'
        );
        $query->execute(['id' => $idUser]);
        return (int) $query->fetchColumn();
    }

    // ===============================================================
    // CRUD
    // ===============================================================

    // Commentaires d'une publication, avec l'auteur (JOIN), du plus ancien au plus récent
    public function listByPublication(int $idPublication): array
    {
        $sql = 'SELECT c.id_commentaire, c.id_user, c.id_publication, c.contenu, c.date_com,
                       u.nom, u.prenom, u.photo
                FROM Commentaire c
                JOIN User u ON u.id_user = c.id_user
                WHERE c.id_publication = :id
                ORDER BY c.date_com ASC, c.id_commentaire ASC';
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $idPublication]);
        return $query->fetchAll();
    }

    // Tous les commentaires (admin) avec auteur + extrait de la publication (double JOIN).
    // $filters : q (texte ou auteur), id_publication
    public function listAll(array $filters = []): array
    {
        $where = [];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(c.contenu LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3)';
            $params['q1'] = '%' . addcslashes($q, '%_\\') . '%';
            $params['q2'] = '%' . addcslashes($q, '%_\\') . '%';
            $params['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $idPublication = (int) ($filters['id_publication'] ?? 0);
        if ($idPublication > 0) {
            $where[] = 'c.id_publication = :id_pub';
            $params['id_pub'] = $idPublication;
        }
        $sql = 'SELECT c.id_commentaire, c.id_user, c.id_publication, c.contenu, c.date_com,
                       u.nom, u.prenom, p.contenu AS contenu_publication
                FROM Commentaire c
                JOIN User u ON u.id_user = c.id_user
                JOIN Publication p ON p.id_publication = c.id_publication'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . '
                ORDER BY c.date_com DESC, c.id_commentaire DESC';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function getCommentaireById(int $id): ?array
    {
        $query = config::getConnexion()->prepare('SELECT * FROM Commentaire WHERE id_commentaire = :id');
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row ?: null;
    }

    // RC3 : le commentaire d'un autre utilisateur est traité comme introuvable
    public function getCommentaireForUser(int $id, int $idUser): ?array
    {
        $row = $this->getCommentaireById($id);
        return ($row !== null && (int) $row['id_user'] === $idUser) ? $row : null;
    }

    public function addCommentaire(Commentaire $commentaire): void
    {
        $sql = 'INSERT INTO Commentaire (id_user, id_publication, contenu) VALUES (:id_user, :id_publication, :contenu)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'id_user'        => $commentaire->getIdUser(),
            'id_publication' => $commentaire->getIdPublication(),
            'contenu'        => $commentaire->getContenu(),
        ]);
    }

    // $idUser = null : admin. Sinon l'auteur est dans le WHERE (RC3). La publication ne change pas.
    public function updateCommentaire(Commentaire $commentaire, int $id, ?int $idUser): bool
    {
        $sql = 'UPDATE Commentaire SET contenu = :contenu WHERE id_commentaire = :id';
        $params = ['contenu' => $commentaire->getContenu(), 'id' => $id];
        if ($idUser !== null) {
            $sql .= ' AND id_user = :id_user';
            $params['id_user'] = $idUser;
        }
        if ($this->getCommentaireById($id) === null || ($idUser !== null && $this->getCommentaireForUser($id, $idUser) === null)) {
            return false;
        }
        config::getConnexion()->prepare($sql)->execute($params);
        return true;
    }

    // $idUser = null : admin. false si introuvable (ou pas le sien).
    public function deleteCommentaire(int $id, ?int $idUser): bool
    {
        $sql = 'DELETE FROM Commentaire WHERE id_commentaire = :id';
        $params = ['id' => $id];
        if ($idUser !== null) {
            $sql .= ' AND id_user = :id_user';
            $params['id_user'] = $idUser;
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->rowCount() > 0;
    }
}
