<?php
declare(strict_types=1);

// Fonctions communes aux formulaires de mission (Front et Back Office)

// Valeurs du formulaire à partir d'une mission existante (ou valeurs par défaut)
function missionValeurs(?array $m = null): array
{
    return [
        'id_user' => $m['id_user'] ?? '', 'id_drone' => $m['id_drone'] ?? '',
        'type_mission' => $m['type_mission'] ?? 'Surveillance', 'date_mission' => $m['date_mission'] ?? '',
        'zone' => $m['zone'] ?? '', 'statut' => $m['statut'] ?? 'Planifiée',
        'polygone' => $m['polygone'] ?? '', 'id_plante' => $m['id_plante'] ?? '',
    ];
}

function missionSaisie(array $values): array
{
    foreach ($values as $nom => $defaut) {
        // La plante n'est plus dans le formulaire ; le statut n'y est qu'à la modification :
        // dans ces cas on garde la valeur de départ.
        if ($nom === 'id_plante' || ($nom === 'statut' && !isset($_POST['statut']))) {
            continue;
        }
        $recu = $_POST[$nom] ?? '';
        $values[$nom] = is_string($recu) ? trim($recu) : '';
    }
    return $values;
}

function missionObjet(?int $id, int $idUser, array $v): MissionDrone
{
    return new MissionDrone($id, $idUser, (int) $v['id_drone'], $v['date_mission'], $v['zone'], $v['statut'],
        $v['type_mission'], $v['polygone'], $v['id_plante'] === '' ? null : (int) $v['id_plante']);
}

function missionClasseMeteo(?string $avis): string
{
    return match ($avis) {
        'Vol favorable' => 'ok', 'Prudence' => 'attention', 'Vol déconseillé' => 'danger', default => '',
    };
}
