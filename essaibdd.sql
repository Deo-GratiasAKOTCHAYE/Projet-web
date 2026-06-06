-- Base de données : essaibdd
CREATE DATABASE IF NOT EXISTS essaibdd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE essaibdd;

-- Table Article
CREATE TABLE IF NOT EXISTS Article (
    id_article INT AUTO_INCREMENT PRIMARY KEY,
    design VARCHAR(255) NOT NULL,
    categorie VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB;

-- Table client
CREATE TABLE IF NOT EXISTS client (
    id_client INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    mail VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Table commande
CREATE TABLE IF NOT EXISTS commande (
    id_comm INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    id_client INT NOT NULL,
    montant DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (id_client) REFERENCES client(id_client) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table contenir
CREATE TABLE IF NOT EXISTS contenir (
    id_comm INT NOT NULL,
    id_article INT NOT NULL,
    qte_comm INT NOT NULL DEFAULT 1,
    PRIMARY KEY (id_comm, id_article),
    FOREIGN KEY (id_comm) REFERENCES commande(id_comm) ON DELETE CASCADE,
    FOREIGN KEY (id_article) REFERENCES Article(id_article) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table user
CREATE TABLE IF NOT EXISTS user (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    contact VARCHAR(50) NOT NULL,
    login VARCHAR(100) NOT NULL UNIQUE,
    passwd VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Données de test
INSERT INTO Article (design, categorie, prix) VALUES
('Cahier A4 200 pages', 'Papeterie', 1500),
('Stylo Bille Bleu', 'Papeterie', 250),
('Calculatrice Scientifique', 'Électronique', 8500),
('Classeur A4', 'Papeterie', 2000),
('Clé USB 32Go', 'Électronique', 5000);

INSERT INTO client (nom, prenom, age, adresse, ville, mail) VALUES
('ADJOVI', 'Koffi', 22, 'Quartier Akpakpa', 'Cotonou', 'koffi.adjovi@gmail.com'),
('HOUNKPE', 'Aïcha', 25, 'Rue des Palmiers', 'Porto-Novo', 'aicha.h@yahoo.fr'),
('DOSSOU', 'Marius', 30, 'Gbégamey', 'Cotonou', 'marius.dossou@hotmail.com');
