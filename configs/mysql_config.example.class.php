<?php

/**
 * Modèle de configuration de la base de données.
 *
 * Utilisation :
 *   1. Copier ce fichier en « configs/mysql_config.class.php »
 *   2. Renseigner les identifiants de VOTRE serveur MySQL local
 *
 * Le fichier réel « mysql_config.class.php » est volontairement exclu du dépôt
 * Git (voir .gitignore) : les identifiants ne doivent jamais être versionnés.
 */
class MysqlConfig
{
    const SERVEUR = "localhost";
    const BASE = "mouton_boutique";
    const UTILISATEUR = "root";
    const MOT_DE_PASSE = "";
}
