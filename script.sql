-- Supprimer la base si elle existe déjà
DROP DATABASE IF EXISTS decoreo_db;

-- Création de la base de données
CREATE DATABASE decoreo_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE decoreo_db;

-- Table pour les produits
CREATE TABLE produits (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour les clients
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    telephone VARCHAR(20),
    adresse TEXT,
    ville VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour les commandes
CREATE TABLE commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT,
    numero_commande VARCHAR(50) UNIQUE,
    total DECIMAL(10,2) NOT NULL,
    statut ENUM('en_attente', 'confirmee', 'expediee', 'livree') DEFAULT 'en_attente',
    mode_paiement VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des détails de commande
CREATE TABLE commande_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT,
    produit_id INT,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des messages de contact
CREATE TABLE messages_contact (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    sujet VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    lu BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- TABLE UTILISATEURS (pour l'authentification)

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_complet VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    telephone VARCHAR(50),
    mot_de_passe VARCHAR(255) NOT NULL,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    dernier_login DATETIME DEFAULT NULL,
    statut ENUM('actif', 'inactif') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Index pour optimiser les recherches
CREATE INDEX idx_utilisateurs_email ON utilisateurs(email);
CREATE INDEX idx_utilisateurs_statut ON utilisateurs(statut);

-- Affichage des statistiques utilisateurs
SELECT 
    'Système d''authentification créé avec succès!' as message,
    COUNT(*) as 'Nombre total d''utilisateurs'
FROM utilisateurs;

-- Table pour la gestion des administrateurs
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Ajouter un admin par défaut (mot de passe: decoreo2024)
INSERT INTO admin_users (username, password_hash, email) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@decoreo.com');
-- Supprimer les contraintes problématiques
ALTER TABLE commande_details DROP FOREIGN KEY commande_details_ibfk_2;

-- Recréer la contrainte avec ON DELETE CASCADE
ALTER TABLE commande_details 
ADD CONSTRAINT fk_commande_details_produit 
FOREIGN KEY (produit_id) REFERENCES produits(id) 
ON DELETE CASCADE;

-- =============================================
-- INSERTION DE TOUS LES PRODUITS
-- =============================================

-- Vérifier que tous les produits existent
SELECT * FROM produits WHERE nom IN ('Canapé Moderne', 'Tableau Abstrait');
INSERT INTO produits (nom, description, prix, image_url, categorie, stock, featured) VALUES
-- Produits de index.html (featured = TRUE pour les mettre en avant)
('Canapé Moderne', 'Confort et élégance scandinave', 1299.00, 'images/fauteilrose.jpg', 'canapes', 10, TRUE),
('Lampe Design', 'Éclairage d''ambiance unique', 189.00, 'images/lampe1.jpg', 'luminaire', 25, TRUE),
('Tableau Abstrait', 'Art contemporain pour vos murs', 249.00, 'images/tableau1.jpg', 'decoration', 15, TRUE),
('Fauteuil Vintage', 'Style rétro et confortable', 599.00, 'images/fauteuil-vert.jpg', 'fauteuils', 8, TRUE),
('Miroir Décoratif', 'Agrandit et illumine l''espace', 159.00, 'images/miroir.jpg', 'decoration', 20, TRUE),
('Petit bar', 'Petit espace pour ranger', 99.00, 'images/bar.jpg', 'meubles', 12, TRUE),
('Vase Céramique', 'Artisanat de qualité premium', 89.00, 'images/vase1.jpg', 'decoration', 30, TRUE),
('Guéridon stylé', 'Soutient ton style avec élégance', 89.00, 'images/guéridon.jpg', 'meubles', 15, TRUE);

-- =============================================
-- CRÉATION DES INDEX POUR LES PERFORMANCES
-- =============================================

CREATE INDEX idx_produits_categorie ON produits(categorie);
CREATE INDEX idx_produits_nom ON produits(nom);
CREATE INDEX idx_produits_featured ON produits(featured);
CREATE INDEX idx_commandes_statut ON commandes(statut);
CREATE INDEX idx_commandes_client ON commandes(client_id);

-- =============================================
-- AFFICHAGE DES STATISTIQUES
-- =============================================

SELECT 
    'Base de données créée avec succès!' as message,
    COUNT(*) as 'Nombre total de produits',
    COUNT(CASE WHEN featured = TRUE THEN 1 END) as 'Produits en vedette',
    COUNT(DISTINCT categorie) as 'Nombre de catégories'
FROM produits;

-- Afficher les catégories disponibles
SELECT categorie, COUNT(*) as nombre_produits
FROM produits 
GROUP BY categorie 
ORDER BY nombre_produits DESC;

-- Afficher les produits en vedette
SELECT nom, prix, categorie 
FROM produits 
WHERE featured = TRUE 
ORDER BY prix DESC;