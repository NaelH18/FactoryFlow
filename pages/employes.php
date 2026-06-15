<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/../includes/functions.php';

// Les types de contrats possibles (doivent correspondre à l'ENUM de la base).
$types_contrat = ['CDI', 'CDD', 'Intérimaire', 'Vacataire'];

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
            case 'modifier':
                $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
                $prenom = mysqli_real_escape_string($connexion, $_POST['prenom']);
                $poste = mysqli_real_escape_string($connexion, $_POST['poste']);
                $usine_id = (int)$_POST['usine_id'];
                $salaire = (float)$_POST['salaire'];
                $date_embauche = $_POST['date_embauche'] ? "'" . mysqli_real_escape_string($connexion, $_POST['date_embauche']) . "'" : 'NULL';
                $type_contrat = mysqli_real_escape_string($connexion, $_POST['type_contrat']);

                // Date de fin de période d'essai calculée directement en SQL :
                // embauche + 90 j (CDI), + 30 j (CDD), + 7 j (Intérimaire), rien (Vacataire).
                $date_fin_essai = "CASE '$type_contrat'
                        WHEN 'CDI'         THEN DATE_ADD($date_embauche, INTERVAL 90 DAY)
                        WHEN 'CDD'         THEN DATE_ADD($date_embauche, INTERVAL 30 DAY)
                        WHEN 'Intérimaire' THEN DATE_ADD($date_embauche, INTERVAL 7 DAY)
                        ELSE NULL
                    END";

                if ($_POST['action'] === 'ajouter') {
                    $query = "INSERT INTO employes (nom, prenom, poste, usine_id, salaire, date_embauche, type_contrat, date_fin_essai)
                              VALUES ('$nom', '$prenom', '$poste', $usine_id, $salaire, $date_embauche, '$type_contrat', $date_fin_essai)";
                    $ok = mysqli_query($connexion, $query);
                    $message = $ok ? "✅ Employé ajouté avec succès !" : "❌ Une erreur est survenue lors de l'ajout.";
                } else {
                    $id = (int)$_POST['id'];
                    $query = "UPDATE employes
                              SET nom='$nom', prenom='$prenom', poste='$poste', usine_id=$usine_id, salaire=$salaire,
                                  date_embauche=$date_embauche, type_contrat='$type_contrat', date_fin_essai=$date_fin_essai
                              WHERE id=$id";
                    $ok = mysqli_query($connexion, $query);
                    $message = $ok ? "✅ Employé modifié avec succès !" : "❌ Une erreur est survenue lors de la modification.";
                }
                $message_type = $ok ? 'success' : 'danger';
                break;
            case 'supprimer':
                $id = (int)$_POST['id'];
                if (mysqli_query($connexion, "DELETE FROM employes WHERE id=$id")) {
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
$usines = mysqli_query($connexion, "SELECT id, nom FROM usines ORDER BY nom");

// Filtres : par usine ET par type de contrat (cumulables)
$usine_filtre   = isset($_GET['usine'])   ? (int)$_GET['usine']   : 0;
$contrat_filtre = isset($_GET['contrat']) ? $_GET['contrat']      : '';

// Récupération de l'employé à modifier
$employe_a_modifier = null;
if (isset($_GET['modifier']) && is_numeric($_GET['modifier'])) {
    $id = (int)$_GET['modifier'];
    $result = mysqli_query($connexion, "SELECT * FROM employes WHERE id = $id");
    if ($result) {
        $employe_a_modifier = mysqli_fetch_assoc($result);
    }
}

// Construction de la clause WHERE selon les filtres actifs
$conditions = [];
if ($usine_filtre > 0)        { $conditions[] = "e.usine_id = $usine_filtre"; }
if ($contrat_filtre !== '')   { $conditions[] = "e.type_contrat = '" . mysqli_real_escape_string($connexion, $contrat_filtre) . "'"; }
$where_clause = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Récupération des employés avec le nom de l'usine
$query = "SELECT e.*, u.nom AS usine_nom
          FROM employes e
          LEFT JOIN usines u ON e.usine_id = u.id
          $where_clause
          ORDER BY e.nom, e.prenom";
$employes = mysqli_query($connexion, $query);

$page_title = "Gestion des Employés - Projet BTS";
require_once __DIR__ . '/../includes/header.php';
?>
            <!-- Message après une action utilisateur -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Filtres par usine et par type de contrat -->
            <form method="GET" style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                <strong>🔍 Filtrer :</strong>
                Usine
                <select name="usine" onchange="this.form.submit()" style="padding: 5px;">
                    <option value="0">Toutes</option>
                    <?php while ($usine = mysqli_fetch_assoc($usines)): ?>
                        <option value="<?php echo $usine['id']; ?>" <?php echo $usine_filtre == $usine['id'] ? 'selected' : ''; ?>>
                            <?php echo esc($usine['nom']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                &nbsp; Contrat
                <select name="contrat" onchange="this.form.submit()" style="padding: 5px;">
                    <option value="">Tous</option>
                    <?php foreach ($types_contrat as $type): ?>
                        <option value="<?php echo $type; ?>" <?php echo $contrat_filtre === $type ? 'selected' : ''; ?>>
                            <?php echo esc($type); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <!-- Formulaire d'ajout / modification -->
            <h2><?php echo $employe_a_modifier ? '✏️ Modifier un employé' : '➕ Ajouter un nouvel employé'; ?></h2>
            <form method="POST" style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action" value="<?php echo $employe_a_modifier ? 'modifier' : 'ajouter'; ?>">
                <?php if ($employe_a_modifier): ?>
                    <input type="hidden" name="id" value="<?php echo $employe_a_modifier['id']; ?>">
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
                                <option value="<?php echo $usine['id']; ?>" <?php echo ($employe_a_modifier && $employe_a_modifier['usine_id'] == $usine['id']) ? 'selected' : ''; ?>><?php echo esc($usine['nom']); ?></option>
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
                <div class="form-row">
                    <div class="form-group">
                        <label for="type_contrat">Type de contrat *</label>
                        <select id="type_contrat" name="type_contrat" class="form-control" required>
                            <?php foreach ($types_contrat as $type): ?>
                                <option value="<?php echo $type; ?>" <?php echo ($employe_a_modifier && $employe_a_modifier['type_contrat'] === $type) ? 'selected' : ''; ?>>
                                    <?php echo esc($type); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                            <th>Contrat</th>
                            <th>Fin période d'essai</th>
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
                                <td><?php echo htmlspecialchars($employe['type_contrat'] ?? '-'); ?></td>
                                <td><?php echo $employe['date_fin_essai'] ? date('d/m/Y', strtotime($employe['date_fin_essai'])) : '-'; ?></td>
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
