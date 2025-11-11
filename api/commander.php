<?php
// api/commander.php - Traitement des commandes (VERSION CORRIGÉE)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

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
    
    try {
        $db->beginTransaction();
        
        // Vérifier que le panier n'est pas vide
        if (empty($data['items']) || !is_array($data['items'])) {
            throw new Exception("Le panier est vide");
        }
        
        // Vérifier les données client
        if (empty($data['customer']['name']) || empty($data['customer']['email'])) {
            throw new Exception("Informations client incomplètes");
        }

        // 1. Créer ou récupérer le client
        $clientQuery = "SELECT id FROM clients WHERE email = :email";
        $stmt = $db->prepare($clientQuery);
        $stmt->bindParam(':email', $data['customer']['email']);
        $stmt->execute();
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$client) {
            $insertClient = "INSERT INTO clients (nom, email, telephone, adresse, ville) 
                           VALUES (:nom, :email, :telephone, :adresse, :ville)";
            $stmt = $db->prepare($insertClient);
            
            $nom = secure_data($data['customer']['name']);
            $email = secure_data($data['customer']['email']);
            $telephone = secure_data($data['customer']['phone'] ?? '');
            $adresse = secure_data($data['customer']['address'] ?? '');
            $ville = secure_data($data['customer']['city'] ?? '');
            
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':adresse', $adresse);
            $stmt->bindParam(':ville', $ville);
            
            if (!$stmt->execute()) {
                throw new Exception('Erreur création client');
            }
            $client_id = $db->lastInsertId();
        } else {
            $client_id = $client['id'];
        }
        
        // 2. Créer la commande
        $numero_commande = 'CMD-' . date('Ymd-His') . '-' . rand(1000, 9999);
        $insertCommande = "INSERT INTO commandes (client_id, numero_commande, total, mode_paiement, notes) 
                          VALUES (:client_id, :numero_commande, :total, :mode_paiement, :notes)";
        $stmt = $db->prepare($insertCommande);
        
        $total = floatval($data['total']);
        $mode_paiement = secure_data($data['payment'] ?? 'cash');
        $notes = secure_data($data['notes'] ?? '');
        
        $stmt->bindParam(':client_id', $client_id);
        $stmt->bindParam(':numero_commande', $numero_commande);
        $stmt->bindParam(':total', $total);
        $stmt->bindParam(':mode_paiement', $mode_paiement);
        $stmt->bindParam(':notes', $notes);
        
        if (!$stmt->execute()) {
            throw new Exception('Erreur création commande');
        }
        $commande_id = $db->lastInsertId();
        
        // 3. CORRECTION : Récupérer les IDs produits réels depuis la base
        foreach($data['items'] as $item) {
            // Chercher le produit par nom
            $findProductQuery = "SELECT id, prix FROM produits WHERE nom = :nom LIMIT 1";
            $stmt = $db->prepare($findProductQuery);
            $stmt->bindParam(':nom', $item['name']);
            $stmt->execute();
            $produit = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$produit) {
                // Si produit non trouvé, créer un enregistrement temporaire
                $createProductQuery = "INSERT INTO produits (nom, prix, stock, categorie) 
                                     VALUES (:nom, :prix, 0, 'divers')";
                $stmt = $db->prepare($createProductQuery);
                $stmt->bindParam(':nom', $item['name']);
                $stmt->bindParam(':prix', $item['price']);
                $stmt->execute();
                $produit_id = $db->lastInsertId();
                $prix_unitaire = floatval($item['price']);
            } else {
                $produit_id = $produit['id'];
                $prix_unitaire = floatval($produit['prix']);
            }
            
            // Ajouter détail commande avec le vrai ID produit
            $insertDetail = "INSERT INTO commande_details (commande_id, produit_id, quantite, prix_unitaire) 
                           VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire)";
            $stmt = $db->prepare($insertDetail);
            
            $quantite = intval($item['quantity']);
            
            $stmt->bindParam(':commande_id', $commande_id);
            $stmt->bindParam(':produit_id', $produit_id);
            $stmt->bindParam(':quantite', $quantite);
            $stmt->bindParam(':prix_unitaire', $prix_unitaire);
            
            if (!$stmt->execute()) {
                throw new Exception('Erreur ajout détail commande pour: ' . $item['name']);
            }
        }
        
        $db->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => "Commande créée avec succès! Numéro: $numero_commande",
            'numero_commande' => $numero_commande,
            'commande_id' => $commande_id
        ]);
        
    } catch(Exception $e) {
        $db->rollBack();
        error_log("Erreur commande: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => "Erreur lors de la commande: " . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => "Méthode non autorisée"]);
}
?>