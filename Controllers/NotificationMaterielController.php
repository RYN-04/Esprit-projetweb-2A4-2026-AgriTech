<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/NotificationMateriel.php';

// SQL queries for the NotificationMateriel table. A user only ever reads / changes their own notifications
// (the recipient is in every WHERE). Notifications are created by CommandeMaterielController (RM15, RM16).
class NotificationMaterielController
{
    public const TYPES = ['commande', 'stock_bas', 'rupture', 'annulation', 'confirmation', 'refus', 'retour', 'energie'];

    public function addNotification(NotificationMateriel $notification): void
    {
        $sql = 'INSERT INTO NotificationMateriel (id_user, id_materiel, type, message, lu)
                VALUES (:user, :materiel, :type, :message, :lu)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'user'     => $notification->getIdUser(),
            'materiel' => $notification->getIdMateriel(),
            'type'     => $notification->getType(),
            'message'  => mb_substr($notification->getMessage(), 0, 255),
            'lu'       => $notification->isLu() ? 1 : 0,
        ]);
    }

    // Latest notifications of a user, unread first. $type filters on one type (ignored if unknown).
    public function listForUser(int $idUser, string $type = '', int $limit = 100): array
    {
        $sql = 'SELECT n.id_notification, n.id_materiel, n.type, n.message, n.lu, n.date_notif, m.nom AS nom_materiel
                FROM NotificationMateriel n
                LEFT JOIN Materiel m ON m.id_materiel = n.id_materiel
                WHERE n.id_user = :moi';
        $params = ['moi' => $idUser];
        if (in_array($type, self::TYPES, true)) {
            $sql .= ' AND n.type = :type';
            $params['type'] = $type;
        }
        $sql .= ' ORDER BY n.lu ASC, n.date_notif DESC, n.id_notification DESC LIMIT ' . max(1, min($limit, 500));
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    // Number of unread notifications (navbar badge). 0 if the table does not exist yet (migration not imported).
    public function countUnread(int $idUser): int
    {
        try {
            $query = config::getConnexion()->prepare('SELECT COUNT(*) FROM NotificationMateriel WHERE id_user = :moi AND lu = 0');
            $query->execute(['moi' => $idUser]);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log('AgriTech - notifications materiel : ' . $e->getMessage());
            return 0;
        }
    }

    public function markRead(int $idNotification, int $idUser): bool
    {
        $query = config::getConnexion()->prepare('UPDATE NotificationMateriel SET lu = 1 WHERE id_notification = :id AND id_user = :moi');
        $query->execute(['id' => $idNotification, 'moi' => $idUser]);
        return $query->rowCount() > 0;
    }

    public function markAllRead(int $idUser): int
    {
        $query = config::getConnexion()->prepare('UPDATE NotificationMateriel SET lu = 1 WHERE id_user = :moi AND lu = 0');
        $query->execute(['moi' => $idUser]);
        return $query->rowCount();
    }

    // Deletes the notifications already read (a user cleans their list)
    public function deleteRead(int $idUser): int
    {
        $query = config::getConnexion()->prepare('DELETE FROM NotificationMateriel WHERE id_user = :moi AND lu = 1');
        $query->execute(['moi' => $idUser]);
        return $query->rowCount();
    }
}
