-- =====================================================================
--  Menuiserie Mouton — migration v8 : compte du site pour un client créé
--  depuis l'application Windows.
--  À exécuter UNE FOIS sur une base « mouton_boutique » issue de la v7.
--  (Le dump complet configs/Mouton_boutique.sql contient déjà la procédure.)
-- =====================================================================

-- L'application Windows crée la fiche client par sp_ajouter_client, puis lui
-- affecte son identifiant de connexion et l'empreinte de son mot de passe par
-- cette procédure : un client saisi au magasin a donc, lui aussi, un compte
-- pour l'espace client du site.
--
-- L'empreinte est calculée par l'application (PBKDF2-HMAC-SHA256, format
-- « PBKDF2$itérations$sel$empreinte ») ; le site l'accepte et la convertit en
-- BCRYPT à la première connexion du client.
DROP PROCEDURE IF EXISTS `sp_definir_identifiants_client`;

DELIMITER ;;
CREATE PROCEDURE `sp_definir_identifiants_client`(
    IN p_idClient    INT,
    IN p_identifiant VARCHAR(120),
    IN p_password    VARCHAR(255))
BEGIN
    UPDATE client
       SET identifiant = p_identifiant,
           password    = p_password
     WHERE id = p_idClient;
END ;;
DELIMITER ;
