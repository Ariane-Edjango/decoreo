<?php
// api/auth.php - Gestion de l'authentification
require_once '../config.php';

header('Content-Type: application/json');

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier la connexion à la base de données
if (!$pdo) {
    json_response(false, "Erreur de connexion à la base de données");
    exit;
}

// Récupérer les données JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Debug - décommenter si nécessaire
// error_log("Données reçues: " . print_r($data, true));

if ($data === null) {
    json_response(false, "Données JSON invalides");
    exit;
}

$action = isset($data['action']) ? $data['action'] : '';

try {
    switch($action) {
        case 'register':
            // INSCRIPTION
            $nom = secure_data($data['nom'] ?? '');
            $email = secure_data($data['email'] ?? '');
            $telephone = secure_data($data['telephone'] ?? '');
            $password = $data['password'] ?? '';
            
            // Validation
            if (empty($nom) || empty($email) || empty($password)) {
                json_response(false, "Tous les champs obligatoires doivent être remplis");
                break;
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_response(false, "Email invalide");
                break;
            }
            
            if (strlen($password) < 6) {
                json_response(false, "Le mot de passe doit contenir au moins 6 caractères");
                break;
            }
            
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                json_response(false, "Cet email est déjà utilisé");
                break;
            }
            
            // Hasher le mot de passe
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insérer l'utilisateur
            $stmt = $pdo->prepare("
                INSERT INTO utilisateurs (nom_complet, email, telephone, mot_de_passe) 
                VALUES (?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$nom, $email, $telephone, $password_hash])) {
                // Connecter automatiquement après inscription
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $nom;
                $_SESSION['user_email'] = $email;
                
                json_response(true, "Inscription réussie!", [
                    'user' => [
                        'id' => $user_id,
                        'nom' => $nom,
                        'email' => $email
                    ]
                ]);
            } else {
                json_response(false, "Erreur lors de l'inscription");
            }
            break;
            
        case 'login':
            // CONNEXION
            $email = secure_data($data['email'] ?? '');
            $password = $data['password'] ?? '';
            
            // Validation
            if (empty($email) || empty($password)) {
                json_response(false, "Email et mot de passe requis");
                break;
            }
            
            // Récupérer l'utilisateur - MODIFIÉ pour gérer l'absence de statut
            $stmt = $pdo->prepare("
                SELECT id, nom_complet, email, mot_de_passe
                FROM utilisateurs 
                WHERE email = ?
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                json_response(false, "Email ou mot de passe incorrect");
                break;
            }
            
            // Vérifier le mot de passe
            if (password_verify($password, $user['mot_de_passe'])) {
                // Mettre à jour le dernier login
                $stmt = $pdo->prepare("UPDATE utilisateurs SET dernier_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                // Créer la session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nom_complet'];
                $_SESSION['user_email'] = $user['email'];
                
                json_response(true, "Connexion réussie!", [
                    'user' => [
                        'id' => $user['id'],
                        'nom' => $user['nom_complet'],
                        'email' => $user['email']
                    ]
                ]);
            } else {
                json_response(false, "Email ou mot de passe incorrect");
            }
            break;
            
        case 'logout':
            // DÉCONNEXION
            session_destroy();
            json_response(true, "Déconnexion réussie");
            break;
            
        case 'check_session':
            // VÉRIFIER LA SESSION
            if (isset($_SESSION['user_id'])) {
                json_response(true, "", [
                    'logged_in' => true,
                    'user' => [
                        'id' => $_SESSION['user_id'],
                        'nom' => $_SESSION['user_name'],
                        'email' => $_SESSION['user_email']
                    ]
                ]);
            } else {
                json_response(true, "", ['logged_in' => false]);
            }
            break;
            
        default:
            json_response(false, "Action non reconnue: " . $action);
    }
    
} catch(PDOException $e) {
    error_log("Erreur auth: " . $e->getMessage());
    json_response(false, "Erreur du serveur. Veuillez réessayer.");
}
?>