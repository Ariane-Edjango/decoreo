<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (isset($data['id'])) {
        try {
            $stmt = $db->prepare("UPDATE messages_contact SET lu = 1 WHERE id = :id");
            $stmt->execute([':id' => $data['id']]);
            
            echo json_encode(['success' => true, 'message' => 'Message marqué comme lu']);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'ID manquant']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>