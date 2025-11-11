<?php
// api/contact.php - Traitement des messages de contact
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Chemin correct pour config.php
require_once __DIR__ . '/../config.php';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'Données JSON invalides']);
        exit;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    if(!$db) {
        echo json_encode(['success' => false, 'message' => "Erreur de connexion à la base de données"]);
        exit;
    }
    
    // Créer les tables si elles n'existent pas
    createTablesIfNotExist($db);
    
    try {
        // Vérifier que tous les champs requis sont présents
        if (empty($data['name']) || empty($data['email']) || empty($data['subject']) || empty($data['message'])) {
            echo json_encode(['success' => false, 'message' => 'Tous les champs obligatoires doivent être remplis']);
            exit;
        }
        
        $query = "INSERT INTO messages_contact (nom, email, telephone, sujet, message) 
                 VALUES (:nom, :email, :telephone, :sujet, :message)";
        $stmt = $db->prepare($query);
        
        $nom = secure_data($data['name']);
        $email = secure_data($data['email']);
        $telephone = secure_data($data['phone'] ?? '');
        $sujet = secure_data($data['subject']);
        $message = secure_data($data['message']);
        
        $stmt->bindParam(':nom', $nom);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':telephone', $telephone);
        $stmt->bindParam(':sujet', $sujet);
        $stmt->bindParam(':message', $message);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => "Message envoyé avec succès! Nous vous répondrons sous 24h."]);
        } else {
            throw new Exception('Erreur lors de l\'enregistrement du message');
        }
        
    } catch(PDOException $exception) {
        error_log("Erreur contact: " . $exception->getMessage());
        echo json_encode(['success' => false, 'message' => "Erreur: " . $exception->getMessage()]);
    } catch(Exception $e) {
        error_log("Erreur contact: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => "Méthode non autorisée"]);
}
?>