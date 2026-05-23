<?php
if (session_status() === PHP_SESSION_NONE) session_start();
// Charge la configuration commune si elle n'est pas encore disponible.
require_once __DIR__ . '/../config/config.php';
$page_title = $page_title ?? 'Gestion d\'Usines';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo htmlspecialchars($page_title); ?></title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
<!-- Menu principal partagé entre toutes les pages -->
<?php include_once __DIR__ . '/menu.php'; ?>
<div class="content">