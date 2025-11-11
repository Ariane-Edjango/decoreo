<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

require_once 'config.php';
$database = new Database();
$db = $database->getConnection();

// Récupérer les stats
$stats = [
    'commandes' => $db->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
    'produits' => $db->query("SELECT COUNT(*) FROM produits")->fetchColumn(),
    'clients' => $db->query("SELECT COUNT(*) FROM clients")->fetchColumn(),
    'messages' => $db->query("SELECT COUNT(*) FROM messages_contact")->fetchColumn(),
    'chiffre_affaires' => $db->query("SELECT SUM(total) FROM commandes WHERE statut = 'livree'")->fetchColumn() ?? 0
];

// Dernières commandes
$recentOrders = $db->query("
    SELECT c.*, cl.nom as client_nom 
    FROM commandes c 
    LEFT JOIN clients cl ON c.client_id = cl.id 
    ORDER BY c.created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Derniers messages
$recentMessages = $db->query("
    SELECT * FROM messages_contact 
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Décoréo</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-body {
            background: #f5f7fa;
            min-height: 100vh;
            font-family: "Montserrat", sans-serif;
        }

        .admin-header {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-nav {
            background: #2c2c2c;
            padding: 1rem 2rem;
        }

        .admin-nav a {
            color: white;
            text-decoration: none;
            margin-right: 2rem;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .admin-nav a:hover, .admin-nav a.active {
            background: #d4a373;
        }

        .admin-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #d4a373;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #d4a373;
            display: block;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
            font-weight: 600;
        }

        .card-body {
            padding: 1.5rem;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th, .table td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .badge {
            padding: 0.3rem 0.6rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }

        .btn {
            padding: 0.5rem 1rem;
            background: #d4a373;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }

        .btn:hover {
            background: #c49363;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body class="admin-body">
    <!--=============== Header ===============-->
    <div class="admin-header">
        <h1 style="color: #d4a373;">Décoréo</h1>
        <div>
            <span>Bonjour, Admin</span>
            <a href="admin_logout.php" class="btn" style="margin-left: 1rem;">Déconnexion</a>
        </div>
    </div>

    <!-- Navigation -->
    <div class="admin-nav">
        <a href="admin.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="admin_produits.php"><i class="fas fa-box"></i> Produits</a>
        <a href="admin_commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="admin_clients.php"><i class="fas fa-users"></i> Clients</a>
        <a href="admin_messages.php"><i class="fas fa-envelope"></i> Messages</a>
    </div>

    <!-- Main Content -->
    <div class="admin-container">
        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?= $stats['commandes'] ?></span>
                <span class="stat-label">Commandes</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?= number_format($stats['chiffre_affaires'], 2) ?>FCFA</span>
                <span class="stat-label">Chiffre d'Affaires</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?= $stats['clients'] ?></span>
                <span class="stat-label">Clients</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?= $stats['messages'] ?></span>
                <span class="stat-label">Messages</span>
            </div>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Dernières Commandes -->
            <div class="card">
                <div class="card-header">
                    Dernières Commandes
                    <a href="admin_commandes.php" class="btn" style="float: right; padding: 0.3rem 0.8rem;">Voir tout</a>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>N° Commande</th>
                                <th>Client</th>
                                <th>Total</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentOrders as $order): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['numero_commande']) ?></td>
                                <td><?= htmlspecialchars($order['client_nom'] ?? 'N/A') ?></td>
                                <td><?= number_format($order['total'], 2) ?>FCFA</td>
                                <td>
                                    <?php 
                                    $badge_class = [
                                        'en_attente' => 'badge-danger',
                                        'confirmee' => 'badge-warning', 
                                        'expediee' => 'badge-success',
                                        'livree' => 'badge-success'
                                    ][$order['statut']] ?? 'badge-warning';
                                    ?>
                                    <span class="badge <?= $badge_class ?>">
                                        <?= ucfirst($order['statut']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Derniers Messages -->
            <div class="card">
                <div class="card-header">
                    Derniers Messages
                    <a href="admin_messages.php" class="btn" style="float: right; padding: 0.3rem 0.8rem;">Voir tout</a>
                </div>
                <div class="card-body">
                    <?php foreach($recentMessages as $message): ?>
                    <div style="padding: 0.8rem 0; border-bottom: 1px solid #eee;">
                        <div style="font-weight: 600;"><?= htmlspecialchars($message['nom']) ?></div>
                        <div style="color: #666; font-size: 0.9rem;"><?= htmlspecialchars($message['sujet']) ?></div>
                        <div style="color: #999; font-size: 0.8rem;"><?= date('d/m/Y', strtotime($message['created_at'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Actions Rapides -->
        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">Actions Rapides</div>
            <div class="card-body">
                <a href="admin_produits.php?action=add" class="btn"><i class="fas fa-plus"></i> Ajouter un Produit</a>
                <a href="admin_commandes.php" class="btn"><i class="fas fa-eye"></i> Voir Commandes</a>
                <a href="admin_messages.php" class="btn"><i class="fas fa-envelope"></i> Répondre Messages</a>
            </div>
        </div>
    </div>
</body>
</html>