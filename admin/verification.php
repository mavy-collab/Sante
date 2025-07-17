<?php
function checkAuth() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['admin_code'])) {
        header("Location: administrateur.php?message=access_denied");
        exit();
    }
    
    // Vérifier l'expiration de session
    $session_timeout = 2 * 60 * 60; // 2 heures
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $session_timeout) {
        session_destroy();
        header("Location: index.php?message=session_expired");
        exit();
    }
    
    $_SESSION['last_activity'] = time();
    
    // Empêcher le cache du navigateur
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
}
?>