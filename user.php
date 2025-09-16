<html>
    <head>
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f4f4f4;
                margin: 0;
                padding: 20px;
            }
            .search-section {
                background: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                max-width: 1000px;
                margin: auto;
            }
            .search-form {
                display: flex;
                margin-bottom: 20px;
            }
            .search-input {
                flex: 1;
                padding: 10px;
                font-size: 16px;
                border: 1px solid #ccc;
                border-radius: 4px 0 0 4px;
            }
            .search-type {
                padding: 10px;
                font-size: 16px;
                border: 1px solid #ccc;
                border-left: none;
                background-color: #f8f9fa;
            }
            .search-button {
                padding: 10px 20px;
                font-size: 16px;
                border: none;
                background-color: #28a745;
                color: white;
                cursor: pointer;
                border-radius: 0 4px 4px 0;
            }
            .search-button:hover {
                background-color: #218838;
            }
            .search-results {
                margin-top: 20px;
            }
            .result-card {
                background: #e9ecef;
                padding: 15px;
                border-radius: 6px;
                margin-bottom: 15px;
            }
            .result-card h3 {
                margin-top: 0;
                color: #0056b3;
                border-bottom: 1px solid #aaa;
                padding-bottom: 8px;
            }
            .result-item {
                margin: 5px 0;
                display: flex;
            }
            .result-label {
                font-weight: bold;
                min-width: 120px;
            }
            .hierarchy {
                margin-top: 15px;
                padding: 10px;
                background-color: #dbeafe;
                border-radius: 4px;
            }
            .hierarchy-title {
                font-weight: bold;
                margin-bottom: 8px;
                color: #1e40af;
            }
            .hierarchy-item {
                display: flex;
                align-items: center;
                margin: 5px 0;
            }
            .hierarchy-arrow {
                margin: 0 5px;
                color: #6b7280;
            }
            .sub-items {
                margin-left: 30px;
                border-left: 2px solid #93c5fd;
                padding-left: 15px;
            }
            .sub-item {
                margin: 8px 0;
                padding: 5px;
                background-color: #eff6ff;
                border-radius: 4px;
            }
            .loading {
                font-style: italic;
                color: #555;
                padding: 15px;
                text-align: center;
            }
            .no-results {
                color: #dc3545;
                font-weight: bold;
                padding: 15px;
                text-align: center;
            }
            .info-text {
                color: #6c757d;
                font-size: 14px;
                margin-top: 5px;
            }
        </style>
    </head>
    <body>
        <div class="search-section">
            <h2>🔍 Recherche Avancée de Quartier/Village</h2>
            <form class="search-form" method="POST">
                <input type="text" class="search-input" name="searchTerm" 
                       placeholder="Entrez le nom d'un quartier, village, canton, commune ou préfecture..." required
                       value="<?php echo isset($_POST['searchTerm']) ? htmlspecialchars($_POST['searchTerm']) : ''; ?>">
                <select class="search-type" name="searchType">
                    <option value="all" <?php echo (isset($_POST['searchType']) && $_POST['searchType'] == 'all') ? 'selected' : ''; ?>>Tous les niveaux</option>
                    <option value="region" <?php echo (isset($_POST['searchType']) && $_POST['searchType'] == 'region') ? 'selected' : ''; ?>>Région</option>
                    <option value="prefecture" <?php echo (isset($_POST['searchType']) && $_POST['searchType'] == 'prefecture') ? 'selected' : ''; ?>>Préfecture</option>
                    <option value="commune" <?php echo (isset($_POST['searchType']) && $_POST['searchType'] == 'commune') ? 'selected' : ''; ?>>Commune</option>
                    <option value="canton" <?php echo (isset($_POST['searchType']) && $_POST['searchType'] == 'canton') ? 'selected' : ''; ?>>Canton</option>
                    <option value="qv" <?php echo (isset($_POST['searchType']) && $_POST['searchType'] == 'qv') ? 'selected' : ''; ?>>Quartier/Village</option>
                </select>
                <button type="submit" class="search-button">Rechercher</button>
            </form>
            <p class="info-text">Vous pouvez rechercher à différents niveaux administratifs et voir leurs subdivisions.</p>
            
            <div class="search-results">
                <?php
// Traitement de la recherche si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['searchTerm'])) {
    $searchTerm = trim($_POST['searchTerm']);
    $searchType = isset($_POST['searchType']) ? $_POST['searchType'] : 'all';
    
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
            
            // Construction de la requête en fonction du type de recherche
            $sql = "";
            $params = ['search' => '%' . $searchTerm . '%'];
            
            switch($searchType) {
                case 'region':
                    $sql = "
                        SELECT 
                            r.nom_region,
                            GROUP_CONCAT(DISTINCT p.nom_prefecture) as prefectures,
                            GROUP_CONCAT(DISTINCT com.nom_commune) as communes,
                            GROUP_CONCAT(DISTINCT c.nom_canton) as cantons,
                            GROUP_CONCAT(DISTINCT qv.nom_qv) as quartiers_villages
                        FROM region r
                        LEFT JOIN prefecture p ON r.id_region = p.id_region
                        LEFT JOIN communes com ON p.id_prefecture = com.id_prefecture
                        LEFT JOIN canton c ON com.id_commune = c.id_commune
                        LEFT JOIN quartier_village qv ON c.id_canton = qv.id_canton
                        WHERE r.nom_region LIKE :search
                        GROUP BY r.nom_region
                    ";
                    break;
                    
                case 'prefecture':
                    $sql = "
                        SELECT 
                            p.nom_prefecture,
                            r.nom_region,
                            GROUP_CONCAT(DISTINCT com.nom_commune) as communes,
                            GROUP_CONCAT(DISTINCT c.nom_canton) as cantons,
                            GROUP_CONCAT(DISTINCT qv.nom_qv) as quartiers_villages
                        FROM prefecture p
                        LEFT JOIN region r ON p.id_region = r.id_region
                        LEFT JOIN communes com ON p.id_prefecture = com.id_prefecture
                        LEFT JOIN canton c ON com.id_commune = c.id_commune
                        LEFT JOIN quartier_village qv ON c.id_canton = qv.id_canton
                        WHERE p.nom_prefecture LIKE :search
                        GROUP BY p.nom_prefecture, r.nom_region
                    ";
                    break;
                    
                case 'commune':
                    $sql = "
                        SELECT 
                            com.nom_commune,
                            p.nom_prefecture,
                            r.nom_region,
                            GROUP_CONCAT(DISTINCT c.nom_canton) as cantons,
                            GROUP_CONCAT(DISTINCT qv.nom_qv) as quartiers_villages
                        FROM communes com
                        LEFT JOIN prefecture p ON com.id_prefecture = p.id_prefecture
                        LEFT JOIN region r ON p.id_region = r.id_region
                        LEFT JOIN canton c ON com.id_commune = c.id_commune
                        LEFT JOIN quartier_village qv ON c.id_canton = qv.id_canton
                        WHERE com.nom_commune LIKE :search
                        GROUP BY com.nom_commune, p.nom_prefecture, r.nom_region
                    ";
                    break;
                    
                case 'canton':
                    $sql = "
                        SELECT 
                            c.nom_canton,
                            com.nom_commune,
                            p.nom_prefecture,
                            r.nom_region,
                            GROUP_CONCAT(DISTINCT qv.nom_qv) as quartiers_villages
                        FROM canton c
                        LEFT JOIN communes com ON c.id_commune = com.id_commune
                        LEFT JOIN prefecture p ON com.id_prefecture = p.id_prefecture
                        LEFT JOIN region r ON p.id_region = r.id_region
                        LEFT JOIN quartier_village qv ON c.id_canton = qv.id_canton
                        WHERE c.nom_canton LIKE :search
                        GROUP BY c.nom_canton, com.nom_commune, p.nom_prefecture, r.nom_region
                    ";
                    break;
                    
                case 'qv':
                    $sql = "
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
                    ";
                    break;
                    
                default: // Recherche sur tous les niveaux
                    $sql = "
                        (SELECT 
                            'region' as type,
                            r.nom_region as nom,
                            NULL as parent1,
                            NULL as parent2,
                            NULL as parent3,
                            GROUP_CONCAT(DISTINCT p.nom_prefecture) as subdivisions
                        FROM region r
                        LEFT JOIN prefecture p ON r.id_region = p.id_region
                        WHERE r.nom_region LIKE :search
                        GROUP BY r.nom_region)
                        
                        UNION ALL
                        
                        (SELECT 
                            'prefecture' as type,
                            p.nom_prefecture as nom,
                            r.nom_region as parent1,
                            NULL as parent2,
                            NULL as parent3,
                            GROUP_CONCAT(DISTINCT com.nom_commune) as subdivisions
                        FROM prefecture p
                        LEFT JOIN region r ON p.id_region = r.id_region
                        LEFT JOIN communes com ON p.id_prefecture = com.id_prefecture
                        WHERE p.nom_prefecture LIKE :search
                        GROUP BY p.nom_prefecture, r.nom_region)
                        
                        UNION ALL
                        
                        (SELECT 
                            'commune' as type,
                            com.nom_commune as nom,
                            p.nom_prefecture as parent1,
                            r.nom_region as parent2,
                            NULL as parent3,
                            GROUP_CONCAT(DISTINCT c.nom_canton) as subdivisions
                        FROM communes com
                        LEFT JOIN prefecture p ON com.id_prefecture = p.id_prefecture
                        LEFT JOIN region r ON p.id_region = r.id_region
                        LEFT JOIN canton c ON com.id_commune = c.id_commune
                        WHERE com.nom_commune LIKE :search
                        GROUP BY com.nom_commune, p.nom_prefecture, r.nom_region)
                        
                        UNION ALL
                        
                        (SELECT 
                            'canton' as type,
                            c.nom_canton as nom,
                            com.nom_commune as parent1,
                            p.nom_prefecture as parent2,
                            r.nom_region as parent3,
                            GROUP_CONCAT(DISTINCT qv.nom_qv) as subdivisions
                        FROM canton c
                        LEFT JOIN communes com ON c.id_commune = com.id_commune
                        LEFT JOIN prefecture p ON com.id_prefecture = p.id_prefecture
                        LEFT JOIN region r ON p.id_region = r.id_region
                        LEFT JOIN quartier_village qv ON c.id_canton = qv.id_canton
                        WHERE c.nom_canton LIKE :search
                        GROUP BY c.nom_canton, com.nom_commune, p.nom_prefecture, r.nom_region)
                        
                        UNION ALL
                        
                        (SELECT 
                            'qv' as type,
                            qv.nom_qv as nom,
                            c.nom_canton as parent1,
                            com.nom_commune as parent2,
                            p.nom_prefecture as parent3,
                            NULL as subdivisions
                        FROM quartier_village qv
                        LEFT JOIN canton c ON qv.id_canton = c.id_canton
                        LEFT JOIN communes com ON c.id_commune = com.id_commune
                        LEFT JOIN prefecture p ON com.id_prefecture = p.id_prefecture
                        LEFT JOIN region r ON p.id_region = r.id_region
                        WHERE qv.nom_qv LIKE :search)
                    ";
                    break;
            }
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Afficher les résultats
            if (count($results) > 0) {
                if ($searchType == 'all') {
                    // Affichage pour la recherche globale
                    foreach ($results as $item) {
                        echo '<div class="result-card">';
                        
                        switch($item['type']) {
                            case 'region':
                                echo '<h3>🏢 ' . htmlspecialchars($item['nom']) . ' (Région)</h3>';
                                if (!empty($item['parent1'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['nom']) . '</span></div>';
                                }
                                break;
                                
                            case 'prefecture':
                                echo '<h3>🏛️ ' . htmlspecialchars($item['nom']) . ' (Préfecture)</h3>';
                                if (!empty($item['parent1'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['parent1']) . '</span></div>';
                                }
                                break;
                                
                            case 'commune':
                                echo '<h3>🏘️ ' . htmlspecialchars($item['nom']) . ' (Commune)</h3>';
                                if (!empty($item['parent1'])) {
                                    echo '<div class="result-item"><span class="result-label">Préfecture:</span><span>' . htmlspecialchars($item['parent1']) . '</span></div>';
                                }
                                if (!empty($item['parent2'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['parent2']) . '</span></div>';
                                }
                                break;
                                
                            case 'canton':
                                echo '<h3>📍 ' . htmlspecialchars($item['nom']) . ' (Canton)</h3>';
                                if (!empty($item['parent1'])) {
                                    echo '<div class="result-item"><span class="result-label">Commune:</span><span>' . htmlspecialchars($item['parent1']) . '</span></div>';
                                }
                                if (!empty($item['parent2'])) {
                                    echo '<div class="result-item"><span class="result-label">Préfecture:</span><span>' . htmlspecialchars($item['parent2']) . '</span></div>';
                                }
                                if (!empty($item['parent3'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['parent3']) . '</span></div>';
                                }
                                break;
                                
                            case 'qv':
                                echo '<h3>🏠 ' . htmlspecialchars($item['nom']) . ' (Quartier/Village)</h3>';
                                if (!empty($item['parent1'])) {
                                    echo '<div class="result-item"><span class="result-label">Canton:</span><span>' . htmlspecialchars($item['parent1']) . '</span></div>';
                                }
                                if (!empty($item['parent2'])) {
                                    echo '<div class="result-item"><span class="result-label">Commune:</span><span>' . htmlspecialchars($item['parent2']) . '</span></div>';
                                }
                                if (!empty($item['parent3'])) {
                                    echo '<div class="result-item"><span class="result-label">Préfecture:</span><span>' . htmlspecialchars($item['parent3']) . '</span></div>';
                                }
                                break;
                        }
                        
                        // Afficher les subdivisions si elles existent
                        if (!empty($item['subdivisions'])) {
                            $subdivisions = explode(',', $item['subdivisions']);
                            echo '<div class="hierarchy">';
                            echo '<div class="hierarchy-title">Subdivisions :</div>';
                            echo '<div class="sub-items">';
                            foreach ($subdivisions as $sub) {
                                echo '<div class="sub-item">' . htmlspecialchars($sub) . '</div>';
                            }
                            echo '</div></div>';
                        }
                        
                        echo '</div>';
                    }
                } else {
                    // Affichage pour une recherche spécifique
                    foreach ($results as $item) {
                        echo '<div class="result-card">';
                        
                        switch($searchType) {
                            case 'region':
                                echo '<h3>🏢 ' . htmlspecialchars($item['nom_region']) . ' (Région)</h3>';
                                
                                // Afficher les préfectures
                                if (!empty($item['prefectures'])) {
                                    $prefectures = explode(',', $item['prefectures']);
                                    echo '<div class="hierarchy">';
                                    echo '<div class="hierarchy-title">Préfectures :</div>';
                                    echo '<div class="sub-items">';
                                    foreach ($prefectures as $prefecture) {
                                        echo '<div class="sub-item">🏛️ ' . htmlspecialchars($prefecture) . '</div>';
                                    }
                                    echo '</div></div>';
                                }
                                break;
                                
                            case 'prefecture':
                                echo '<h3>🏛️ ' . htmlspecialchars($item['nom_prefecture']) . ' (Préfecture)</h3>';
                                if (!empty($item['nom_region'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['nom_region']) . '</span></div>';
                                }
                                
                                // Afficher les communes
                                if (!empty($item['communes'])) {
                                    $communes = explode(',', $item['communes']);
                                    echo '<div class="hierarchy">';
                                    echo '<div class="hierarchy-title">Communes :</div>';
                                    echo '<div class="sub-items">';
                                    foreach ($communes as $commune) {
                                        echo '<div class="sub-item">🏘️ ' . htmlspecialchars($commune) . '</div>';
                                    }
                                    echo '</div></div>';
                                }
                                break;
                                
                            case 'commune':
                                echo '<h3>🏘️ ' . htmlspecialchars($item['nom_commune']) . ' (Commune)</h3>';
                                if (!empty($item['nom_prefecture'])) {
                                    echo '<div class="result-item"><span class="result-label">Préfecture:</span><span>' . htmlspecialchars($item['nom_prefecture']) . '</span></div>';
                                }
                                if (!empty($item['nom_region'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['nom_region']) . '</span></div>';
                                }
                                
                                // Afficher les cantons
                                if (!empty($item['cantons'])) {
                                    $cantons = explode(',', $item['cantons']);
                                    echo '<div class="hierarchy">';
                                    echo '<div class="hierarchy-title">Cantons :</div>';
                                    echo '<div class="sub-items">';
                                    foreach ($cantons as $canton) {
                                        echo '<div class="sub-item">📍 ' . htmlspecialchars($canton) . '</div>';
                                    }
                                    echo '</div></div>';
                                }
                                break;
                                
                            case 'canton':
                                echo '<h3>📍 ' . htmlspecialchars($item['nom_canton']) . ' (Canton)</h3>';
                                if (!empty($item['nom_commune'])) {
                                    echo '<div class="result-item"><span class="result-label">Commune:</span><span>' . htmlspecialchars($item['nom_commune']) . '</span></div>';
                                }
                                if (!empty($item['nom_prefecture'])) {
                                    echo '<div class="result-item"><span class="result-label">Préfecture:</span><span>' . htmlspecialchars($item['nom_prefecture']) . '</span></div>';
                                }
                                if (!empty($item['nom_region'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['nom_region']) . '</span></div>';
                                }
                                
                                // Afficher les quartiers/villages
                                if (!empty($item['quartiers_villages'])) {
                                    $quartiers_villages = explode(',', $item['quartiers_villages']);
                                    echo '<div class="hierarchy">';
                                    echo '<div class="hierarchy-title">Quartiers/Villages :</div>';
                                    echo '<div class="sub-items">';
                                    foreach ($quartiers_villages as $qv) {
                                        echo '<div class="sub-item">🏠 ' . htmlspecialchars($qv) . '</div>';
                                    }
                                    echo '</div></div>';
                                }
                                break;
                                
                            case 'qv':
                                echo '<h3>🏠 ' . htmlspecialchars($item['nom_qv']) . ' (Quartier/Village)</h3>';
                                if (!empty($item['nom_canton'])) {
                                    echo '<div class="result-item"><span class="result-label">Canton:</span><span>' . htmlspecialchars($item['nom_canton']) . '</span></div>';
                                }
                                if (!empty($item['nom_commune'])) {
                                    echo '<div class="result-item"><span class="result-label">Commune:</span><span>' . htmlspecialchars($item['nom_commune']) . '</span></div>';
                                }
                                if (!empty($item['nom_prefecture'])) {
                                    echo '<div class="result-item"><span class="result-label">Préfecture:</span><span>' . htmlspecialchars($item['nom_prefecture']) . '</span></div>';
                                }
                                if (!empty($item['nom_region'])) {
                                    echo '<div class="result-item"><span class="result-label">Région:</span><span>' . htmlspecialchars($item['nom_region']) . '</span></div>';
                                }
                                break;
                        }
                        
                        echo '</div>';
                    }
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
    </body>
</html>