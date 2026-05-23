<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';

// CRUD complet des employés.
$message = '';
$message_type = '';

if ($_POST) {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = 'Session expirée. Recharge la page et réessaie.';
        $message_type = 'danger';
    } elseif (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter':
                $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
                $prenom = mysqli_real_escape_string($connexion, $_POST['prenom']);
                $poste = mysqli_real_escape_string($connexion, $_POST['poste']);
                $usine_id = (int)$_POST['usine_id'];
                $salaire = (float)$_POST['salaire'];
                $date_embauche = $_POST['date_embauche'] ? "'" . $_POST['date_embauche'] . "'" : 'NULL';
                $query = "INSERT INTO employes (nom, prenom, poste, usine_id, salaire, date_embauche) VALUES ('$nom', '$prenom', '$poste', $usine_id, $salaire, $date_embauche)";
                if (mysqli_query($connexion, $query)) {
                    $message = "✅ Employé ajouté avec succès !";
                    $message_type = 'success';
                } else {
                    $message = "❌ Une erreur est survenue lors de l'ajout.";
                    $message_type = 'danger';
                }
                break;
            case 'modifier':
                $id = (int)$_POST['id'];
                $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
                $prenom = mysqli_real_escape_string($connexion, $_POST['prenom']);
                $poste = mysqli_real_escape_string($connexion, $_POST['poste']);
                $usine_id = (int)$_POST['usine_id'];
                $salaire = (float)$_POST['salaire'];
                $date_embauche = $_POST['date_embauche'] ? "'" . $_POST['date_embauche'] . "'" : 'NULL';
                $query = "UPDATE employes SET nom='$nom', prenom='$prenom', poste='$poste', usine_id=$usine_id, salaire=$salaire, date_embauche=$date_embauche WHERE id=$id";
                if (mysqli_query($connexion, $query)) {
                    $message = "✅ Employé modifié avec succès !";
                    $message_type = 'success';
                } else {
                    $message = "❌ Une erreur est survenue lors de la modification.";
                    $message_type = 'danger';
                }
                break;
            case 'supprimer':
                $id = (int)$_POST['id'];
                $query = "DELETE FROM employes WHERE id=$id";
                if (mysqli_query($connexion, $query)) {
                    $message = "✅ Employé supprimé avec succès !";
                    $message_type = 'success';
                } else {
                    $message = "❌ Une erreur est survenue lors de la suppression.";
                    $message_type = 'danger';
                }
                break;
        }
    }
}

// Récupération des usines pour le formulaire et le filtre
$usines_query = "SELECT id, nom FROM usines ORDER BY nom";
$usines = mysqli_query($connexion, $usines_query);

// Filtrage par usine
$usine_filtre = isset($_GET['usine']) ? (int)$_GET['usine'] : 0;

// Récupération de l'employé à modifier
$employe_a_modifier = null;
if (isset($_GET['modifier']) && is_numeric($_GET['modifier'])) {
    $id = (int)$_GET['modifier'];
    $result = mysqli_query($connexion, "SELECT * FROM employes WHERE id = $id");
    if ($result) {
        $employe_a_modifier = mysqli_fetch_assoc($result);
    }
}

// Récupération des employés avec info usine et filtre
$where_clause = $usine_filtre > 0 ? "WHERE e.usine_id = $usine_filtre" : "";
$query = "SELECT e.*, u.nom as usine_nom FROM employes e LEFT JOIN usines u ON e.usine_id = u.id $where_clause ORDER BY e.nom, e.prenom";
$employes = mysqli_query($connexion, $query);

$page_title = "Gestion des Employés - Projet BTS";
require_once __DIR__ . '/../includes/header.php';
?>
            <!-- Message après une action utilisateur -->
            <?php
            if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <!-- Filtre rapide par usine -->
            <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                <strong>🔍 Filtrer par usine :</strong>
                <select onchange="window.location.href='employes.php?usine=' + this.value" style="padding: 5px; margin-left: 10px;">
                    <option value="0">Toutes les usines</option>
                    <?php 
                    mysqli_data_seek($usines, 0); // Reset pointer
                    while ($usine = mysqli_fetch_assoc($usines)): 
                    ?>
                        <option value="<?php echo $usine['id']; ?>" <?php echo $usine_filtre == $usine['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($usine['nom']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Formulaire d'ajout / modification -->
            <h2><?php echo $employe_a_modifier ? '✏️ Modifier un employé' : '➕ Ajouter un nouvel employé'; ?></h2>
            <form method="POST" style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <?php if ($employe_a_modifier): ?>
                    <input type="hidden" name="action" value="modifier">
                    <input type="hidden" name="id" value="<?php echo $employe_a_modifier['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="ajouter">
                <?php endif; ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" class="form-control" value="<?php echo $employe_a_modifier ? htmlspecialchars($employe_a_modifier['nom']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prenom">Prénom *</label>
                        <input type="text" id="prenom" name="prenom" class="form-control" value="<?php echo $employe_a_modifier ? htmlspecialchars($employe_a_modifier['prenom']) : ''; ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="poste">Poste</label>
                        <input type="text" id="poste" name="poste" class="form-control" value="<?php echo $employe_a_modifier ? htmlspecialchars($employe_a_modifier['poste']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="usine_id">Usine</label>
                        <select id="usine_id" name="usine_id" class="form-control">
                            <option value="">Aucune</option>
                            <?php 
                            mysqli_data_seek($usines, 0);
                            while ($usine = mysqli_fetch_assoc($usines)): ?>
                                <option value="<?php echo $usine['id']; ?>" <?php echo ($employe_a_modifier && $employe_a_modifier['usine_id'] == $usine['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($usine['nom']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="salaire">Salaire (€)</label>
                        <input type="number" step="0.01" id="salaire" name="salaire" class="form-control" value="<?php echo $employe_a_modifier ? htmlspecialchars($employe_a_modifier['salaire']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="date_embauche">Date d'embauche</label>
                        <input type="date" id="date_embauche" name="date_embauche" class="form-control" value="<?php echo $employe_a_modifier ? $employe_a_modifier['date_embauche'] : ''; ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-success"><?php echo $employe_a_modifier ? '💾 Enregistrer les modifications' : '➕ Ajouter l\'employé'; ?></button>
                <?php if ($employe_a_modifier): ?>
                    <a href="employes.php" class="btn">❌ Annuler</a>
                <?php endif; ?>
            </form>
            <!-- Tableau des employés enregistrés -->
            <h2>📋 Liste des employés</h2>
            <?php if ($employes && mysqli_num_rows($employes) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Poste</th>
                            <th>Usine</th>
                            <th>Salaire (€)</th>
                            <th>Date embauche</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($employe = mysqli_fetch_assoc($employes)): ?>
                            <tr>
                                <td><?php echo $employe['id']; ?></td>
                                <td><?php echo htmlspecialchars($employe['nom'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($employe['prenom'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($employe['poste'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($employe['usine_nom'] ?? ''); ?></td>
                                <td><?php echo $employe['salaire'] !== null ? number_format($employe['salaire'], 2, ',', ' ') : '-'; ?></td>
                                <td><?php echo $employe['date_embauche'] ? date('d/m/Y', strtotime($employe['date_embauche'])) : '-'; ?></td>
                                <td>
                                    <a href="employes.php?modifier=<?php echo $employe['id']; ?>" class="btn btn-warning">✏️</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer l\'employé &quot;<?php echo htmlspecialchars($employe['nom'] . ' ' . $employe['prenom']); ?>&quot; ?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id" value="<?php echo $employe['id']; ?>">
                                        <button type="submit" class="btn btn-danger">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">Aucun employé enregistré pour le moment.</div>
            <?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
