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
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $db->prepare("INSERT INTO produits (nom, description, prix, image_url, categorie, stock) 
                                        VALUES (:nom, :description, :prix, :image_url, :categorie, :stock)");
                    $stmt->execute([
                        ':nom' => $_POST['nom'],
                        ':description' => $_POST['description'],
                        ':prix' => $_POST['prix'],
                        ':image_url' => $_POST['image_url'],
                        ':categorie' => $_POST['categorie'],
                        ':stock' => $_POST['stock']
                    ]);
                    $message = "Produit ajouté avec succès!";
                    $message_type = "success";
                    break;
                
                case 'edit':
                    $stmt = $db->prepare("UPDATE produits SET nom=:nom, description=:description, prix=:prix, 
                                        image_url=:image_url, categorie=:categorie, stock=:stock WHERE id=:id");
                    $stmt->execute([
                        ':id' => $_POST['id'],
                        ':nom' => $_POST['nom'],
                        ':description' => $_POST['description'],
                        ':prix' => $_POST['prix'],
                        ':image_url' => $_POST['image_url'],
                        ':categorie' => $_POST['categorie'],
                        ':stock' => $_POST['stock']
                    ]);
                    $message = "Produit modifié avec succès!";
                    $message_type = "success";
                    break;
                
                case 'delete':
                    $stmt = $db->prepare("DELETE FROM produits WHERE id = :id");
                    $stmt->execute([':id' => $_POST['id']]);
                    $message = "Produit supprimé avec succès!";
                    $message_type = "success";
                    break;
            }
        } catch(PDOException $e) {
            $message = "Erreur: " . $e->getMessage();
            $message_type = "error";
        }
    }
}

// Récupérer tous les produits
$produits = $db->query("SELECT * FROM produits ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Produits - Décoréo Admin</title>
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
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
        }

        .btn-danger {
            background: #e74c3c;
        }

        .btn-danger:hover {
            background: #c0392b;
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

        .table img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c2c2c;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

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
            max-width: 600px;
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

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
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
            padding: 0.3rem 0.6rem;
            border-radius: 3px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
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
        <a href="admin_produits.php" class="active"><i class="fas fa-box"></i> Produits</a>
        <a href="admin_commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a>
        <a href="admin_clients.php"><i class="fas fa-users"></i> Clients</a>
        <a href="admin_messages.php"><i class="fas fa-envelope"></i> Messages</a>
    </div>

    <!--=============== Main Content ===============-->
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h2>Gestion des Produits</h2>
            <button class="btn" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Ajouter un produit
            </button>
        </div>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($produits as $produit): ?>
                    <tr>
                        <td><img src="<?= htmlspecialchars($produit['image_url']) ?>" alt="<?= htmlspecialchars($produit['nom']) ?>"></td>
                        <td><strong><?= htmlspecialchars($produit['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($produit['categorie']) ?></td>
                        <td><?= number_format($produit['prix'], 2) ?>FCFA</td>
                        <td>
                            <?php if($produit['stock'] > 10): ?>
                                <span class="badge badge-success"><?= $produit['stock'] ?></span>
                            <?php elseif($produit['stock'] > 0): ?>
                                <span class="badge badge-warning"><?= $produit['stock'] ?></span>
                            <?php else: ?>
                                <span class="badge badge-danger">Rupture</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-small" onclick="openEditModal(<?= htmlspecialchars(json_encode($produit)) ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Confirmer la suppression ?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $produit['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!--=============== Modal Ajouter/Modifier ===============-->
    <div class="modal" id="productModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Ajouter un produit</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" id="productForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="productId">
                
                <div class="form-group">
                    <label>Nom du produit *</label>
                    <input type="text" name="nom" id="nom" required>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="description"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Prix (FCFA) *</label>
                    <input type="number" step="0.01" name="prix" id="prix" required>
                </div>
                
                <div class="form-group">
                    <label>URL de l'image</label>
                    <input type="text" name="image_url" id="image_url" placeholder="images/produit.jpg">
                </div>
                
                <div class="form-group">
                    <label>Catégorie</label>
                    <select name="categorie" id="categorie">
                        <option value="meubles">Meubles</option>
                        <option value="luminaires">Luminaires</option>
                        <option value="decoration">Décoration</option>
                        <option value="textile">Textile</option>
                        <option value="chaises">Chaises & Fauteuils</option>
                        <option value="tables">Tables & Tapis</option>
                        <option value="amenagements">Aménagements</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" id="stock" value="0">
                </div>
                
                <button type="submit" class="btn" style="width: 100%;">Enregistrer</button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un produit';
            document.getElementById('formAction').value = 'add';
            document.getElementById('productForm').reset();
            document.getElementById('productModal').classList.add('active');
        }

        function openEditModal(produit) {
            document.getElementById('modalTitle').textContent = 'Modifier le produit';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('productId').value = produit.id;
            document.getElementById('nom').value = produit.nom;
            document.getElementById('description').value = produit.description || '';
            document.getElementById('prix').value = produit.prix;
            document.getElementById('image_url').value = produit.image_url || '';
            document.getElementById('categorie').value = produit.categorie || 'meubles';
            document.getElementById('stock').value = produit.stock || 0;
            document.getElementById('productModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('productModal').classList.remove('active');
        }

        // Fermer le modal en cliquant à l'extérieur
        document.getElementById('productModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>