<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

// Prépare les indicateurs, les séries de graphiques et les alertes.

// 1. KPI: Taux de Disponibilité (Machines Actives / Total)
$q_total_machines = mysqli_query($connexion, "SELECT COUNT(*) FROM machines");
$total_machines = (int) mysqli_fetch_row($q_total_machines)[0];

$q_active_machines = mysqli_query($connexion, "SELECT COUNT(*) FROM machines WHERE statut = 'active'");
$active_machines = (int) mysqli_fetch_row($q_active_machines)[0];

$taux_dispo = $total_machines > 0 ? round(($active_machines / $total_machines) * 100, 1) : 0;

// 2. KPI: Production Totale
$q_prod_total = mysqli_query($connexion, "SELECT COALESCE(SUM(quantite_produite), 0) FROM productions");
$prod_total = (int) mysqli_fetch_row($q_prod_total)[0];

// 3. KPI: Machines en Arrêt/Maintenance
$machines_arret = $total_machines - $active_machines;

// 4. KPI: Nombre d'Employés (Remplacement de "Rebuts" car pas de données)
$q_employes = mysqli_query($connexion, "SELECT COUNT(*) FROM employes");
$nb_employes = (int) mysqli_fetch_row($q_employes)[0];


// 5. GRAPHIQUE: Production par Usine
$usines_labels = [];
$usines_data = [];

$q_chart_usines = mysqli_query($connexion, "
    SELECT u.nom, SUM(p.quantite_produite) as total 
    FROM productions p 
    JOIN machines m ON p.machine_id = m.id 
    JOIN usines u ON m.usine_id = u.id 
    GROUP BY u.id
");

while ($row = mysqli_fetch_assoc($q_chart_usines)) {
    $usines_labels[] = $row['nom'];
    $usines_data[] = (int) $row['total'];
}

// Si pas de données
if (empty($usines_labels)) {
    $usines_labels = ['Aucune donnée'];
    $usines_data = [0];
}


// 6. GRAPHIQUE: Répartition des Statuts Machines
$statuts_labels = [];
$statuts_data = [];
$statuts_colors = [];

$q_chart_status = mysqli_query($connexion, "SELECT statut, COUNT(*) as nb FROM machines GROUP BY statut");
while ($row = mysqli_fetch_assoc($q_chart_status)) {
    $statuts_labels[] = ucfirst($row['statut']);
    $statuts_data[] = (int) $row['nb'];
    
    // Couleurs en fonction du statut
    switch($row['statut']) {
        case 'active': $statuts_colors[] = '#2ecc71'; break;
        case 'maintenance': $statuts_colors[] = '#f1c40f'; break;
        case 'arret': $statuts_colors[] = '#e74c3c'; break;
        default: $statuts_colors[] = '#95a5a6';
    }
}


// 7. TABLEAU: Machines nécessitant attention (Non actives)
$incidents = [];
$q_incidents = mysqli_query($connexion, "
    SELECT m.nom, m.statut, u.nom as usine_nom 
    FROM machines m 
    JOIN usines u ON m.usine_id = u.id 
    WHERE m.statut != 'active' 
    LIMIT 5
");
while ($row = mysqli_fetch_assoc($q_incidents)) {
    $incidents[] = $row;
}

?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    /* Styles spécifiques au Dashboard pour garantir l'affichage */
    .dashboard-header {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }
    
    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        transition: transform 0.2s;
    }
    .stat-card:hover { transform: translateY(-5px); }
    
    .stat-icon {
        font-size: 2.5rem;
        margin-bottom: 10px;
    }
    
    .stat-value { font-size: 1.8rem; font-weight: bold; color: #2c3e50; margin-bottom: 5px; }
    .stat-label { color: #7f8c8d; font-size: 0.9rem; text-transform: uppercase; }
    
    .charts {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 30px;
        margin-bottom: 30px;
    }
    
    .chart-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    .chart-card h3 {
        margin-top: 0;
        margin-bottom: 20px;
        color: #2c3e50;
        text-align: center;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }
</style>

<div class="content">
    <!-- Entête de synthèse -->
    <div class="dashboard-header">
        <div class="welcome-text">
            <h2>📊 Tableau de Bord Production</h2>
            <p>Données en temps réel depuis la base de données</p>
        </div>
        <div class="actions">
            <button onclick="window.location.reload()" class="btn btn-primary">
                🔄 Actualiser
            </button>
        </div>
    </div>

    <!-- Cartes de synthèse -->
    <div class="dashboard-stats">
        <!-- KPI 1: Disponibilité -->
        <div class="stat-card" style="border-left: 5px solid #3498db;">
            <div class="stat-icon" style="color: #3498db;">📈</div>
            <div class="stat-value"><?php echo $taux_dispo; ?>%</div>
            <div class="stat-label">Disponibilité Machines</div>
            <div style="font-size: 0.85em; color: #7f8c8d; margin-top: 5px;">
                <?php echo $active_machines; ?> actives / <?php echo $total_machines; ?> total
            </div>
        </div>

        <!-- KPI 2: Production -->
        <div class="stat-card" style="border-left: 5px solid #2ecc71;">
            <div class="stat-icon" style="color: #2ecc71;">📦</div>
            <div class="stat-value"><?php echo number_format($prod_total, 0, ',', ' '); ?></div>
            <div class="stat-label">Total de la production</div>
            <div style="font-size: 0.85em; color: #7f8c8d; margin-top: 5px;">
                Unités produites au total
            </div>
        </div>

        <!-- KPI 3: Employés -->
        <div class="stat-card" style="border-left: 5px solid #9b59b6;">
            <div class="stat-icon" style="color: #9b59b6;">👥</div>
            <div class="stat-value"><?php echo $nb_employes; ?></div>
            <div class="stat-label">Employés</div>
            <div style="font-size: 0.85em; color: #7f8c8d; margin-top: 5px;">
                Effectif total
            </div>
        </div>

        <!-- KPI 4: Arrêts -->
        <div class="stat-card" style="border-left: 5px solid #e74c3c;">
            <div class="stat-icon" style="color: #e74c3c;">⚠️</div>
            <div class="stat-value"><?php echo $machines_arret; ?></div>
            <div class="stat-label">Machines à l'arrêt</div>
            <div style="font-size: 0.85em; color: #e74c3c; margin-top: 5px;">
                Maintenance ou Panne
            </div>
        </div>
    </div>

    <!-- Graphiques de suivi -->
    <div class="charts">
        <!-- Main Chart -->
        <div class="chart-card">
            <h3>Production Totale par Usine</h3>
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="usineChart"></canvas>
            </div>
            <?php if ($prod_total == 0): ?>
                <p style="text-align: center; color: #999; font-style: italic; margin-top: 10px;">Aucune donnée de production enregistrée.</p>
            <?php endif; ?>
        </div>

        <!-- Status Chart -->
        <div class="chart-card">
            <h3>État du Parc Machines</h3>
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Liste des machines à surveiller -->
    <div class="card" style="margin-top: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3>🚨 Machines nécessitant attention</h3>
            <a href="machines.php" style="color: #3498db; text-decoration: none;">Gérer les machines</a>
        </div>
        
        <table class="table">
            <thead>
                <tr>
                    <th>Machine</th>
                    <th>Usine</th>
                    <th>Statut Actuel</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($incidents) > 0): ?>
                    <?php foreach ($incidents as $inc): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($inc['nom']); ?></strong></td>
                        <td><?php echo htmlspecialchars($inc['usine_nom']); ?></td>
                        <td>
                            <?php if($inc['statut'] == 'maintenance'): ?>
                                <span class="badge badge-warning" style="background: #fff3cd; color: #856404; padding: 5px 10px; border-radius: 20px; font-size: 0.85em;">Maintenance</span>
                            <?php else: ?>
                                <span class="badge badge-danger" style="background: #ffebee; color: #c62828; padding: 5px 10px; border-radius: 20px; font-size: 0.85em;">Arrêt</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="machines.php" class="btn btn-sm" style="padding: 2px 8px; font-size: 0.8em;">Voir</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #27ae60;">
                            ✅ Toutes les machines sont opérationnelles !
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    // Données injectées depuis PHP
    const usineLabels = <?php echo json_encode($usines_labels); ?>;
    const usineData = <?php echo json_encode($usines_data); ?>;
    
    const statusLabels = <?php echo json_encode($statuts_labels); ?>;
    const statusData = <?php echo json_encode($statuts_data); ?>;
    const statusColors = <?php echo json_encode($statuts_colors); ?>;

    document.addEventListener('DOMContentLoaded', function() {
        // Graphique Production par Usine
        const ctxUsine = document.getElementById('usineChart').getContext('2d');
        new Chart(ctxUsine, {
            type: 'doughnut', 
            data: {
                labels: usineLabels,
                datasets: [{
                    label: 'Production (Unités)',
                    data: usineData,
                    backgroundColor: [
                        '#3498db',
                        '#9b59b6',
                        '#e74c3c',
                        '#f1c40f',
                        '#2ecc71'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right' }
                }
            }
        });

        // Graphique Statuts
        const ctxStatus = document.getElementById('statusChart').getContext('2d');
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusData,
                    backgroundColor: statusColors
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right' }
                }
            }
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
