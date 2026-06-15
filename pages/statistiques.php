<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';
$page_title = "Gestion d'Usines - Statistiques";
require_once __DIR__ . '/../includes/header.php';

/* ============================================================
   FONCTIONS UTILITAIRES (simples et sécurisées)
   ============================================================ */

// Exécute une requête qui renvoie UN seul nombre (ex: COUNT, SUM).
// Renvoie 0 si la requête échoue : la page ne plante jamais.
function compter($connexion, $sql) {
    $resultat = mysqli_query($connexion, $sql);
    if (!$resultat) {
        return 0;
    }
    return (int) mysqli_fetch_row($resultat)[0];
}

// Exécute une requête qui renvoie PLUSIEURS lignes.
// Renvoie un tableau vide si la requête échoue.
function lister($connexion, $sql) {
    $resultat = mysqli_query($connexion, $sql);
    $lignes = [];
    if ($resultat) {
        while ($ligne = mysqli_fetch_assoc($resultat)) {
            $lignes[] = $ligne;
        }
    }
    return $lignes;
}

/* ============================================================
   1. INDICATEURS CLÉS (KPI)
   ============================================================ */

$total_machines  = compter($connexion, "SELECT COUNT(*) FROM machines");
$machines_actives = compter($connexion, "SELECT COUNT(*) FROM machines WHERE statut = 'active'");
$machines_arret  = $total_machines - $machines_actives;
$nb_employes     = compter($connexion, "SELECT COUNT(*) FROM employes");

// Capacité de production = somme des cadences horaires des machines ACTIVES.
// (On se base sur la colonne quantite_produite_heure de la table machines,
// car c'est la donnée saisie dans la page Machines.)
$capacite_totale = compter($connexion, "
    SELECT COALESCE(SUM(quantite_produite_heure), 0)
    FROM machines
    WHERE statut = 'active'
");

// Taux de disponibilité = machines actives / total (en %)
$taux_dispo = 0;
if ($total_machines > 0) {
    $taux_dispo = round(($machines_actives / $total_machines) * 100, 1);
}

/* ============================================================
   2. CAPACITÉ DE PRODUCTION PAR USINE (graphique en barres)
   ============================================================ */

// Pour chaque usine : somme des cadences horaires de ses machines actives.
$prod_par_usine = lister($connexion, "
    SELECT u.nom, SUM(m.quantite_produite_heure) AS total
    FROM machines m
    JOIN usines u ON m.usine_id = u.id
    WHERE m.statut = 'active'
    GROUP BY u.id, u.nom
    ORDER BY total DESC
");

// On cherche la plus grosse production : elle servira de référence (100%)
// pour calculer la largeur des barres.
$prod_max = 0;
foreach ($prod_par_usine as $usine) {
    if ($usine['total'] > $prod_max) {
        $prod_max = (int) $usine['total'];
    }
}

/* ============================================================
   3. RÉPARTITION DES STATUTS MACHINES
   ============================================================ */

$statuts = lister($connexion, "
    SELECT statut, COUNT(*) AS nb
    FROM machines
    GROUP BY statut
    ORDER BY nb DESC
");

// Une couleur par statut (vert = active, jaune = maintenance, rouge = arrêt)
$couleurs_statut = [
    'active'      => '#2ecc71',
    'maintenance' => '#f1c40f',
    'arret'       => '#e74c3c',
];

/* ============================================================
   4. MACHINES NÉCESSITANT ATTENTION (non actives)
   ============================================================ */

$machines_a_surveiller = lister($connexion, "
    SELECT m.nom, m.statut, u.nom AS usine_nom
    FROM machines m
    JOIN usines u ON m.usine_id = u.id
    WHERE m.statut != 'active'
    ORDER BY m.nom
    LIMIT 5
");

/* ============================================================
   5. SALAIRES PAR USINE (agrégats SUM et AVG)
   ============================================================ */

// Une ligne par usine : nombre de salariés, salaire moyen et salaire total.
$salaires_par_usine = lister($connexion, "
    SELECT u.nom        AS usine,
           COUNT(e.id)  AS nb_salaries,
           AVG(e.salaire) AS salaire_moyen,
           SUM(e.salaire) AS salaire_total
    FROM employes e
    JOIN usines u ON e.usine_id = u.id
    GROUP BY u.id, u.nom
    ORDER BY u.nom
");
?>

<style>
    /* Graphique en barres horizontales (CSS pur, sans JavaScript) */
    .barre-ligne {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }
    .barre-nom {
        width: 140px;
        font-weight: 600;
        color: #2c3e50;
        text-align: right;
        flex-shrink: 0;
    }
    .barre-fond {
        flex: 1;
        background: #ecf0f1;
        border-radius: 6px;
        overflow: hidden;
    }
    .barre-remplie {
        background: #3498db;
        color: white;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 0.85em;
        white-space: nowrap;
        min-width: fit-content;
    }
    .badge-statut {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 600;
    }
    .badge-maintenance { background: #fff3cd; color: #856404; }
    .badge-arret { background: #ffebee; color: #c62828; }
    .texte-vide {
        text-align: center;
        color: #999;
        font-style: italic;
        padding: 20px 0;
    }
</style>

<!-- Titre de la page + bouton actualiser (simple lien, pas de JavaScript) -->
<div class="dashboard-title-row" style="margin-bottom: 30px;">
    <h2>📊 Statistiques de Production</h2>
    <a href="statistiques.php" class="btn">🔄 Actualiser</a>
</div>

<!-- Indicateurs clés -->
<div class="dashboard-stats">
    <div class="stat-card" style="border-left: 5px solid #3498db;">
        <div class="stat-icon">📈</div>
        <div class="stat-value"><?php echo $taux_dispo; ?>%</div>
        <div class="stat-label">Disponibilité Machines</div>
        <p style="font-size: 0.85em; color: #7f8c8d;"><?php echo $machines_actives; ?> actives / <?php echo $total_machines; ?> au total</p>
    </div>

    <div class="stat-card" style="border-left: 5px solid #2ecc71;">
        <div class="stat-icon">📦</div>
        <div class="stat-value"><?php echo number_format($capacite_totale, 0, ',', ' '); ?></div>
        <div class="stat-label">Capacité de Production</div>
        <p style="font-size: 0.85em; color: #7f8c8d;">Unités / heure (machines actives)</p>
    </div>

    <div class="stat-card" style="border-left: 5px solid #9b59b6;">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?php echo $nb_employes; ?></div>
        <div class="stat-label">Employés</div>
        <p style="font-size: 0.85em; color: #7f8c8d;">Effectif total</p>
    </div>

    <div class="stat-card" style="border-left: 5px solid #e74c3c;">
        <div class="stat-icon">⚠️</div>
        <div class="stat-value"><?php echo $machines_arret; ?></div>
        <div class="stat-label">Machines à l'arrêt</div>
        <p style="font-size: 0.85em; color: #7f8c8d;">Maintenance ou panne</p>
    </div>
</div>

<!-- Graphiques en barres (HTML/CSS uniquement) -->
<div class="charts">
    <!-- Production par usine -->
    <div class="chart-card">
        <h3>Capacité de Production par Usine (unités / heure)</h3>
        <?php if (count($prod_par_usine) > 0): ?>
            <?php foreach ($prod_par_usine as $usine): ?>
                <?php
                // Largeur de la barre proportionnelle à la plus grosse production
                $largeur = $prod_max > 0 ? round(($usine['total'] / $prod_max) * 100) : 0;
                ?>
                <div class="barre-ligne">
                    <span class="barre-nom"><?php echo esc($usine['nom']); ?></span>
                    <div class="barre-fond">
                        <div class="barre-remplie" style="width: <?php echo $largeur; ?>%;">
                            <?php echo number_format($usine['total'], 0, ',', ' '); ?> /h
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="texte-vide">Aucune machine active pour le moment.</p>
        <?php endif; ?>
    </div>

    <!-- Répartition des statuts -->
    <div class="chart-card">
        <h3>État du Parc Machines</h3>
        <?php if (count($statuts) > 0): ?>
            <?php foreach ($statuts as $s): ?>
                <?php
                // Largeur proportionnelle au nombre total de machines
                $largeur = $total_machines > 0 ? round(($s['nb'] / $total_machines) * 100) : 0;
                // Couleur selon le statut (gris si statut inconnu)
                $couleur = $couleurs_statut[$s['statut']] ?? '#95a5a6';
                ?>
                <div class="barre-ligne">
                    <span class="barre-nom"><?php echo esc(ucfirst($s['statut'])); ?></span>
                    <div class="barre-fond">
                        <div class="barre-remplie" style="width: <?php echo $largeur; ?>%; background: <?php echo $couleur; ?>;">
                            <?php echo (int) $s['nb']; ?> machine<?php echo $s['nb'] > 1 ? 's' : ''; ?> (<?php echo $largeur; ?>%)
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="texte-vide">Aucune machine enregistrée.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Machines à surveiller -->
<div class="card" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h3>🚨 Machines nécessitant attention</h3>
        <a href="machines.php" class="btn">Gérer les machines</a>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Machine</th>
                <th>Usine</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($machines_a_surveiller) > 0): ?>
                <?php foreach ($machines_a_surveiller as $machine): ?>
                    <tr>
                        <td><strong><?php echo esc($machine['nom']); ?></strong></td>
                        <td><?php echo esc($machine['usine_nom']); ?></td>
                        <td>
                            <?php if ($machine['statut'] === 'maintenance'): ?>
                                <span class="badge-statut badge-maintenance">Maintenance</span>
                            <?php else: ?>
                                <span class="badge-statut badge-arret">Arrêt</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" style="text-align: center; color: #27ae60;">
                        ✅ Toutes les machines sont opérationnelles !
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Salaires par usine (tableau, agrégats SUM et AVG) -->
<div class="card" style="margin-top: 30px;">
    <h3>💰 Salaires par usine</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Usine</th>
                <th>Nb salariés</th>
                <th>Salaire moyen</th>
                <th>Salaire total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($salaires_par_usine as $ligne): ?>
                <tr>
                    <td><?php echo esc($ligne['usine']); ?></td>
                    <td><?php echo (int) $ligne['nb_salaries']; ?></td>
                    <td><?php echo number_format($ligne['salaire_moyen'], 2, ',', ' '); ?> €</td>
                    <td><?php echo number_format($ligne['salaire_total'], 2, ',', ' '); ?> €</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
