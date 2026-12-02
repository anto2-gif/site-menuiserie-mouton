-- =====================================================================
--  Menuiserie Mouton — migration v2
--  À exécuter UNE FOIS sur une base « mouton_boutique » existante.
--  (La version complète est régénérée dans configs/Mouton_boutique.sql)
-- =====================================================================

-- 1. Jeton de connexion automatique (cookie « rester connecté »)
ALTER TABLE `users`
  ADD COLUMN `jeton_remember` VARCHAR(64) DEFAULT NULL;
-- (si la colonne existe déjà, l'erreur « Duplicate column name » peut être ignorée)

-- 2. Fonction stockée : extraction du prix numérique
DROP FUNCTION IF EXISTS `fn_prix_numerique`;
DELIMITER $$
CREATE FUNCTION `fn_prix_numerique` (p_texte VARCHAR(100))
RETURNS DECIMAL(10,2)
DETERMINISTIC
READS SQL DATA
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
END$$
DELIMITER ;

-- 3. Procédure : recherche de produits (moteur de la recherche Ajax)
DROP PROCEDURE IF EXISTS `sp_rechercher_produits`;
DELIMITER $$
CREATE PROCEDURE `sp_rechercher_produits` (IN p_motCle VARCHAR(100), IN p_material VARCHAR(50))
BEGIN
    -- Variables locales : elles imposent la collation des colonnes de la table
    -- (sinon MySQL 8 renvoie l'erreur 1267 « Illegal mix of collations » dans le LIKE)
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
END$$
DELIMITER ;

-- 4. Procédure : compteurs du tableau de bord
DROP PROCEDURE IF EXISTS `sp_stats_boutique_v2`;
DELIMITER $$
CREATE PROCEDURE `sp_stats_boutique_v2` ()
BEGIN
    SELECT (SELECT COUNT(*) FROM produits WHERE active = 1) AS nbProduits,
           (SELECT COUNT(*) FROM categorie)                AS nbCategories,
           (SELECT COUNT(*) FROM realisations)             AS nbRealisations,
           (SELECT COUNT(*) FROM devis)                    AS nbDevis;
END$$
DELIMITER ;

-- 5. Triggers : normalisation des libellés produit
DROP TRIGGER IF EXISTS `trg_produits_before_insert`;
DELIMITER $$
CREATE TRIGGER `trg_produits_before_insert`
BEFORE INSERT ON `produits`
FOR EACH ROW
BEGIN
    IF NEW.material_label IS NULL OR NEW.material_label = '' THEN
        SET NEW.material_label = CONCAT(UPPER(LEFT(NEW.material, 1)), SUBSTRING(NEW.material, 2));
    END IF;
    IF NEW.type_label IS NULL OR NEW.type_label = '' THEN
        SET NEW.type_label = CONCAT(UPPER(LEFT(NEW.type, 1)), SUBSTRING(NEW.type, 2));
    END IF;
    IF NEW.active IS NULL THEN
        SET NEW.active = 1;
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS `trg_produits_before_update`;
DELIMITER $$
CREATE TRIGGER `trg_produits_before_update`
BEFORE UPDATE ON `produits`
FOR EACH ROW
BEGIN
    IF NEW.material <> OLD.material OR NEW.material_label IS NULL OR NEW.material_label = '' THEN
        SET NEW.material_label = CONCAT(UPPER(LEFT(NEW.material, 1)), SUBSTRING(NEW.material, 2));
    END IF;
    IF NEW.type <> OLD.type OR NEW.type_label IS NULL OR NEW.type_label = '' THEN
        SET NEW.type_label = CONCAT(UPPER(LEFT(NEW.type, 1)), SUBSTRING(NEW.type, 2));
    END IF;
END$$
DELIMITER ;

-- 6. Colonne « photos » sur les demandes de devis
--    Stocke les chemins des fichiers reçus (public/uploads/…) pour les afficher
--    dans le back-office et les inclure dans l'export CSV.
ALTER TABLE `devis`
  ADD COLUMN `photos` JSON DEFAULT NULL AFTER `panier_json`;
-- (si la colonne existe déjà, l'erreur « Duplicate column name » peut être ignorée)
