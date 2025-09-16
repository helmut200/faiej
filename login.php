<?php
session_start();

// Vérifier si le formulaire a été soumis
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Vérifier les identifiants
    if ($username === 'faiej' && $password === 'faiej') {
        // Créer une session et rediriger vers index.php
        $_SESSION['loggedin'] = true;
        $_SESSION['username'] = $username;
        
        header("Location: index.php");
        exit();
    } else {
        $error_message = 'Nom d\'utilisateur ou mot de passe incorrect.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Administration Togo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #0f4c75 0%, #3282b8 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            display: flex;
            max-width: 1000px;
            width: 100%;
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }
        
        .map-section {
            flex: 1;
            background: linear-gradient(to right, #1b262c, #0f4c75);
            padding: 30px;
            color: white;
            display: flex;
            flex-direction: column;
        }
        
        .map-section h2 {
            text-align: center;
            margin-bottom: 25px;
            font-size: 24px;
            color: #bbe1fa;
        }
        
        .togo-map {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .region {
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            border-left: 4px solid;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .region:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }
        
        .region.marine {
            border-left-color: #ff6b6b;
        }
        
        .region.plateaux {
            border-left-color: #4ecdc4;
        }
        
        .region.centrale {
            border-left-color: #ffe66d;
        }
        
        .region.kara {
            border-left-color: #6a0572;
        }
        
        .region.savanes {
            border-left-color: #ff9a3c;
        }
        
        .login-container {
            flex: 1;
            padding: 40px;
        }
        
        .login-form h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            border-color: #3282b8;
            outline: none;
            box-shadow: 0 0 0 2px rgba(50, 130, 184, 0.2);
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background-color: #3282b8;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #0f4c75;
        }
        
        .error-message {
            color: #e74c3c;
            text-align: center;
            margin-top: 15px;
            padding: 10px;
            background-color: #fadbd8;
            border-radius: 5px;
            <?php if (!isset($error_message)) echo 'display: none;'; ?>
        }
        
        .success-message {
            color: #27ae60;
            text-align: center;
            margin-top: 15px;
            padding: 10px;
            background-color: #d5f5e3;
            border-radius: 5px;
            display: none;
        }
        
        .info {
            text-align: center;
            margin-top: 20px;
            color: #7f8c8d;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .map-section {
                order: 2;
            }
            
            .login-container {
                order: 1;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="map-section">
            <h2>Carte Administrative du Togo</h2>
            <div class="togo-map">
                <div class="region marine">
                    <strong>Région Maritime</strong>
                    <div>Préfectures: Golfe, Vo, etc.</div>
                </div>
                <div class="region plateaux">
                    <strong>Région des Plateaux</strong>
                    <div>Préfectures: Atakpamé, Amlamé, etc.</div>
                </div>
                <div class="region centrale">
                    <strong>Région Centrale</strong>
                    <div>Préfectures: Sokodé, Tchamba, etc.</div>
                </div>
                <div class="region kara">
                    <strong>Région de la Kara</strong>
                    <div>Préfectures: Kara, Bassar, etc.</div>
                </div>
                <div class="region savanes">
                    <strong>Région des Savanes</strong>
                    <div>Préfectures: Dapaong, Mango, etc.</div>
                </div>
            </div>
        </div>
        
        <div class="login-container">
            <form class="login-form" method="POST" action="">
                <h2>Connexion Administrateur</h2>
                
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <input type="text" id="username" name="username" required autocomplete="off" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn" name="login">Se connecter</button>
                
                <?php if (isset($error_message)): ?>
                    <div class="error-message"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <div class="info">
                     Seul l'administrateur a accès à cette page.
                </div>
            </form>
        </div>
    </div>

    <script>
        // Masquer les messages après 5 secondes
        setTimeout(function() {
            const messages = document.querySelectorAll('.error-message');
            messages.forEach(message => {
                message.style.display = 'none';
            });
        }, 5000);
        
        // Animation pour les régions
        document.querySelectorAll('.region').forEach(region => {
            region.addEventListener('click', function() {
                this.style.transform = 'translateX(10px)';
                setTimeout(() => {
                    this.style.transform = 'translateX(0)';
                }, 300);
            });
        });
    </script>
</body>
</html>