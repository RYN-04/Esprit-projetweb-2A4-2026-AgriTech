<?php
declare(strict_types=1);

// Petits helpers d'affichage du module Forum (pages agriculteur et admin).

if (!function_exists('e')) {
    // Affiche une valeur en sécurité (anti XSS)
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Valeur texte d'un paramètre ($_GET / $_POST) : '' si absent ou si ce n'est pas une chaîne
function forumParam(array $source, string $key): string
{
    return (isset($source[$key]) && is_string($source[$key])) ? trim($source[$key]) : '';
}

// Fichier envoyé ($_FILES) : null si absent ou si la structure est truquée (ex: image[])
function forumFile(string $key): ?array
{
    $file = $_FILES[$key] ?? null;
    if (!is_array($file) || !isset($file['error'], $file['name'], $file['tmp_name'], $file['size'])
        || !is_int($file['error']) || !is_string($file['name']) || !is_string($file['tmp_name'])) {
        return null;
    }
    return $file;
}

// Message d'erreur placé sous un champ (rien si pas d'erreur)
function forumError(array $errors, string $name): string
{
    return isset($errors[$name]) ? '<span class="field-error">' . e($errors[$name]) . '</span>' : '';
}

// Classe CSS "invalid" si le champ a une erreur
function forumInvalid(array $errors, string $name): string
{
    return isset($errors[$name]) ? 'invalid' : '';
}

// Messages ?ok=... / ?erreur=... après une redirection
function forumFlash(array $okMessages, array $errorMessages): array
{
    $ok = forumParam($_GET, 'ok');
    $err = forumParam($_GET, 'erreur');
    return [$okMessages[$ok] ?? '', $errorMessages[$err] ?? ''];
}

function forumDate(?string $date): string
{
    return $date === null ? '' : date('d/m/Y à H:i', strtotime($date));
}

// Début d'un texte (pour les listes) ; le texte complet est dans la page de la publication
function forumExcerpt(string $text, int $max = 300): string
{
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max) . '…' : $text;
}

// Initiale de l'auteur (pastille ronde)
function forumInitial(string $prenom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1));
}

// Liste des mots interdits au format JSON pour le JavaScript (même liste que PHP, une seule source)
function forumBannedJson(): string
{
    return e(json_encode(PublicationController::MOTS_INTERDITS, JSON_UNESCAPED_UNICODE));
}

// Choix « Trier par » : valeur => libellé
function forumSortChoices(): array
{
    return ['recent' => 'Plus récentes', 'ancien' => 'Plus anciennes', 'commentees' => 'Plus commentées'];
}

// Adresse complète de la page d'une publication (pour le bouton « Partager »).
// À appeler depuis une page de Views/forum/ : publication.php se trouve dans le même dossier.
function forumShareUrl(int $idPublication): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host) !== 1) {
        $host = 'localhost'; // en-tête Host inattendu : on n'y fait pas confiance
    }
    $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/publication.php?id=' . $idPublication;
}
