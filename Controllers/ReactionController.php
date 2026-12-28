<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Reaction.php';
require_once __DIR__ . '/PublicationController.php';

// Requêtes SQL de la table Reaction (module Forum) : « j'aime », « j'adore »…
//
// Règles métiers :
//   RR1  le type de réaction doit être dans la liste TYPES
//   RR2  la publication doit exister
//   RR3  une seule réaction par utilisateur et par publication (clé primaire) :
//        un autre type remplace l'ancien, le même type une 2e fois retire la réaction (comme Facebook)
class ReactionController
{
    // clé enregistrée en base => [emoji, libellé]
    public const TYPES = [
        'like' => ['👍', "J'aime"],
        'love' => ['❤️', "J'adore"],
        'haha' => ['😂', 'Haha'],
        'wow'  => ['😮', 'Wouah'],
        'sad'  => ['😢', 'Triste'],
    ];

    // Validation : [champ => message], tableau vide = valide
    public function validate(int $idPublication, string $type): array
    {
        $errors = [];
        if (!isset(self::TYPES[$type])) {
            $errors['type'] = 'Réaction invalide.'; // RR1
        }
        if ((new PublicationController())->getPublicationById($idPublication) === null) {
            $errors['id_publication'] = 'Publication introuvable.'; // RR2
        }
        return $errors;
    }

    // RR3 : ajoute, remplace ou retire la réaction de cet utilisateur
    public function toggle(Reaction $reaction): void
    {
        $pdo = config::getConnexion();
        $query = $pdo->prepare('SELECT type FROM Reaction WHERE id_publication = :p AND id_user = :u');
        $query->execute(['p' => $reaction->getIdPublication(), 'u' => $reaction->getIdUser()]);
        $old = $query->fetchColumn();

        if ($old === $reaction->getType()) {
            $sql = 'DELETE FROM Reaction WHERE id_publication = :p AND id_user = :u';
            $params = ['p' => $reaction->getIdPublication(), 'u' => $reaction->getIdUser()];
        } elseif ($old !== false) {
            $sql = 'UPDATE Reaction SET type = :t, date_reaction = NOW() WHERE id_publication = :p AND id_user = :u';
            $params = ['t' => $reaction->getType(), 'p' => $reaction->getIdPublication(), 'u' => $reaction->getIdUser()];
        } else {
            $sql = 'INSERT INTO Reaction (id_publication, id_user, type) VALUES (:p, :u, :t)';
            $params = ['t' => $reaction->getType(), 'p' => $reaction->getIdPublication(), 'u' => $reaction->getIdUser()];
        }
        $pdo->prepare($sql)->execute($params);
    }

    // Résumé de plusieurs publications en 2 requêtes (pas une requête par publication) :
    // [id_publication => ['counts' => [type => nombre], 'total' => n, 'mine' => type ou null]]
    public function summaryFor(array $idPublications, int $idUser): array
    {
        $summary = [];
        $ids = array_values(array_unique(array_map('intval', $idPublications)));
        foreach ($ids as $id) {
            $summary[$id] = ['counts' => [], 'total' => 0, 'mine' => null];
        }
        if (count($ids) === 0) {
            return $summary;
        }
        try {
            $pdo = config::getConnexion();
            $marks = implode(',', array_fill(0, count($ids), '?')); // un ? par id (requête préparée)

            $query = $pdo->prepare("SELECT id_publication, type, COUNT(*) AS n FROM Reaction
                                    WHERE id_publication IN ($marks) GROUP BY id_publication, type");
            $query->execute($ids);
            foreach ($query->fetchAll() as $row) {
                if (!isset(self::TYPES[$row['type']])) {
                    continue; // type inconnu (ligne modifiée à la main) : ignoré
                }
                $summary[(int) $row['id_publication']]['counts'][$row['type']] = (int) $row['n'];
                $summary[(int) $row['id_publication']]['total'] += (int) $row['n'];
            }

            $query = $pdo->prepare("SELECT id_publication, type FROM Reaction
                                    WHERE id_user = ? AND id_publication IN ($marks)");
            $query->execute(array_merge([$idUser], $ids));
            foreach ($query->fetchAll() as $row) {
                if (!isset(self::TYPES[$row['type']])) {
                    continue;
                }
                $summary[(int) $row['id_publication']]['mine'] = $row['type'];
            }
        } catch (PDOException $e) {
            // table Reaction absente (migration_forum_reactions.sql pas encore importée) : le forum reste utilisable
            error_log('AgriTech - réactions : ' . $e->getMessage());
            foreach ($summary as $id => $unused) {
                $summary[$id] = ['counts' => [], 'total' => 0, 'mine' => null];
            }
        }
        return $summary;
    }
}
