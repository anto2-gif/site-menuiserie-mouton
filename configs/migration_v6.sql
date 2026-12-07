-- =====================================================================
--  Menuiserie Mouton — migration v6 : demande de devis rattachée au compte
--  À exécuter UNE FOIS sur une base « mouton_boutique » existante.
--  (Le dump complet configs/Mouton_boutique.sql contient déjà la colonne.)
-- =====================================================================

-- Une demande envoyée depuis un compte client garde l'identifiant de ce
-- compte : l'artisan sait qui a envoyé la demande, même si l'adresse e-mail
-- saisie dans le formulaire diffère de celle du compte.
-- ON DELETE SET NULL : supprimer un compte ne supprime pas l'historique des
-- demandes, il les détache simplement.
ALTER TABLE `devis`
  ADD COLUMN `client_id` int DEFAULT NULL AFTER `id`,
  ADD KEY `idx_devis_client` (`client_id`),
  ADD CONSTRAINT `fk_devis_client`
    FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
