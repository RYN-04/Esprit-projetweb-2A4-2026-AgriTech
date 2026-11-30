<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

// Real figures for the admin dashboard (read-only counts, prepared queries)
class DashboardController
{
    // Returns an array of counts. A table that is missing or empty gives 0 (the error is logged).
    public function getStats(): array
    {
        $queries = [
            'users'         => 'SELECT COUNT(*) FROM User',
            'admins'        => "SELECT COUNT(*) FROM User WHERE role = 'admin'",
            'agriculteurs'  => "SELECT COUNT(*) FROM User WHERE role = 'agriculteur'",
            'actifs'        => "SELECT COUNT(*) FROM User WHERE statut = 'actif'",
            'inactifs'      => "SELECT COUNT(*) FROM User WHERE statut = 'inactif'",
            'drones'        => 'SELECT COUNT(*) FROM Drone',
            'materiel'      => 'SELECT COUNT(*) FROM Materiel',
            'energies'      => 'SELECT COUNT(*) FROM Energie',
            'production'    => "SELECT COUNT(*) FROM Production_Consommation WHERE type_operation = 'Production'",
            'consommation'  => "SELECT COUNT(*) FROM Production_Consommation WHERE type_operation = 'Consommation'",
            'publications'  => 'SELECT COUNT(*) FROM Publication',
            'plantes'       => 'SELECT COUNT(*) FROM Plante',
        ];

        $db = config::getConnexion();
        $stats = [];
        foreach ($queries as $key => $sql) {
            try {
                $query = $db->prepare($sql);
                $query->execute();
                $stats[$key] = (int) $query->fetchColumn();
            } catch (PDOException $e) {
                error_log('AgriTech - dashboard (' . $key . ') : ' . $e->getMessage());
                $stats[$key] = 0;
            }
        }
        return $stats;
    }

    // Total energy (kWh) produced and consumed by all farmers: ['production' => x, 'consommation' => y]
    public function getEnergieTotals(): array
    {
        $totals = ['production' => 0.0, 'consommation' => 0.0];
        try {
            $sql = 'SELECT type_operation, COALESCE(SUM(quantite), 0) AS total
                    FROM Production_Consommation GROUP BY type_operation';
            $query = config::getConnexion()->prepare($sql);
            $query->execute();
            foreach ($query->fetchAll() as $row) {
                $totals[strtolower($row['type_operation'])] = (float) $row['total'];
            }
        } catch (PDOException $e) {
            error_log('AgriTech - dashboard (energie kWh) : ' . $e->getMessage());
        }
        return $totals;
    }
}
