<?php
require_once __DIR__ . '/../config/config.php';
// assure la connexion $connexion (compatible avec le reste du projet)
if (!isset($connexion) || !($connexion instanceof mysqli)) {
    $connexion = new mysqli($serveur, $login, $pass, $bdd);
    if ($connexion->connect_errno) {
        die('DB connect error: ' . $connexion->connect_error);
    }
}
// helper d'échappement court
function esc($s) { return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_validate(?string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}