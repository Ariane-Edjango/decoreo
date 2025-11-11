<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

$database = new Database();
$db = $database->getConnection();

if (isset($_GET['id'])) {
    try {
        $commande_id = intval($_GET['id']);
        
        // Récupérer les infos de la commande
        $stmt = $db->prepare("
            SELECT c.*, cl.nom as client_nom, cl.email as client_email, 
                   cl.telephone as client_telephone, cl.adresse, cl.ville
            FROM commandes c
            LEFT JOIN clients cl ON c.client_id = cl.id
            WHERE c.id = :id
        ");
        $stmt->execute([':id' => $commande_id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$commande) {
            echo json_encode(['success' => false, 'message' => 'Commande non trouvée']);
            exit;
        }
        
        // Récupérer les détails produits
        $stmt = $db->prepare("
            SELECT cd.*, p.nom as produit_nom, p.image_url
            FROM commande_details cd
            LEFT JOIN produits p ON cd.produit_id = p.id
            WHERE cd.commande_id = :commande_id
        ");
        $stmt->execute([':commande_id' => $commande_id]);
        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'commande' => $commande,
            'details' => $details
        ]);
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
}
?>