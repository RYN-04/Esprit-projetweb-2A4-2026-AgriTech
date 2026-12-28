<?php
declare(strict_types=1);

// Calculs sur la zone dessinée (mêmes formules que Views/drones/mission.js)
class ZoneGeo
{
    public const POINTS_MIN = 3;
    public const POINTS_MAX = 50;
    public const SURFACE_MAX_HA = 1000.0;
    // Estimation : minutes de vol par hectare selon le type de mission
    public const MIN_PAR_HA = ['Surveillance' => 1.5, 'Cartographie' => 2.5, 'Pulvérisation' => 6.0];
    private const PREPARATION_MIN = 5;

    // JSON -> liste de [lat, lng] ; null si le contenu est invalide
    public static function lire(string $json): ?array
    {
        $points = json_decode($json, true);
        if (!is_array($points) || !array_is_list($points)
            || count($points) < self::POINTS_MIN || count($points) > self::POINTS_MAX) {
            return null;
        }
        foreach ($points as $p) {
            if (!is_array($p) || !array_is_list($p) || count($p) !== 2
                || !(is_int($p[0]) || is_float($p[0])) || !(is_int($p[1]) || is_float($p[1]))
                || abs($p[0]) > 85 || abs($p[1]) > 180) {
                return null;
            }
        }
        return $points;
    }

    // Surface en hectares (projection locale + formule du lacet)
    public static function surfaceHa(array $points): float
    {
        $lat0 = array_sum(array_column($points, 0)) / count($points);
        $mLat = 111320.0;
        $mLng = 111320.0 * cos(deg2rad($lat0));
        $aire = 0.0;
        $n = count($points);
        for ($i = 0; $i < $n; $i++) {
            [$a, $b] = [$points[$i], $points[($i + 1) % $n]];
            $aire += ($a[1] * $mLng) * ($b[0] * $mLat) - ($b[1] * $mLng) * ($a[0] * $mLat);
        }
        return round(abs($aire) / 2 / 10000, 2);
    }

    public static function centre(array $points): array
    {
        return [
            round(array_sum(array_column($points, 0)) / count($points), 6),
            round(array_sum(array_column($points, 1)) / count($points), 6),
        ];
    }

    public static function dureeMin(float $surfaceHa, string $type): int
    {
        return (int) ceil($surfaceHa * (self::MIN_PAR_HA[$type] ?? 2.0)) + self::PREPARATION_MIN;
    }
}
