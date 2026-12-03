-- =====================================================================
--  Menuiserie Mouton — migration v5 : panier conservé par compte client
--  À exécuter UNE FOIS sur une base « mouton_boutique » existante.
--  (Le dump complet configs/Mouton_boutique.sql contient déjà la table.)
-- =====================================================================

-- Chaque ligne de panier est rattachée à un compte : le client retrouve ses
-- articles après une déconnexion ou sur un autre navigateur. Les clés
-- étrangères suppriment automatiquement les lignes si le compte ou le
-- produit disparaît.
CREATE TABLE IF NOT EXISTS `panier_client` (
  `idUtilisateur` int NOT NULL,
  `idProduit` int NOT NULL,
  `quantite` tinyint unsigned NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idUtilisateur`, `idProduit`),
  KEY `idx_panier_client_produit` (`idProduit`),
  CONSTRAINT `fk_panier_client_utilisateur`
    FOREIGN KEY (`idUtilisateur`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_panier_client_produit`
    FOREIGN KEY (`idProduit`) REFERENCES `produits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
