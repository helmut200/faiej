<?php
// On inclut la connexion
require_once '../conn.php';

// Traitement du formulaire d'insertion
$message = '';
$message_class = '';

// Traitement de la suppression
if (isset($_GET['delete_id'])) {
    try {
        $delete_stmt = $pdo->prepare("DELETE FROM communes WHERE id_commune = ?");
        $delete_stmt->execute([$_GET['delete_id']]);
        $message = "La commune a été supprimée avec succès!";
        $message_class = "success";
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression: " . htmlspecialchars($e->getMessage());
        $message_class = "error";
    }
}

// Traitement de l'affichage des cantons
$cantons_commune = [];
if (isset($_GET['show_cantons'])) {
    $commune_id = $_GET['show_cantons'];
    $canton_stmt = $pdo->prepare("
        SELECT ct.* 
        FROM canton ct 
        WHERE ct.id_commune = ? 
        ORDER BY ct.nom_canton ASC
    ");
    $canton_stmt->execute([$commune_id]);
    $cantons_commune = $canton_stmt->fetchAll();
    
    // Récupérer le nom de la commune
    $commune_stmt = $pdo->prepare("SELECT nom_commune FROM communes WHERE id_commune = ?");
    $commune_stmt->execute([$commune_id]);
    $commune_name = $commune_stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['nom_commune'])) {
        $nom_commune = trim($_POST['nom_commune']);
        $nombre_cantons = isset($_POST['nombre_cantons']) ? (int)$_POST['nombre_cantons'] : 0;
        $id_prefecture = isset($_POST['id_prefecture']) && !empty($_POST['id_prefecture']) ? (int)$_POST['id_prefecture'] : NULL;
        $id_commune = isset($_POST['id_commune']) ? (int)$_POST['id_commune'] : NULL;
        $nouvel_id = isset($_POST['nouvel_id']) ? (int)$_POST['nouvel_id'] : NULL;
        
        if (!empty($nom_commune) && !empty($nouvel_id)) {
            try {
                // Vérifier si on est en mode édition
                if (!empty($id_commune)) {
                    // Vérifier si le nouvel ID est déjà utilisé par une autre commune
                    if ($nouvel_id != $id_commune) {
                        $check_id_stmt = $pdo->prepare("SELECT COUNT(*) FROM communes WHERE id_commune = ?");
                        $check_id_stmt->execute([$nouvel_id]);
                        if ($check_id_stmt->fetchColumn() > 0) {
                            $message = "Erreur: L'ID $nouvel_id est déjà utilisé par une autre commune.";
                            $message_class = "error";
                        }
                    }
                    
                    if (empty($message)) {
                        // Vérifier que la préfecture existe si elle est spécifiée
                        if (!empty($id_prefecture)) {
                            $check_prefecture_stmt = $pdo->prepare("SELECT COUNT(*) FROM prefecture WHERE id_prefecture = ?");
                            $check_prefecture_stmt->execute([$id_prefecture]);
                            if ($check_prefecture_stmt->fetchColumn() == 0) {
                                $message = "Erreur: La préfecture sélectionnée n'existe pas.";
                                $message_class = "error";
                            }
                        }
                        
                        if (empty($message)) {
                            // Mise à jour d'une commune existante avec changement d'ID si nécessaire
                            if ($nouvel_id != $id_commune) {
                                // Désactiver temporairement les contraintes de clé étrangère
                                $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                                
                                // Mettre à jour l'ID
                                $stmt = $pdo->prepare("UPDATE communes SET id_commune = ?, nom_commune = ?, nombre_cantons = ?, id_prefecture = ? WHERE id_commune = ?");
                                $stmt->execute([$nouvel_id, $nom_commune, $nombre_cantons, $id_prefecture, $id_commune]);
                                
                                // Réactiver les contraintes
                                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                            } else {
                                // Mise à jour sans changer l'ID
                                $stmt = $pdo->prepare("UPDATE communes SET nom_commune = ?, nombre_cantons = ?, id_prefecture = ? WHERE id_commune = ?");
                                $stmt->execute([$nom_commune, $nombre_cantons, $id_prefecture, $id_commune]);
                            }
                            
                            $message = "La commune '" . htmlspecialchars($nom_commune) . "' a été modifiée avec succès!";
                            $message_class = "success";
                        }
                    }
                } else {
                    // Vérifier que l'ID n'existe pas déjà
                    $check_id_stmt = $pdo->prepare("SELECT COUNT(*) FROM communes WHERE id_commune = ?");
                    $check_id_stmt->execute([$nouvel_id]);
                    if ($check_id_stmt->fetchColumn() > 0) {
                        $message = "Erreur: L'ID $nouvel_id est déjà utilisé par une autre commune.";
                        $message_class = "error";
                    } else {
                        // Vérifier que la préfecture existe si elle est spécifiée
                        if (!empty($id_prefecture)) {
                            $check_prefecture_stmt = $pdo->prepare("SELECT COUNT(*) FROM prefecture WHERE id_prefecture = ?");
                            $check_prefecture_stmt->execute([$id_prefecture]);
                            if ($check_prefecture_stmt->fetchColumn() == 0) {
                                $message = "Erreur: La préfecture sélectionnée n'existe pas.";
                                $message_class = "error";
                            }
                        }
                        
                        if (empty($message)) {
                            // Insertion d'une nouvelle commune
                            $stmt = $pdo->prepare("INSERT INTO communes (id_commune, nom_commune, nombre_cantons, id_prefecture) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$nouvel_id, $nom_commune, $nombre_cantons, $id_prefecture]);
                            $message = "La commune '" . htmlspecialchars($nom_commune) . "' a été ajoutée avec succès!";
                            $message_class = "success";
                        }
                    }
                }
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
                    $message = "Erreur: La préfecture sélectionnée n'existe pas. Veuillez choisir une préfecture valide.";
                } else {
                    $message = "Erreur lors de l'opération: " . htmlspecialchars($e->getMessage());
                }
                $message_class = "error";
            }
        } else {
            $message = "Veuillez saisir un nom de commune et un ID.";
            $message_class = "error";
        }
    }
}

// Récupérer les données pour l'édition
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $edit_stmt = $pdo->prepare("SELECT * FROM communes WHERE id_commune = ?");
    $edit_stmt->execute([$_GET['edit_id']]);
    $edit_data = $edit_stmt->fetch();
}

// Requête pour récupérer toutes les communes avec le nom de la préfecture
$stmt = $pdo->query("
    SELECT c.*, p.nom_prefecture 
    FROM communes c 
    LEFT JOIN prefecture p ON c.id_prefecture = p.id_prefecture 
    ORDER BY c.id_commune ASC
");
$communes = $stmt->fetchAll();

// Récupérer la liste des préfectures pour le formulaire
$prefectures_stmt = $pdo->query("SELECT id_prefecture, nom_prefecture FROM prefecture ORDER BY nom_prefecture");
$prefectures = $prefectures_stmt->fetchAll();

// Trouver le prochain ID disponible
$next_id_stmt = $pdo->query("SELECT MAX(id_commune) + 1 AS next_id FROM communes");
$next_id_result = $next_id_stmt->fetch();
$next_id = $next_id_result['next_id'] ?: 1;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Communes</title>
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
        .commune-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .commune-table th, .commune-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eaeaea; }
        .commune-table th { background-color: #f8f9fa; font-weight: 600; color: #2c3e50; }
        .commune-table tr:hover { background-color: #f8f9fa; }
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 14px; cursor: pointer; transition: background-color 0.3s; border: none; }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-edit:hover { background-color: #2980b9; }
        .btn-delete { background-color: #e74c3c; color: white; }
        .btn-delete:hover { background-color: #c0392b; }
        .btn-cantons { background-color: #9b59b6; color: white; }
        .btn-cantons:hover { background-color: #8e44ad; }
        .btn-close { background-color: #95a5a6; color: white; }
        .btn-close:hover { background-color: #7f8c8d; }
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
        .commune-count { margin-top: 15px; font-style: italic; color: #7f8c8d; text-align: center; }
        .checkbox-cell { width: 30px; text-align: center; }
        .action-cell { width: 250px; }
        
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
        
        /* Modal pour afficher les cantons */
        .modal {
            display: <?php echo !empty($cantons_commune) ? 'block' : 'none'; ?>;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 25px;
            border-radius: 10px;
            width: 80%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eaeaea;
        }
        
        .canton-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .canton-table th, .canton-table td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #eaeaea;
        }
        
        .canton-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        .no-cantons {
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
    
    <h2>Gestion des Communes</h2>
    
    <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_class; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <div class="container">
        <div class="card">
            <h3>📍 Liste des Communes</h3>
            
            <div class="search-box">
                <input type="text" id="search-input" placeholder="Rechercher une commune...">
                <button onclick="filterCommunes()">Rechercher</button>
            </div>
            
            <?php if (count($communes) > 0): ?>
                <table class="commune-table" id="commune-table">
                    <thead>
                        <tr>
                            <th class="checkbox-cell">
                                <input type="checkbox" id="select-all">
                            </th>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Nombre de cantons</th>
                            <th>Préfecture</th>
                            <th class="action-cell">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($communes as $commune): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected[]" value="<?php echo $commune['id_commune']; ?>">
                                </td>
                                <td><?php echo htmlspecialchars($commune['id_commune']); ?></td>
                                <td><?php echo htmlspecialchars($commune['nom_commune']); ?></td>
                                <td><?php echo htmlspecialchars($commune['nombre_cantons']); ?></td>
                                <td><?php echo !empty($commune['nom_prefecture']) ? htmlspecialchars($commune['nom_prefecture']) : 'Non assignée'; ?></td>
                                <td class="action-buttons">
                                    <a href="?edit_id=<?php echo $commune['id_commune']; ?>" class="btn btn-edit">Modifier</a>
                                    <a href="?show_cantons=<?php echo $commune['id_commune']; ?>" class="btn btn-cantons">Cantons</a>
                                    <a href="?delete_id=<?php echo $commune['id_commune']; ?>" class="btn btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette commune?')">Effacer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="commune-count">Total: <?php echo count($communes); ?> Commune(s)</p>
            <?php else: ?>
                <p>Aucune commune enregistrée pour le moment.</p>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h3><?php echo $edit_data ? '✏️ Modifier' : '➕ Ajouter'; ?> une Commune</h3>
            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_commune" value="<?php echo $edit_data['id_commune']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nouvel_id">ID de la Commune:</label>
                    <input type="number" id="nouvel_id" name="nouvel_id" min="1" required 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['id_commune']) : $next_id; ?>"
                           placeholder="Ex: 1" class="id-field">
                    <small>Modifiable uniquement en mode édition</small>
                </div>
                
                <div class="form-group">
                    <label for="nom_commune">Nom de la Commune:</label>
                    <input type="text" id="nom_commune" name="nom_commune" required 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nom_commune']) : ''; ?>"
                           placeholder="Ex: Commune Centrale">
                </div>
                
                <div class="form-group">
                    <label for="nombre_cantons">Nombre de cantons:</label>
                    <input type="number" id="nombre_cantons" name="nombre_cantons" min="0" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nombre_cantons']) : 0; ?>"
                           placeholder="Ex: 3">
                </div>
                
                <div class="form-group">
                    <label for="id_prefecture">Préfecture:</label>
                    <select id="id_prefecture" name="id_prefecture">
                        <option value="">-- Sélectionner une préfecture --</option>
                        <?php foreach ($prefectures as $prefecture): ?>
                            <option value="<?php echo $prefecture['id_prefecture']; ?>"
                                <?php if ($edit_data && $edit_data['id_prefecture'] == $prefecture['id_prefecture']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($prefecture['nom_prefecture']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="info-text">La préfecture doit exister dans la base de données. Laissez vide si aucune préfecture n'est assignée.</p>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="submit-btn">
                        <?php echo $edit_data ? 'Modifier' : 'Ajouter'; ?> la commune
                    </button>
                    
                    <?php if ($edit_data): ?>
                        <a href="?" class="btn-cancel">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pour afficher les cantons -->
    <?php if (!empty($cantons_commune)): ?>
    <div class="modal" id="cantonsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Cantons de la commune: <?php echo htmlspecialchars($commune_name); ?></h3>
                <a href="?" class="btn btn-close">Fermer</a>
            </div>
            
            <?php if (count($cantons_commune) > 0): ?>
                <table class="canton-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Nombre de villages</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cantons_commune as $canton): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($canton['id_canton']); ?></td>
                                <td><?php echo htmlspecialchars($canton['nom_canton']); ?></td>
                                <td>
                                    <?php 
                                    // CORRECTION ICI : Vérifier si la clé existe avant de l'afficher
                                    if (isset($canton['nombre_villages']) && $canton['nombre_villages'] !== null) {
                                        echo htmlspecialchars($canton['nombre_villages']);
                                    } else {
                                        echo 'Non spécifié';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-cantons">
                    <p>Aucun canton trouvé pour cette commune.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Sélectionner/désélectionner toutes les cases
        document.getElementById('select-all').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('input[name="selected[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Filtrer les communes
        function filterCommunes() {
            const input = document.getElementById('search-input');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('commune-table');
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
                filterCommunes();
            }
        });
        
        // Empêcher la modification de l'ID en mode ajout
        document.addEventListener('DOMContentLoaded', function() {
            const idField = document.getElementById('nouvel_id');
            const isEditMode = <?php echo $edit_data ? 'true' : 'false'; ?>;
            
            if (!isEditMode) {
                idField.readOnly = true;
            }
        });
        
        // Fermer le modal en cliquant en dehors
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('cantonsModal');
            if (event.target === modal) {
                window.location.href = '?';
            }
        });
    </script>
</body>
</html>