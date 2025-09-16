<?php
// On inclut la connexion
require_once '../conn.php';

// Traitement du formulaire d'insertion
$message = '';
$message_class = '';

// Traitement de la suppression
if (isset($_GET['delete_id'])) {
    try {
        $delete_stmt = $pdo->prepare("DELETE FROM region WHERE id_region = ?");
        $delete_stmt->execute([$_GET['delete_id']]);
        $message = "La région a été supprimée avec succès!";
        $message_class = "success";
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression: " . htmlspecialchars($e->getMessage());
        $message_class = "error";
    }
}

// Traitement de l'affichage des préfectures
$prefectures_region = [];
if (isset($_GET['show_prefectures'])) {
    $region_id = $_GET['show_prefectures'];
    $prefecture_stmt = $pdo->prepare("
        SELECT p.* 
        FROM prefecture p 
        WHERE p.id_region = ? 
        ORDER BY p.nom_prefecture ASC
    ");
    $prefecture_stmt->execute([$region_id]);
    $prefectures_region = $prefecture_stmt->fetchAll();
    
    // Récupérer le nom de la région
    $region_stmt = $pdo->prepare("SELECT nom_region FROM region WHERE id_region = ?");
    $region_stmt->execute([$region_id]);
    $region_name = $region_stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['nom_region'])) {
        $nom_region = trim($_POST['nom_region']);
        $chef_lieu = trim($_POST['chef_lieu']);
        $nombre_pref = isset($_POST['nombre_pref']) ? (int)$_POST['nombre_pref'] : NULL;
        
        if (!empty($nom_region)) {
            try {
                // Vérifier si on est en mode édition
                if (isset($_POST['id_region']) && !empty($_POST['id_region'])) {
                    // Mise à jour d'une région existante
                    $stmt = $pdo->prepare("UPDATE region SET nom_region = ?, chef_lieu = ?, nombre_pref = ? WHERE id_region = ?");
                    $stmt->execute([$nom_region, $chef_lieu, $nombre_pref, $_POST['id_region']]);
                    $message = "La région '" . htmlspecialchars($nom_region) . "' a été modifiée avec succès!";
                } else {
                    // Insertion d'une nouvelle région
                    $stmt = $pdo->prepare("INSERT INTO region (nom_region, chef_lieu, nombre_pref) VALUES (?, ?, ?)");
                    $stmt->execute([$nom_region, $chef_lieu, $nombre_pref]);
                    $message = "La région '" . htmlspecialchars($nom_region) . "' a été ajoutée avec succès!";
                }
                $message_class = "success";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Code d'erreur pour les doublons
                    $message = "Erreur: La région '" . htmlspecialchars($nom_region) . "' existe déjà.";
                } else {
                    $message = "Erreur lors de l'opération: " . htmlspecialchars($e->getMessage());
                }
                $message_class = "error";
            }
        } else {
            $message = "Veuillez saisir un nom de région.";
            $message_class = "error";
        }
    }
}

// Récupérer les données pour l'édition
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $edit_stmt = $pdo->prepare("SELECT * FROM region WHERE id_region = ?");
    $edit_stmt->execute([$_GET['edit_id']]);
    $edit_data = $edit_stmt->fetch();
}

// Requête pour récupérer toutes les régions
$stmt = $pdo->query("SELECT * FROM region ORDER BY id_region ASC");
$regions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Régions</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f7fa; color: #333; line-height: 1.6; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        @media (max-width: 1100px) { .container { grid-template-columns: 1fr; } }
        .card { background-color: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); padding: 25px; }
        h2 { color: #2c3e50; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #eaeaea; text-align: center; }
        h3 { color: #3498db; margin-bottom: 15px; }
        .message { padding: 12px 15px; border-radius: 5px; margin-bottom: 20px; font-weight: 500; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .region-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .region-table th, .region-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eaeaea; }
        .region-table th { background-color: #f8f9fa; font-weight: 600; color: #2c3e50; }
        .region-table tr:hover { background-color: #f8f9fa; }
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 14px; cursor: pointer; transition: background-color 0.3s; border: none; }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-edit:hover { background-color: #2980b9; }
        .btn-delete { background-color: #e74c3c; color: white; }
        .btn-delete:hover { background-color: #c0392b; }
        .btn-prefectures { background-color: #9b59b6; color: white; }
        .btn-prefectures:hover { background-color: #8e44ad; }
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
        input[type="text"], input[type="number"] { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; transition: border 0.3s; }
        input[type="text"]:focus, input[type="number"]:focus { border-color: #3498db; outline: none; box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2); }
        .form-actions { display: flex; gap: 10px; }
        .btn-submit { background-color: #3498db; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; transition: background-color 0.3s; flex: 1; }
        .btn-submit:hover { background-color: #2980b9; }
        .btn-cancel { background-color: #95a5a6; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; transition: background-color 0.3s; text-decoration: none; text-align: center; flex: 1; }
        .btn-cancel:hover { background-color: #7f8c8d; }
        .region-count { margin-top: 15px; font-style: italic; color: #7f8c8d; text-align: center; }
        .checkbox-cell { width: 30px; text-align: center; }
        .action-cell { width: 220px; }
        
        /* Modal pour afficher les préfectures */
        .modal {
            display: <?php echo !empty($prefectures_region) ? 'block' : 'none'; ?>;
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
        
        .prefecture-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .prefecture-table th, .prefecture-table td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #eaeaea;
        }
        
        .prefecture-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        .no-prefectures {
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
    
    <h2>Gestion des Régions</h2>
    
    <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_class; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <div class="container">
        <div class="card">
            <h3>📍 Liste des régions</h3>
            <?php if (count($regions) > 0): ?>
                <table class="region-table">
                    <thead>
                        <tr>
                            <th class="checkbox-cell">
                                <input type="checkbox" id="select-all">
                            </th>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Chef-lieu</th>
                            <th>Nb. préfectures</th>
                            <th class="action-cell">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($regions as $region): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected[]" value="<?php echo $region['id_region']; ?>">
                                </td>
                                <td><?php echo htmlspecialchars($region['id_region']); ?></td>
                                <td><?php echo htmlspecialchars($region['nom_region']); ?></td>
                                <td><?php echo !empty($region['chef_lieu']) ? htmlspecialchars($region['chef_lieu']) : 'Non spécifié'; ?></td>
                                <td><?php echo !is_null($region['nombre_pref']) ? htmlspecialchars($region['nombre_pref']) : 'Non spécifié'; ?></td>
                                <td class="action-buttons">
                                    <a href="?edit_id=<?php echo $region['id_region']; ?>" class="btn btn-edit">Modifier</a>
                                    <a href="?show_prefectures=<?php echo $region['id_region']; ?>" class="btn btn-prefectures">Préfectures</a>
                                    <a href="?delete_id=<?php echo $region['id_region']; ?>" class="btn btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette région?')">Effacer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="region-count">Total: <?php echo count($regions); ?> région(s)</p>
            <?php else: ?>
                <p>Aucune région enregistrée pour le moment.</p>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h3><?php echo $edit_data ? '✏️ Modifier' : '➕ Ajouter'; ?> une région</h3>
            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_region" value="<?php echo $edit_data['id_region']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nom_region">Nom de la région:</label>
                    <input type="text" id="nom_region" name="nom_region" required 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nom_region']) : ''; ?>"
                           placeholder="Ex: Maritime">
                </div>
                
                <div class="form-group">
                    <label for="chef_lieu">Chef-lieu:</label>
                    <input type="text" id="chef_lieu" name="chef_lieu" 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['chef_lieu']) : ''; ?>"
                           placeholder="Ex: Lomé">
                </div>
                
                <div class="form-group">
                    <label for="nombre_pref">Nombre de préfectures:</label>
                    <input type="number" id="nombre_pref" name="nombre_pref" min="0"
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nombre_pref']) : ''; ?>"
                           placeholder="Ex: 5">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <?php echo $edit_data ? 'Modifier' : 'Ajouter'; ?> la région
                    </button>
                    
                    <?php if ($edit_data): ?>
                        <a href="?" class="btn-cancel">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pour afficher les préfectures -->
    <?php if (!empty($prefectures_region)): ?>
    <div class="modal" id="prefecturesModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Préfectures de la région: <?php echo htmlspecialchars($region_name); ?></h3>
                <a href="?" class="btn btn-close">Fermer</a>
            </div>
            
            <?php if (count($prefectures_region) > 0): ?>
                <table class="prefecture-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Nombre de communes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prefectures_region as $prefecture): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($prefecture['id_prefecture']); ?></td>
                                <td><?php echo htmlspecialchars($prefecture['nom_prefecture']); ?></td>
                                <td><?php echo $prefecture['nombre_communes'] !== null ? htmlspecialchars($prefecture['nombre_communes']) : 'Non spécifié'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-prefectures">
                    <p>Aucune préfecture trouvée pour cette région.</p>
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
        
        // Fermer le modal en cliquant en dehors
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('prefecturesModal');
            if (event.target === modal) {
                window.location.href = '?';
            }
        });
    </script>
</body>
</html>