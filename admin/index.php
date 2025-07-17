<?php
session_start();

// CORRECTION: Rediriger vers le dashboard si déjà connecté
if (isset($_SESSION['admin_code'])) {
    header("Location: administrateur.php");
    exit();
}

// Configuration de la base de données
$host = 'localhost';
$dbname = 'sante';
$username = 'root';
$password = '';

$error = '';
$success = '';

// Gestion des messages de statut
$message = $_GET['message'] ?? '';
$status_message = '';

switch ($message) {
    case 'session_expired':
        $status_message = '<div class="alert alert-warning"><i class="fas fa-clock"></i> Votre session a expiré. Veuillez vous reconnecter.</div>';
        break;
    case 'logged_out':
        $status_message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Vous avez été déconnecté avec succès.</div>';
        break;
    case 'access_denied':
        $status_message = '<div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> Accès refusé. Veuillez vous connecter.</div>';
        break;
}

try {
    // Connexion à la base de données avec options optimisées
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4", 
        $username, 
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );

    // Traitement du formulaire de connexion
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Protection CSRF
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
            $error = "Token de sécurité invalide.";
        } else {
            $code_admin = filter_input(INPUT_POST, 'code_admin', FILTER_VALIDATE_INT);
            $mot_de_passe = $_POST['mot_de_passe'] ?? '';
            
            // Validation des données améliorée
            if (!$code_admin || empty($mot_de_passe)) {
                $error = "Veuillez remplir tous les champs correctement.";
            } elseif ($code_admin < 1 || $code_admin > 999999) {
                $error = "Code administrateur invalide.";
            } elseif (strlen($mot_de_passe) < 6) {
                $error = "Le mot de passe doit contenir au moins 6 caractères.";
            } else {
                // Initialiser les tentatives si nécessaire
                if (!isset($_SESSION['login_attempts'])) {
                    $_SESSION['login_attempts'] = 0;
                }
                
                // Vérifier les tentatives de connexion (limite de 5 tentatives)
                if ($_SESSION['login_attempts'] >= 5) {
                    $lastAttempt = $_SESSION['last_attempt'] ?? 0;
                    $timeLeft = 900 - (time() - $lastAttempt); // 15 minutes de blocage
                    
                    if ($timeLeft > 0) {
                        $minutes = ceil($timeLeft / 60);
                        $error = "Compte temporairement bloqué. Réessayez dans {$minutes} minute(s).";
                    } else {
                        // Reset des tentatives après 15 minutes
                        $_SESSION['login_attempts'] = 0;
                        unset($_SESSION['last_attempt']);
                    }
                }
                
                // Procéder à la vérification si pas bloqué
                if ($_SESSION['login_attempts'] < 5) {
                    $stmt = $pdo->prepare("SELECT code_admin, nom_admin, prenom_admin, mot_de_passe FROM admin WHERE code_admin = ? LIMIT 1");
                    $stmt->execute([$code_admin]);
                    $admin = $stmt->fetch();
                    
                    if ($admin && password_verify($mot_de_passe, $admin['mot_de_passe'])) {
                        // Connexion réussie - Reset des tentatives
                        unset($_SESSION['login_attempts'], $_SESSION['last_attempt']);
                        
                        // Régénération de l'ID de session pour la sécurité
                        session_regenerate_id(true);
                        
                        // Enregistrer les informations de l'admin en session
                        $_SESSION['admin_code'] = $admin['code_admin'];
                        $_SESSION['admin_nom'] = $admin['nom_admin'];
                        $_SESSION['admin_prenom'] = $admin['prenom_admin'];
                        $_SESSION['admin_nom_complet'] = $admin['prenom_admin'] . ' ' . $admin['nom_admin'];
                        $_SESSION['login_time'] = time();
                        
                        $success = "Connexion réussie ! Redirection en cours...";
                        
                        // Redirection vers la page d'administration
                        header("Location: administrateur.php");
                        exit();
                    } else {
                        // Incrémenter les tentatives échouées
                        $_SESSION['login_attempts']++;
                        $_SESSION['last_attempt'] = time();
                        
                        // Message d'erreur générique pour éviter l'énumération
                        $error = "Identifiants incorrects. Tentative " . $_SESSION['login_attempts'] . "/5";
                    }
                }
            }
        }
    }
    
} catch (PDOException $e) {
    error_log("Erreur de base de données: " . $e->getMessage());
    $error = "Erreur technique temporaire. Veuillez réessayer plus tard.";
}

// Génération du token CSRF
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Administrateur - Clinique Médicale</title>
    
    <!-- Preload des ressources critiques -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- Meta tags pour la sécurité -->
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; script-src 'self' 'unsafe-inline';">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    <meta name="robots" content="noindex, nofollow">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #6f42c1 100%);
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --accent-color: #6f42c1;
            --text-dark: #2d3748;
            --text-light: #718096;
            --border-color: #e2e8f0;
            --error-bg: linear-gradient(135deg, #fed7d7, #feb2b2);
            --error-color: #742a2a;
            --success-bg: linear-gradient(135deg, #c6f6d5, #9ae6b4);
            --success-color: #22543d;
            --warning-bg: linear-gradient(135deg, #feebc8, #fed7aa);
            --warning-color: #744210;
            --shadow-light: 0 10px 25px rgba(102, 126, 234, 0.15);
            --shadow-heavy: 0 25px 50px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --border-radius: 12px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--primary-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Particules d'arrière-plan */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 80%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(118, 75, 162, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }
        
        .container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 45px;
            border-radius: 24px;
            box-shadow: var(--shadow-heavy);
            width: 100%;
            max-width: 440px;
            transition: var(--transition);
            will-change: transform;
            position: relative;
        }
        
        .container:hover {
            transform: translateY(-8px);
            box-shadow: 0 35px 60px rgba(0, 0, 0, 0.25);
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: var(--primary-gradient);
            border-radius: 50%;
            margin: 0 auto 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            box-shadow: var(--shadow-light);
            position: relative;
            overflow: hidden;
        }
        
        .logo::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            animation: shine 3s infinite;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }
        
        .header h1 {
            color: var(--text-dark);
            font-size: 2.5rem;
            margin-bottom: 12px;
            font-weight: 700;
            letter-spacing: -0.025em;
        }
        
        .header p {
            color: var(--text-light);
            font-size: 1.1rem;
            font-weight: 400;
        }
        
        .form-group {
            margin-bottom: 24px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--text-dark);
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .input-wrapper i {
            position: absolute;
            left: 16px;
            color: #a0aec0;
            transition: color 0.2s ease;
            z-index: 2;
        }
        
        .form-group input {
            width: 100%;
            padding: 16px 50px;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.9);
            font-family: inherit;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group input:focus ~ i {
            color: var(--primary-color);
        }
        
        .password-toggle {
            position: absolute;
            right: 16px;
            background: none;
            border: none;
            color: #a0aec0;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: var(--transition);
            z-index: 2;
        }
        
        .password-toggle:hover {
            color: var(--primary-color);
            background: rgba(102, 126, 234, 0.1);
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            font-size: 0.9rem;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-light);
            cursor: pointer;
            user-select: none;
        }
        
        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary-color);
            cursor: pointer;
        }
        
        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .forgot-password:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }
        
        .btn {
            width: 100%;
            padding: 16px;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            font-family: inherit;
        }
        
        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-light);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-content {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: var(--border-radius);
            margin-bottom: 24px;
            font-weight: 500;
            border-left: 4px solid;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-error {
            background: var(--error-bg);
            color: var(--error-color);
            border-left-color: #e53e3e;
        }
        
        .alert-success {
            background: var(--success-bg);
            color: var(--success-color);
            border-left-color: #38a169;
        }
        
        .alert-warning {
            background: var(--warning-bg);
            color: var(--warning-color);
            border-left-color: #d69e2e;
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 24px;
            border-top: 1px solid var(--border-color);
            font-size: 0.95rem;
        }
        
        .footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .footer a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }
        
        /* Loading spinner */
        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Validation styles */
        .form-group.invalid input {
            border-color: #e53e3e;
            background: rgba(254, 178, 178, 0.1);
        }
        
        .form-group.valid input {
            border-color: #38a169;
            background: rgba(154, 230, 180, 0.1);
        }
        
        .validation-message {
            font-size: 0.8rem;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .validation-message.error {
            color: #e53e3e;
        }
        
        .validation-message.success {
            color: #38a169;
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            .container {
                padding: 35px 25px;
                margin: 15px;
                border-radius: 20px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .logo {
                width: 70px;
                height: 70px;
                font-size: 1.7rem;
            }
            
            .form-options {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .form-group input {
                padding: 14px 45px;
            }
        }
        
        /* Réduction des animations pour accessibilité */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        
        /* Mode sombre préféré */
        @media (prefers-color-scheme: dark) {
            .container {
                background: rgba(26, 32, 44, 0.95);
                color: #e2e8f0;
            }
            
            .header h1 {
                color: #e2e8f0;
            }
            
            .form-group input {
                background: rgba(45, 55, 72, 0.8);
                color: #e2e8f0;
                border-color: #4a5568;
            }
            
            .form-group input:focus {
                background: rgba(45, 55, 72, 1);
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <div class="logo">
                <i class="fas fa-user-shield"></i>
            </div>
            <h1>Connexion</h1>
            <p>Espace administrateur sécurisé</p>
        </div>
        
        <?php if ($status_message): ?>
            <?= $status_message ?>
        <?php endif; ?>
        
        <!-- Vos messages d'erreur et de succès existants -->
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <i class="fas fa-exclamation-triangle"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="loginForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            
            <div class="form-group">
                <label for="code_admin">
                    <i class="fas fa-id-badge"></i>
                    Code Administrateur
                </label>
                <div class="input-wrapper">
                    <input type="number" 
                           id="code_admin" 
                           name="code_admin" 
                           value="<?= htmlspecialchars($_POST['code_admin'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           required 
                           min="1"
                           max="999999"
                           autocomplete="username"
                           placeholder="Entrez votre code"
                           aria-describedby="code-help">
                    <i class="fas fa-hashtag"></i>
                </div>
                <div class="validation-message" id="code-validation"></div>
            </div>
            
            <div class="form-group">
                <label for="mot_de_passe">
                    <i class="fas fa-lock"></i>
                    Mot de passe
                </label>
                <div class="input-wrapper">
                    <input type="password" 
                           id="mot_de_passe" 
                           name="mot_de_passe" 
                           required 
                           minlength="6"
                           autocomplete="current-password"
                           placeholder="Entrez votre mot de passe"
                           aria-describedby="password-help">
                    <i class="fas fa-key"></i>
                    <button type="button" class="password-toggle" id="togglePassword" aria-label="Afficher/masquer le mot de passe">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div class="validation-message" id="password-validation"></div>
            </div>
            
            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember_me" id="remember_me">
                    <span>Se souvenir de moi</span>
                </label>
                <a href="#" class="forgot-password">Mot de passe oublié ?</a>
            </div>
            
            <button type="submit" class="btn" id="submitBtn">
                <div class="btn-content">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Se connecter</span>
                </div>
            </button>
        </form>
        
        <div class="footer">
            <p>Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
        </div>
    </div>

    <script>
        (function() {
            'use strict';
            
            const form = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('mot_de_passe');
            const codeInput = document.getElementById('code_admin');
            
            // Toggle password visibility
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
            
            // Validation en temps réel
            function validateField(input, validationDiv) {
                const value = input.value.trim();
                let isValid = true;
                let message = '';
                
                if (input.id === 'code_admin') {
                    if (!value) {
                        isValid = false;
                        message = 'Code administrateur requis';
                    } else if (value < 1 || value > 999999) {
                        isValid = false;
                        message = 'Code invalide (1-999999)';
                    } else {
                        message = 'Code valide';
                    }
                } else if (input.id === 'mot_de_passe') {
                    if (!value) {
                        isValid = false;
                        message = 'Mot de passe requis';
                    } else if (value.length < 6) {
                        isValid = false;
                        message = 'Minimum 6 caractères';
                    } else {
                        message = 'Mot de passe valide';
                    }
                }
                
                const formGroup = input.closest('.form-group');
                formGroup.classList.toggle('invalid', !isValid);
                formGroup.classList.toggle('valid', isValid && value);
                
                validationDiv.textContent = message;
                validationDiv.className = `validation-message ${isValid ? 'success' : 'error'}`;
                
                return isValid;
            }
            
            // Validation en temps réel
            codeInput.addEventListener('input', function() {
                validateField(this, document.getElementById('code-validation'));
            });
            
            passwordInput.addEventListener('input', function() {
                validateField(this, document.getElementById('password-validation'));
            });
            
            // Validation du formulaire
            function validateForm() {
                const codeValid = validateField(codeInput, document.getElementById('code-validation'));
                const passwordValid = validateField(passwordInput, document.getElementById('password-validation'));
                
                return codeValid && passwordValid;
            }
            
            // Gestion de la soumission
            form.addEventListener('submit', function(e) {
                if (!validateForm()) {
                    e.preventDefault();
                    return;
                }
                
                // État de chargement
                submitBtn.disabled = true;
                const btnContent = submitBtn.querySelector('.btn-content');
                btnContent.innerHTML = '<div class="spinner"></div><span>Connexion...</span>';
                
                // Timeout de sécurité
                setTimeout(() => {
                    if (submitBtn.disabled) {
                        submitBtn.disabled = false;
                        btnContent.innerHTML = '<i class="fas fa-sign-in-alt"></i><span>Se connecter</span>';
                    }
                }, 15000);
            });
            
            // Animation d'entrée
            document.querySelector('.container').style.opacity = '0';
            document.querySelector('.container').style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                document.querySelector('.container').style.transition = 'all 0.5s ease';
                document.querySelector('.container').style.opacity = '1';
                document.querySelector('.container').style.transform = 'translateY(0)';
            }, 100);
            
            // Protection contre les attaques par force brute côté client
            const attemptLimit = 3;
            let attemptCount = parseInt(localStorage.getItem('loginAttempts') || '0');
            const lastAttempt = parseInt(localStorage.getItem('lastAttempt') || '0');
            const lockoutTime = 5 * 60 * 1000; // 5 minutes
            
            function checkLockout() {
                if (attemptCount >= attemptLimit) {
                    const timeLeft = lockoutTime - (Date.now() - lastAttempt);
                    if (timeLeft > 0) {
                        submitBtn.disabled = true;
                        const minutes = Math.ceil(timeLeft / 60000);
                        submitBtn.querySelector('.btn-content').innerHTML = `<i class="fas fa-clock"></i><span>Bloqué (${minutes}min)</span>`;
                        
                        setTimeout(checkLockout, 1000);
                        return false;
                    } else {
                        // Reset après expiration
                        localStorage.removeItem('loginAttempts');
                        localStorage.removeItem('lastAttempt');
                        attemptCount = 0;
                    }
                }
                return true;
            }
            
            checkLockout();
            
            form.addEventListener('submit', function() {
                if (checkLockout()) {
                    attemptCount++;
                    localStorage.setItem('loginAttempts', attemptCount.toString());
                    localStorage.setItem('lastAttempt', Date.now().toString());
                }
            });
            
        })();
    </script>
</body>
</html>