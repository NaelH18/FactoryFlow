<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';

// Gère le CRUD des machines et les actions de masse.
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = 'Session expirée. Recharge la page et réessaie.';
        $message_type = 'danger';
    } else {
    $action = $_POST['action'];
    
    if ($action === 'supprimer') {
        $id = (int)$_POST['id'];
        // Vérification des dépendances
        $chk_prod = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as c FROM productions WHERE machine_id=$id"))['c'];
        $chk_conso = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as c FROM consommations WHERE machine_id=$id"))['c'];
        
        if ($chk_prod > 0 || $chk_conso > 0) {
            $message = "❌ Impossible de supprimer : données liées existantes.";
            $message_type = 'danger';
        } else {
            if (mysqli_query($connexion, "DELETE FROM machines WHERE id=$id")) {
                $message = "✅ Machine supprimée.";
                $message_type = 'success';
            } else {
                $message = "❌ Une erreur est survenue lors de la suppression.";
                $message_type = 'danger';
            }
        }
    } elseif ($action === 'ajouter' || $action === 'modifier') {
        // Récupération et nettoyage des données
        $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
        $type = mysqli_real_escape_string($connexion, $_POST['type']);
        $usine_id = (int)$_POST['usine_id'];
        $produit = mysqli_real_escape_string($connexion, $_POST['produit']);
        $q_conso = (float)$_POST['quantite_consommee_heure'];
        $u_conso = mysqli_real_escape_string($connexion, $_POST['unite_consommee']);
        $q_prod = (float)$_POST['quantite_produite_heure'];
        $u_prod = mysqli_real_escape_string($connexion, $_POST['unite_produite']);
        $statut = mysqli_real_escape_string($connexion, $_POST['statut']);
        $date_install = !empty($_POST['date_installation']) ? "'" . mysqli_real_escape_string($connexion, $_POST['date_installation']) . "'" : "NULL";

        if ($action === 'ajouter') {
            $sql = "INSERT INTO machines (nom, type, usine_id, produit, quantite_consommee_heure, unite_consommee, quantite_produite_heure, unite_produite, statut, date_installation) 
                    VALUES ('$nom', '$type', $usine_id, '$produit', $q_conso, '$u_conso', $q_prod, '$u_prod', '$statut', $date_install)";
            if (mysqli_query($connexion, $sql)) {
                $message = "✅ Machine ajoutée.";
                $message_type = 'success';
            } else {
                $message = "❌ Une erreur est survenue lors de l'ajout.";
                $message_type = 'danger';
            }
        } else {
            $id = (int)$_POST['id'];
            $sql = "UPDATE machines SET nom='$nom', type='$type', usine_id=$usine_id, produit='$produit', 
                    quantite_consommee_heure=$q_conso, unite_consommee='$u_conso', 
                    quantite_produite_heure=$q_prod, unite_produite='$u_prod', 
                    statut='$statut', date_installation=$date_install WHERE id=$id";
            if (mysqli_query($connexion, $sql)) {
                $message = "✅ Machine modifiée.";
                $message_type = 'success';
            } else {
                $message = "❌ Une erreur est survenue lors de la modification.";
                $message_type = 'danger';
            }
        }
    } elseif ($action === 'tout_activer') {
        if (mysqli_query($connexion, "UPDATE machines SET statut='active'")) {
            $message = "✅ Toutes les machines ont été activées.";
            $message_type = 'success';
        } else {
            $message = "❌ Une erreur est survenue lors de la mise à jour.";
            $message_type = 'danger';
        }
    }
    }
}

// Prépare les données affichées à l'écran.
$usine_filtre = isset($_GET['usine']) ? (int)$_GET['usine'] : 0;
$where_clause = $usine_filtre > 0 ? "WHERE m.usine_id = $usine_filtre" : "";

// Liste des machines
$sql = "SELECT m.*, u.nom as usine_nom 
        FROM machines m 
        LEFT JOIN usines u ON m.usine_id = u.id 
        $where_clause
        ORDER BY u.nom, m.nom";
$machines = mysqli_query($connexion, $sql);

// Liste des usines (pour filtre et formulaire)
$usines = mysqli_query($connexion, "SELECT id, nom FROM usines ORDER BY nom");
$usines_list = [];
while ($u = mysqli_fetch_assoc($usines)) $usines_list[] = $u;

// Machine à modifier ?
$edit_machine = null;
if (isset($_GET['modifier'])) {
    $id_modif = (int)$_GET['modifier'];
    $res = mysqli_query($connexion, "SELECT * FROM machines WHERE id=$id_modif");
    if ($res) $edit_machine = mysqli_fetch_assoc($res);
}
?>

<style>
    .machines-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }
    
    .machine-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        overflow: hidden;
        transition: transform 0.2s, box-shadow 0.2s;
        border-top: 4px solid #bdc3c7; /* Default gray */
    }
    
    .machine-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .machine-card.status-active { border-top-color: #2ecc71; }
    .machine-card.status-maintenance { border-top-color: #f1c40f; }
    .machine-card.status-arret { border-top-color: #e74c3c; }
    
    .machine-header {
        padding: 15px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .machine-title {
        font-weight: bold;
        font-size: 1.1rem;
        color: #2c3e50;
        margin: 0;
    }
    
    .machine-badge {
        font-size: 0.8rem;
        padding: 3px 8px;
        border-radius: 12px;
        color: white;
        font-weight: bold;
    }
    .badge-active { background: #2ecc71; }
    .badge-maintenance { background: #f1c40f; color: #333; }
    .badge-arret { background: #e74c3c; }
    
    .machine-body {
        padding: 15px;
        font-size: 0.9rem;
        color: #555;
    }
    
    .machine-info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    
    .machine-actions {
        padding: 10px 15px;
        background: #f8f9fa;
        border-top: 1px solid #eee;
        display: flex;
        justify-content: space-between;
    }
    
    .filter-bar {
        background: white;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    
    .btn-icon {
        background: none;
        border: none;
        cursor: pointer;
        font-size: 1.1rem;
        padding: 5px;
        transition: transform 0.2s;
    }
    .btn-icon:hover { transform: scale(1.2); }
    
    .form-container {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-top: 30px;
        border-left: 5px solid #3498db;
    }
</style>

<div class="content">
    <?php if ($message): ?>
        <!-- Message de retour après une action -->
        <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <!-- Barre de filtre et actions rapides -->
    <div class="filter-bar">
        <div style="display:flex; align-items:center; gap:10px;">
            <strong>🏭 Filtrer par usine :</strong>
            <select onchange="window.location.href='machines.php?usine=' + this.value" style="padding: 8px; border-radius: 5px; border: 1px solid #ddd;">
                <option value="0">Toutes les usines</option>
                <?php foreach ($usines_list as $u): ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo $usine_filtre == $u['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($u['nom']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:10px;">
            <form method="POST" onsubmit="return confirm('Voulez-vous vraiment activer TOUTES les machines ?');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action" value="tout_activer">
                <button type="submit" class="btn btn-warning">⚡ Tout Activer</button>
            </form>
            <?php if (!$edit_machine): ?>
                <a href="#form-machine" class="btn btn-success">➕ Nouvelle Machine</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cartes du parc machines -->
    <h2 style="margin-bottom: 20px;">⚙️ Parc Machines</h2>

    <div class="machines-grid">
        <?php if (mysqli_num_rows($machines) > 0): ?>
            <?php while ($m = mysqli_fetch_assoc($machines)): 
                $statusClass = 'status-' . $m['statut'];
                $badgeClass = 'badge-' . $m['statut'];
                $statusLabel = [
                    'active' => 'Active',
                    'maintenance' => 'Maintenance',
                    'arret' => 'Arrêt'
                ][$m['statut']] ?? $m['statut'];
            ?>
            <div class="machine-card <?php echo $statusClass; ?>">
                <div class="machine-header">
                    <h3 class="machine-title"><?php echo htmlspecialchars($m['nom']); ?></h3>
                    <span class="machine-badge <?php echo $badgeClass; ?>"><?php echo $statusLabel; ?></span>
                </div>
                <div class="machine-body">
                    <div class="machine-info-row">
                        <span>🏭 Usine:</span>
                        <strong><?php echo htmlspecialchars($m['usine_nom']); ?></strong>
                    </div>
                    <div class="machine-info-row">
                        <span>🔧 Type:</span>
                        <span><?php echo htmlspecialchars($m['type']); ?></span>
                    </div>
                    <div class="machine-info-row">
                        <span>📦 Produit:</span>
                        <span><?php echo htmlspecialchars($m['produit']); ?></span>
                    </div>
                    <hr style="border:0; border-top:1px dashed #eee; margin:10px 0;">
                    <div class="machine-info-row">
                        <span>⚡ Conso:</span>
                        <span><?php echo $m['quantite_consommee_heure'] . ' ' . $m['unite_consommee']; ?>/h</span>
                    </div>
                    <div class="machine-info-row">
                        <span>📈 Prod:</span>
                        <span style="color:#27ae60; font-weight:bold;"><?php echo $m['quantite_produite_heure'] . ' ' . $m['unite_produite']; ?>/h</span>
                    </div>
                </div>
                <div class="machine-actions">
                    <a href="productions.php?machine=<?php echo $m['id']; ?>" title="Voir production" class="btn-icon">📊</a>
                    <div>
                        <a href="machines.php?modifier=<?php echo $m['id']; ?><?php echo $usine_filtre ? '&usine='.$usine_filtre : ''; ?>#form-machine" title="Modifier" class="btn-icon">✏️</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cette machine ?');">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                            <button type="submit" class="btn-icon" style="color:#e74c3c;" title="Supprimer">🗑️</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 40px; background: white; border-radius: 10px;">
                <h3>📭 Aucune machine trouvée</h3>
                <p>Commencez par en ajouter une via le formulaire ci-dessous.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Formulaire d'ajout ou de modification -->
    <div id="form-machine" class="form-container">
        <h3 style="margin-bottom: 20px; color: #2c3e50;">
            <?php echo $edit_machine ? '✏️ Modifier la machine' : '➕ Ajouter une machine'; ?>
        </h3>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <input type="hidden" name="action" value="<?php echo $edit_machine ? 'modifier' : 'ajouter'; ?>">
            <?php if ($edit_machine): ?>
                <input type="hidden" name="id" value="<?php echo $edit_machine['id']; ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label>Nom de la machine</label>
                    <input type="text" name="nom" class="form-control" required value="<?php echo $edit_machine['nom'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <input type="text" name="type" class="form-control" placeholder="Ex: Presse, Four..." value="<?php echo $edit_machine['type'] ?? ''; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Usine</label>
                    <select name="usine_id" class="form-control" required>
                        <option value="">Choisir...</option>
                        <?php foreach ($usines_list as $u): ?>
                            <option value="<?php echo $u['id']; ?>" 
                                <?php echo ($edit_machine && $edit_machine['usine_id'] == $u['id']) || $usine_filtre == $u['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select name="statut" class="form-control">
                        <option value="active" <?php echo ($edit_machine['statut'] ?? '') == 'active' ? 'selected' : ''; ?>>🟢 Active</option>
                        <option value="maintenance" <?php echo ($edit_machine['statut'] ?? '') == 'maintenance' ? 'selected' : ''; ?>>🟡 Maintenance</option>
                        <option value="arret" <?php echo ($edit_machine['statut'] ?? '') == 'arret' ? 'selected' : ''; ?>>🔴 Arrêt</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Produit fabriqué</label>
                    <input type="text" name="produit" class="form-control" required value="<?php echo $edit_machine['produit'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label>Date installation</label>
                    <input type="date" name="date_installation" class="form-control" value="<?php echo $edit_machine['date_installation'] ?? ''; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Consommation / heure</label>
                    <div style="display:flex; gap:10px;">
                        <input type="number" step="0.01" name="quantite_consommee_heure" class="form-control" required value="<?php echo $edit_machine['quantite_consommee_heure'] ?? ''; ?>">
                        <input type="text" name="unite_consommee" class="form-control" placeholder="Unité (kWh...)" style="width:100px;" required value="<?php echo $edit_machine['unite_consommee'] ?? ''; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Production / heure</label>
                    <div style="display:flex; gap:10px;">
                        <input type="number" step="0.01" name="quantite_produite_heure" class="form-control" required value="<?php echo $edit_machine['quantite_produite_heure'] ?? ''; ?>">
                        <input type="text" name="unite_produite" class="form-control" placeholder="Unité (kg...)" style="width:100px;" required value="<?php echo $edit_machine['unite_produite'] ?? ''; ?>">
                    </div>
                </div>
            </div>

            <div style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-success">💾 Enregistrer</button>
                <?php if ($edit_machine): ?>
                    <a href="machines.php" class="btn btn-danger">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Bouton Retour en haut -->
<button onclick="window.scrollTo({top: 0, behavior: 'smooth'});" id="scrollTopBtn" title="Haut de page">⬆️</button>

<style>
#scrollTopBtn {
    position: fixed;
    bottom: 20px;
    right: 30px;
    z-index: 99;
    font-size: 20px;
    border: none;
    outline: none;
    background-color: #3498db;
    color: white;
    cursor: pointer;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    transition: background-color 0.3s, transform 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
}

#scrollTopBtn:hover {
    background-color: #2980b9;
    transform: translateY(-3px);
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
