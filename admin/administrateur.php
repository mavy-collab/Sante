<?php
require_once 'verification.php';
checkAuth();

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'sante');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Statuts des rendez-vous
define('STATUS_PENDING', 'en attente');
define('STATUS_CONFIRMED', 'confirmé');
define('STATUS_CANCELLED', 'annulé');

// SUPPRIMÉ : startSafeSession() car déjà fait dans checkAuth()

// Génération du token CSRF
function ensureCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validation du token CSRF
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Connexion à la base de données
function getDatabaseConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
            
            // Test simple de connexion
            $pdo->query("SELECT 1");
            
        } catch (PDOException $e) {
            error_log("Erreur de connexion DB : " . $e->getMessage());
            
            if (strpos($e->getMessage(), 'Access denied') !== false) {
                throw new Exception("Erreur d'authentification : vérifiez le nom d'utilisateur et mot de passe MySQL");
            } elseif (strpos($e->getMessage(), 'Unknown database') !== false) {
                throw new Exception("Base de données 'sante' introuvable. Créez-la d'abord.");
            } else {
                throw new Exception("Erreur de connexion : " . $e->getMessage());
            }
        }
    }
    
    return $pdo;
}

// Récupération des rendez-vous avec filtres
function getAppointments($filters = []) {
    try {
        $pdo = getDatabaseConnection();
        
        $sql = "SELECT 
                    id_rendez_vous,
                    from_name,
                    from_email,
                    phone,
                    date_rendez_vous,
                    servive,
                    message,
                    statut
                FROM rendez_vous 
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND statut = :status";
            $params['status'] = $filters['status'];
        }
        
        if (!empty($filters['date'])) {
            $sql .= " AND DATE(date_rendez_vous) = :date";
            $params['date'] = $filters['date'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (from_name LIKE :search OR from_email LIKE :search OR phone LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }
        
        $sql .= " ORDER BY date_rendez_vous DESC LIMIT 100";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetchAll();
        
        return $result;
        
    } catch (PDOException $e) {
        error_log("Erreur SQL dans getAppointments : " . $e->getMessage());
        throw new Exception("Erreur lors de la récupération des rendez-vous : " . $e->getMessage());
    }
}

// Mise à jour du statut d'un rendez-vous
function updateAppointmentStatus($id, $status) {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("UPDATE rendez_vous SET statut = :status WHERE id_rendez_vous = :id");
    return $stmt->execute(['status' => $status, 'id' => $id]);
}

// Modification d'un rendez-vous
function updateAppointment($id, $date, $servive) {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare(
        "UPDATE rendez_vous SET date_rendez_vous = :date, servive = :servive, statut = :status WHERE id_rendez_vous = :id"
    );
    return $stmt->execute([
        'date' => $date,
        'servive' => $servive,
        'status' => STATUS_PENDING,
        'id' => $id
    ]);
}

// Récupération des statistiques
function getStatistics() {
    $pdo = getDatabaseConnection();
    
    try {
        // Requête pour compter tous les rendez-vous
        $totalStmt = $pdo->query("SELECT COUNT(*) as total FROM rendez_vous");
        $total = (int)$totalStmt->fetch()['total'];
        
        // Initialiser les statistiques
        $stats = [
            STATUS_PENDING => 0,
            STATUS_CONFIRMED => 0,
            STATUS_CANCELLED => 0,
            'total' => $total
        ];
        
        // Si pas de rendez-vous, retourner les stats vides
        if ($total === 0) {
            return $stats;
        }
        
        // Compter chaque statut
        $pendingStmt = $pdo->prepare("SELECT COUNT(*) as count FROM rendez_vous WHERE statut = ? OR statut IS NULL OR statut = ''");
        $pendingStmt->execute(['en attente']);
        $stats[STATUS_PENDING] = (int)$pendingStmt->fetch()['count'];
        
        $confirmedStmt = $pdo->prepare("SELECT COUNT(*) as count FROM rendez_vous WHERE statut = ?");
        $confirmedStmt->execute(['confirmé']);
        $stats[STATUS_CONFIRMED] = (int)$confirmedStmt->fetch()['count'];
        
        $cancelledStmt = $pdo->prepare("SELECT COUNT(*) as count FROM rendez_vous WHERE statut = ?");
        $cancelledStmt->execute(['annulé']);
        $stats[STATUS_CANCELLED] = (int)$cancelledStmt->fetch()['count'];
        
        return $stats;
        
    } catch (PDOException $e) {
        error_log("Erreur getStatistics: " . $e->getMessage());
        return [
            STATUS_PENDING => 0,
            STATUS_CONFIRMED => 0,
            STATUS_CANCELLED => 0,
            'total' => 0
        ];
    }
}

// Fonctions utilitaires
function sanitizeText($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    try {
        if (empty($date)) return 'Non définie';
        $dateObj = new DateTime($date);
        return $dateObj->format('d/m/Y H:i');
    } catch (Exception $e) {
        return 'Date invalide';
    }
}

function truncateText($text, $length = 50) {
    $text = sanitizeText($text);
    return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '...' : $text;
}

function getInitials($name) {
    $words = explode(' ', trim($name));
    $initials = '';
    
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    
    return $initials ?: '?';
}

function getStatusLabel($status) {
    $labels = [
        'en attente' => 'En attente',
        'confirmé' => 'Confirmé', 
        'annulé' => 'Annulé',
        '' => 'En attente',
        null => 'En attente'
    ];
    return $labels[$status] ?? 'Inconnu';
}

function getStatusIcon($status) {
    $icons = [
        'en attente' => 'fas fa-clock',
        'confirmé' => 'fas fa-check',
        'annulé' => 'fas fa-times',
        '' => 'fas fa-clock',
        null => 'fas fa-clock'
    ];
    return $icons[$status] ?? 'fas fa-question';
}

function getservives() {
    return [
        'mesure de tension arterielle' => 'Mesure de tension artérielle',
        'controle de glycémie' => 'Contrôle de glycémie',
        'conseils hygiono-diététique' => 'Conseils hygiono-diététique',
        'autres demandes' => 'Autres demandes'
    ];
}

function getserviveLabel($serviveKey) {
    $servives = getservives();
    return $servives[$serviveKey] ?? $serviveKey;
}

function sanitizeInput($input, $type = 'string') {
    if ($input === null || $input === '') {
        return null;
    }
    
    switch ($type) {
        case 'status':
            $allowedStatuses = [STATUS_PENDING, STATUS_CONFIRMED, STATUS_CANCELLED];
            return in_array($input, $allowedStatuses) ? $input : null;
            
        case 'date':
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
                $date = DateTime::createFromFormat('Y-m-d', $input);
                return ($date && $date->format('Y-m-d') === $input) ? $input : null;
            }
            return null;
            
        case 'search':
            $cleaned = trim($input);
            $cleaned = preg_replace('/[<>"\']/', '', $cleaned);
            return strlen($cleaned) > 0 && strlen($cleaned) <= 100 ? $cleaned : null;
            
        default:
            return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

// Initialisation - PLUS BESOIN de startSafeSession()
$csrfToken = ensureCSRFToken();

// Traitement des requêtes POST
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation CSRF
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de sécurité invalide';
    } else {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
        
        if (!$id || !$action) {
            $error = 'Paramètres manquants';
        } else {
            try {
                switch ($action) {
                    case 'confirm':
                        updateAppointmentStatus($id, STATUS_CONFIRMED);
                        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
                        exit();
                        break;
                        
                    case 'cancel':
                        updateAppointmentStatus($id, STATUS_CANCELLED);
                        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
                        exit();
                        break;
                        
                    case 'modify':
                        $newDate = filter_input(INPUT_POST, 'new_date', FILTER_SANITIZE_STRING);
                        $newservive = filter_input(INPUT_POST, 'new_servive', FILTER_SANITIZE_STRING);
                        
                        if (!$newDate || !$newservive) {
                            $error = 'Date et service requis';
                        } else {
                            $dateObj = DateTime::createFromFormat('Y-m-d\TH:i', $newDate);
                            if (!$dateObj || $dateObj < new DateTime()) {
                                $error = 'Date invalide ou dans le passé';
                            } else {
                                $mysqlDate = $dateObj->format('Y-m-d H:i:s');
                                updateAppointment($id, $mysqlDate, $newservive);
                                header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
                                exit();
                            }
                        }
                        break;
                        
                    default:
                        $error = 'Action non reconnue';
                }
            } catch (Exception $e) {
                error_log("Action error: " . $e->getMessage());
                $error = 'Erreur lors du traitement';
            }
        }
    }
}

// Traitement des filtres
$filters = [
    'status' => sanitizeInput($_GET['status'] ?? null, 'status'),
    'date' => sanitizeInput($_GET['date'] ?? null, 'date'),
    'search' => sanitizeInput($_GET['search'] ?? null, 'search')
];

// Récupération des données
try {
    $appointments = getAppointments($filters);
    $statistics = getStatistics();
} catch (Exception $e) {
    error_log("Data retrieval error: " . $e->getMessage());
    $error = 'Erreur lors de la récupération des données';
    $appointments = [];
    $statistics = [
        STATUS_PENDING => 0,
        STATUS_CONFIRMED => 0,
        STATUS_CANCELLED => 0,
        'total' => 0
    ];
}

// Message de succès
if (isset($_GET['success'])) {
    $success = 'Action effectuée avec succès !';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestion des Rendez-vous</title>
    
    <!-- Meta de sécurité -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --text-dark: #2d3748;
            --text-light: #718096;
            --bg-glass: rgba(255, 255, 255, 0.95);
            --border-light: rgba(255, 255, 255, 0.2);
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --radius: 15px;
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 50%, #f093fb 100%);
            min-height: 100vh;
            color: var(--text-dark);
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            background: var(--bg-glass);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow);
            border-radius: 20px;
            padding: 40px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .main-title {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .subtitle {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 25px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2.2rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }

        .alert {
            padding: 20px;
            border-radius: var(--radius);
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
            border-left: 4px solid;
        }

        .alert-error {
            background: linear-gradient(135deg, #fed7d7, #feb2b2);
            color: #742a2a;
            border-color: #e53e3e;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border-color: #10b981;
        }

        .filters-section {
            background: var(--bg-glass);
            border: 1px solid var(--border-light);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-label {
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .filter-input {
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.9);
            font-family: inherit;
        }

        .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .table-wrapper {
            background: var(--bg-glass);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-light);
        }

        .appointments-table {
            width: 100%;
            border-collapse: collapse;
        }

        .table-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .table-header th {
            padding: 20px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table-row {
            transition: var(--transition);
            border-bottom: 1px solid rgba(226, 232, 240, 0.6);
        }

        .table-row:hover {
            background: rgba(102, 126, 234, 0.05);
        }

        .table-cell {
            padding: 15px;
            vertical-align: middle;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-en.attente {
            background: linear-gradient(135deg, #fed7aa, #fdba74);
            color: #9a3412;
        }

        .status-confirmé {
            background: linear-gradient(135deg, #bbf7d0, #86efac);
            color: #166534;
        }

        .status-annulé {
            background: linear-gradient(135deg, #fecaca, #fca5a5);
            color: #991b1b;
        }

        /* Gestion des statuts vides */
        .status- {
            background: linear-gradient(135deg, #fed7aa, #fdba74);
            color: #9a3412;
        }

        .actions-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: inherit;
        }

        .btn-confirm {
            background: var(--success);
            color: white;
        }

        .btn-cancel {
            background: var(--danger);
            color: white;
        }

        .btn-modify {
            background: var(--warning);
            color: white;
        }

        .btn-view {
            background: var(--primary);
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: var(--bg-glass);
            backdrop-filter: blur(25px);
            padding: 40px;
            border-radius: 20px;
            width: 90%;
            max-width: 800px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-light);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-title {
            color: var(--text-dark);
            margin-bottom: 30px;
            text-align: center;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            color: var(--text-dark);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.9);
            font-family: inherit;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .message-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
            white-space: pre-wrap;
            word-wrap: break-word;
            max-height: 400px;
            overflow-y: auto;
        }

        .message-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .message-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
        }

        .modal-actions .action-btn {
            padding: 15px;
            font-size: 1rem;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 3.5rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.4rem;
            margin-bottom: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 10px;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
                gap: 15px;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .table-wrapper {
                overflow-x: auto;
            }

            .appointments-table {
                min-width: 800px;
            }

            .actions-group {
                flex-direction: column;
            }

            .action-btn {
                width: 100%;
                justify-content: center;
            }

            .modal-content {
                padding: 25px 20px;
                margin: 20px;
            }

            .modal-actions {
                flex-direction: column;
            }
        }

        /* Améliorations pour petits écrans */
        @media (max-width: 600px) {
            .container {
                padding: 10px;
                margin: 5px;
                border-radius: 10px;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .table-cell {
                padding: 8px;
                font-size: 0.8rem;
            }
            
            .user-avatar {
                width: 30px;
                height: 30px;
                font-size: 0.7rem;
            }
            
            .actions-group {
                flex-direction: column;
            }
            
            .action-btn {
                padding: 6px;
                font-size: 0.7rem;
            }
        }
        
        /* Correction spécifique pour le statut */
        .status-en.attente,
        .status-en\ attente {
            background: linear-gradient(135deg, #fed7aa, #fdba74);
            color: #9a3412;
        }
        
        /* Empêcher le débordement horizontal */
        html, body {
            overflow-x: hidden;
            width: 100%;
        }
        
        /* Amélioration de la lisibilité sur mobile */
        @media (max-width: 480px) {
            .filter-input, .form-input {
                padding: 10px;
            }
            
            .stat-number {
                font-size: 1.8rem;
            }
            
            .modal-content {
                width: 95%;
                padding: 20px 15px;
            }
        }
        
        /* Correction pour les tableaux sur mobile */
        .table-wrapper {
            -webkit-overflow-scrolling: touch;
        }
        
        /* Ajustement des icônes */
        @media (max-width: 768px) {
            .stat-icon {
                font-size: 1.8rem;
            }
            
            .table-header th i {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">

        <!-- Dans administrateur.php, ajoutez dans le header -->
        <header class="header">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 class="main-title">
                        <i class="fas fa-calendar-check"></i> 
                        Gestion des Rendez-vous
                    </h1>
                    <p class="subtitle">Interface d'administration médicale</p>
                </div>
                
                <!-- NOUVEAU: Bouton de déconnexion -->
                <div style="display: flex; align-items: center; gap: 15px;">
                    <span style="color: var(--text-light); font-size: 0.9rem;">
                        <i class="fas fa-user"></i>
                        Bienvenue, <?= sanitizeText($_SESSION['admin_nom_complet'] ?? 'Admin') ?>
                    </span>
                    <a href="deconnexion.php" 
                       class="action-btn btn-cancel" 
                       onclick="return confirm('Êtes-vous sûr de vouloir vous déconnecter ?')"
                       style="text-decoration: none; padding: 10px 15px;">
                        <i class="fas fa-sign-out-alt"></i>
                        Déconnexion
                    </a>
                </div>
            </div>
        </header>

        <!-- Messages d'erreur et de succès -->
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <i class="fas fa-exclamation-triangle"></i>
                <?= sanitizeText($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle"></i>
                <?= sanitizeText($success) ?>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <section class="stats-grid">
            <div class="stat-card">
                <i class="stat-icon fas fa-clock"></i>
                <div class="stat-number"><?= $statistics[STATUS_PENDING] ?></div>
                <div class="stat-label">En attente</div>
            </div>
            <div class="stat-card">
                <i class="stat-icon fas fa-check-circle"></i>
                <div class="stat-number"><?= $statistics[STATUS_CONFIRMED] ?></div>
                <div class="stat-label">Confirmés</div>
            </div>
            <div class="stat-card">
                <i class="stat-icon fas fa-times-circle"></i>
                <div class="stat-number"><?= $statistics[STATUS_CANCELLED] ?></div>
                <div class="stat-label">Annulés</div>
            </div>
            <div class="stat-card">
                <i class="stat-icon fas fa-calendar-alt"></i>
                <div class="stat-number"><?= $statistics['total'] ?></div>
                <div class="stat-label">Total</div>
            </div>
        </section>
        
        <!-- Filtres -->
        <section class="filters-section">
            <form method="GET" id="filtersForm">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label class="filter-label" for="statusFilter">
                            <i class="fas fa-filter"></i>
                            Filtrer par statut
                        </label>
                        <select name="status" id="statusFilter" class="filter-input">
                            <option value="">Tous les statuts</option>
                            <option value="<?= STATUS_PENDING ?>" <?= $filters['status'] === STATUS_PENDING ? 'selected' : '' ?>>En attente</option>
                            <option value="<?= STATUS_CONFIRMED ?>" <?= $filters['status'] === STATUS_CONFIRMED ? 'selected' : '' ?>>Confirmé</option>
                            <option value="<?= STATUS_CANCELLED ?>" <?= $filters['status'] === STATUS_CANCELLED ? 'selected' : '' ?>>Annulé</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label" for="dateFilter">
                            <i class="fas fa-calendar"></i>
                            Filtrer par date
                        </label>
                        <input type="date" 
                               name="date" 
                               id="dateFilter" 
                               class="filter-input"
                               value="<?= sanitizeText($filters['date'] ?? '') ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label" for="searchFilter">
                            <i class="fas fa-search"></i>
                            Recherche globale
                        </label>
                        <input type="text" 
                               name="search" 
                               id="searchFilter" 
                               class="filter-input"
                               placeholder="Nom, email, téléphone..."
                               value="<?= sanitizeText($filters['search'] ?? '') ?>">
                    </div>
                    
                    <div class="filter-group" style="display: flex; align-items: end;">
                        <button type="submit" class="action-btn btn-confirm" style="width: 100%;">
                            <i class="fas fa-search"></i>
                            Rechercher
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <!-- Tableau des rendez-vous -->
        <section class="table-wrapper">
            <?php if (!empty($appointments)): ?>
                <table class="appointments-table">
                    <thead class="table-header">
                        <tr>
                            <th><i class="fas fa-hashtag"></i> ID</th>
                            <th><i class="fas fa-user"></i> Patient</th>
                            <th><i class="fas fa-envelope"></i> Contact</th>
                            <th><i class="fas fa-calendar"></i> Date RDV</th>
                            <th><i class="fas fa-stethoscope"></i> service</th>
                            <th><i class="fas fa-comment"></i> Message</th>
                            <th><i class="fas fa-info-circle"></i> Statut</th>
                            <th><i class="fas fa-cogs"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr class="table-row">
                            <td class="table-cell">
                                <strong style="color: var(--primary);">#<?= sanitizeText($appointment['id_rendez_vous']) ?></strong>
                            </td>
                            
                            <td class="table-cell">
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?= getInitials($appointment['from_name']) ?>
                                    </div>
                                    <div>
                                        <strong><?= sanitizeText($appointment['from_name']) ?></strong>
                                        <br>
                                        <small style="color: var(--text-light);">
                                            <i class="fas fa-phone"></i> 
                                            <?= sanitizeText($appointment['phone']) ?>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            
                            <td class="table-cell">
                                <a href="mailto:<?= sanitizeText($appointment['from_email']) ?>" 
                                   style="color: var(--primary); text-decoration: none; display: flex; align-items: center; gap: 6px; font-size: 0.9rem;">
                                    <i class="fas fa-envelope"></i>
                                    <?= truncateText($appointment['from_email'], 25) ?>
                                </a>
                            </td>
                            
                            <td class="table-cell">
                                <span style="background: rgba(102, 126, 234, 0.1); padding: 6px 10px; border-radius: 6px; font-weight: 600; font-size: 0.85rem;">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?= formatDate($appointment['date_rendez_vous']) ?>
                                </span>
                            </td>
                            
                            <td class="table-cell">
                                <span style="background: rgba(102, 126, 234, 0.1); padding: 4px 8px; border-radius: 4px; font-size: 0.8rem;">
                                    <?= getserviveLabel($appointment['servive'] ?? 'Non défini') ?>
                                </span>
                            </td>
                            
                            <td class="table-cell">
                                <div style="max-width: 150px; cursor: pointer;" 
                                     onclick="openMessageModal(
                                         '<?= sanitizeText($appointment['from_name']) ?>',
                                         '<?= sanitizeText($appointment['from_email']) ?>',
                                         '<?= formatDate($appointment['date_rendez_vous']) ?>',
                                         '<?= getserviveLabel($appointment['servive'] ?? 'Non défini') ?>',
                                         `<?= nl2br(sanitizeText($appointment['message'])) ?>`
                                     )">
                                    <i class="fas fa-comment-dots" style="color: var(--primary);"></i>
                                    <?= truncateText($appointment['message'], 30) ?>
                                </div>
                            </td>
                            
                            <td class="table-cell">
                                <?php 
                                $status = $appointment['statut'] ?? 'en attente';  // Changé de STATUS_PENDING à 'en attente'
                                $statusClass = 'status-' . str_replace(' ', '.', $status);  // Changé pour gérer les espaces
                                ?>
                                <span class="status-badge <?= $statusClass ?>">
                                    <i class="<?= getStatusIcon($status) ?>"></i>
                                    <?= getStatusLabel($status) ?>
                                </span>
                            </td>
                            
                            <td class="table-cell">
                                <div class="actions-group">
                                    <!-- Nouveau bouton pour voir le message complet -->
                                    <button class="action-btn btn-view" 
                                            onclick="openMessageModal(
                                                '<?= sanitizeText($appointment['from_name']) ?>',
                                                '<?= sanitizeText($appointment['from_email']) ?>',
                                                '<?= formatDate($appointment['date_rendez_vous']) ?>',
                                                '<?= getserviveLabel($appointment['servive'] ?? 'Non défini') ?>',
                                                `<?= nl2br(sanitizeText($appointment['message'])) ?>`
                                            )">
                                        <i class="fas fa-eye"></i> Voir
                                    </button>
                                    
                                    <?php if ($status !== STATUS_CONFIRMED): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="id" value="<?= $appointment['id_rendez_vous'] ?>">
                                            <input type="hidden" name="action" value="confirm">
                                            <button type="submit" class="action-btn btn-confirm" 
                                                    onclick="return confirm('Confirmer ce rendez-vous ?')">
                                                <i class="fas fa-check"></i> Confirmer
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($status !== STATUS_CANCELLED): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="id" value="<?= $appointment['id_rendez_vous'] ?>">
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="submit" class="action-btn btn-cancel"
                                                    onclick="return confirm('Annuler ce rendez-vous ?')">
                                                <i class="fas fa-times"></i> Annuler
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($status !== STATUS_CONFIRMED): ?>
                                        <button class="action-btn btn-modify" 
                                                onclick="openModifyModal(
                                                    '<?= $appointment['id_rendez_vous'] ?>',
                                                    '<?= $appointment['date_rendez_vous'] ?>',
                                                    '<?= $appointment['servive'] ?? '' ?>'
                                                )">
                                            <i class="fas fa-edit"></i> Modifier
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>Aucun rendez-vous trouvé</h3>
                    <p>Il n'y a aucun rendez-vous correspondant à vos critères.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Modal pour modifier un rendez-vous -->
    <div id="modifyModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">
                <i class="fas fa-edit"></i> 
                Modifier le rendez-vous
            </h2>
            
            <form method="POST" id="modifyForm">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="id" id="modifyId">
                <input type="hidden" name="action" value="modify">
                
                <div class="form-group">
                    <label class="form-label" for="modifyDate">
                        <i class="fas fa-calendar-alt"></i>
                        Nouvelle date et heure
                    </label>
                    <input type="datetime-local" 
                           name="new_date" 
                           id="modifyDate" 
                           class="form-input" 
                           required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="modifyservive">
                        <i class="fas fa-stethoscope"></i>
                        service médical
                    </label>
                    <select name="new_servive" id="modifyservive" class="form-input" required>
                        <option value="">Sélectionner un service</option>
                        <?php foreach (getservives() as $key => $label): ?>
                            <option value="<?= $key ?>"><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="action-btn btn-cancel" onclick="closeModifyModal()">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" class="action-btn btn-confirm">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Nouveau Modal pour afficher le message complet -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">
                <i class="fas fa-envelope-open-text"></i> 
                Message du patient
            </h2>
            
            <div class="message-meta">
                <div class="message-meta-item">
                    <i class="fas fa-user"></i>
                    <span id="messagePatientName"></span>
                </div>
                <div class="message-meta-item">
                    <i class="fas fa-envelope"></i>
                    <span id="messagePatientEmail"></span>
                </div>
            </div>
            
            <div class="message-meta">
                <div class="message-meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span id="messageAppointmentDate"></span>
                </div>
                <div class="message-meta-item">
                    <i class="fas fa-stethoscope"></i>
                    <span id="messageService"></span>
                </div>
            </div>
            
            <div class="message-content" id="messageFullContent"></div>
            
            <div class="modal-actions">
                <button type="button" class="action-btn btn-cancel" onclick="closeMessageModal()">
                    <i class="fas fa-times"></i> Fermer
                </button>
            </div>
        </div>
    </div>

    <script>
        // Empêcher le retour en arrière après déconnexion
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        // Vérifier périodiquement la session
        setInterval(function() {
            fetch('check_session.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.authenticated) {
                        window.location.href = 'connexion.php?message=session_expired';
                    }
                })
                .catch(() => {
                    // En cas d'erreur, rediriger vers la connexion
                    window.location.href = 'connexion.php?message=session_expired';
                });
        }, 300000); // Vérifier toutes les 5 minutes
    </script>

    <script>
        // Configuration
        const AppConfig = {
            debounceDelay: 300,
            autoRefreshInterval: 300000, // 5 minutes
            animationDuration: 200
        };

        // Variables globales
        let modifyModal = null;
        let messageModal = null;
        let debounceTimer = null;
        let autoRefreshTimer = null;

        // Initialisation des modals
        function initModals() {
            modifyModal = document.getElementById('modifyModal');
            messageModal = document.getElementById('messageModal');
            
            // Fermer en cliquant à l'extérieur
            [modifyModal, messageModal].forEach(modal => {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        if (modal === modifyModal) closeModifyModal();
                        if (modal === messageModal) closeMessageModal();
                    }
                });
            });
            
            // Fermer avec la touche Escape
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (modifyModal.style.display === 'flex') closeModifyModal();
                    if (messageModal.style.display === 'flex') closeMessageModal();
                }
            });
        }

        // Ouvrir le modal de message
        function openMessageModal(name, email, date, service, message) {
            document.getElementById('messagePatientName').textContent = name;
            document.getElementById('messagePatientEmail').textContent = email;
            document.getElementById('messageAppointmentDate').textContent = date;
            document.getElementById('messageService').textContent = service;
            document.getElementById('messageFullContent').innerHTML = message;
            
            messageModal.style.display = 'flex';
            
            // Animation d'entrée
            requestAnimationFrame(() => {
                const content = messageModal.querySelector('.modal-content');
                content.style.opacity = '1';
                content.style.transform = 'scale(1)';
            });
        }

        // Fermer le modal de message
        function closeMessageModal() {
            const content = messageModal.querySelector('.modal-content');
            content.style.opacity = '0';
            content.style.transform = 'scale(0.95)';
            
            setTimeout(() => {
                messageModal.style.display = 'none';
            }, AppConfig.animationDuration);
        }

        // Ouvrir le modal de modification
        function openModifyModal(id, currentDate, currentservive) {
            document.getElementById('modifyId').value = id;
            
            // Formatage de la date
            if (currentDate) {
                try {
                    const date = new Date(currentDate);
                    if (!isNaN(date.getTime())) {
                        // Convertir au format datetime-local
                        const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
                        document.getElementById('modifyDate').value = localDate.toISOString().slice(0, 16);
                    }
                } catch (e) {
                    console.warn('Erreur formatage date:', e);
                }
            }
            
            document.getElementById('modifyservive').value = currentservive || '';
            modifyModal.style.display = 'flex';
            
            // Animation d'entrée
            requestAnimationFrame(() => {
                const content = modifyModal.querySelector('.modal-content');
                content.style.opacity = '1';
                content.style.transform = 'scale(1)';
            });
        }

        // Fermer le modal de modification
        function closeModifyModal() {
            const content = modifyModal.querySelector('.modal-content');
            content.style.opacity = '0';
            content.style.transform = 'scale(0.95)';
            
            setTimeout(() => {
                modifyModal.style.display = 'none';
                document.getElementById('modifyForm').reset();
            }, AppConfig.animationDuration);
        }

        // Vérifier si un modal est ouvert
        function isModalOpen() {
            return (modifyModal && modifyModal.style.display === 'flex') || 
                   (messageModal && messageModal.style.display === 'flex');
        }

        // Validation du formulaire
        function validateModifyForm() {
            const date = document.getElementById('modifyDate').value;
            const servive = document.getElementById('modifyservive').value;
            
            if (!date || !servive) {
                showNotification('Veuillez remplir tous les champs', 'error');
                return false;
            }
            
            // Vérifier que la date n'est pas dans le passé
            const selectedDate = new Date(date);
            const now = new Date();
            
            if (selectedDate < now) {
                showNotification('La date ne peut pas être dans le passé', 'error');
                return false;
            }
            
            return true;
        }

        // Système de notifications
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? 'var(--success)' : 'var(--danger)'};
                color: white;
                padding: 15px 20px;
                border-radius: 8px;
                box-shadow: var(--shadow);
                z-index: 9999;
                animation: slideInRight 0.3s ease;
                max-width: 300px;
                font-weight: 600;
            `;
            
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Gestion des filtres avec debounce
        function initFilters() {
            const searchInput = document.getElementById('searchFilter');
            const statusFilter = document.getElementById('statusFilter');
            const dateFilter = document.getElementById('dateFilter');
            const form = document.getElementById('filtersForm');
            
            // Debounce pour la recherche
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(() => {
                        form.submit();
                    }, AppConfig.debounceDelay);
                });
            }
            
            // Soumission immédiate pour les selects
            if (statusFilter) {
                statusFilter.addEventListener('change', () => form.submit());
            }
            
            if (dateFilter) {
                dateFilter.addEventListener('change', () => form.submit());
            }
        }

        // Gestion des états de chargement des boutons
        function initFormSubmission() {
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.disabled) {
                        setLoadingState(submitBtn);
                    }
                });
            });
        }

        // État de chargement pour les boutons
        function setLoadingState(button) {
            const originalText = button.innerHTML;
            button.classList.add('loading');
            button.disabled = true;
            
            // Ajouter un spinner
            button.innerHTML = originalText + ' <i class="fas fa-spinner fa-spin"></i>';
            
            // Restaurer après timeout de sécurité
            setTimeout(() => {
                button.classList.remove('loading');
                button.disabled = false;
                button.innerHTML = originalText;
            }, 5000);
        }

        // Auto-refresh intelligent
        function initAutoRefresh() {
            // Seulement si aucun modal ouvert et pas de recherche active
            autoRefreshTimer = setInterval(() => {
                if (!isModalOpen() && !document.getElementById('searchFilter').value) {
                    // Actualiser silencieusement les données
                    window.location.reload();
                }
            }, AppConfig.autoRefreshInterval);
        }

        // Arrêter l'auto-refresh
        function stopAutoRefresh() {
            if (autoRefreshTimer) {
                clearInterval(autoRefreshTimer);
                autoRefreshTimer = null;
            }
        }

        // Optimisation du scroll pour les grandes tables
        function initTableOptimization() {
            const tableWrapper = document.querySelector('.table-wrapper');
            if (tableWrapper) {
                let ticking = false;
                tableWrapper.addEventListener('scroll', () => {
                    if (!ticking) {
                        requestAnimationFrame(() => {
                            // Logique de scroll virtualisé si nécessaire
                            ticking = false;
                        });
                        ticking = true;
                    }
                });
            }
        }

        // Initialisation principale
        document.addEventListener('DOMContentLoaded', function() {
            initModals();
            initFilters();
            initFormSubmission();
            initAutoRefresh();
            initTableOptimization();
            
            // Validation du formulaire de modification
            document.getElementById('modifyForm').addEventListener('submit', function(e) {
                if (!validateModifyForm()) {
                    e.preventDefault();
                }
            });
            
            // Nettoyer l'URL du paramètre success
            if (window.location.search.includes('success=1')) {
                const url = new URL(window.location);
                url.searchParams.delete('success');
                window.history.replaceState({}, '', url);
            }
        });

        // Nettoyage lors du déchargement de la page
        window.addEventListener('beforeunload', function() {
            stopAutoRefresh();
            clearTimeout(debounceTimer);
        });

        // Gestion des erreurs JavaScript
        window.addEventListener('error', function(e) {
            console.error('Erreur JavaScript:', e.error);
            // En production, vous pourriez envoyer cette erreur à un servive de logging
        });

        // Ajout des animations CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInRight {
                from { opacity: 0; transform: translateX(100px); }
                to { opacity: 1; transform: translateX(0); }
            }
            @keyframes slideOutRight {
                from { opacity: 1; transform: translateX(0); }
                to { opacity: 0; transform: translateX(100px); }
            }
            .loading {
                pointer-events: none;
                opacity: 0.7;
            }
            @media (prefers-reduced-motion: reduce) {
                *, *::before, *::after {
                    animation-duration: 0.01ms !important;
                    animation-iteration-count: 1 !important;
                    transition-duration: 0.01ms !important;
                }
            }
        `;
        document.head.appendChild(style);
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Amélioration des boutons pour le tactile
            const buttons = document.querySelectorAll('button, .action-btn');
            buttons.forEach(button => {
                button.addEventListener('touchstart', function() {
                    this.style.transform = 'scale(0.95)';
                });
                
                button.addEventListener('touchend', function() {
                    this.style.transform = '';
                });
            });
            
            // Empêcher le zoom sur les inputs
            const inputs = document.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('touchstart', function(e) {
                    if (window.innerWidth <= 768) {
                        e.preventDefault();
                        this.focus();
                    }
                }, { passive: false });
            });
        });
    </script>
</body>
</html>