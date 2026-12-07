-- =====================================================================
--  Menuiserie Mouton — migration v7 : les clients deviennent des comptes
--  À exécuter UNE FOIS sur une base « mouton_boutique » issue de la v6.
--  (Le dump complet configs/Mouton_boutique.sql contient déjà ces colonnes.)
-- =====================================================================

-- 1. L'identifiant et le mot de passe du client sont stockés DANS sa fiche.
--    La table « users » reste réservée à l'administration : elle ne contient
--    plus aucun compte client (un client n'est pas un utilisateur du site).
ALTER TABLE `client`
  ADD COLUMN `identifiant` varchar(120) DEFAULT NULL AFTER `email`,
  ADD COLUMN `password` varchar(255) DEFAULT NULL AFTER `identifiant`,
  ADD UNIQUE KEY `uq_client_identifiant` (`identifiant`);

-- 2. Une demande de devis envoyée depuis un compte est rattachée à la fiche
--    client (et non plus à un compte de la table users).
--    ON DELETE SET NULL : supprimer un client ne supprime pas l'historique
--    des demandes, il les détache simplement.
ALTER TABLE `devis` DROP FOREIGN KEY `fk_devis_client`;
ALTER TABLE `devis`
  ADD CONSTRAINT `fk_devis_client`
    FOREIGN KEY (`client_id`) REFERENCES `client` (`id`) ON DELETE SET NULL;

-- 3. Le panier enregistré appartient au client : la colonne est renommée et
--    la clé étrangère pointe désormais vers la table client.
ALTER TABLE `panier_client` DROP FOREIGN KEY `fk_panier_client_utilisateur`;
ALTER TABLE `panier_client`
  CHANGE COLUMN `idUtilisateur` `idClient` int NOT NULL,
  ADD CONSTRAINT `fk_panier_client_client`
    FOREIGN KEY (`idClient`) REFERENCES `client` (`id`) ON DELETE CASCADE;
