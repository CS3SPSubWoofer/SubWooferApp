<?php

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function isValidCsrfToken(?string $sessionToken, $submittedToken): bool
{
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    return hash_equals($sessionToken, $submittedToken);
}

function isValidPlaylistName($name): bool
{
    if (!is_string($name)) {
        return false;
    }

    $trimmed = trim($name);
    return $trimmed !== '' && mb_strlen($trimmed) <= 100;
}
?>