<?php
// On inclut la connexion
require_once '../conn.php';

// ------------------------------------------------------------
// Sécurisation / options PDO conseillées (au cas où dans conn.php)
// $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
// ------------------------------------------------------------

// Traitement du formulaire d'insertion
$message = '';
$message_class = '';

// Suppression (GET)
if (isset($_GET['delete_id'])) {
    try {
        $delete_stmt = $pdo->prepare("DELETE FROM quartier_village WHERE id_qv = ?");
        $delete_stmt->execute([(int)$_GET['delete_id']]);
        $message = "Le Quartier/Village a été supprimé avec succès!";
        $message_class = "success";
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression: " . htmlspecialchars($e->getMessage());
        $message_class = "error";
    }
}

// Insertion / Mise à jour (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Champs
    $nom_qv    = isset($_POST['nom_qv']) ? trim($_POST['nom_qv']) : '';
    $id_canton = (isset($_POST['id_canton']) && $_POST['id_canton'] !== '') ? (int)$_POST['id_canton'] : null;
    $id_qv     = isset($_POST['id_qv']) ? (int)$_POST['id_qv'] : null; // présent uniquement en édition

    // Gestion fiable du mode auto-ID côté serveur
    $auto_id   = isset($_POST['auto_id']);
    $nouvel_id = $auto_id ? null : (isset($_POST['nouvel_id']) && $_POST['nouvel_id'] !== '' ? (int)$_POST['nouvel_id'] : null);

    if ($nom_qv !== '') {
        try {
            // MODE ÉDITION
            if (!empty($id_qv)) {
                // Si on change l'ID, vérifier l'unicité du nouvel ID
                if ($nouvel_id !== null && $nouvel_id != $id_qv) {
                    $check_id_stmt = $pdo->prepare("SELECT COUNT(*) FROM quartier_village WHERE id_qv = ?");
                    $check_id_stmt->execute([$nouvel_id]);
                    if ($check_id_stmt->fetchColumn() > 0) {
                        $message = "Erreur: L'ID $nouvel_id est déjà utilisé par un autre Quartier/Village.";
                        $message_class = "error";
                    }
                }

                // Vérifier que le canton existe s'il est spécifié
                if ($message === '' && $id_canton !== null) {
                    $check_canton_stmt = $pdo->prepare("SELECT COUNT(*) FROM canton WHERE id_canton = ?");
                    $check_canton_stmt->execute([$id_canton]);
                    if ($check_canton_stmt->fetchColumn() == 0) {
                        $message = "Erreur: Le canton sélectionné n'existe pas.";
                        $message_class = "error";
                    }
                }

                if ($message === '') {
                    try {
                        // On englobe la mise à jour dans une transaction pour plus de sûreté
                        $pdo->beginTransaction();

                        if ($nouvel_id !== null && $nouvel_id != $id_qv) {
                            // Mise à jour avec changement de clé primaire
                            $stmt = $pdo->prepare("UPDATE quartier_village SET id_qv = ?, nom_qv = ?, id_canton = ? WHERE id_qv = ?");
                            $stmt->execute([$nouvel_id, $nom_qv, $id_canton, $id_qv]);
                        } else {
                            // Mise à jour sans changer l'ID
                            $stmt = $pdo->prepare("UPDATE quartier_village SET nom_qv = ?, id_canton = ? WHERE id_qv = ?");
                            $stmt->execute([$nom_qv, $id_canton, $id_qv]);
                        }

                        $pdo->commit();
                        $message = "Le Quartier/Village '" . htmlspecialchars($nom_qv) . "' a été modifié avec succès!";
                        $message_class = "success";
                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) { $pdo->rollBack(); }
                        // Message plus clair si contrainte étrangère
                        if (stripos($e->getMessage(), 'foreign key') !== false) {
                            $message = "Erreur: Impossible de modifier l'ID car des contraintes de clé étrangère existent. Mettez à jour les références d'abord.";
                        } else {
                            $message = "Erreur lors de la modification: " . htmlspecialchars($e->getMessage());
                        }
                        $message_class = "error";
                    }
                }

            // MODE INSERTION
            } else {
                // Si l'ID est fourni manuellement, vérifier qu'il n'existe pas déjà
                if ($nouvel_id !== null) {
                    $check_id_stmt = $pdo->prepare("SELECT COUNT(*) FROM quartier_village WHERE id_qv = ?");
                    $check_id_stmt->execute([$nouvel_id]);
                    if ($check_id_stmt->fetchColumn() > 0) {
                        $message = "Erreur: L'ID $nouvel_id est déjà utilisé par un autre Quartier/Village.";
                        $message_class = "error";
                    }
                }

                // Vérifier que le canton existe s'il est spécifié
                if ($message === '' && $id_canton !== null) {
                    $check_canton_stmt = $pdo->prepare("SELECT COUNT(*) FROM canton WHERE id_canton = ?");
                    $check_canton_stmt->execute([$id_canton]);
                    if ($check_canton_stmt->fetchColumn() == 0) {
                        $message = "Erreur: Le canton sélectionné n'existe pas.";
                        $message_class = "error";
                    }
                }

                if ($message === '') {
                    if ($nouvel_id !== null) {
                        $stmt = $pdo->prepare("INSERT INTO quartier_village (id_qv, nom_qv, id_canton) VALUES (?, ?, ?)");
                        $stmt->execute([$nouvel_id, $nom_qv, $id_canton]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO quartier_village (nom_qv, id_canton) VALUES (?, ?)");
                        $stmt->execute([$nom_qv, $id_canton]);
                    }

                    $message = "Le Quartier/Village '" . htmlspecialchars($nom_qv) . "' a été ajouté avec succès!";
                    $message_class = "success";
                }
            }
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'foreign key') !== false) {
                $message = "Erreur: Le canton sélectionné n'existe pas. Veuillez choisir un canton valide.";
            } else {
                $message = "Erreur lors de l'opération: " . htmlspecialchars($e->getMessage());
            }
            $message_class = "error";
        }
    } else {
        $message = "Veuillez saisir un nom de Quartier/Village.";
        $message_class = "error";
    }
}

// Récupérer les données pour l'édition
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $edit_stmt = $pdo->prepare("SELECT * FROM quartier_village WHERE id_qv = ?");
    $edit_stmt->execute([(int)$_GET['edit_id']]);
    $edit_data = $edit_stmt->fetch();
}

// Liste QV + canton
$stmt = $pdo->query("
    SELECT q.*, c.nom_canton 
    FROM quartier_village q 
    LEFT JOIN canton c ON q.id_canton = c.id_canton 
    ORDER BY q.id_qv ASC
");
$qvs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Liste des cantons pour le select
$cantons_stmt = $pdo->query("SELECT id_canton, nom_canton FROM canton ORDER BY nom_canton");
$cantons = $cantons_stmt->fetchAll(PDO::FETCH_ASSOC);

// Prochain ID disponible (affichage seulement)
$next_id = 1;
try {
    $next_id_stmt = $pdo->query("SELECT MAX(id_qv) AS max_id FROM quartier_village");
    $next_id_result = $next_id_stmt->fetch(PDO::FETCH_ASSOC);
    if ($next_id_result && $next_id_result['max_id'] !== null) {
        $next_id = (int)$next_id_result['max_id'] + 1;
    }
} catch (PDOException $e) {
    // On garde 1 par défaut si la requête échoue
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Quartiers/Villages</title>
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
        .qv-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .qv-table th, .qv-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eaeaea; }
        .qv-table th { background-color: #f8f9fa; font-weight: 600; color: #2c3e50; }
        .qv-table tr:hover { background-color: #f8f9fa; }
        .action-buttons { display: flex; gap: 8px; }
        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 14px; cursor: pointer; transition: background-color 0.3s; border: none; }
        .btn-edit { background-color: #3498db; color: white; }
        .btn-edit:hover { background-color: #2980b9; }
        .btn-delete { background-color: #e74c3c; color: white; }
        .btn-delete:hover { background-color: #c0392b; }
        .btn-home { background-color: #27ae60; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; display: inline-block; margin-bottom: 20px; font-weight: 600; transition: background-color 0.3s; }
        .btn-home:hover { background-color: #219653; text-decoration: none; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #2c3e50; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; transition: border 0.3s; }
        input[type="text"]:focus, input[type="number"]:focus, select:focus { border-color: #3498db; outline: none; box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2); }
        .form-actions { display: flex; gap: 10px; }
        .btn-submit { background-color: #3498db; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; transition: background-color 0.3s; flex: 1; }
        .btn-submit:hover { background-color: #2980b9; }
        .btn-cancel { background-color: #95a5a6; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; transition: background-color 0.3s; text-decoration: none; text-align: center; flex: 1; }
        .btn-cancel:hover { background-color: #7f8c8d; }
        .qv-count { margin-top: 15px; font-style: italic; color: #7f8c8d; text-align: center; }
        .checkbox-cell { width: 30px; text-align: center; }
        .action-cell { width: 180px; }
        .search-box { margin-bottom: 20px; display: flex; gap: 10px; }
        .search-box input { flex: 1; }
        .search-box button { padding: 12px 20px; background-color: #2ecc71; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .id-field { background-color: #f8f9fa; }
        .id-field:read-only { background-color: #e9ecef; color: #6c757d; }
        .info-text { font-size: 14px; color: #6c757d; margin-top: 5px; }
        .auto-id-checkbox { display: flex; align-items: center; gap: 10px; margin-top: 5px; }
    </style>
</head>
<body>
    <!-- Bouton pour retourner à la page d'accueil -->
    <a href="../index.php" class="btn-home">🏠 Retour à l'accueil</a>

    <h2>Gestion des Quartiers/Villages (QVs)</h2>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_class; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="container">
        <div class="card">
            <h3>📍 Liste des Quartiers/Villages</h3>

            <div class="search-box">
                <input type="text" id="search-input" placeholder="Rechercher un QV...">
                <button type="button" onclick="filterQVs()">Rechercher</button>
            </div>

            <?php if (count($qvs) > 0): ?>
                <table class="qv-table" id="qv-table">
                    <thead>
                        <tr>
                            <th class="checkbox-cell">
                                <input type="checkbox" id="select-all">
                            </th>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Canton</th>
                            <th class="action-cell">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($qvs as $qv): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected[]" value="<?php echo (int)$qv['id_qv']; ?>">
                                </td>
                                <td><?php echo htmlspecialchars($qv['id_qv']); ?></td>
                                <td><?php echo htmlspecialchars($qv['nom_qv']); ?></td>
                                <td><?php echo !empty($qv['nom_canton']) ? htmlspecialchars($qv['nom_canton']) : 'Non assigné'; ?></td>
                                <td class="action-buttons">
                                    <a href="?edit_id=<?php echo (int)$qv['id_qv']; ?>" class="btn btn-edit">Modifier</a>
                                    <a href="?delete_id=<?php echo (int)$qv['id_qv']; ?>" class="btn btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce Quartier/Village?')">Effacer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="qv-count">Total: <?php echo count($qvs); ?> Quartier/Village(s)</p>
            <?php else: ?>
                <p>Aucun Quartier/Village enregistré pour le moment.</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3><?php echo $edit_data ? '✏️ Modifier' : '➕ Ajouter'; ?> un Quartier/Village</h3>
            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_qv" value="<?php echo (int)$edit_data['id_qv']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nouvel_id">ID du Quartier/Village:</label>
                    <input type="number" id="nouvel_id" name="nouvel_id" min="1"
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['id_qv']) : $next_id; ?>"
                           placeholder="Ex: 1" class="id-field">
                    <?php if (!$edit_data): ?>
                    <div class="auto-id-checkbox">
                        <input type="checkbox" id="auto_id" name="auto_id" checked onchange="toggleIdField()">
                        <label for="auto_id">Générer automatiquement l'ID</label>
                    </div>
                    <?php else: ?>
                    <small>Vous pouvez modifier l'ID en mode édition.</small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="nom_qv">Nom du Quartier/Village:</label>
                    <input type="text" id="nom_qv" name="nom_qv" required
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['nom_qv']) : ''; ?>"
                           placeholder="Ex: Quartier Central">
                </div>

                <div class="form-group">
                    <label for="id_canton">Canton:</label>
                    <select id="id_canton" name="id_canton">
                        <option value="">-- Sélectionner un canton --</option>
                        <?php foreach ($cantons as $canton): ?>
                            <option value="<?php echo (int)$canton['id_canton']; ?>"
                                <?php if ($edit_data && (int)$edit_data['id_canton'] === (int)$canton['id_canton']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($canton['nom_canton']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="info-text">Le canton doit exister dans la base de données. Laissez vide si aucun canton n'est assigné.</p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="submit-btn">
                        <?php echo $edit_data ? 'Modifier' : 'Ajouter'; ?> le QV
                    </button>

                    <?php if ($edit_data): ?>
                        <a href="?" class="btn-cancel">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Sélectionner/désélectionner toutes les cases (protéger si la table n'existe pas)
        (function(){
            const selectAll = document.getElementById('select-all');
            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    const checkboxes = document.querySelectorAll('input[name="selected[]"]');
                    checkboxes.forEach(checkbox => {
                        checkbox.checked = this.checked;
                    });
                });
            }
        })();

        // Filtrer les QVs
        function filterQVs() {
            const input = document.getElementById('search-input');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('qv-table');
            if (!table) return;
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName('td')[2]; // Colonne du nom
                if (td) {
                    const txtValue = td.textContent || td.innerText;
                    tr[i].style.display = txtValue.toLowerCase().indexOf(filter) > -1 ? '' : 'none';
                }
            }
        }

        // Activer la recherche avec la touche Entrée
        document.getElementById('search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                filterQVs();
            }
        });

        // Fonction pour activer/désactiver le champ ID
        function toggleIdField() {
            const idField = document.getElementById('nouvel_id');
            const autoIdCheckbox = document.getElementById('auto_id');

            if (autoIdCheckbox && idField) {
                if (autoIdCheckbox.checked) {
                    idField.readOnly = true;
                    idField.required = false;
                    idField.value = "<?php echo $next_id; ?>"; // affichage seulement
                    idField.classList.add('id-field');
                } else {
                    idField.readOnly = false;
                    idField.required = true;
                    idField.value = "";
                    idField.classList.remove('id-field');
                }
            }
        }

        // Initialiser l'état du champ ID au chargement
        document.addEventListener('DOMContentLoaded', function() {
            const idField = document.getElementById('nouvel_id');
            const isEditMode = <?php echo $edit_data ? 'true' : 'false'; ?>;

            if (!isEditMode) {
                // Mode ajout - utiliser l'auto-ID par défaut (ne pas forcer un ID en POST)
                const autoIdCheckbox = document.getElementById('auto_id');
                if (autoIdCheckbox) {
                    autoIdCheckbox.checked = true;
                }
                if (idField) {
                    idField.readOnly = true;
                    idField.required = false;
                }
            } else {
                // Mode édition - permettre la modification de l'ID
                if (idField) {
                    idField.readOnly = false;
                    idField.required = true;
                }
            }
        });
    </script>
</body>
</html>
