-- =========================================================
--  Migration v3 — lien de téléchargement du devis en PDF
-- =========================================================
--  Chaque demande reçoit un jeton aléatoire : le client peut
--  télécharger son devis depuis un lien, sans compte et sans
--  pouvoir deviner celui d'un autre.
--
--  À jouer une seule fois sur une base existante :
--    mysql -u root -D mouton_boutique --default-character-set=utf8mb4 < configs/migration_v3.sql
--
--  (Le dump complet configs/Mouton_boutique.sql contient déjà la colonne.)
-- =========================================================

ALTER TABLE devis
  ADD COLUMN token CHAR(32) DEFAULT NULL AFTER photos;

UPDATE devis
   SET token = MD5(CONCAT(id, '-', created_at, '-', RAND()))
 WHERE token IS NULL OR token = '';

ALTER TABLE devis
  ADD UNIQUE KEY uk_devis_token (token);
