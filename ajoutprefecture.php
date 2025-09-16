<?php
// On inclut la connexion
require_once '../conn.php';

// Traitement du formulaire d'insertion
$message = '';
$message_class = '';

// Traitement de la suppression
if (isset($_GET['delete_id'])) {
    try {
        $delete_stmt = $pdo->prepare("DELETE FROM prefecture WHERE id_prefecture = ?");
        $delete_stmt->execute([$_GET['delete_id']]);
        $message = "La préfecture a été supprimée avec succès!";
        $message_class = "success";
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression: " . htmlspecialchars($e->getMessage());
        $message_class = "error";
    }
}

// Traitement de l'affichage des communes
$communes_prefecture = [];
if (isset($_GET['show_communes'])) {
    $prefecture_id = $_GET['show_communes'];
    $commune_stmt = $pdo->prepare("
        SELECT c.* 
        FROM communes c 
        WHERE c.id_prefecture = ? 
        ORDER BY c.nom_commune ASC
    ");
    $commune_stmt->execute([$prefecture_id]);
    $communes_prefecture = $commune_stmt->fetchAll();
    
    // Récupérer le nom de la préfecture
    $prefecture_stmt = $pdo->prepare("SELECT nom_prefecture FROM prefecture WHERE id_prefecture = ?");
    $prefecture_stmt->execute([$prefecture_id]);
    $prefecture_name = $prefecture_stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['nom_prefecture'])) {
        $nom_prefecture = trim($_POST['nom_prefecture']);
        $nombre_communes = isset($_POST['nombre_communes']) && $_POST['nombre_communes'] !== '' ? (int)$_POST['nombre_communes'] : NULL;
        $id_region = isset($_POST['id_region']) && !empty($_POST['id_region']) ? (int)$_POST['id_region'] : NULL;
        
        if (!empty($nom_prefecture)) {
            try {
                // Vérifier si on est en mode édition
                if (isset($_POST['id_prefecture']) && !empty($_POST['id_prefecture'])) {
                    // Mise à jour d'une préfecture existante
                    $stmt = $pdo->prepare("UPDATE prefecture SET nom_prefecture = ?, nombre_communes = ?, id_region = ? WHERE id_prefecture = ?");
                    $stmt->execute([$nom_prefecture, $nombre_communes, $id_region, $_POST['id_prefecture']]);
                    $message = "La préfecture '" . htmlspecialchars($nom_prefecture) . "' a été modifiée avec succès!";
                } else {
                    // Insertion d'une nouvelle préfecture
                    $stmt = $pdo->prepare("INSERT INTO prefecture (nom_prefecture, nombre_communes, id_region) VALUES (?, ?, ?)");
                    $stmt->execute([$nom_prefecture, $nombre_communes, $id_region]);
                    $message = "La préfecture '" . htmlspecialchars($nom_prefecture) . "' a été ajoutée avec succès!";
                }
                $message_class = "success";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Code d'erreur pour les doublons
                    $message = "Erreur: La préfecture '" . htmlspecialchars($nom_prefecture) . "' existe déjà.";
                } else {
                    $message = "Erreur lors de l'opération: " . htmlspecialchars($e->getMessage());
                }
                $message_class = "error";
            }
        } else {
            $message = "Veuillez saisir un nom de préfecture.";
            $message_class = "error";
        }
    }
}

// Récupérer les données pour l'édition
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $edit_stmt = $pdo->prepare("SELECT * FROM prefecture WHERE id_prefecture = ?");
    $edit_stmt->execute([$_GET['edit_id']]);
    $edit_data = $edit_stmt->fetch();
}

// Requête pour récupérer toutes les préfectures avec le nom de la région
$stmt = $pdo->query("
    SELECT p.*, r.nom_region 
    FROM prefecture p 
    LEFT JOIN region r ON p.id_region = r.id_region 
    ORDER BY p.id_prefecture ASC
");
$prefectures = $stmt->fetchAll();

// Récupérer la liste des régions pour le formulaire
$regions_stmt = $pdo->query("SELECT id_region, nom_region FROM region ORDER BY nom_region");
$regions = $regions_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Préfectures</title>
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
        .prefecture-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .prefecture-table th, .prefecture-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eaeaea; }
        .prefecture-table th { background-color: #f8f9fa; font-weight: 600; color: #2c3e50; }
        .prefecture-table tr:hover { background-color: #f8f9fa; }
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 14px; cursor: pointer; transition: background-color 0.3s; border: none; }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-edit:hover { background-color: #2980b9; }
        .btn-delete { background-color: #e74c3c; color: white; }
        .btn-delete:hover { background-color: #c0392b; }
        .btn-communes { background-color: #9b59b6; color: white; }
        .btn-communes:hover { background-color: #8e44ad; }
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
        .prefecture-count { margin-top: 15px; font-style: italic; color: #7f8c8d; text-align: center; }
        .checkbox-cell { width: 30px; text-align: center; }
        .action-cell { width: 220px; }
        
        /* Modal pour afficher les communes */
        .modal {
            display: <?php echo !empty($communes_prefecture) ? 'block' : 'none'; ?>;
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
        
        .commune-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .commune-table th, .commune-table td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #eaeaea;
        }
        
        .commune-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        .no-communes {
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
    
    <h2>Gestion des Préfectures</h2>
    
    <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_class; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <div class="container">
        <div class="card">
            <h3>📍 Liste des préfectures</h3>
            <?php if (count($prefectures) > 0): ?>
                <table class="prefecture-table">
                    <thead>
                        <tr>
                            <th class="checkbox-cell">
                                <input type="checkbox" id="select-all">
                            </th>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Nombre de communes</th>
                            <th>Région</th>
                            <th class="action-cell">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prefectures as $prefecture): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected[]" value="<?php echo $prefecture['id_prefecture']; ?>">
                                </td>
                                <td><?php echo htmlspecialchars($prefecture['id_prefecture']); ?></td>
                                <td><?php echo htmlspecialchars($prefecture['nom_prefecture']); ?></td>
                                <td><?php echo $prefecture['nombre_communes'] !== null ? htmlspecialchars($prefecture['nombre_communes']) : 'Non spécifié'; ?></td>
                                <td><?php echo !empty($prefecture['nom_region']) ? htmlspecialchars($prefecture['nom_region']) : 'Non assignée'; ?></td>
                                <td class="action-buttons">
                                    <a href="?edit_id=<?php echo $prefecture['id_prefecture']; ?>" class="btn btn-edit">Modifier</a>
                                    <a href="?show_communes=<?php echo $prefecture['id_prefecture']; ?>" class="btn btn-communes">Communes</a>
                                    <a href="?delete_id=<?php echo $prefecture['id_prefecture']; ?>" class="btn btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette préfecture?')">Effacer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="prefecture-count">Total: <?php echo count($prefectures); ?> préfecture(s)</p>
            <?php else: ?>
                <p>Aucune préfecture enregistrée pour le moment.</p>
            <?php endif; ?>
        </div>
        
        <div class"card">
            <h3><?php echo $edit_data ? '✏️ Modifier' : '➕ Ajouter'; ?> une préfecture</h3>
            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_prefecture" value="<?php echo $edit_data['id_prefecture']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nom_prefecture">Nom de la préfecture:</label>
                    <input type="text" id="nom_prefecture" name="nom_prefecture" required 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nom_prefecture']) : ''; ?>"
                           placeholder="Ex: Préfecture de Lomé">
                </div>
                
                <div class="form-group">
                    <label for="nombre_communes">Nombre de communes:</label>
                    <input type="number" id="nombre_communes" name="nombre_communes" min="0"
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nombre_communes']) : ''; ?>"
                           placeholder="Ex: 5 (optionnel)">
                </div>
                
                <div class="form-group">
                    <label for="id_region">Région:</label>
                    <select id="id_region" name="id_region">
                        <option value="">-- Sélectionner une région --</option>
                        <?php foreach ($regions as $region): ?>
                            <option value="<?php echo $region['id_region']; ?>"
                                <?php if ($edit_data && $edit_data['id_region'] == $region['id_region']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($region['nom_region']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <?php echo $edit_data ? 'Modifier' : 'Ajouter'; ?> la préfecture
                    </button>
                    
                    <?php if ($edit_data): ?>
                        <a href="?" class="btn-cancel">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pour afficher les communes -->
    <?php if (!empty($communes_prefecture)): ?>
    <div class="modal" id="communesModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Communes de la préfecture: <?php echo htmlspecialchars($prefecture_name); ?></h3>
                <a href="?" class="btn btn-close">Fermer</a>
            </div>
            
            <?php if (count($communes_prefecture) > 0): ?>
                <table class="commune-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Nombre de cantons</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($communes_prefecture as $commune): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($commune['id_commune']); ?></td>
                                <td><?php echo htmlspecialchars($commune['nom_commune']); ?></td>
                                <td><?php echo $commune['nombre_cantons'] !== null ? htmlspecialchars($commune['nombre_cantons']) : 'Non spécifié'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-communes">
                    <p>Aucune commune trouvée pour cette préfecture.</p>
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
            const modal = document.getElementById('communesModal');
            if (event.target === modal) {
                window.location.href = '?';
            }
        });
    </script>
</body>
</html>