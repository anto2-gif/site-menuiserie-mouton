-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : mer. 18 jan. 2023 à 15:53
-- Version du serveur : 8.0.31
-- Version de PHP : 8.0.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `mouton_boutique`
--
CREATE DATABASE IF NOT EXISTS `mouton_boutique` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `mouton_boutique`;

-- --------------------------------------------------------

--
-- Structure de la table `categorie`
--

DROP TABLE IF EXISTS `categorie`;
CREATE TABLE IF NOT EXISTS `categorie` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categorie` (`id`, `libelle`) VALUES
(1, 'Fenêtres'),
(2, 'Portes'),
(3, 'Baies vitrées'),
(4, 'Volets'),
(5, 'Accessoires')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

-- --------------------------------------------------------

--
-- Structure de la table `client`
--

DROP TABLE IF EXISTS `client`;
CREATE TABLE IF NOT EXISTS `client` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(30) NOT NULL,
  `rue` varchar(255) NOT NULL,
  `codePostal` int NOT NULL,
  `ville` varchar(255) NOT NULL,
  `tel` varchar(10) NOT NULL,
  `email` varchar(30) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `commande`
--

DROP TABLE IF EXISTS `commande`;
CREATE TABLE IF NOT EXISTS `commande` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date` varchar(50) DEFAULT NULL,
  `idClient` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idClient` (`idClient`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `fournisseur`
--

DROP TABLE IF EXISTS `fournisseur`;
CREATE TABLE IF NOT EXISTS `fournisseur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(30) NOT NULL,
  `rue` varchar(255) NOT NULL,
  `codePostal` int NOT NULL,
  `ville` varchar(255) NOT NULL,
  `tel` varchar(10) NOT NULL,
  `email` varchar(30) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `lignedecommande`
--

DROP TABLE IF EXISTS `lignedecommande`;
CREATE TABLE IF NOT EXISTS `lignedecommande` (
  `idCommande` int NOT NULL,
  `idProduit` int NOT NULL,
  `quantite` int DEFAULT NULL,
  PRIMARY KEY (`idCommande`,`idProduit`),
  KEY `idProduit` (`idProduit`),
  KEY `idCommande` (`idCommande`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `produit`
--

DROP TABLE IF EXISTS `produit`;
CREATE TABLE IF NOT EXISTS `produit` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) DEFAULT NULL,
  `description` varchar(100) DEFAULT NULL,
  `prix` decimal(6,2) DEFAULT NULL,
  `image` varchar(100) DEFAULT NULL,
  `idCategorie` int DEFAULT NULL,
  `idFournisseur` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idCategorie` (`idCategorie`),
  KEY `idFournisseur` (`idFournisseur`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=latin1;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `commande`
--
ALTER TABLE `commande`
  ADD CONSTRAINT `commande_ibfk_1` FOREIGN KEY (`idClient`) REFERENCES `client` (`id`);

--
-- Contraintes pour la table `lignedecommande`
--
ALTER TABLE `lignedecommande`
  ADD CONSTRAINT `lignedecommande_ibfk_1` FOREIGN KEY (`idCommande`) REFERENCES `commande` (`id`),
  ADD CONSTRAINT `lignedecommande_ibfk_2` FOREIGN KEY (`idProduit`) REFERENCES `produit` (`id`);

--
-- Contraintes pour la table `produit`
--
ALTER TABLE `produit`
  ADD CONSTRAINT `produit_ibfk_1` FOREIGN KEY (`idCategorie`) REFERENCES `categorie` (`id`),
  ADD CONSTRAINT `produit_ibfk_2` FOREIGN KEY (`idFournisseur`) REFERENCES `fournisseur` (`id`);
COMMIT;

-- Table pour les administrateurs et utilisateurs
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `identifiant` VARCHAR(120) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nom` VARCHAR(100),
  `role` ENUM('admin', 'user') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour les produits
CREATE TABLE IF NOT EXISTS `produits` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `material` VARCHAR(50) NOT NULL,
  `material_label` VARCHAR(50),
  `type_label` VARCHAR(50),
  `description` TEXT,
  `prix` VARCHAR(100),
  `uw` VARCHAR(50),
  `dimensions` VARCHAR(150),
  `couleurs` VARCHAR(200),
  `image` VARCHAR(200),
  `active` BOOLEAN DEFAULT TRUE,
  `categorie_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour les devis
CREATE TABLE IF NOT EXISTS `devis` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `prenom` VARCHAR(100) NOT NULL,
  `nom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20),
  `projet` VARCHAR(100),
  `materiau` VARCHAR(50),
  `description` TEXT,
  `panier_json` JSON,
  `status` ENUM('nouveau', 'contacte', 'visite', 'accepte', 'refuse') DEFAULT 'nouveau',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `realisations` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `titre` VARCHAR(200) NOT NULL,
  `lieu` VARCHAR(100) DEFAULT NULL,
  `annee` VARCHAR(10) DEFAULT NULL,
  `materiau` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(200) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insérer les administrateurs par défaut (mots de passe hachés avec BCRYPT)
-- Password pour grandChef: "grandChef" | Password pour petitChef: "petitChef" | Password pour admin: "admin"
INSERT INTO `users` (`identifiant`, `password`, `nom`, `role`) 
VALUES 
  ('grandChef', '$2y$10$wT8K4S.8A2Fk2G8lK/jQZeR4aUf/Xn3n1kG/M2K5t8H3M6Z2x8N7a', 'Grand Chef', 'admin'),
  ('petitChef', '$2y$10$8L7/S6hR/t7K2H1wQ/jUZeX4aVf/Zn4n2kH/N3L6v9I4N7A3y9O8b', 'Petit Chef', 'admin'),
  ('admin', '$2y$10$gN7/M6jP/s7K2H1wQ/jUZeX4aVf/Zn4n2kH/N3L6v9I4N7A3y9O8b', 'Admin', 'admin')
ON DUPLICATE KEY UPDATE password = VALUES(password);

-- Insérer les produits par défaut
INSERT INTO `produits` (`name`, `type`, `material`, `material_label`, `type_label`, `description`, `prix`, `uw`, `dimensions`, `couleurs`, `image`, `categorie_id`) 
VALUES 
  ('Fenêtre Chêne Naturel', 'fenetre', 'bois', 'Bois', 'Fenêtre', 'Fenêtre à 2 vantaux en chêne massif, double vitrage 4/16/4, profil 68mm. Quincaillerie dorée incluse.', 'à partir de 650 €', 'Uw 1.1 W/m²K', "Sur mesure — largeur jusqu'à 1,4 m", 'Chêne naturel, teinte ou laqué', 'FenetreChene.png', 1),
  ('Fenêtre PVC Premium', 'fenetre', 'pvc', 'PVC', 'Fenêtre', 'Fenêtre PVC blanc RAL 9016, triple vitrage 4/16/4/16/4, profil 5 chambres 74mm. Performance thermique exceptionnelle.', 'à partir de 420 €', 'Uw 0.8 W/m²K', "Sur mesure — largeur jusqu'à 2 m", 'Blanc, gris anthracite, bois foil', 'fenetrePVCBlanc.jpg', 1),
  ('Baie Coulissante Alu', 'baie', 'alu', 'Aluminium', 'Baie vitrée', "Grande baie coulissante en aluminium thermolaqué, double vitrage feuilleté, rail inox bas. Design ultra-fin, largeur jusqu'à 6 m.", 'à partir de 1 800 €', 'Uw 1.3 W/m²K', "Jusqu'à 6 m de large", 'RAL au choix — anthracite, bronze, blanc', 'baieAluNoir.jpg', 3),
  ('Porte Entrée Chêne Massif', 'porte', 'bois', 'Bois', "Porte d\'entrée", "Porte d\'entrée en chêne massif 68mm, serrure multipoints 5 points, vitrage dépoli intégrable. Isolation certifiée Acotherm.", 'à partir de 1 200 €', 'Uw 1.0 W/m²K', "Sur mesure — standard 900×2100 ou sur cote", 'Teinte naturelle, vitrification ou peinture laquée', 'porteChene.png', 2),
  ('Porte Entrée PVC Sécurité', 'porte', 'pvc', 'PVC', "Porte d\'entrée", "Porte d\'entrée PVC mousse polyuréthane expansée, serrure 3 points renforcée, panneaux décoratifs interchangeables. Entretien zéro.", 'à partir de 780 €', 'Uw 0.9 W/m²K', "Standard 900×2000 ou sur mesure", 'Blanc, anthracite, bois foil noyer ou chêne', 'portePVCGrise.jpg', 2),
  ('Fenêtre Alu Architecte', 'fenetre', 'alu', 'Aluminium', 'Fenêtre', 'Fenêtre alu profil à rupture de pont thermique, simple ou double ouvrant. Finesse de profil 65mm pour un rendu très moderne.', 'à partir de 580 €', 'Uw 1.2 W/m²K', "Sur mesure — hauteur jusqu'à 2,4 m", 'RAL standard ou spécial — finition mate ou satinée', 'fenetreAluBlanc.jpg', 1)
ON DUPLICATE KEY UPDATE image = VALUES(image), categorie_id = VALUES(categorie_id);
