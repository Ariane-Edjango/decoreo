<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

require_once 'config.php';
$database = new Database();
$db = $database->getConnection();

// Récupérer tous les clients avec statistiques
$clients = $db->query("
    SELECT c.*, 
           COUNT(DISTINCT co.id) as nb_commandes,
           COALESCE(SUM(co.total), 0) as total_achats
    FROM clients c
    LEFT JOIN commandes co ON c.id = co.client_id
    GROUP BY c.id
    ORDER BY c.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Clients - Décoréo Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f5f7fa;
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

        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            background: #d4a373;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
        }

        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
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
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th, .table td {
            padding: 1rem;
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

        .badge-gold { background: #fff3cd; color: #856404; }
        .badge-silver { background: #e2e3e5; color: #383d41; }
        .badge-bronze { background: #f8d7da; color: #721c24; }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }

        .info-row {
            display: flex;
            padding: 0.8rem 0;
            border-bottom: 1px solid #eee;
        }

        .info-label {
            font-weight: 600;
            width: 150px;
        }

        .search-box {
            margin-bottom: 1.5rem;
        }

        .search-box input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
    </style>
</head>
<body>
    <!-- =============== Header ===============-->
    <div class="admin-header">
        <h1 style="color: #d4a373;">Décoréo</h1>
        <div>
            <span>Bonjour, Admin</span>
            <a href="admin_logout.php" class="btn btn-small" style="margin-left: 1rem;">Déconnexion</a>
        </div>
    </div>

    <!--=============== Navigation ===============-->
    <div class="admin-nav">
        <a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="admin_produits.php"><i class="fas fa-box"></i> Produits</a>
        <a href="admin_commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="admin_clients.php" class="active"><i class="fas fa-users"></i> Clients</a>
        <a href="admin_messages.php"><i class="fas fa-envelope"></i> Messages</a>
    </div>

    <!--=============== Main Content ===============-->
    <div class="container">
        <!--========== Statistiques ==========-->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= count($clients) ?></div>
                <div class="stat-label">Total Clients</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?= count(array_filter($clients, function($c) { return $c['nb_commandes'] > 0; })) ?>
                </div>
                <div class="stat-label">Clients Actifs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?= number_format(array_sum(array_column($clients, 'total_achats')), 2) ?>FCFA
                </div>
                <div class="stat-label">Chiffre d'Affaires Total</div>
            </div>
        </div>

        <h2 style="margin-bottom: 1.5rem;">Liste des Clients</h2>

        <div class="card">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Rechercher un client..." onkeyup="filterClients()">
            </div>

            <table class="table" id="clientsTable">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Ville</th>
                        <th>Commandes</th>
                        <th>Total Achats</th>
                        <th>Type</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach($clients as $client): 
    // Déterminer le type de client
    $type = 'Nouveau';
    $badge_class = 'badge-bronze';
    if ($client['total_achats'] > 5000) {
        $type = 'VIP';
        $badge_class = 'badge-gold';
    } elseif ($client['total_achats'] > 1000) {
        $type = 'Premium';
        $badge_class = 'badge-silver';
    }
?>
    <tr>
        <td><strong><?= htmlspecialchars($client['nom']) ?></strong></td>
        <td><?= htmlspecialchars($client['email']) ?></td>
        <td><?= htmlspecialchars($client['telephone'] ?? '-') ?></td>
        <td><?= htmlspecialchars($client['ville'] ?? '-') ?></td>
        <td><?= $client['nb_commandes'] ?></td>
        <td><?= number_format($client['total_achats'], 2) ?>FCFA</td>
        <td><span class="badge <?= $badge_class ?>"><?= $type ?></span></td>
        <td>
            <button class="btn btn-small" onclick="viewClientDetails(<?= htmlspecialchars(json_encode($client)) ?>)">
                <i class="fas fa-eye"></i> Détails
            </button>
        </td>
    </tr>
<?php endforeach; ?>
    </tbody>
        </table>
        </div>
    </div>

    <!--=============== Modal Détails Client ===============-->
    <div class="modal" id="clientModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Détails du client</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <div id="clientDetails"></div>
        </div>
    </div>

    <script>
        function viewClientDetails(client) {
            let html = `
                <div>
                    <h4 style="margin-bottom: 1rem;">Informations personnelles</h4>
                    <div class="info-row">
                        <div class="info-label">Nom:</div>
                        <div>${client.nom}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Email:</div>
                        <div>${client.email}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Téléphone:</div>
                        <div>${client.telephone || 'Non renseigné'}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Adresse:</div>
                        <div>${client.adresse || 'Non renseignée'}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Ville:</div>
                        <div>${client.ville || 'Non renseignée'}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Inscrit le:</div>
                        <div>${new Date(client.created_at).toLocaleDateString('fr-FR')}</div>
                    </div>
                </div>

                <div style="margin-top: 2rem;">
                    <h4 style="margin-bottom: 1rem;">Statistiques d'achat</h4>
                    <div class="info-row">
                        <div class="info-label">Nombre de commandes:</div>
                        <div><strong>${client.nb_commandes}</strong></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Total dépensé:</div>
                        <div><strong style="color: #d4a373;">${parseFloat(client.total_achats).toFixed(2)}FCFA</strong></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Panier moyen:</div>
                        <div>${client.nb_commandes > 0 ? (client.total_achats / client.nb_commandes).toFixed(2) : 0}FCFA</div>
                    </div>
                </div>
            `;
            
            document.getElementById('clientDetails').innerHTML = html;
            document.getElementById('clientModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('clientModal').classList.remove('active');
        }

        function filterClients() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('clientsTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const cells = rows[i].getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < cells.length; j++) {
                    if (cells[j].textContent.toLowerCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
                
                rows[i].style.display = found ? '' : 'none';
            }
        }

        document.getElementById('clientModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>