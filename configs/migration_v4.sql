-- =====================================================================
--  Menuiserie Mouton — migration v4 : comptes clients
--  À exécuter UNE FOIS sur une base « mouton_boutique » existante.
--  (La version complète est régénérée dans configs/Mouton_boutique.sql)
-- =====================================================================

-- Les clients utilisent la table « users » avec le rôle « user » :
-- l'administrateur garde le rôle « admin » et son propre écran de connexion.
ALTER TABLE `users`
  ADD COLUMN `prenom` VARCHAR(100) DEFAULT NULL AFTER `identifiant`,
  ADD COLUMN `email`  VARCHAR(120) DEFAULT NULL AFTER `nom`;
-- (si les colonnes existent déjà, l'erreur « Duplicate column name » peut être ignorée)

-- Un même e-mail ne peut pas servir à deux comptes.
-- Les valeurs NULL restent autorisées en plusieurs exemplaires (comptes
-- d'administration créés avant cette migration).
ALTER TABLE `users`
  ADD UNIQUE KEY `uk_users_email` (`email`);
