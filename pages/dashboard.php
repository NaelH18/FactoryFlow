<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';
$page_title = "Gestion d'Usines - Accueil";
require_once __DIR__ . '/../includes/header.php';

// Vue d'ensemble du projet avec accès rapide aux modules.
?>
            <?php
            // Compteurs globaux calculés depuis la base de données.
            $nb_usines = (int) mysqli_fetch_row(mysqli_query($connexion, "SELECT COUNT(*) FROM usines"))[0];
            $nb_machines = (int) mysqli_fetch_row(mysqli_query($connexion, "SELECT COUNT(*) FROM machines"))[0];
            $nb_employes = (int) mysqli_fetch_row(mysqli_query($connexion, "SELECT COUNT(*) FROM employes"))[0];
            $nb_productions = (int) mysqli_fetch_row(mysqli_query($connexion, "SELECT COUNT(*) FROM productions"))[0];
            $nb_utilisateurs = (int) mysqli_fetch_row(mysqli_query($connexion, "SELECT COUNT(*) FROM utilisateurs"))[0];

                        $dbMode = $db_mode ?? 'inconnu';
                        $isLocalMode = $dbMode === 'local';
                        $modeLabel = $isLocalMode ? 'LOCAL' : ($dbMode === 'infinity' ? 'EN LIGNE' : 'INCONNU');
            ?>
            <!-- Raccourcis vers les modules métier du projet -->
                        <div class="dashboard-title-row">
                            <h2>Tableau de bord</h2>
                            <span class="env-badge <?php echo $isLocalMode ? 'env-local' : 'env-online'; ?>">
                                Mode: <?php echo htmlspecialchars($modeLabel); ?>
                            </span>
                        </div>
            <div class="dashboard-stats">
              <div class="stat-card"><div class="stat-value"><?php echo $nb_usines; ?></div><div class="stat-label">Usines</div></div>
              <div class="stat-card"><div class="stat-value"><?php echo $nb_machines; ?></div><div class="stat-label">Machines</div></div>
              <div class="stat-card"><div class="stat-value"><?php echo $nb_employes; ?></div><div class="stat-label">Employés</div></div>
              <div class="stat-card"><div class="stat-value"><?php echo $nb_productions; ?></div><div class="stat-label">Productions</div></div>
              <div class="stat-card"><div class="stat-value"><?php echo $nb_utilisateurs; ?></div><div class="stat-label">Utilisateurs</div></div>
            </div>

            <div class="cards">
                <div class="card">
                    <h3>🏭 Gestion des Usines</h3>
                    <p>Répertoire des usines avec possibilité d'ajouter, modifier ou supprimer des installations industrielles.</p>
                    <a href="usines.php" class="btn">Gérer les usines</a>
                </div>
                <div class="card">
                    <h3>⚙️ Gestion des Machines</h3>
                    <p>Administration des machines par usine, suivi des productions et consommations.</p>
                    <a href="machines.php" class="btn">Gérer les machines</a>
                </div>
                <div class="card">
                    <h3>👥 Gestion des Employés</h3>
                    <p>Gestion du personnel et attribution aux différentes usines.</p>
                    <a href="employes.php" class="btn">Gérer les employés</a>
                </div>
                <div class="card">
                    <h3>📊 Statistiques</h3>
                    <p>Analyse des performances, production et consommation des machines.</p>
                    <a href="statistiques.php" class="btn">Voir les statistiques</a>
                </div>
                <div class="card">
                    <h3>🔐 Gestion des Utilisateurs</h3>
                    <p>Administration des comptes utilisateurs avec différents niveaux d'accès.</p>
                    <a href="utilisateurs.php" class="btn">Gérer les utilisateurs</a>
                </div>
                <div class="card">
                    <h3>🛠️ Configuration</h3>
                    <p>Initialisation de la base de données et paramètres système.</p>
                    <a href="../old/test_db.php" class="btn">Initialiser la DB</a>
                </div>
            </div>

            <style>
            .alertes-dashboard {
                background: #fff3cd;
                border: 1.5px solid #ffeeba;
                border-radius: 10px;
                padding: 18px 24px;
                margin-bottom: 32px;
                color: #856404;
                box-shadow: 0 2px 8px rgba(255,193,7,0.07);
            }
            .alertes-dashboard h3 {
                margin-top: 0;
                margin-bottom: 10px;
                font-size: 1.2em;
            }
            .alertes-dashboard ul {
                margin: 0;
                padding-left: 18px;
            }
            .alertes-dashboard li {
                margin-bottom: 6px;
                font-size: 1.08em;
            }
            .alerte-icon {
                font-size: 1.2em;
                margin-right: 6px;
            }
            .dashboard-title-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
            }
            .env-badge {
                font-size: 0.85rem;
                font-weight: 700;
                padding: 7px 12px;
                border-radius: 999px;
                color: #fff;
                letter-spacing: 0.2px;
            }
            .env-local {
                background: #f39c12;
            }
            .env-online {
                background: #27ae60;
            }
            .dashboard-stats {
                display: flex;
                gap: 30px;
                margin: 30px 0 40px 0;
                flex-wrap: wrap;
                justify-content: flex-start;
            }
            .stat-card {
                background: #f5f5f5;
                border-radius: 14px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.07);
                padding: 22px 32px;
                min-width: 120px;
                text-align: center;
                flex: 1 1 120px;
            }
            .stat-icon {
                font-size: 2.2em;
                margin-bottom: 8px;
            }
            .stat-value {
                font-size: 2.1em;
                font-weight: bold;
                color: #009688;
            }
            .stat-label {
                color: #555;
                font-size: 1.1em;
            }
            .dashboard-graph {
            }
            </style>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>