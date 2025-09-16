<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gestion Base de Données</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #e4efe9 100%);
            color: #2c3e50; 
            line-height: 1.6; 
            padding: 20px; 
            min-height: 100vh;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto;
        }
        header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .description {
            color: #7f8c8d;
            font-size: 18px;
        }
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        .card {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            padding: 25px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }
        .card h2 {
            color: #3498db;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eaeaea;
            text-align: center;
        }
        .action-list {
            list-style-type: none;
        }
        .action-list li {
            margin-bottom: 12px;
            padding: 12px;
            border-radius: 8px;
            background-color: #f8f9fa;
            transition: background-color 0.3s;
        }
        .action-list li:hover {
            background-color: #e9ecef;
        }
        .action-list a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #2c3e50;
            font-weight: 500;
        }
        .action-list a:hover {
            color: #3498db;
        }
        .action-icon {
            margin-right: 10px;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background-color: #3498db;
            color: white;
            font-size: 14px;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            color: #7f8c8d;
            font-size: 14px;
        }
        
        /* Styles pour la barre de recherche */
        .search-section {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            padding: 25px;
            margin-bottom: 30px;
        }
        .search-section h2 {
            color: #3498db;
            margin-bottom: 20px;
            text-align: center;
        }
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }
        .search-button {
            padding: 12px 20px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        .search-button:hover {
            background-color: #2980b9;
        }
        .search-results {
            margin-top: 20px;
        }
        .result-card {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
        }
        .result-card h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        .result-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eaeaea;
        }
        .result-label {
            font-weight: 600;
            color: #7f8c8d;
            min-width: 120px;
        }
        .no-results {
            text-align: center;
            padding: 20px;
            color: #7f8c8d;
            font-style: italic;
        }
        .loading {
            text-align: center;
            padding: 20px;
            color: #3498db;
        }
        .hierarchy {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed #ddd;
        }
        .hierarchy-item {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }
        .hierarchy-arrow {
            margin: 0 10px;
            color: #7f8c8d;
        }
        
        @media (max-width: 768px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            .search-form {
                flex-direction: column;
            }
            .result-item {
                flex-direction: column;
            }
            .result-label {
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Dashboard Administratif</h1>
            <p class="description">Interface d'administration pour gérer les tables de la base de données</p>
        </header>

        <!-- Section de recherche améliorée -->
        <div class="search-section">
            <h2>🔍 Recherche Avancée de Quartier/Village</h2>
            <form class="search-form" method="POST">
                <input type="text" class="search-input" name="searchTerm" 
                       placeholder="Entrez le nom d'un quartier ou village..." required
                       value="<?php echo isset($_POST['searchTerm']) ? htmlspecialchars($_POST['searchTerm']) : ''; ?>">
                <button type="submit" class="search-button">Rechercher</button>
            </form>
            
            <div class="search-results">
                <?php
// Traitement de la recherche si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['searchTerm'])) {
    $searchTerm = trim($_POST['searchTerm']);
    
    if (!empty($searchTerm)) {
        echo '<div class="loading">Recherche en cours...</div>';
        
        // Connexion à la base de données (à adapter avec vos paramètres)
        $servername = "localhost";
        $username = "root";
        $password = "";
        $dbname = "realisations";
        
        try {
            $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Requête pour rechercher les quartiers et leur hiérarchie administrative
            $stmt = $conn->prepare("
                SELECT 
                    qv.nom_qv,
                    c.nom_canton,
                    com.nom_commune,
                    p.nom_prefecture,
                    r.nom_region
                FROM quartier_village qv
                LEFT JOIN canton c ON qv.id_canton = c.id_canton
                LEFT JOIN communes com ON c.id_commune = com.id_commune
                LEFT JOIN prefecture p ON com.id_prefecture = p.id_prefecture
                LEFT JOIN region r ON p.id_region = r.id_region
                WHERE qv.nom_qv LIKE :search
            ");
            
            $stmt->execute(['search' => '%' . $searchTerm . '%']);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Afficher les résultats
            if (count($results) > 0) {
                foreach ($results as $item) {
                    echo '<div class="result-card">';
                    echo '<h3>🏘️ ' . htmlspecialchars($item['nom_qv']) . '</h3>';
                    echo '<div class="result-item"><span class="result-label">Canton:</span><span>' . htmlspecialchars($item['nom_canton']) . '</span></div>';
                    echo '<div class="result-item"><span class="result-label">Commune:</span><span>' . htmlspecialchars($item['nom_commune']) . '</span></div>';
                    echo '<div class="result-item"><span class="result-label">Préfecture:</span><span>' . htmlspecialchars($item['nom_prefecture']) . '</span></div>';
                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['nom_region']) . '</span></div>';
                    
                    // Afficher la hiérarchie
                    echo '<div class="hierarchy">';
                    echo '<div class="hierarchy-item">';
                    echo '<span>' . htmlspecialchars($item['nom_region']) . '</span>';
                    echo '<span class="hierarchy-arrow">→</span>';
                    echo '<span>' . htmlspecialchars($item['nom_prefecture']) . '</span>';
                    echo '<span class="hierarchy-arrow">→</span>';
                    echo '<span>' . htmlspecialchars($item['nom_commune']) . '</span>';
                    echo '<span class="hierarchy-arrow">→</span>';
                    echo '<span>' . htmlspecialchars($item['nom_canton']) . '</span>';
                    echo '<span class="hierarchy-arrow">→</span>';
                    echo '<span>' . htmlspecialchars($item['nom_qv']) . '</span>';
                    echo '</div></div>';
                    
                    echo '</div>';
                }
            } else {
                echo '<div class="no-results">Aucun résultat trouvé pour "' . htmlspecialchars($searchTerm) . '"</div>';
            }
        } catch(PDOException $e) {
            echo '<div class="no-results">Erreur de connexion à la base de données: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
} else {
    echo '<div class="no-results">Aucune recherche effectuée. Entrez un terme de recherche pour commencer.</div>';
}
?>
            </div>
        </div>

        <div class="dashboard">
            <!-- Table region -->
            <div class="card">
                <h2>Régions</h2>
                <ul class="action-list">
                    <li><a href="regions\liste_region.php"><span class="action-icon">👁️</span>Afficher</a></li>
                </ul>
            </div>
            
            <!-- Table prefecture -->
            <div class="card">
                <h2>Préfectures</h2>
                <ul class="action-list">
                    <li><a href="prefectures\ajoutprefecture.php"><span class="action-icon">👁️</span>Afficher</a></li>
                </ul>
            </div>
            
            <!-- Table communes -->
            <div class="card">
                <h2>Communes</h2>
                <ul class="action-list">
                    <li><a href="communes\ajoutcommune.php"><span class="action-icon">👁️</span>Afficher</a></li>
                </ul>
            </div>
            
            <!-- Table canton -->
            <div class="card">
                <h2>Cantons</h2>
                <ul class="action-list">
                    <li><a href="cantons\ajoutcanton.php"><span class="action-icon">👁️</span>Afficher</a></li>
                </ul>
            </div>
            
            <!-- Table quartier_village -->
            <div class="card">
                <h2>Quartiers et Villages</h2>
                <ul class="action-list">
                    <li><a href="quartier_village\ajoutqv.php"><span class="action-icon">👁️</span>Afficher</a></li>
                </ul>
            </div>

            <!-- Table realisation -->
            <div class="card">
                <h2>Réalisations</h2>
                <ul class="action-list">
                    <li><a href="?table=realisation&action=afficher"><span class="action-icon">👁️</span>Afficher</a></li>
                </ul>
            </div>
        </div>

        <div class="footer">
            <p>Dashboard de gestion de base de données &copy; 2023</p>
        </div>
    </div>

    <?php
    // Simulation du traitement des actions PHP
    if (isset($_GET['table']) && isset($_GET['action'])) {
        $table = htmlspecialchars($_GET['table']);
        $action = htmlspecialchars($_GET['action']);
        
        echo "<script>console.log('Action: " . $action . " sur la table: " . $table . "');</script>";
        
        switch ($action) {
            case 'afficher':
                // header("Location: afficher.php?table=" . $table);
                break;
            case 'structure':
                // header("Location: structure.php?table=" . $table);
                break;
            case 'rechercher':
                // header("Location: rechercher.php?table=" . $table);
                break;
            case 'inserer':
                // header("Location: inserer.php?table=" . $table);
                break;
            case 'vider':
                // header("Location: vider.php?table=" . $table);
                break;
            case 'supprimer':
                // header("Location: supprimer.php?table=" . $table);
                break;
            default:
                // Action non reconnue
                break;
        }
    }
    ?>
</body>
</html>