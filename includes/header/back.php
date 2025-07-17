<?php
// === TRAITEMENT DU FORMULAIRE - DOIT ÊTRE AU TOUT DÉBUT ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['from_name'])) {
    

    require_once 'includes\bd\db.php';
    // Configuration BDD
   
    
    // Configuration email
    $email_destinataire = 'lerichokondza@gmail.com';
    $formspree_form_id = 'xblynykl';
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Récupération des données
        $from_name = trim($_POST['from_name']);
        $from_email = trim($_POST['from_email']);
        $phone = trim($_POST['phone']);
        $service = trim($_POST['service']);
        $message = trim($_POST['message']);
        $date = trim($_POST['date']);
        
        // Mapping des services
        $service_mapping = [
            'Tension artérielle' => 'mesure de tension arterielle',
            'Glycémie' => 'controle de glycémie',
            'Conseils nutrition' => 'conseils hygiono-diététique',
            'Autre' => 'autres demandes'
        ];
        
        $service_db = $service_mapping[$service] ?? 'autres demandes';
        $date_rendez_vous = !empty($date) ? date('Y-m-d H:i:s', strtotime($date)) : null;
        $date_formatted = !empty($date) ? date('d/m/Y à H:i', strtotime($date)) : 'Non spécifiée';
        $phone_clean = (int) preg_replace('/\D/', '', $phone);
        
        // Insertion en BDD
        $sql = "INSERT INTO rendez_vous (from_name, from_email, phone, servive, message, date_rendez_vous, statut) 
                VALUES (:from_name, :from_email, :phone, :service, :message, :date_rendez_vous, 'en attente')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':from_name' => $from_name,
            ':from_email' => $from_email,
            ':phone' => $phone_clean,
            ':service' => $service_db,
            ':message' => $message,
            ':date_rendez_vous' => $date_rendez_vous
        ]);
        
        $appointment_id = $pdo->lastInsertId();
        
        // === ENVOI D'EMAIL ===
        $email_success = false;
        
        // Envoi via Formspree
        if (!empty($formspree_form_id)) {
            try {
                $formspree_data = [
                    'from_name' => $from_name,
                    'from_email' => $from_email,
                    'phone' => $phone,
                    'service' => $service,
                    'date' => $date,
                    'message' => $message,
                    '_subject' => 'Nouvelle demande de rendez-vous - RICHE MEDICAL (ID: ' . $appointment_id . ')'
                ];
                
                $context = stream_context_create([
                    'http' => [
                        'method' => 'POST',
                        'header' => 'Content-Type: application/x-www-form-urlencoded',
                        'content' => http_build_query($formspree_data)
                    ]
                ]);
                
                $formspree_response = file_get_contents(
                    "https://formspree.io/f/{$formspree_form_id}", 
                    false, 
                    $context
                );
                
                if ($formspree_response !== false) {
                    $email_success = true;
                }
            } catch (Exception $e) {
                error_log("Erreur Formspree: " . $e->getMessage());
            }
        }
        
        // Envoi via mail() PHP si Formspree échoue
        if (!$email_success && !empty($email_destinataire)) {
            try {
                $subject = "Nouvelle demande de rendez-vous - RICHE MEDICAL (ID: $appointment_id)";
                $email_body = "
Nouvelle demande de rendez-vous reçue sur RICHE MEDICAL

INFORMATIONS DU PATIENT :
━━━━━━━━━━━━━━━━━━━━━━━━━━━━
- Nom : $from_name
- Email : $from_email
- Téléphone : $phone
- Service demandé : $service
- Date souhaitée : $date_formatted

MESSAGE :
━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$message

DÉTAILS TECHNIQUES :
━━━━━━━━━━━━━━━━━━━━━━━━━━━━
- ID du rendez-vous : $appointment_id
- Service en BDD : $service_db
- Statut : En attente
- Date de soumission : " . date('d/m/Y à H:i:s') . "
                ";
                
                $headers = [
                    'From: noreply@riche-medical.com',
                    'Reply-To: ' . $from_email,
                    'X-Mailer: PHP/' . phpversion(),
                    'Content-Type: text/plain; charset=UTF-8'
                ];
                
                $email_success = mail(
                    $email_destinataire,
                    $subject,
                    $email_body,
                    implode("\r\n", $headers)
                );
            } catch (Exception $e) {
                error_log("Erreur email PHP: " . $e->getMessage());
            }
        }
        
        // === REDIRECTION AVEC MESSAGE DE SUCCÈS ===
        $status = $email_success ? 'success_email' : 'success_no_email';
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=$status&id=$appointment_id");
        exit();
        
    } catch (Exception $e) {
        error_log("Erreur BDD: " . $e->getMessage());
        // Redirection avec erreur
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&msg=" . urlencode($e->getMessage()));
        exit();
    }
}

// === AFFICHAGE DES MESSAGES BASÉS SUR L'URL ===
$show_message = false;
$message_type = '';
$message_content = '';

if (isset($_GET['status'])) {
    $show_message = true;
    
    switch ($_GET['status']) {
        case 'success_email':
            $message_type = 'success';
            $appointment_id = $_GET['id'] ?? 'N/A';
            $message_content = "
                <h4>✅ Succès complet !</h4>
                <p>Votre rendez-vous a été enregistré avec succès (ID: $appointment_id) et l'email de notification a été envoyé.</p>
                <p>Nous vous contacterons rapidement pour confirmer votre rendez-vous.</p>
            ";
            break;
            
        case 'success_no_email':
            $message_type = 'success';
            $appointment_id = $_GET['id'] ?? 'N/A';
            $message_content = "
                <h4>✅ Rendez-vous enregistré !</h4>
                <p>Votre rendez-vous a été enregistré avec succès (ID: $appointment_id).</p>
                <p>L'email de notification a échoué, mais nous avons bien reçu votre demande.</p>
            ";
            break;
            
        case 'error':
            $message_type = 'error';
            $error_msg = $_GET['msg'] ?? 'Erreur inconnue';
            $message_content = "
                <h4>❌ Erreur</h4>
                <p>Une erreur est survenue lors du traitement de votre demande.</p>
                <p>Veuillez réessayer ou nous contacter directement.</p>
            ";
            break;
    }
}
?>