<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';

// CRUD complet des usines.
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
                $adresse = mysqli_real_escape_string($connexion, $_POST['adresse']);
                $ville = mysqli_real_escape_string($connexion, $_POST['ville']);
                $pays = mysqli_real_escape_string($connexion, $_POST['pays']);
                
                $query = "INSERT INTO usines (nom, adresse, ville, pays) VALUES ('$nom', '$adresse', '$ville', '$pays')";
                if (mysqli_query($connexion, $query)) {
                    $message = "✅ Usine ajoutée avec succès !";
                    $message_type = 'success';
                } else {
                    $message = "❌ Une erreur est survenue lors de l'ajout.";
                    $message_type = 'danger';
                }
                break;
                
            case 'modifier':
                $id = (int)$_POST['id'];
                $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
                $adresse = mysqli_real_escape_string($connexion, $_POST['adresse']);
                $ville = mysqli_real_escape_string($connexion, $_POST['ville']);
                $pays = mysqli_real_escape_string($connexion, $_POST['pays']);
                
                $query = "UPDATE usines SET nom='$nom', adresse='$adresse', ville='$ville', pays='$pays' WHERE id=$id";
                if (mysqli_query($connexion, $query)) {
                    $message = "✅ Usine modifiée avec succès !";
                    $message_type = 'success';
                } else {
                    $message = "❌ Une erreur est survenue lors de la modification.";
                    $message_type = 'danger';
                }
                break;
                
            case 'supprimer':
                $id = (int)$_POST['id'];
                
                // Vérifier d'abord s'il y a des machines associées
                $check_machines = mysqli_query($connexion, "SELECT COUNT(*) as count FROM machines WHERE usine_id = $id");
                $machines_count = mysqli_fetch_assoc($check_machines);
                
                // Vérifier s'il y a des employés associés
                $check_employes = mysqli_query($connexion, "SELECT COUNT(*) as count FROM employes WHERE usine_id = $id");
                $employes_count = mysqli_fetch_assoc($check_employes);
                
                if ($machines_count['count'] > 0 || $employes_count['count'] > 0) {
                    $message = "❌ Impossible de supprimer l'usine : " . $machines_count['count'] . " machine(s) et " . $employes_count['count'] . " employé(s) y sont associés. Supprimez-les d'abord.";
                    $message_type = 'danger';
                } else {
                    $query = "DELETE FROM usines WHERE id=$id";
                    if (mysqli_query($connexion, $query)) {
                        if (mysqli_affected_rows($connexion) > 0) {
                            $message = "✅ Usine supprimée avec succès !";
                            $message_type = 'success';
                        } else {
                            $message = "⚠️ Aucune usine trouvée avec cet ID.";
                            $message_type = 'danger';
                        }
                    } else {
                        $message = "❌ Une erreur est survenue lors de la suppression.";
                        $message_type = 'danger';
                    }
                }
                break;
        }
    }
}

// Récupération des usines pour modification
$usine_a_modifier = null;
if (isset($_GET['modifier']) && is_numeric($_GET['modifier'])) {
    $id = (int)$_GET['modifier'];
    $result = mysqli_query($connexion, "SELECT * FROM usines WHERE id = $id");
    if ($result) {
        $usine_a_modifier = mysqli_fetch_assoc($result);
    }
}

// Récupération de toutes les usines
$query = "SELECT * FROM usines ORDER BY nom";
$usines = mysqli_query($connexion, $query);

$page_title = "Gestion des Usines - Projet BTS";
require_once __DIR__ . '/../includes/header.php';
?>
            <!-- Message après une action utilisateur -->
            <?php
            if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulaire d'ajout / modification -->
            <h2><?php echo $usine_a_modifier ? '✏️ Modifier une usine' : '➕ Ajouter une nouvelle usine'; ?></h2>
            
            <form method="POST" style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <?php if ($usine_a_modifier): ?>
                    <input type="hidden" name="action" value="modifier">
                    <input type="hidden" name="id" value="<?php echo $usine_a_modifier['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="ajouter">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom">Nom de l'usine *</label>
                        <input type="text" id="nom" name="nom" class="form-control" 
                               value="<?php echo $usine_a_modifier ? htmlspecialchars($usine_a_modifier['nom']) : ''; ?>" 
                               required>
                    </div>
                    <div class="form-group">
                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="ville" class="form-control" 
                               value="<?php echo $usine_a_modifier ? htmlspecialchars($usine_a_modifier['ville']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="adresse">Adresse</label>
                        <textarea id="adresse" name="adresse" class="form-control" rows="3"><?php echo $usine_a_modifier ? htmlspecialchars($usine_a_modifier['adresse']) : ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="pays">Pays</label>
                        <input type="text" id="pays" name="pays" class="form-control" 
                               value="<?php echo $usine_a_modifier ? htmlspecialchars($usine_a_modifier['pays']) : 'France'; ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">
                    <?php echo $usine_a_modifier ? '💾 Enregistrer les modifications' : '➕ Ajouter l\'usine'; ?>
                </button>
                
                <?php if ($usine_a_modifier): ?>
                    <a href="usines.php" class="btn">❌ Annuler</a>
                <?php endif; ?>
            </form>
            
            <!-- Tableau des usines enregistrées -->
            <h2>📋 Liste des usines</h2>
            
            <?php if ($usines && mysqli_num_rows($usines) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Ville</th>
                            <th>Pays</th>
                            <th>Date de création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($usine = mysqli_fetch_assoc($usines)): ?>
                            <tr>
                                <td><?php echo $usine['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($usine['nom']); ?></strong></td>
                                <td><?php echo htmlspecialchars($usine['ville']); ?></td>
                                <td><?php echo htmlspecialchars($usine['pays']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($usine['date_creation'])); ?></td>
                                <td>
                                    <a href="usines.php?modifier=<?php echo $usine['id']; ?>" class="btn btn-warning">✏️ Modifier</a>
                                    
                                    <form method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer l\'usine &quot;<?php echo htmlspecialchars($usine['nom']); ?>&quot; ?')">
                                                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id" value="<?php echo $usine['id']; ?>">
                                        <button type="submit" class="btn btn-danger">🗑️ Supprimer</button>
                                    </form>
                                    
                                    <a href="machines.php?usine=<?php echo $usine['id']; ?>" class="btn">⚙️ Machines</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">
                    📝 Aucune usine enregistrée pour le moment. Ajoutez votre première usine ci-dessus !
                </div>
            <?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
