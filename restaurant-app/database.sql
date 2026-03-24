-- Création de la base de données
CREATE DATABASE IF NOT EXISTS restaurant_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_db;

-- 1. Table TABLE (renommée en `tables` car TABLE est un mot réservé SQL)
CREATE TABLE IF NOT EXISTS `tables` (
    id_table INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL UNIQUE,
    capacite INT NOT NULL,
    statut VARCHAR(20) DEFAULT 'libre' -- libre, occupee, reservee
) ENGINE=InnoDB;

-- 2. Table CATEGORIE
CREATE TABLE IF NOT EXISTS `categorie` (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    description VARCHAR(255),
    ordre INT DEFAULT 0
) ENGINE=InnoDB;

-- 3. Table PRODUIT
CREATE TABLE IF NOT EXISTS `produit` (
    id_produit INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    prix DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    disponible TINYINT(1) DEFAULT 1,
    id_categorie INT,
    FOREIGN KEY (id_categorie) REFERENCES `categorie`(id_categorie) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 4. Table OPTION (renommée option_produit)
CREATE TABLE IF NOT EXISTS `option_produit` (
    id_option INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    type VARCHAR(20) NOT NULL, -- ex: 'cuisson', 'supplement'
    prix_supplement DECIMAL(10,2) DEFAULT 0.00,
    est_modifiable TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- 5. Table PRODUIT_OPTION (Association)
CREATE TABLE IF NOT EXISTS `produit_option` (
    id_produit INT,
    id_option INT,
    PRIMARY KEY (id_produit, id_option),
    FOREIGN KEY (id_produit) REFERENCES `produit`(id_produit) ON DELETE CASCADE,
    FOREIGN KEY (id_option) REFERENCES `option_produit`(id_option) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Table STATUT
CREATE TABLE IF NOT EXISTS `statut` (
    id_statut INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    code_couleur VARCHAR(7) DEFAULT '#000000',
    ordre INT DEFAULT 0
) ENGINE=InnoDB;

-- 7. Table COMMANDE
CREATE TABLE IF NOT EXISTS `commande` (
    id_commande INT AUTO_INCREMENT PRIMARY KEY,
    id_table INT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    notes TEXT,
    FOREIGN KEY (id_table) REFERENCES `tables`(id_table) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Table LIGNECOMMANDE
CREATE TABLE IF NOT EXISTS `lignecommande` (
    id_ligne INT AUTO_INCREMENT PRIMARY KEY,
    quantite INT NOT NULL DEFAULT 1,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    personnalisation TEXT,
    id_commande INT,
    id_produit INT,
    FOREIGN KEY (id_commande) REFERENCES `commande`(id_commande) ON DELETE CASCADE,
    FOREIGN KEY (id_produit) REFERENCES `produit`(id_produit) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. Table LIGNECOMMANDE_OPTION
CREATE TABLE IF NOT EXISTS `lignecommande_option` (
    id_ligne INT,
    id_option INT,
    valeur VARCHAR(50),
    prix_applique DECIMAL(10,2) DEFAULT 0.00,
    PRIMARY KEY (id_ligne, id_option),
    FOREIGN KEY (id_ligne) REFERENCES `lignecommande`(id_ligne) ON DELETE CASCADE,
    FOREIGN KEY (id_option) REFERENCES `option_produit`(id_option) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Table ADMINISTRATEUR
CREATE TABLE IF NOT EXISTS `administrateur` (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    login VARCHAR(50) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    role VARCHAR(50) DEFAULT 'admin'
) ENGINE=InnoDB;

-- 11. Table HISTORIQUE_STATUT
CREATE TABLE IF NOT EXISTS `historique_statut` (
    id_historique INT AUTO_INCREMENT PRIMARY KEY,
    date_changement DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_commande INT,
    id_statut_nouveau INT,
    id_admin INT NULL,
    FOREIGN KEY (id_commande) REFERENCES `commande`(id_commande) ON DELETE CASCADE,
    FOREIGN KEY (id_statut_nouveau) REFERENCES `statut`(id_statut) ON DELETE RESTRICT,
    FOREIGN KEY (id_admin) REFERENCES `administrateur`(id_admin) ON DELETE SET NULL
) ENGINE=InnoDB;

-- INSERTION DE DONNEES DE TEST --

-- Tables
INSERT INTO `tables` (numero, capacite, statut) VALUES 
(1, 2, 'libre'), (2, 4, 'libre'), (3, 4, 'occupee'), (4, 6, 'libre'), (5, 2, 'reservee');

-- Catégories
INSERT INTO `categorie` (nom, description, ordre) VALUES 
('Entrées', 'Pour commencer en douceur', 1),
('Plats Principaux', 'Nos spécialités maison', 2),
('Desserts', 'Une touche sucrée', 3),
('Boissons', 'Rafraîchissements', 4);

-- Statuts
INSERT INTO `statut` (libelle, code_couleur, ordre) VALUES 
('En attente', '#f39c12', 1),
('En préparation', '#3498db', 2),
('Prête', '#2ecc71', 3),
('Servie', '#7f8c8d', 4);

-- Administrateur de test (login: admin, mot de passe: admin123)
INSERT INTO `administrateur` (nom, login, mot_de_passe, email, role) VALUES 
('Administrateur Test', 'admin', '$2y$12$x5EV31cjTyxug6AiKucmquTGMHUmahSYIJOnKmVzlWUN10zjVsNO.', 'admin@restaurant.local', 'admin');
