<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Evite les warnings/exceptions mysqli bruyants pendant les tentatives de connexion.
mysqli_report(MYSQLI_REPORT_OFF);

// Configuration prioritaire: hebergement en ligne (InfinityFree).
// IMPORTANT: les identifiants reels sont stockes dans config.local.php
// (non versionne sur GitHub). Voir README pour la procedure de deploiement.
$infinity = [
    'host' => '',
    'user' => '',
    'pass' => '',
    'db'   => ''
];

// Surcharge depuis config.local.php si present (deploiement reel)
if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// Configuration de secours: Wamp local.
$local = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'db' => 'projetbts1'
];

// Tentative InfinityFree d'abord, puis fallback local si echec.
$connexion = null;
$infinityError = '';

$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$serverName = $_SERVER['SERVER_NAME'] ?? '';
$isLocalRuntime = $httpHost === 'localhost'
    || $httpHost === '127.0.0.1'
    || $httpHost === '::1'
    || stripos($httpHost, 'localhost:') === 0
    || stripos($httpHost, '127.0.0.1:') === 0
    || $serverName === 'localhost'
    || $serverName === '127.0.0.1'
    || $serverName === '::1';

$resolvedInfinityHost = gethostbyname($infinity['host']);
$canResolveInfinity = $resolvedInfinityHost !== $infinity['host'];

if (!$isLocalRuntime && $canResolveInfinity) {
    $connexion = @mysqli_connect($infinity['host'], $infinity['user'], $infinity['pass'], $infinity['db']);

    if (!$connexion) {
        $infinityError = mysqli_connect_error();
    }
} elseif (!$canResolveInfinity) {
    $infinityError = 'DNS InfinityFree introuvable';
} else {
    $infinityError = 'Execution en local';
}

if ($connexion) {
    $db_mode = 'infinity';
    $serveur = $infinity['host'];
    $login = $infinity['user'];
    $pass = $infinity['pass'];
    $bdd = $infinity['db'];
} else {
    if ($infinityError === '') {
        $infinityError = mysqli_connect_error();
    }

    $connexion = @mysqli_connect($local['host'], $local['user'], $local['pass'], $local['db']);

    if (!$connexion) {
        die('Erreur de connexion BDD. InfinityFree: ' . $infinityError . ' | Local: ' . mysqli_connect_error());
    }

    $db_mode = 'local';
    $serveur = $local['host'];
    $login = $local['user'];
    $pass = $local['pass'];
    $bdd = $local['db'];
}

mysqli_set_charset($connexion, 'utf8mb4');

?>

