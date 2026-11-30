<?php
// Connexion à la base de données (PDO, singleton)
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            $host = 'localhost';
            $dbname = 'agritech';
            $user = 'root';
            $password = '';

            try {
                self::$pdo = new PDO(
                    "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                    $user,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                );
            } catch (PDOException $e) {
                // On log le détail pour les développeurs, l'utilisateur voit un message générique
                error_log('AgriTech - connexion BD : ' . $e->getMessage());
                http_response_code(500);
                die('Service momentanément indisponible. Réessayez plus tard.');
            }
        }
        return self::$pdo;
    }
}
