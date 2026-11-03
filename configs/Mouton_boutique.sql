
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `mouton_boutique` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `mouton_boutique`;
DROP TABLE IF EXISTS `categorie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categorie` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `categorie` DISABLE KEYS */;
INSERT INTO `categorie` VALUES (1,'Fenêtres'),(2,'Portes'),(3,'Baies vitrées'),(4,'Volets'),(5,'Accessoires');
/*!40000 ALTER TABLE `categorie` ENABLE KEYS */;
DROP TABLE IF EXISTS `client`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `client` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rue` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codePostal` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ville` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_client_email` (`email`),
  KEY `idx_client_nom` (`nom`,`prenom`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `client` DISABLE KEYS */;
INSERT INTO `client` VALUES (2,'Bernard','Lucas','3 impasse du Moulin','44000','Nantes','0623456789','lucas.bernard@example.fr'),(3,'Dubois','Camille','27 avenue de la Gare','37000','Tours','0634567890','camille.dubois@example.fr'),(4,'Petit','Hugo','5 place du Marché','01000','Bourg-en-Bresse','0645678901','hugo.petit@example.fr'),(5,'Durand','Léa','88 route de Paris','72000','Le Mans','0656789012','lea.durand@example.fr'),(6,'Leroy','Nathan','9 rue des Écoles','35000','Rennes','0667890123','nathan.leroy@example.fr'),(7,'Moreau','Chloé','41 boulevard Foch','49000','Angers','0678901234','chloe.moreau@example.fr'),(8,'Simon','Louis','2 allée des Chênes','86000','Poitiers','0689012345','louis.simon@example.fr'),(9,'Laurent','Manon','17 rue Victor Hugo','17000','La Rochelle','0690123456','manon.laurent@example.fr'),(10,'Garnier','Thomas','60 avenue de Bretagne','44100','Nantes','0611223344','thomas.garnier@example.fr');
/*!40000 ALTER TABLE `client` ENABLE KEYS */;
DROP TABLE IF EXISTS `commande`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commande` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `idClient` int DEFAULT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `statut` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'validee',
  PRIMARY KEY (`id`),
  KEY `idClient` (`idClient`),
  CONSTRAINT `commande_ibfk_1` FOREIGN KEY (`idClient`) REFERENCES `client` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `commande` DISABLE KEYS */;
/*!40000 ALTER TABLE `commande` ENABLE KEYS */;
DROP TABLE IF EXISTS `devis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `devis` (
  `id` int NOT NULL AUTO_INCREMENT,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `projet` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `materiau` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `panier_json` json DEFAULT NULL,
  `status` enum('nouveau','contacte','visite','accepte','refuse') COLLATE utf8mb4_unicode_ci DEFAULT 'nouveau',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `devis` DISABLE KEYS */;
INSERT INTO `devis` VALUES (1,'Demonstration','Audit','demo@menuiserie-mouton.fr','06 12 34 56 78','fenetre','bois','Demande de devis de demonstration (creee pendant les tests de recette).','[{\"id\": 1, \"qty\": 2, \"name\": \"Fenetre Chene\"}]','visite','2026-11-03 14:22:01','2026-11-03 14:22:37');
/*!40000 ALTER TABLE `devis` ENABLE KEYS */;
DROP TABLE IF EXISTS `fournisseur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fournisseur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codePostal` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ville` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `fournisseur` DISABLE KEYS */;
INSERT INTO `fournisseur` VALUES (1,'Menuiserie Duval','12 rue des Artisans','49000','Angers','0241123456','contact@duval-menuiserie.fr'),(2,'AluPro France','8 zone de la Gare','44000','Nantes','0240556677','commercial@alupro.fr'),(3,'Bois & Tradition','31 avenue du Chene','37000','Tours','0247334455','ventes@bois-tradition.fr');
/*!40000 ALTER TABLE `fournisseur` ENABLE KEYS */;
DROP TABLE IF EXISTS `lignedecommande`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lignedecommande` (
  `idCommande` int NOT NULL,
  `idProduit` int NOT NULL,
  `quantite` int NOT NULL DEFAULT '1',
  `prixUnitaire` decimal(8,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`idCommande`,`idProduit`),
  KEY `idProduit` (`idProduit`),
  KEY `idCommande` (`idCommande`),
  CONSTRAINT `lignedecommande_ibfk_1` FOREIGN KEY (`idCommande`) REFERENCES `commande` (`id`),
  CONSTRAINT `lignedecommande_ibfk_2` FOREIGN KEY (`idProduit`) REFERENCES `produit` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `lignedecommande` DISABLE KEYS */;
/*!40000 ALTER TABLE `lignedecommande` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_lignedecommande_before_insert` BEFORE INSERT ON `lignedecommande` FOR EACH ROW BEGIN
    DECLARE v_stock INT;

    SELECT stock INTO v_stock FROM produit WHERE id = NEW.idProduit;

    IF v_stock IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Produit inexistant : impossible d''ajouter la ligne.';
    END IF;

    IF v_stock < NEW.quantite THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stock insuffisant pour ce produit.';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_lignedecommande_after_insert` AFTER INSERT ON `lignedecommande` FOR EACH ROW BEGIN
    UPDATE produit
       SET stock = stock - NEW.quantite
     WHERE id = NEW.idProduit;

    UPDATE commande
       SET total = fn_total_commande(NEW.idCommande)
     WHERE id = NEW.idCommande;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_lignedecommande_after_delete` AFTER DELETE ON `lignedecommande` FOR EACH ROW BEGIN
    UPDATE produit
       SET stock = stock + OLD.quantite
     WHERE id = OLD.idProduit;

    UPDATE commande
       SET total = fn_total_commande(OLD.idCommande)
     WHERE id = OLD.idCommande;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `produit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produit` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prix` decimal(8,2) NOT NULL DEFAULT '0.00',
  `stock` int NOT NULL DEFAULT '0',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idCategorie` int DEFAULT NULL,
  `idFournisseur` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idCategorie` (`idCategorie`),
  KEY `idFournisseur` (`idFournisseur`),
  CONSTRAINT `produit_ibfk_1` FOREIGN KEY (`idCategorie`) REFERENCES `categorie` (`id`),
  CONSTRAINT `produit_ibfk_2` FOREIGN KEY (`idFournisseur`) REFERENCES `fournisseur` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `produit` DISABLE KEYS */;
INSERT INTO `produit` VALUES (1,'Fenêtre PVC 2 vantaux','Fenêtre PVC blanc, double vitrage 4/16/4',289.90,25,'fenetre-pvc-2v.jpg',1,1),(2,'Fenêtre aluminium 1 vantail','Aluminium thermolaqué, vitrage argon',349.00,12,'fenetre-alu-1v.jpg',1,2),(3,'Fenêtre bois chêne','Chêne massif, finition naturelle',455.50,6,'fenetre-bois.jpg',1,3),(4,'Porte d\'entrée alu','Porte alu avec serrure 5 points',890.00,8,'porte-entree-alu.jpg',2,2),(5,'Porte intérieure bois','Porte isoplane, 83 cm, chêne clair',129.00,30,'porte-interieure.jpg',2,3),(6,'Porte de garage sectionnelle','Motorisation incluse, 4 m x 2,5 m',1290.00,4,'porte-garage.jpg',2,1),(7,'Baie vitrée 3 rails','Baie coulissante 3 rails, 3 m',1650.00,3,'baie-3-rails.jpg',3,2),(8,'Baie vitrée 2 vantaux','Baie coulissante 2 vantaux, 2,4 m',980.00,5,'baie-2-vantaux.jpg',3,1),(9,'Volet roulant électrique','Volet roulant avec télécommande',420.00,15,'volet-roulant.jpg',4,1),(10,'Volet battant bois','Paire de volets battants, chêne',260.00,10,'volet-battant.jpg',4,3),(11,'Poignée aluminium','Poignée de fenêtre alu, coloris argent',19.90,80,'poignee-alu.jpg',5,2),(12,'Moustiquaire fixe','Cadre alu avec toile fibre de verre',59.00,40,'moustiquaire.jpg',5,2);
/*!40000 ALTER TABLE `produit` ENABLE KEYS */;
DROP TABLE IF EXISTS `produits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `material` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `material_label` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type_label` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `prix` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uw` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dimensions` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `couleurs` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) DEFAULT '1',
  `categorie_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `produits` DISABLE KEYS */;
INSERT INTO `produits` VALUES (1,'Fenêtre Chêne Naturel','fenetre','bois','Bois','Fenêtre','Fenêtre à 2 vantaux en chêne massif, double vitrage 4/16/4, profil 68mm. Quincaillerie dorée incluse.','à partir de 650 €','Uw 1.1 W/m²K','Sur mesure — largeur jusqu\'à 1,4 m','Chêne naturel, teinte ou laqué','FenetreChene.webp',1,1,'2026-09-03 07:09:12'),(2,'Fenêtre PVC Premium','fenetre','pvc','PVC','Fenêtre','Fenêtre PVC blanc RAL 9016, triple vitrage 4/16/4/16/4, profil 5 chambres 74mm. Performance thermique exceptionnelle.','à partir de 420 €','Uw 0.8 W/m²K','Sur mesure — largeur jusqu\'à 2 m','Blanc, gris anthracite, bois foil','fenetrePVCBlanc.jpg',1,1,'2026-09-03 07:09:12'),(3,'Baie Coulissante Alu','baie','alu','Aluminium','Baie vitrée','Grande baie coulissante en aluminium thermolaqué, double vitrage feuilleté, rail inox bas. Design ultra-fin, largeur jusqu\'à 6 m.','à partir de 1 800 €','Uw 1.3 W/m²K','Jusqu\'à 6 m de large','RAL au choix — anthracite, bronze, blanc','baieAluNoir.jpg',1,3,'2026-09-03 07:09:12'),(4,'Porte Entrée Chêne Massif','porte','bois','Bois','Porte d\'entrée','Porte d\'entrée en chêne massif 68mm, serrure multipoints 5 points, vitrage dépoli intégrable. Isolation certifiée Acotherm.','à partir de 1 200 €','Uw 1.0 W/m²K','Sur mesure — standard 900×2100 ou sur cote','Teinte naturelle, vitrification ou peinture laquée','porteChene.webp',1,2,'2026-09-03 07:09:12'),(5,'Porte Entrée PVC Sécurité','porte','pvc','PVC','Porte d\'entrée','Porte d\'entrée PVC mousse polyuréthane expansée, serrure 3 points renforcée, panneaux décoratifs interchangeables. Entretien zéro.','à partir de 780 €','Uw 0.9 W/m²K','Standard 900×2000 ou sur mesure','Blanc, anthracite, bois foil noyer ou chêne','portePVCGrise.jpg',1,2,'2026-09-03 07:09:12'),(6,'Fenêtre Alu Architecte','fenetre','alu','Aluminium','Fenêtre','Fenêtre alu profil à rupture de pont thermique, simple ou double ouvrant. Finesse de profil 65mm pour un rendu très moderne.','à partir de 580 €','Uw 1.2 W/m²K','Sur mesure — hauteur jusqu\'à 2,4 m','RAL standard ou spécial — finition mate ou satinée','fenetreAluBlanc.jpg',1,1,'2026-09-03 07:09:12');
/*!40000 ALTER TABLE `produits` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_produits_before_insert` BEFORE INSERT ON `produits` FOR EACH ROW BEGIN
    IF NEW.material_label IS NULL OR NEW.material_label = '' THEN
        SET NEW.material_label = CONCAT(UPPER(LEFT(NEW.material, 1)), SUBSTRING(NEW.material, 2));
    END IF;
    IF NEW.type_label IS NULL OR NEW.type_label = '' THEN
        SET NEW.type_label = CONCAT(UPPER(LEFT(NEW.type, 1)), SUBSTRING(NEW.type, 2));
    END IF;
    IF NEW.active IS NULL THEN
        SET NEW.active = 1;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_produits_before_update` BEFORE UPDATE ON `produits` FOR EACH ROW BEGIN
    IF NEW.material <> OLD.material OR NEW.material_label IS NULL OR NEW.material_label = '' THEN
        SET NEW.material_label = CONCAT(UPPER(LEFT(NEW.material, 1)), SUBSTRING(NEW.material, 2));
    END IF;
    IF NEW.type <> OLD.type OR NEW.type_label IS NULL OR NEW.type_label = '' THEN
        SET NEW.type_label = CONCAT(UPPER(LEFT(NEW.type, 1)), SUBSTRING(NEW.type, 2));
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `realisations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lieu` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `annee` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `materiau` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `realisations` DISABLE KEYS */;
INSERT INTO `realisations` VALUES (1,'Rénovation complète maison normande','Rouen','2024','Bois','Douze fenêtres en chêne massif remplacées en une semaine, avec conservation des moulures d\'origine et double vitrage 4/16/4.','RenoFenetre.webp','2026-11-03 14:35:54'),(2,'Baie vitrée sur mesure','Caen','2024','Aluminium','Baie coulissante aluminium de 4,20 m de large, rail encastré dans la dalle existante et vitrage feuilleté de sécurité.','BaieVitreAluGris01.jpg','2026-11-03 14:35:54');
/*!40000 ALTER TABLE `realisations` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `identifiant` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('admin','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `jeton_remember` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `identifiant` (`identifiant`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'grandChef','$2y$10$sidiii9jJfp7oUkOovrpwue243m1zsl3hJu1d98CAbgSgxb4ZU3mu','Grand Chef','admin','2026-11-03 13:43:43','2026-11-03 14:38:37','00fcc05455cc69f5d81e5751258f46d6856b830e6d96272581493e1c63803330'),(2,'petitChef','$2y$10$KEb7SZMifQWULHCzjd.kyO/jOJ6llOKXcfNGKxCPoh2JEa1t4DCoy','Petit Chef','user','2026-11-03 13:43:43','2026-11-03 14:18:36',NULL),(3,'commercial','$2y$10$KNuDWGkoRNlrKTt2A7Uyn.YAM19jCYMwf4/kxRKzqiJe4V8zmXxiS','Service commercial','user','2026-11-03 13:43:43','2026-11-03 14:18:36',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!50003 DROP FUNCTION IF EXISTS `fn_prix_numerique` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_prix_numerique`(p_texte VARCHAR(100)) RETURNS decimal(10,2)
    READS SQL DATA
    DETERMINISTIC
BEGIN
    DECLARE v_num VARCHAR(20) DEFAULT '';
    DECLARE v_i   INT DEFAULT 1;
    DECLARE v_car CHAR(1);

    IF p_texte IS NULL THEN
        RETURN 0;
    END IF;

    WHILE v_i <= CHAR_LENGTH(p_texte) DO
        SET v_car = SUBSTRING(p_texte, v_i, 1);
        IF v_car BETWEEN '0' AND '9' THEN
            SET v_num = CONCAT(v_num, v_car);
        END IF;
        SET v_i = v_i + 1;
    END WHILE;

    RETURN IF(v_num = '', 0, CAST(v_num AS DECIMAL(10,2)));
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP FUNCTION IF EXISTS `fn_total_commande` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_total_commande`(p_idCommande INT) RETURNS decimal(10,2)
    READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(10,2);

    SELECT IFNULL(SUM(quantite * prixUnitaire), 0)
      INTO v_total
      FROM lignedecommande
     WHERE idCommande = p_idCommande;

    RETURN v_total;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_ajouter_client` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajouter_client`(
    IN  p_nom        VARCHAR(50),
    IN  p_prenom     VARCHAR(50),
    IN  p_rue        VARCHAR(255),
    IN  p_codePostal VARCHAR(5),
    IN  p_ville      VARCHAR(255),
    IN  p_tel        VARCHAR(20),
    IN  p_email      VARCHAR(120),
    OUT p_idClient   INT)
BEGIN
    INSERT INTO client (nom, prenom, rue, codePostal, ville, tel, email)
    VALUES (p_nom, p_prenom, p_rue, p_codePostal, p_ville, p_tel, p_email);

    SET p_idClient = LAST_INSERT_ID();
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_ajouter_ligne_commande` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajouter_ligne_commande`(
    IN p_idCommande INT,
    IN p_idProduit  INT,
    IN p_quantite   INT)
BEGIN
    DECLARE v_prix DECIMAL(8,2);

    SELECT prix INTO v_prix FROM produit WHERE id = p_idProduit;

    INSERT INTO lignedecommande (idCommande, idProduit, quantite, prixUnitaire)
    VALUES (p_idCommande, p_idProduit, p_quantite, IFNULL(v_prix, 0));
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_creer_commande` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_creer_commande`(
    IN  p_idClient   INT,
    OUT p_idCommande INT)
BEGIN
    INSERT INTO commande (idClient, total, statut)
    VALUES (p_idClient, 0.00, 'validee');

    SET p_idCommande = LAST_INSERT_ID();
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_rechercher_clients` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_rechercher_clients`(
    IN p_motCle VARCHAR(100),
    IN p_ville  VARCHAR(100))
BEGIN
    SELECT id, nom, prenom, rue, codePostal, ville, tel, email
    FROM client
    WHERE (p_motCle IS NULL OR p_motCle = ''
           OR nom    LIKE CONCAT('%', p_motCle, '%')
           OR prenom LIKE CONCAT('%', p_motCle, '%')
           OR email  LIKE CONCAT('%', p_motCle, '%')
           OR tel    LIKE CONCAT('%', p_motCle, '%'))
      AND (p_ville IS NULL OR p_ville = ''
           OR ville LIKE CONCAT('%', p_ville, '%'))
    ORDER BY nom, prenom;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_rechercher_produits` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_rechercher_produits`(IN p_motCle VARCHAR(100), IN p_material VARCHAR(50))
BEGIN
    
    
    DECLARE v_motCle   VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_material VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    SET v_motCle   = p_motCle;
    SET v_material = p_material;

    SELECT p.id,
           p.name,
           p.type,
           p.material,
           p.material_label,
           p.type_label,
           p.description,
           p.prix,
           p.uw,
           p.dimensions,
           p.couleurs,
           p.image,
           p.categorie_id,
           c.libelle AS categorie_libelle,
           fn_prix_numerique(p.prix) AS prix_num
      FROM produits p
 LEFT JOIN categorie c ON c.id = p.categorie_id
     WHERE p.active = 1
       AND (v_motCle IS NULL OR v_motCle = ''
            OR p.name LIKE CONCAT('%', v_motCle, '%')
            OR p.description LIKE CONCAT('%', v_motCle, '%')
            OR p.material_label LIKE CONCAT('%', v_motCle, '%')
            OR p.type_label LIKE CONCAT('%', v_motCle, '%'))
       AND (v_material IS NULL OR v_material = '' OR p.material = v_material)
  ORDER BY p.name;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_stats_boutique` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_stats_boutique`(
    OUT p_nbClients    INT,
    OUT p_nbProduits   INT,
    OUT p_nbCommandes  INT,
    OUT p_chiffreAffaire DECIMAL(12,2))
BEGIN
    SELECT COUNT(*) INTO p_nbClients  FROM client;
    SELECT COUNT(*) INTO p_nbProduits FROM produit;
    SELECT COUNT(*) INTO p_nbCommandes FROM commande;
    SELECT IFNULL(SUM(total), 0) INTO p_chiffreAffaire FROM commande;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_stats_boutique_v2` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_stats_boutique_v2`()
BEGIN
    SELECT (SELECT COUNT(*) FROM produits WHERE active = 1) AS nbProduits,
           (SELECT COUNT(*) FROM categorie)                AS nbCategories,
           (SELECT COUNT(*) FROM realisations)             AS nbRealisations,
           (SELECT COUNT(*) FROM devis)                    AS nbDevis;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

