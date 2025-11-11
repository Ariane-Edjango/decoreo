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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'mark_read':
                    $stmt = $db->prepare("UPDATE messages_contact SET lu = 1 WHERE id = :id");
                    $stmt->execute([':id' => $_POST['id']]);
                    $message = "Message marqué comme lu";
                    $message_type = "success";
                    break;
                
                case 'mark_unread':
                    $stmt = $db->prepare("UPDATE messages_contact SET lu = 0 WHERE id = :id");
                    $stmt->execute([':id' => $_POST['id']]);
                    $message = "Message marqué comme non lu";
                    $message_type = "success";
                    break;
                
                case 'delete':
                    $stmt = $db->prepare("DELETE FROM messages_contact WHERE id = :id");
                    $stmt->execute([':id' => $_POST['id']]);
                    $message = "Message supprimé avec succès";
                    $message_type = "success";
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = "Erreur: " . $e->getMessage();
        $message_type = "error";
    }
}

// Récupérer tous les messages
$messages = $db->query("SELECT * FROM messages_contact ORDER BY lu ASC, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats = [
    'total' => count($messages),
    'non_lus' => count(array_filter($messages, function($m) { return !$m['lu']; })),
    'lus' => count(array_filter($messages, function($m) { return $m['lu']; }))
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Messages - Décoréo Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: "Montserrat", sans-serif;
        color: #333;
    }

        .admin-header {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .admin-nav {
            background: #2c2c2c;
            padding: 1rem 2rem;
            position: sticky;
            top: 70px;
            z-index: 99;
        }

        .admin-nav a {
            color: white;
            text-decoration: none;
            margin-right: 2rem;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background 0.3s;
            display: inline-block;
        }

        .admin-nav a:hover, .admin-nav a.active {
            background: #d4a373;
        }

        .container {
            max-width: 1400px;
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
            margin-top: 0.5rem;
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
            transition: all 0.3s;
        }

        .btn:hover {
            background: #c49363;
            transform: translateY(-2px);
        }

        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .btn-danger {
            background: #e74c3c;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-success {
            background: #27ae60;
        }

        .btn-success:hover {
            background: #229954;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
            overflow: hidden;
            transition: all 0.3s;
        }

        .card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .message-item {
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.3s;
        }

        .message-item:last-child {
            border-bottom: none;
        }

        .message-item:hover {
            background: #f8f9fa;
        }

        .message-item.unread {
            background: linear-gradient(90deg, #fff9f0 0%, white 100%);
            border-left: 4px solid #d4a373;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.8rem;
        }

        .message-sender {
            font-weight: 600;
            font-size: 1.1rem;
            color: #2c2c2c;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .message-date {
            color: #999;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .message-subject {
            color: #666;
            margin-bottom: 0.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .message-preview {
            color: #888;
            font-size: 0.95rem;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            line-height: 1.6;
        }

        .message-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.3s;
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #eee;
        }

        .modal-header h3 {
            color: #2c2c2c;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .close-modal {
            font-size: 1.8rem;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
            line-height: 1;
        }

        .close-modal:hover {
            color: #333;
        }

        .message-detail-section {
            margin-bottom: 1.5rem;
        }

        .message-detail-label {
            font-weight: 600;
            color: #666;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .message-detail-value {
            color: #2c2c2c;
            font-size: 1rem;
        }

        .message-body {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            line-height: 1.8;
            white-space: pre-wrap;
            border-left: 4px solid #d4a373;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-new {
            background: #d4a373;
            color: white;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .filter-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 0.8rem 1.5rem;
            background: white;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            color: #666;
        }

        .filter-tab:hover {
            border-color: #d4a373;
            color: #d4a373;
        }

        .filter-tab.active {
            background: #d4a373;
            color: white;
            border-color: #d4a373;
        }

        .search-box {
            margin-bottom: 1.5rem;
        }

        .search-box input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .search-box input:focus {
            outline: none;
            border-color: #d4a373;
            box-shadow: 0 0 0 3px rgba(212, 163, 115, 0.1);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #999;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #ddd;
        }

        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                gap: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .message-header {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
            }

            .message-actions {
                flex-direction: column;
            }

            .message-actions form {
                width: 100%;
            }

            .message-actions button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!--=============== Header ===============-->
    <div class="admin-header">
        <h1 style="color: #d4a373;"> Décoréo </h1>
        <div>
            <span>Bonjour, Admin</span>
            <a href="admin_logout.php" class="btn btn-small">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </div>

    <!--=============== Navigation ===============-->
    <div class="admin-nav">
        <a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="admin_produits.php"><i class="fas fa-box"></i> Produits</a>
        <a href="admin_commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="admin_clients.php"><i class="fas fa-users"></i> Clients</a>
        <a href="admin_messages.php" class="active"><i class="fas fa-envelope"></i> Messages</a>
    </div>

    <!--=============== Main Content ===============-->
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <i class="fas fa-<?= $message_type === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?= $stats['total'] ?></span>
                <span class="stat-label">Total Messages</span>
            </div>
            <div class="stat-card">
                <span class="stat-number" style="color: #e74c3c;"><?= $stats['non_lus'] ?></span>
                <span class="stat-label">Non Lus</span>
            </div>
            <div class="stat-card">
                <span class="stat-number" style="color: #27ae60;"><?= $stats['lus'] ?></span>
                <span class="stat-label">Traités</span>
            </div>
        </div>

        <h2 style="margin-bottom: 1.5rem; color: #2c2c2c;">
            Messages de Contact
        </h2>

        <!--========== Filtres ==========-->
        <div class="filter-tabs">
            <div class="filter-tab active" onclick="filterMessages('all')">
               Tous
            </div>
            <div class="filter-tab" onclick="filterMessages('unread')">
                Non lus (<?= $stats['non_lus'] ?>)
            </div>
            <div class="filter-tab" onclick="filterMessages('read')">
               Lus
            </div>
        </div>

        <!-- Recherche -->
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Rechercher dans les messages..." onkeyup="searchMessages()">
        </div>

        <!-- Liste des messages -->
        <div id="messagesList">
            <?php if (empty($messages)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucun message</h3>
                    <p>Vous n'avez pas encore reçu de messages de contact.</p>
                </div>
            <?php else: ?>
                <?php foreach($messages as $msg): ?>
                <div class="card message-item <?= !$msg['lu'] ? 'unread' : '' ?>" 
                     data-status="<?= $msg['lu'] ? 'read' : 'unread' ?>" 
                     onclick="viewMessage(<?= htmlspecialchars(json_encode($msg)) ?>)">
                    <div class="message-header">
                        <div class="message-sender">
                            <i class="fas fa-user-circle" style="color: #d4a373;"></i>
                            <?= htmlspecialchars($msg['nom']) ?>
                            <?php if (!$msg['lu']): ?>
                                <span class="badge badge-new">Nouveau</span>
                            <?php endif; ?>
                        </div>
                        <div class="message-date">
                            <i class="far fa-clock"></i>
                            <?= date('d/m/Y à H:i', strtotime($msg['created_at'])) ?>
                        </div>
                    </div>
                    <div class="message-subject">
                        <i class="fas fa-tag"></i>
                        <strong><?= htmlspecialchars($msg['sujet']) ?></strong>
                    </div>
                    <div class="message-preview">
                        <?= htmlspecialchars(substr($msg['message'], 0, 150)) ?><?= strlen($msg['message']) > 150 ? '...' : '' ?>
                    </div>
                    <div class="message-actions" onclick="event.stopPropagation()">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="<?= $msg['lu'] ? 'mark_unread' : 'mark_read' ?>">
                            <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                            <button type="submit" class="btn btn-small <?= $msg['lu'] ? '' : 'btn-success' ?>">
                                <i class="fas fa-<?= $msg['lu'] ? 'envelope' : 'check' ?>"></i>
                                <?= $msg['lu'] ? 'Marquer non lu' : 'Marquer lu' ?>
                            </button>
                        </form>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce message ?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                            <button type="submit" class="btn btn-small btn-danger">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Détails Message -->
    <div class="modal" id="messageModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-envelope-open-text"></i> Détails du message</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <div id="messageDetails"></div>
        </div>
    </div>

    <script>
        function viewMessage(msg) {
            let html = `
                <div class="message-detail-section">
                    <div class="message-detail-label"><i class="fas fa-user"></i> Expéditeur</div>
                    <div class="message-detail-value"><strong>${msg.nom}</strong></div>
                </div>
                
                <div class="message-detail-section">
                    <div class="message-detail-label"><i class="fas fa-envelope"></i> Email</div>
                    <div class="message-detail-value">
                        <a href="mailto:${msg.email}" style="color: #d4a373; text-decoration: none;">
                            ${msg.email}
                        </a>
                    </div>
                </div>
                
                ${msg.telephone ? `
                <div class="message-detail-section">
                    <div class="message-detail-label"><i class="fas fa-phone"></i> Téléphone</div>
                    <div class="message-detail-value">
                        <a href="tel:${msg.telephone}" style="color: #d4a373; text-decoration: none;">
                            ${msg.telephone}
                        </a>
                    </div>
                </div>
                ` : ''}
                
                <div class="message-detail-section">
                    <div class="message-detail-label"><i class="fas fa-tag"></i> Sujet</div>
                    <div class="message-detail-value"><strong>${msg.sujet}</strong></div>
                </div>
                
                <div class="message-detail-section">
                    <div class="message-detail-label"><i class="far fa-calendar"></i> Date</div>
                    <div class="message-detail-value">${new Date(msg.created_at).toLocaleString('fr-FR', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    })}</div>
                </div>
                
                <div class="message-detail-section">
                    <div class="message-detail-label"><i class="fas fa-comment-dots"></i> Message</div>
                    <div class="message-body">${msg.message}</div>
                </div>
                
                <div style="margin-top: 2rem; text-align: center; display: flex; gap: 1rem; justify-content: center;">
                    <a href="mailto:${msg.email}?subject=RE: ${encodeURIComponent(msg.sujet)}&body=Bonjour ${encodeURIComponent(msg.nom)},%0D%0A%0D%0A" 
                       class="btn">
                        <i class="fas fa-reply"></i> Répondre par Email
                    </a>
                    ${msg.telephone ? `
                    <a href="tel:${msg.telephone}" class="btn btn-success">
                        <i class="fas fa-phone"></i> Appeler
                    </a>
                    ` : ''}
                </div>
            `;
            
            document.getElementById('messageDetails').innerHTML = html;
            document.getElementById('messageModal').classList.add('active');
            document.body.style.overflow = 'hidden';
            
            // Marquer comme lu automatiquement
            if (!msg.lu) {
                fetch('api/mark_message_read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: msg.id })
                })
                /*En appuyant sur Nouveau, temps pour visionner le formulaire qui apparaît*/
                /*.then(() => {
                    // Recharger la page après 1 seconde pour mettre à jour le statut
                    setTimeout(() => location.reload(), 2000);
                });*/
            }
        }

        function closeModal() {
            document.getElementById('messageModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        function filterMessages(filter) {
            const tabs = document.querySelectorAll('.filter-tab');
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            const messages = document.querySelectorAll('.message-item');
            let visibleCount = 0;
            
            messages.forEach(msg => {
                if (filter === 'all') {
                    msg.style.display = 'block';
                    visibleCount++;
                } else {
                    const status = msg.getAttribute('data-status');
                    if (filter === status) {
                        msg.style.display = 'block';
                        visibleCount++;
                    } else {
                        msg.style.display = 'none';
                    }
                }
            });
            
            // Afficher un message si aucun résultat
            const messagesList = document.getElementById('messagesList');
            const existingEmpty = messagesList.querySelector('.empty-state');
            if (existingEmpty) existingEmpty.remove();
            
            if (visibleCount === 0) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'empty-state';
                emptyDiv.innerHTML = `
                    <i class="fas fa-inbox"></i>
                    <h3>Aucun message ${filter === 'unread' ? 'non lu' : 'lu'}</h3>
                    <p>Il n'y a pas de messages dans cette catégorie.</p>
                `;
                messagesList.appendChild(emptyDiv);
            }
        }

        function searchMessages() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const messages = document.querySelectorAll('.message-item');
            let visibleCount = 0;
            
            messages.forEach(msg => {
                const text = msg.textContent.toLowerCase();
                if (text.includes(filter)) {
                    msg.style.display = 'block';
                    visibleCount++;
                } else {
                    msg.style.display = 'none';
                }
            });
            
            // Afficher un message si aucun résultat
            const messagesList = document.getElementById('messagesList');
            const existingEmpty = messagesList.querySelector('.empty-state');
            if (existingEmpty) existingEmpty.remove();
            
            if (filter && visibleCount === 0) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'empty-state';
                emptyDiv.innerHTML = `
                    <i class="fas fa-search"></i>
                    <h3>Aucun résultat</h3>
                    <p>Aucun message ne correspond à votre recherche "${filter}".</p>
                `;
                messagesList.appendChild(emptyDiv);
            }
        }

        // Fermer le modal en cliquant à l'extérieur
        document.getElementById('messageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Fermer avec la touche Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>