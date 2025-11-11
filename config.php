<?php
// config.php - Fichier UNIQUE pour la configuration DB
class Database {
    private $host = "localhost";
    private $db_name = "decoreo_db";
    private $username = "root";  // ← Modifiez selon votre serveur
    private $password = "";  
     private $db_charset = "utf8mb4";    // ← Modifiez selon votre serveur
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            error_log("Erreur DB: " . $exception->getMessage());
            return null;
        }
        return $this->conn;
    }
}

// Fonctions utilitaires
function secure_data($data) {
    if($data === null) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function json_response($success, $message = "", $data = []) {
    header('Content-Type: application/json');
    $response = ['success' => $success];
    if ($message) $response['message'] = $message;
    if (!empty($data)) $response = array_merge($response, $data);
    echo json_encode($response);
    exit;
}

// Fonction pour créer les tables si elles n'existent pas
function createTablesIfNotExist($db) {
    try {
         $db->exec("CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom_complet VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        telephone VARCHAR(50),
        mot_de_passe VARCHAR(255) NOT NULL,
        statut ENUM('actif', 'inactif') DEFAULT 'actif', // ← AJOUTER CETTE LIGNE
        dernier_login DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

        // Table des produits
        $db->exec("CREATE TABLE IF NOT EXISTS produits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(255) NOT NULL,
            description TEXT,
            prix DECIMAL(10,2) NOT NULL,
            image_url VARCHAR(500),
            categorie VARCHAR(100),
            stock INT DEFAULT 0,
            featured BOOLEAN DEFAULT FALSE,
            promotion DECIMAL(10,2) DEFAULT NULL,
            tags VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Table des clients
        $db->exec("CREATE TABLE IF NOT EXISTS clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            telephone VARCHAR(20),
            adresse TEXT,
            ville VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        // Table des commandes
        $db->exec("CREATE TABLE IF NOT EXISTS commandes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT,
            numero_commande VARCHAR(50) UNIQUE,
            total DECIMAL(10,2) NOT NULL,
            statut ENUM('en_attente', 'confirmee', 'expediee', 'livree') DEFAULT 'en_attente',
            mode_paiement VARCHAR(50),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES clients(id)
        )");

        // Table des détails de commande
        $db->exec("CREATE TABLE IF NOT EXISTS commande_details (
            id INT AUTO_INCREMENT PRIMARY KEY,
            commande_id INT,
            produit_id INT,
            quantite INT NOT NULL,
            prix_unitaire DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (commande_id) REFERENCES commandes(id),
            FOREIGN KEY (produit_id) REFERENCES produits(id)
        )");

        // Table des messages de contact
        $db->exec("CREATE TABLE IF NOT EXISTS messages_contact (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            telephone VARCHAR(20),
            sujet VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            lu BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        return true;
    } catch(PDOException $e) {
        error_log("Erreur création tables: " . $e->getMessage());
        return false;
    }
}

// Instancier la connexion PDO globale $pdo utilisée par les scripts
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) {
    error_log("Impossible de se connecter à la base de données (voir config.php)");
}

// Créer les tables essentielles si nécessaire
if ($pdo) {
    createTablesIfNotExist($pdo);
}

?>