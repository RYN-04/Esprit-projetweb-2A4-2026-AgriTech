<?php
declare(strict_types=1);

// Validation PHP partagée par les formulaires admin (mêmes règles que register.php et validation.js).
// Retourne le message d'erreur, ou '' si la valeur est valide.
function validateName(string $value, string $label): string
{
    if ($value === '') {
        return $label . ' est obligatoire.';
    }
    if (mb_strlen($value) < 2 || mb_strlen($value) > 100) {
        return $label . ' doit contenir entre 2 et 100 caractères.';
    }
    if (!preg_match("/^[\\p{L} '\\-]+$/u", $value)) {
        return $label . ' ne doit contenir que des lettres.';
    }
    return '';
}
