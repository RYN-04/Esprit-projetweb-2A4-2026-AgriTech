<?php
declare(strict_types=1);

// Prévisions Open-Meteo (gratuit, sans clé) + avis de vol.
// Une panne de l'API ne bloque jamais l'enregistrement d'une mission : on renvoie null.
class Meteo
{
    private const URL = 'https://api.open-meteo.com/v1/forecast';
    public const JOURS_PREVISION = 15;

    public static function prevision(float $lat, float $lng, string $date, string $type): ?array
    {
        $min = date('Y-m-d');
        $max = date('Y-m-d', strtotime('+' . self::JOURS_PREVISION . ' days'));
        if ($date < $min || $date > $max) {
            return null;
        }
        $url = self::URL . '?' . http_build_query([
            'latitude' => $lat, 'longitude' => $lng, 'timezone' => 'auto',
            'start_date' => $date, 'end_date' => $date,
            'daily' => 'wind_speed_10m_max,wind_gusts_10m_max,precipitation_probability_max,temperature_2m_max,temperature_2m_min',
        ]);
        $json = self::telecharger($url);
        $jour = $json === null ? null : self::extraire($json);
        return $jour === null ? null : self::analyser($jour, $type);
    }

    public static function extraire(string $json): ?array
    {
        $d = json_decode($json, true)['daily'] ?? null;
        $cles = [
            'vent' => 'wind_speed_10m_max', 'rafales' => 'wind_gusts_10m_max', 'pluie' => 'precipitation_probability_max',
            'tmax' => 'temperature_2m_max', 'tmin' => 'temperature_2m_min',
        ];
        $jour = [];
        foreach ($cles as $nom => $cle) {
            if (!isset($d[$cle][0]) || !is_numeric($d[$cle][0])) {
                return null;
            }
            $jour[$nom] = (float) $d[$cle][0];
        }
        return $jour;
    }

    // Seuils indicatifs ; la pulvérisation tolère moins de vent (dérive du produit)
    public static function analyser(array $j, string $type): array
    {
        $ventMax = $type === 'Pulvérisation' ? 19 : 30;
        $raisons = [];
        if ($j['vent'] > $ventMax) { $raisons[] = 'vent fort'; }
        if ($j['rafales'] > 45) { $raisons[] = 'rafales'; }
        if ($j['pluie'] > 60) { $raisons[] = 'pluie probable'; }
        if ($j['tmax'] > 40 || $j['tmin'] < -10) { $raisons[] = 'température extrême'; }

        if ($raisons !== []) {
            $avis = 'Vol déconseillé';
        } elseif ($j['vent'] > $ventMax - 10 || $j['pluie'] > 30) {
            $avis = 'Prudence';
        } else {
            $avis = 'Vol favorable';
        }
        $resume = sprintf('Vent %d km/h (rafales %d), pluie %d %%, %d à %d °C',
            round($j['vent']), round($j['rafales']), round($j['pluie']), round($j['tmin']), round($j['tmax']));
        return ['avis' => $avis, 'resume' => $resume, 'raisons' => $raisons];
    }

    private static function telecharger(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $c = curl_init($url);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3]);
            $reponse = curl_exec($c);
            $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
            if ($reponse === false || $code !== 200) {
                error_log('AgriTech - météo : ' . (curl_error($c) ?: 'HTTP ' . $code));
                return null;
            }
            return (string) $reponse;
        }
        $reponse = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
        return $reponse === false ? null : $reponse;
    }
}
