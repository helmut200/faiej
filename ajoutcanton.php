<?php
// On inclut la connexion
require_once '../conn.php';

// Traitement du formulaire d'insertion
$message = '';
$message_class = '';

// Traitement de la suppression
if (isset($_GET['delete_id'])) {
    try {
        $delete_stmt = $pdo->prepare("DELETE FROM canton WHERE id_canton = ?");
        $delete_stmt->execute([$_GET['delete_id']]);
        $message = "Le canton a été supprimé avec succès!";
        $message_class = "success";
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression: " . htmlspecialchars($e->getMessage());
        $message_class = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['nom_canton'])) {
        $nom_canton = trim($_POST['nom_canton']);
        $id_commune = isset($_POST['id_commune']) && !empty($_POST['id_commune']) ? (int)$_POST['id_commune'] : NULL;
        $id_canton = isset($_POST['id_canton']) ? (int)$_POST['id_canton'] : NULL;
        $nouvel_id = isset($_POST['nouvel_id']) ? (int)$_POST['nouvel_id'] : NULL;
        
        if (!empty($nom_canton)) {
            try {
                // Vérifier si on est en mode édition
                if (!empty($id_canton)) {
                    // Vérifier si le nouvel ID est déjà utilisé par un autre canton
                    if ($nouvel_id != $id_canton) {
                        $check_id_stmt = $pdo->prepare("SELECT COUNT(*) FROM canton WHERE id_canton = ?");
                        $check_id_stmt->execute([$nouvel_id]);
                        if ($check_id_stmt->fetchColumn() > 0) {
                            $message = "Erreur: L'ID $nouvel_id est déjà utilisé par un autre canton.";
                            $message_class = "error";
                        }
                    }
                    
                    if (empty($message)) {
                        // Vérifier que la commune existe si elle est spécifiée
                        if (!empty($id_commune)) {
                            $check_commune_stmt = $pdo->prepare("SELECT COUNT(*) FROM communes WHERE id_commune = ?");
                            $check_commune_stmt->execute([$id_commune]);
                            if ($check_commune_stmt->fetchColumn() == 0) {
                                $message = "Erreur: La commune sélectionnée n'existe pas.";
                                $message_class = "error";
                            }
                        }
                        
                        if (empty($message)) {
                            // Mise à jour d'un canton existant avec changement d'ID si nécessaire
                            if ($nouvel_id != $id_canton) {
                                // Désactiver temporairement les contraintes de clé étrangère
                                $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                                
                                // Mettre à jour l'ID
                                $stmt = $pdo->prepare("UPDATE canton SET id_canton = ?, nom_canton = ?, id_commune = ? WHERE id_canton = ?");
                                $stmt->execute([$nouvel_id, $nom_canton, $id_commune, $id_canton]);
                                
                                // Réactiver les contraintes
                                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                            } else {
                                // Mise à jour sans changer l'ID
                                $stmt = $pdo->prepare("UPDATE canton SET nom_canton = ?, id_commune = ? WHERE id_canton = ?");
                                $stmt->execute([$nom_canton, $id_commune, $id_canton]);
                            }
                            
                            $message = "Le canton '" . htmlspecialchars($nom_canton) . "' a été modifié avec succès!";
                            $message_class = "success";
                        }
                    }
                } else {
                    // Pour l'insertion, utiliser l'auto-incrémentation ou l'ID fourni
                    $id_to_use = !empty($nouvel_id) ? $nouvel_id : NULL;
                    
                    // Vérifier que l'ID n'existe pas déjà si fourni manuellement
                    if (!empty($id_to_use)) {
                        $check_id_stmt = $pdo->prepare("SELECT COUNT(*) FROM canton WHERE id_canton = ?");
                        $check_id_stmt->execute([$id_to_use]);
                        if ($check_id_stmt->fetchColumn() > 0) {
                            $message = "Erreur: L'ID $id_to_use est déjà utilisé par un autre canton.";
                            $message_class = "error";
                        }
                    }
                    
                    if (empty($message)) {
                        // Vérifier que la commune existe si elle est spécifiée
                        if (!empty($id_commune)) {
                            $check_commune_stmt = $pdo->prepare("SELECT COUNT(*) FROM communes WHERE id_commune = ?");
                            $check_commune_stmt->execute([$id_commune]);
                            if ($check_commune_stmt->fetchColumn() == 0) {
                                $message = "Erreur: La commune sélectionnée n'existe pas.";
                                $message_class = "error";
                            }
                        }
                        
                        if (empty($message)) {
                            // Insertion d'un nouveau canton
                            if (!empty($id_to_use)) {
                                $stmt = $pdo->prepare("INSERT INTO canton (id_canton, nom_canton, id_commune) VALUES (?, ?, ?)");
                                $stmt->execute([$id_to_use, $nom_canton, $id_commune]);
                            } else {
                                $stmt = $pdo->prepare("INSERT INTO canton (nom_canton, id_commune) VALUES (?, ?)");
                                $stmt->execute([$nom_canton, $id_commune]);
                            }
                            $message = "Le canton '" . htmlspecialchars($nom_canton) . "' a été ajouté avec succès!";
                            $message_class = "success";
                        }
                    }
                }
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
                    $message = "Erreur: La commune sélectionnée n'existe pas. Veuillez choisir une commune valide.";
                } else {
                    $message = "Erreur lors de l'opération: " . htmlspecialchars($e->getMessage());
                }
                $message_class = "error";
            }
        } else {
            $message = "Veuillez saisir un nom de canton.";
            $message_class = "error";
        }
    }
}

// Récupérer les données pour l'édition
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $edit_stmt = $pdo->prepare("SELECT * FROM canton WHERE id_canton = ?");
    $edit_stmt->execute([$_GET['edit_id']]);
    $edit_data = $edit_stmt->fetch();
}

// Requête pour récupérer tous les cantons avec le nom de la commune
$stmt = $pdo->query("
    SELECT c.*, com.nom_commune 
    FROM canton c 
    LEFT JOIN communes com ON c.id_commune = com.id_commune 
    ORDER BY c.id_canton ASC
");
$cantons = $stmt->fetchAll();

// Récupérer la liste des communes pour le formulaire
$communes_stmt = $pdo->query("SELECT id_commune, nom_commune FROM communes ORDER BY nom_commune");
$communes = $communes_stmt->fetchAll();

// Récupérer les quartiers pour chaque canton (pour l'affichage des counts)
$quartiers_counts = [];
$quartiers_stmt = $pdo->query("
    SELECT id_canton, COUNT(*) as count 
    FROM quartier_village
    GROUP BY id_canton
");
foreach ($quartiers_stmt->fetchAll() as $row) {
    $quartiers_counts[$row['id_canton']] = $row['count'];
}

// Trouver le prochain ID disponible
$next_id_stmt = $pdo->query("SELECT MAX(id_canton) + 1 AS next_id FROM canton");
$next_id_result = $next_id_stmt->fetch();
$next_id = $next_id_result['next_id'] ?: 1;

// Récupérer les quartiers si un canton_id est spécifié pour la modal
$quartiers_modal = [];
if (isset($_GET['show_quartiers'])) {
    $canton_id_modal = (int)$_GET['show_quartiers'];
    $quartiers_stmt = $pdo->prepare("
        SELECT id_qv, nom_qv 
        FROM quartier_village 
        WHERE id_canton = ? 
        ORDER BY nom_qv
    ");
    $quartiers_stmt->execute([$canton_id_modal]);
    $quartiers_modal = $quartiers_stmt->fetchAll();
    
    // Récupérer le nom du canton pour l'affichage
    $canton_stmt = $pdo->prepare("SELECT nom_canton FROM canton WHERE id_canton = ?");
    $canton_stmt->execute([$canton_id_modal]);
    $canton_modal = $canton_stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Cantons</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f7fa; color: #333; line-height: 1.6; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        @media (max-width: 900px) { .container { grid-template-columns: 1fr; } }
        .card { background-color: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); padding: 25px; }
        h2 { color: #2c3e50; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #eaeaea; text-align: center; }
        h3 { color: #3498db; margin-bottom: 15px; }
        .message { padding: 12px 15px; border-radius: 5px; margin-bottom: 20px; font-weight: 500; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .canton-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .canton-table th, .canton-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eaeaea; }
        .canton-table th { background-color: #f8f9fa; font-weight: 600; color: #2c3e50; }
        .canton-table tr:hover { background-color: #f8f9fa; }
        .action-buttons { display: flex; gap: 8px; }
        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 14px; cursor: pointer; transition: background-color 0.3s; border: none; }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-edit:hover { background-color: #2980b9; }
        .btn-delete { background-color: #e74c3c; color: white; }
        .btn-delete:hover { background-color: #c0392b; }
        .btn-quartiers { background-color: #9b59b6; color: white; }
        .btn-quartiers:hover { background-color: #8e44ad; }
        .btn-home { 
            background-color: #27ae60; 
            color: white; 
            padding: 10px 20px; 
            border-radius: 5px; 
            text-decoration: none; 
            display: inline-block; 
            margin-bottom: 20px;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        .btn-home:hover { 
            background-color: #219653; 
            text-decoration: none;
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #2c3e50; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; transition: border 0.3s; }
        input[type="text"]:focus, input[type="number"]:focus, select:focus { border-color: #3498db; outline: none; box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2); }
        .form-actions { display: flex; gap: 10px; }
        .btn-submit { background-color: #3498db; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; transition: background-color 0.3s; flex: 1; }
        .btn-submit:hover { background-color: #2980b9; }
        .btn-cancel { background-color: #95a5a6; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; transition: background-color 0.3s; text-decoration: none; text-align: center; flex: 1; }
        .btn-cancel:hover { background-color: #7f8c8d; }
        .canton-count { margin-top: 15px; font-style: italic; color: #7f8c8d; text-align: center; }
        .checkbox-cell { width: 30px; text-align: center; }
        .action-cell { width: 220px; }
        
        .search-box {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        
        .search-box input {
            flex: 1;
        }
        
        .search-box button {
            padding: 12px 20px;
            background-color: #2ecc71;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .id-field {
            background-color: #f8f9fa;
        }
        
        .id-field:read-only {
            background-color: #e9ecef;
            color: #6c757d;
        }
        
        .info-text {
            font-size: 14px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .auto-id-checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 5px;
        }
        
        .quartiers-count {
            text-align: center;
            font-weight: bold;
        }
        
        /* Styles pour la modal */
        .modal {
            display: <?php echo isset($_GET['show_quartiers']) ? 'block' : 'none'; ?>;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            width: 80%;
            max-width: 700px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .modal-header {
            padding-bottom: 15px;
            border-bottom: 2px solid #eaeaea;
            margin-bottom: 20px;
        }
        
        .quartiers-list {
            list-style-type: none;
        }
        
        .quartiers-list li {
            padding: 10px 15px;
            border-bottom: 1px solid #eaeaea;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .quartiers-list li:last-child {
            border-bottom: none;
        }
        
        .quartier-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn-small {
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 3px;
        }
        
        .no-quartiers {
            text-align: center;
            padding: 20px;
            color: #7f8c8d;
            font-style: italic;
        }
    </style>
</head>
<body>
    <!-- Bouton pour retourner à la page d'accueil -->
    <a href="../index.php" class="btn-home">
        🏠 Retour à l'accueil
    </a>
    
    <h2>Gestion des Cantons</h2>
    
    <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_class; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <div class="container">
        <div class="card">
            <h3>📍 Liste des Cantons</h3>
            
            <div class="search-box">
                <input type="text" id="search-input" placeholder="Rechercher un canton...">
                <button onclick="filterCantons()">Rechercher</button>
            </div>
            
            <?php if (count($cantons) > 0): ?>
                <table class="canton-table" id="canton-table">
                    <thead>
                        <tr>
                            <th class="checkbox-cell">
                                <input type="checkbox" id="select-all">
                            </th>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Commune</th>
                            <th>Quartiers</th>
                            <th class="action-cell">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cantons as $canton): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected[]" value="<?php echo $canton['id_canton']; ?>">
                                </td>
                                <td><?php echo htmlspecialchars($canton['id_canton']); ?></td>
                                <td><?php echo htmlspecialchars($canton['nom_canton']); ?></td>
                                <td><?php echo !empty($canton['nom_commune']) ? htmlspecialchars($canton['nom_commune']) : 'Non assignée'; ?></td>
                                <td class="quartiers-count">
                                    <?php 
                                    $count = isset($quartiers_counts[$canton['id_canton']]) ? $quartiers_counts[$canton['id_canton']] : 0;
                                    echo $count;
                                    ?>
                                </td>
                                <td class="action-buttons">
                                    <a href="?edit_id=<?php echo $canton['id_canton']; ?>" class="btn btn-edit">Modifier</a>
                                    <a href="?show_quartiers=<?php echo $canton['id_canton']; ?>" class="btn btn-quartiers">QV</a>
                                    <a href="?delete_id=<?php echo $canton['id_canton']; ?>" class="btn btn-delete" 
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce canton?')">Effacer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="canton-count">Total: <?php echo count($cantons); ?> Canton(s)</p>
            <?php else: ?>
                <p>Aucun canton enregistré pour le moment.</p>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h3><?php echo $edit_data ? '✏️ Modifier' : '➕ Ajouter'; ?> un Canton</h3>
            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_canton" value="<?php echo $edit_data['id_canton']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nouvel_id">ID du Canton:</label>
                    <input type="number" id="nouvel_id" name="nouvel_id" min="1" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['id_canton']) : $next_id; ?>"
                           placeholder="Ex: 1" class="id-field">
                    <?php if (!$edit_data): ?>
                    <div class="auto-id-checkbox">
                        <input type="checkbox" id="auto_id" name="auto_id" checked onchange="toggleIdField()">
                        <label for="auto_id">Générer automatiquement l'ID</label>
                    </div>
                    <?php else: ?>
                    <small>Modifiable uniquement en mode édition</small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="nom_canton">Nom du Canton:</label>
                    <input type="text" id="nom_canton" name="nom_canton" required 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nom_canton']) : ''; ?>"
                           placeholder="Ex: Canton Central">
                </div>
                
                <div class="form-group">
                    <label for="id_commune">Commune:</label>
                    <select id="id_commune" name="id_commune">
                        <option value="">-- Sélectionner une commune --</option>
                        <?php foreach ($communes as $commune): ?>
                            <option value="<?php echo $commune['id_commune']; ?>"
                                <?php if ($edit_data && $edit_data['id_commune'] == $commune['id_commune']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($commune['nom_commune']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="info-text">La commune doit exister dans la base de données. Laissez vide si aucune commune n'est assignée.</p>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="submit-btn">
                        <?php echo $edit_data ? 'Modifier' : 'Ajouter'; ?> le canton
                    </button>
                    
                    <?php if ($edit_data): ?>
                        <a href="?" class="btn-cancel">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pour afficher les quartiers -->
    <!-- Modal pour afficher les quartiers -->
<div id="quartiersModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <div class="modal-header">
            <h3>Quartiers/Villages du Canton: <?php echo isset($canton_modal['nom_canton']) ? htmlspecialchars($canton_modal['nom_canton']) : ''; ?></h3>
        </div>
        <div id="modalContent">
            <?php if (!empty($quartiers_modal)): ?>
                <ul class="quartiers-list">
                    <?php foreach ($quartiers_modal as $quartier): ?>
                        <li>
                            <span><?php echo htmlspecialchars($quartier['nom_qv']); ?> </span>
                            <div class="quartier-actions">
                                <a href="realisations/quartier_village/ajoutqv.php?edit_id=<?php echo $quartier['id_qv']; ?>" class="btn btn-edit btn-small">Modifier</a>
                                <a href="realisations/quartier_village/ajoutqv.php?delete_id=<?php echo $quartier['id_qv']; ?>" class="btn btn-delete btn-small" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce quartier?')">Supprimer</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="no-quartiers">Aucun quartier/village trouvé pour ce canton.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

    <script>
        // Sélectionner/désélectionner toutes les cases
        document.getElementById('select-all').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('input[name="selected[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Filtrer les cantons
        function filterCantons() {
            const input = document.getElementById('search-input');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('canton-table');
            const tr = table.getElementsByTagName('tr');
            
            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName('td')[2]; // Colonne du nom
                if (td) {
                    const txtValue = td.textContent || td.innerText;
                    if (txtValue.toLowerCase().indexOf(filter) > -1) {
                        tr[i].style.display = '';
                    } else {
                        tr[i].style.display = 'none';
                    }
                }
            }
        }
        
        // Activer la recherche avec la touche Entrée
        document.getElementById('search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                filterCantons();
            }
        });
        
        // Fonction pour activer/désactiver le champ ID
        function toggleIdField() {
            const idField = document.getElementById('nouvel_id');
            const autoIdCheckbox = document.getElementById('auto_id');
            
            if (autoIdCheckbox.checked) {
                idField.readOnly = true;
                idField.required = false;
                idField.value = "<?php echo $next_id; ?>";
                idField.classList.add('id-field');
            } else {
                idField.readOnly = false;
                idField.required = true;
                idField.value = "";
                idField.classList.remove('id-field');
            }
        }
        
        // Fermer la modal
        function closeModal() {
            window.location.href = window.location.pathname;
        }
        
        // Fermer la modal en cliquant à l'extérieur
        window.onclick = function(event) {
            const modal = document.getElementById('quartiersModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Initialiser l'état du champ ID au chargement
        document.addEventListener('DOMContentLoaded', function() {
            const idField = document.getElementById('nouvel_id');
            const isEditMode = <?php echo $edit_data ? 'true' : 'false'; ?>;
            
            if (!isEditMode) {
                // Mode ajout - utiliser l'auto-ID par défaut
                idField.readOnly = true;
                idField.required = false;
            } else {
                // Mode édition - permettre la modification de l'ID
                idField.readOnly = false;
                idField.required = true;
            }
        });
    </script>
</body>
</html>