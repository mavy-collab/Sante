<?php
session_start();

// inscription_admin.php
$serveur = "localhost";
$utilisateur = "root";
$mot_de_passe = "";
$base = "sante";

// Initialisation des messages
$success_message = '';
$error_message = '';

try {
    $pdo = new PDO("mysql:host=$serveur;dbname=$base;charset=utf8", $utilisateur, $mot_de_passe);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Récupération et nettoyage des données
        $code_admin = filter_input(INPUT_POST, 'code_admin', FILTER_VALIDATE_INT);
        $nom = htmlspecialchars(trim($_POST['nom_admin'] ?? ''));
        $prenom = htmlspecialchars(trim($_POST['prenom_admin'] ?? ''));
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validation des données
        if (!$code_admin || $code_admin < 1) {
            throw new Exception("ID administrateur invalide");
        }
        
        if (empty($nom) || empty($prenom)) {
            throw new Exception("Le nom et le prénom sont obligatoires");
        }
        
        if (strlen($mot_de_passe) < 8) {
            throw new Exception("Le mot de passe doit contenir au moins 8 caractères");
        }
        
        if ($mot_de_passe !== $confirm_password) {
            throw new Exception("Les mots de passe ne correspondent pas");
        }
        
        // Vérifier si l'ID admin existe déjà
        $stmt = $pdo->prepare("SELECT code_admin FROM admin WHERE code_admin = ?");
        $stmt->execute([$code_admin]);
        if ($stmt->fetch()) {
            throw new Exception("Ce code administrateur existe déjà");
        }
        
        // Hachage sécurisé du mot de passe
        $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
        
        // Insertion dans la base de données
        $sql = "INSERT INTO admin (code_admin, nom_admin, prenom_admin, mot_de_passe) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$code_admin, $nom, $prenom, $mot_de_passe_hash]);
        
        // Message de succès
        $success_message = "Administrateur enregistré avec succès !";

        header("Location: administrateur.php");
        
        // Réinitialisation du formulaire
        $_POST = [];
    }
} catch(Exception $e) {
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Admin - Système Santé</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            transform: translateY(0);
            transition: transform 0.3s ease;
        }

        .container:hover {
            transform: translateY(-5px);
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }

        input[type="text"],
        input[type="password"],
        input[type="number"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
            font-size: 18px;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            display: <?= $success_message ? 'block' : 'none' ?>;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            display: <?= $error_message ? 'block' : 'none' ?>;
        }

        .password-strength {
            margin-top: 5px;
            font-size: 12px;
        }

        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }

        .footer-text {
            text-align: center;
            margin-top: 30px;
            color: #666;
            font-size: 14px;
        }

        .loading {
            position: relative;
            pointer-events: none;
        }

        .loading::after {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Inscription Administrateur</h1>
        
        <?php if ($success_message): ?>
            <div class="success-message" id="successMsg">
                <?= $success_message ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error-message" id="errorMsg">
                <?= $error_message ?>
            </div>
        <?php endif; ?>

        <form id="adminForm" method="POST" action="">
            <div class="form-group">
                <label for="code_admin">ID Administrateur *</label>
                <input type="number" id="code_admin" name="code_admin" required min="1" 
                       value="<?= htmlspecialchars($_POST['code_admin'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="nom_admin">Nom *</label>
                <input type="text" id="nom_admin" name="nom_admin" required maxlength="100"
                       value="<?= htmlspecialchars($_POST['nom_admin'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="prenom_admin">Prénom *</label>
                <input type="text" id="prenom_admin" name="prenom_admin" required maxlength="100"
                       value="<?= htmlspecialchars($_POST['prenom_admin'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe *</label>
                <div class="password-container">
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required minlength="8">
                    <span class="toggle-password" onclick="togglePassword()">👁️</span>
                </div>
                <div class="password-strength" id="passwordStrength"></div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirmer le mot de passe *</label>
                <div class="password-container">
                    <input type="password" id="confirm_password" name="confirm_password" required>
                    <span class="toggle-password" onclick="toggleConfirmPassword()">👁️</span>
                </div>
            </div>

            <button type="submit" class="submit-btn" id="submitBtn">Créer le compte</button>
        </form>

        <div class="footer-text">
            Système de gestion santé - Inscription sécurisée
        </div>
    </div>

    <script>
        // Fonction pour basculer la visibilité du mot de passe
        function togglePassword() {
            const passwordInput = document.getElementById('mot_de_passe');
            const toggleBtn = passwordInput.nextElementSibling;
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggleBtn.textContent = '👁️';
            }
        }

        function toggleConfirmPassword() {
            const confirmInput = document.getElementById('confirm_password');
            const toggleBtn = confirmInput.nextElementSibling;
            
            if (confirmInput.type === 'password') {
                confirmInput.type = 'text';
                toggleBtn.textContent = '🙈';
            } else {
                confirmInput.type = 'password';
                toggleBtn.textContent = '👁️';
            }
        }

        // Vérification de la force du mot de passe
        document.getElementById('mot_de_passe').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            let strength = 0;
            let feedback = '';

            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;

            switch(strength) {
                case 0:
                case 1:
                case 2:
                    feedback = '<span class="strength-weak">Faible - Ajoutez des majuscules, chiffres et symboles</span>';
                    break;
                case 3:
                case 4:
                    feedback = '<span class="strength-medium">Moyen - Bon mot de passe</span>';
                    break;
                case 5:
                    feedback = '<span class="strength-strong">Fort - Excellent mot de passe !</span>';
                    break;
            }
            
            strengthDiv.innerHTML = feedback;
        });

        // Soumission du formulaire
        document.getElementById('adminForm').addEventListener('submit', function(e) {
            const password = document.getElementById('mot_de_passe').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const submitBtn = document.getElementById('submitBtn');
            
            // Vérification des mots de passe
            if (password !== confirmPassword) {
                e.preventDefault();
                showError('Les mots de passe ne correspondent pas !');
                return;
            }

            if (password.length < 8) {
                e.preventDefault();
                showError('Le mot de passe doit contenir au moins 8 caractères !');
                return;
            }

            // Afficher l'indicateur de chargement
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Enregistrement...';
        });

        function showError(message) {
            const errorDiv = document.getElementById('errorMsg');
            if (!errorDiv) {
                // Créer le div d'erreur s'il n'existe pas
                const container = document.querySelector('.container');
                const form = document.getElementById('adminForm');
                const newErrorDiv = document.createElement('div');
                newErrorDiv.className = 'error-message';
                newErrorDiv.id = 'errorMsg';
                newErrorDiv.textContent = message;
                container.insertBefore(newErrorDiv, form);
            } else {
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
            }
            
            // Masquer le message de succès s'il est affiché
            const successDiv = document.getElementById('successMsg');
            if (successDiv) {
                successDiv.style.display = 'none';
            }
        }

        // Masquer les messages après 5 secondes
        setTimeout(() => {
            const messages = document.querySelectorAll('.success-message, .error-message');
            messages.forEach(msg => {
                msg.style.display = 'none';
            });
        }, 5000);
    </script>
</body>


index.php
</html>