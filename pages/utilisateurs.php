<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Vérifier si l'utilisateur a les droits d'administration
if ($_SESSION['user_niveau'] !== 'admin') {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';

// Administration des comptes utilisateurs.
$message = '';
$message_type = '';

if ($_POST) {
    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $message = "Session expirée. Recharge la page et réessaie.";
        $message_type = "error";
    } elseif (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter':
                $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
                $email = mysqli_real_escape_string($connexion, $_POST['email']);
                $password = $_POST['password'];
                $niveau_acces = mysqli_real_escape_string($connexion, $_POST['niveau_acces']);
                
                // Vérifier si l'email existe déjà
                $check_email = mysqli_query($connexion, "SELECT id FROM utilisateurs WHERE email = '$email'");
                if (mysqli_num_rows($check_email) > 0) {
                    $message = "Cet email est déjà utilisé !";
                    $message_type = "error";
                } else {
                    // Hasher le mot de passe
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $query = "INSERT INTO utilisateurs (nom, email, mot_de_passe, niveau_acces) VALUES ('$nom', '$email', '$hashed_password', '$niveau_acces')";
                    if (mysqli_query($connexion, $query)) {
                        $message = "Utilisateur ajouté avec succès !";
                        $message_type = "success";
                    } else {
                        $message = "Une erreur est survenue lors de l'ajout.";
                        $message_type = "error";
                    }
                }
                break;
                
            case 'modifier':
                $id = (int)$_POST['id'];
                $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
                $email = mysqli_real_escape_string($connexion, $_POST['email']);
                $niveau_acces = mysqli_real_escape_string($connexion, $_POST['niveau_acces']);
                
                // Vérifier si l'email existe déjà pour un autre utilisateur
                $check_email = mysqli_query($connexion, "SELECT id FROM utilisateurs WHERE email = '$email' AND id != $id");
                if (mysqli_num_rows($check_email) > 0) {
                    $message = "Cet email est déjà utilisé par un autre utilisateur !";
                    $message_type = "error";
                } else {
                    $query = "UPDATE utilisateurs SET nom = '$nom', email = '$email', niveau_acces = '$niveau_acces' WHERE id = $id";
                    
                    // Si un nouveau mot de passe est fourni
                    if (!empty($_POST['password'])) {
                        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        $query = "UPDATE utilisateurs SET nom = '$nom', email = '$email', niveau_acces = '$niveau_acces', mot_de_passe = '$hashed_password' WHERE id = $id";
                    }
                    
                    if (mysqli_query($connexion, $query)) {
                        $message = "Utilisateur modifié avec succès !";
                        $message_type = "success";
                    } else {
                        $message = "Une erreur est survenue lors de la modification.";
                        $message_type = "error";
                    }
                }
                break;
                
            case 'supprimer':
                $id = (int)$_POST['id'];
                
                // Empêcher la suppression de son propre compte
                if ($id == $_SESSION['user_id']) {
                    $message = "Vous ne pouvez pas supprimer votre propre compte !";
                    $message_type = "error";
                } else {
                    $query = "DELETE FROM utilisateurs WHERE id = $id";
                    if (mysqli_query($connexion, $query)) {
                        $message = "Utilisateur supprimé avec succès !";
                        $message_type = "success";
                    } else {
                        $message = "Une erreur est survenue lors de la suppression.";
                        $message_type = "error";
                    }
                }
                break;
        }
    }
}

// Liste des comptes existants.
$utilisateurs = mysqli_query($connexion, "SELECT * FROM utilisateurs ORDER BY nom");

// Récupérer un utilisateur à modifier si demandé
$user_to_edit = null;
if (isset($_GET['modifier'])) {
    $id = (int)$_GET['modifier'];
    $result = mysqli_query($connexion, "SELECT * FROM utilisateurs WHERE id = $id");
    if ($result && mysqli_num_rows($result) > 0) {
        $user_to_edit = mysqli_fetch_assoc($result);
    }
}
$page_title = "Gestion des Utilisateurs - Projet BTS";
require_once __DIR__ . '/../includes/header.php';
?>

            <!-- Retour visuel après un traitement -->
            <?php 
            
            if ($message): ?>
                <div class="status <?php echo $message_type === 'error' ? 'error' : ''; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulaire d'ajout ou d'édition d'un compte -->
            <h2><?php echo $user_to_edit ? 'Modifier l\'utilisateur' : 'Ajouter un nouvel utilisateur'; ?></h2>
            <form method="POST" class="form-row">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <?php if ($user_to_edit): ?>
                    <input type="hidden" name="action" value="modifier">
                    <input type="hidden" name="id" value="<?php echo $user_to_edit['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="ajouter">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" class="form-control" required 
                           value="<?php echo $user_to_edit ? htmlspecialchars($user_to_edit['nom']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" class="form-control" required 
                           value="<?php echo $user_to_edit ? htmlspecialchars($user_to_edit['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe <?php echo $user_to_edit ? '(laisser vide pour ne pas changer)' : '*'; ?></label>
                    <input type="password" id="password" name="password" class="form-control" 
                           <?php echo $user_to_edit ? '' : 'required'; ?>>
                </div>
                
                <div class="form-group">
                    <label for="niveau_acces">Niveau d'accès *</label>
                    <select id="niveau_acces" name="niveau_acces" class="form-control" required>
                        <option value="">Sélectionner...</option>
                        <option value="admin" <?php echo ($user_to_edit && $user_to_edit['niveau_acces'] === 'admin') ? 'selected' : ''; ?>>Administrateur</option>
                        <option value="manager" <?php echo ($user_to_edit && $user_to_edit['niveau_acces'] === 'manager') ? 'selected' : ''; ?>>Manager</option>
                        <option value="operateur" <?php echo ($user_to_edit && $user_to_edit['niveau_acces'] === 'operateur') ? 'selected' : ''; ?>>Opérateur</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn">
                        <?php echo $user_to_edit ? 'Modifier' : 'Ajouter'; ?>
                    </button>
                    <?php if ($user_to_edit): ?>
                        <a href="utilisateurs.php" class="btn btn-warning">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
            
            <!-- Tableau des utilisateurs enregistrés -->
            <?php if ($utilisateurs && mysqli_num_rows($utilisateurs) > 0): ?>
                <h2>📋 Liste des utilisateurs</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Niveau d'accès</th>
                            <th>Date de création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = mysqli_fetch_assoc($utilisateurs)): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['nom']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['niveau_acces']; ?>">
                                        <?php echo ucfirst($user['niveau_acces']); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['date_creation'] ? date('d/m/Y H:i', strtotime($user['date_creation'])) : '-'; ?></td>
                                <td>
                                    <a href="utilisateurs.php?modifier=<?php echo $user['id']; ?>" class="btn btn-warning">✏️</a>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer l\'utilisateur &quot;<?php echo htmlspecialchars($user['nom']); ?>&quot; ?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-danger">🗑️</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="btn" style="opacity: 0.5;" title="Vous ne pouvez pas supprimer votre propre compte">🚫</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="status">Aucun utilisateur enregistré pour le moment.</div>
            <?php endif; ?>
    <style>
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-admin {
            background: #e74c3c;
            color: white;
        }
        .badge-manager {
            background: #f39c12;
            color: white;
        }
        .badge-operateur {
            background: #27ae60;
            color: white;
        }
    </style>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>