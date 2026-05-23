<?php
// Affiche le nom et le niveau de l'utilisateur connecté.
$user_nom = $_SESSION['user_nom'] ?? 'Invité';
$user_niveau = $_SESSION['user_niveau'] ?? '';
?>
<header class="header">
  <h1>🏭 Système de Gestion d'Usines</h1>
  <p class="subtitle">Projet BTS</p>
  <p class="user-info">Connecté : <strong><?php echo htmlspecialchars($user_nom); ?></strong> (<?php echo htmlspecialchars($user_niveau); ?>)</p>
</header>
<!-- Navigation principale du projet -->
<nav class="nav">
  <ul style="list-style:none; padding:0; margin:0; display:flex; justify-content:center; gap:1rem; align-items:center;">
    <li><a href="dashboard.php">🏠 Accueil</a></li>
    <li><a href="usines.php">🏭 Usines</a></li>
    <li><a href="machines.php">⚙️ Machines</a></li>
    <li><a href="employes.php">👥 Employés</a></li>
    <li><a href="statistiques.php">📊 Statistiques</a></li>
    <li><a href="utilisateurs.php">🔐 Utilisateurs</a></li>
    <li><a href="logout.php">🚪 Déconnexion</a></li>
  </ul>
</nav>