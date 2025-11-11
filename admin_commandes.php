<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

require_once 'config.php';
$database = new Database();
$db = $database->getConnection();

// Traitement des actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'update_status') {
            $stmt = $db->prepare("UPDATE commandes SET statut = :statut WHERE id = :id");
            $stmt->execute([
                ':statut' => $_POST['statut'],
                ':id' => $_POST['id']
        ]);

        $message = "Statut de la commande mis à jour!";
        $message_type = "success";
        }
        
    } catch(PDOException $e) {
        $message = "Erreur: " . $e->getMessage();
        $message_type = "error";
    }
}

// Récupérer toutes les commandes avec détails
$commandes = $db->query("
    SELECT c.*, cl.nom as client_nom, cl.email as client_email, cl.telephone as client_telephone
    FROM commandes c
    LEFT JOIN clients cl ON c.client_id = cl.id
    ORDER BY c.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Commandes - Décoréo Admin</title>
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
            color: #333;
            font-size: 1rem;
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

        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-success { background: #d4edda; color: #155724; }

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
            max-width: 800px;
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

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        select {
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <!--=============== Header ===============-->
    <div class="admin-header">
        <h1 style="color: #d4a373;">Décoréo</h1>
        <div>
            <span>Bonjour, Admin</span>
            <a href="admin_logout.php" class="btn btn-small" style="margin-left: 1rem;">Déconnexion</a>
        </div>
    </div>

    <!-- Navigation -->
    <div class="admin-nav">
        <a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="admin_produits.php"><i class="fas fa-box"></i> Produits</a>
        <a href="admin_commandes.php" class="active"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="admin_clients.php"><i class="fas fa-users"></i> Clients</a>
        <a href="admin_messages.php"><i class="fas fa-envelope"></i> Messages</a>
    </div>

    <!-- Main Content -->
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <h2 style="margin-bottom: 2rem;">Gestion des Commandes</h2>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>N° Commande</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($commandes as $commande): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($commande['numero_commande']) ?></strong></td>
                        <td><?= htmlspecialchars($commande['client_nom'] ?? 'N/A') ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($commande['created_at'])) ?></td>
                        <td><?= number_format($commande['total'], 2) ?>FCFA</td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="id" value="<?= $commande['id'] ?>">
                                <select name="statut" onchange="this.form.submit()">
                                    <option value="en_attente" <?= $commande['statut'] === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                                    <option value="confirmee" <?= $commande['statut'] === 'confirmee' ? 'selected' : '' ?>>Confirmée</option>
                                    <option value="expediee" <?= $commande['statut'] === 'expediee' ? 'selected' : '' ?>>Expédiée</option>
                                    <option value="livree" <?= $commande['statut'] === 'livree' ? 'selected' : '' ?>>Livrée</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <button class="btn btn-small" onclick="viewDetails(<?= $commande['id'] ?>)">
                                <i class="fas fa-eye"></i> Détails
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!--=============== Modal Détails Commande ===============-->
    <div class="modal" id="detailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Détails de la commande</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <div id="modalContent"></div>
        </div>
    </div>

    <script>
        function viewDetails(commandeId) {
            fetch(`api/get_commande.php?id=${commandeId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const commande = data.commande;
                        const details = data.details;
                        
                        let html = `
                            <div style="margin-bottom: 2rem;">
                                <h4>Informations Client</h4>
                                <div class="detail-row"><span>Nom:</span><span>${commande.client_nom || 'N/A'}</span></div>
                                <div class="detail-row"><span>Email:</span><span>${commande.client_email || 'N/A'}</span></div>
                                <div class="detail-row"><span>Téléphone:</span><span>${commande.client_telephone || 'N/A'}</span></div>
                            </div>
                            
                            <div style="margin-bottom: 2rem;">
                                <h4>Détails Commande</h4>
                                <div class="detail-row"><span>N° Commande:</span><span><strong>${commande.numero_commande}</strong></span></div>
                                <div class="detail-row"><span>Date:</span><span>${new Date(commande.created_at).toLocaleString('fr-FR')}</span></div>
                                <div class="detail-row"><span>Mode paiement:</span><span>${commande.mode_paiement}</span></div>
                                <div class="detail-row"><span>Notes:</span><span>${commande.notes || '-'}</span></div>
                            </div>
                            
                            <div>
                                <h4>Produits</h4>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Produit</th>
                                            <th>Quantité</th>
                                            <th>Prix unitaire</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;
                        
                        details.forEach(item => {
                            html += `
                                <tr>
                                    <td>${item.produit_nom || 'Produit supprimé'}</td>
                                    <td>${item.quantite}</td>
                                    <td>${parseFloat(item.prix_unitaire).toFixed(2)}FCFA</td>
                                    <td><strong>${(item.quantite * item.prix_unitaire).toFixed(2)}FCFA</strong></td>
                                </tr>
                            `;
                        });
                        
                        html += `
                                    </tbody>
                                </table>
                                <div style="text-align: right; margin-top: 1rem; font-size: 1.2rem;">
                                    <strong>Total: ${parseFloat(commande.total).toFixed(2)}FCFA</strong>
                                </div>
                            </div>
                        `;
                        
                        document.getElementById('modalContent').innerHTML = html;
                        document.getElementById('detailsModal').classList.add('active');
                    }
                })
                .catch(error => console.error('Erreur:', error));
        }

        function closeModal() {
            document.getElementById('detailsModal').classList.remove('active');
        }

        document.getElementById('detailsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>