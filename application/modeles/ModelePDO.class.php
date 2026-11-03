<?php

/**
 * Classe mère de tous les modèles de l'application.
 *
 * Elle centralise la connexion PDO (une seule instance par requête HTTP) et
 * fournit des méthodes utilitaires pour exécuter des requêtes préparées.
 *
 * Les classes filles (GestionBoutique, GestionUtilisateur) héritent de cette
 * classe : elles n'ont plus à gérer la connexion ni les erreurs PDO.
 *
 * @author  Antonin Mouton
 * @version 2.0
 */
abstract class ModelePDO
{
    /** @var PDO|null Connexion partagée par tous les modèles */
    protected static ?PDO $pdoCnxBase = null;

    /** @var PDOStatement|null Dernière requête préparée exécutée */
    protected static ?PDOStatement $pdoStResults = null;

    /** @var string Texte de la dernière requête (utile en phase de débogage) */
    protected static string $requete = '';

    #region Connexion

    /**
     * Ouvre la connexion à la base de données (une seule fois par requête).
     *
     * @return bool true si la connexion est établie
     */
    protected static function seConnecter(): bool
    {
        if (self::$pdoCnxBase instanceof PDO) {
            return true;
        }

        try {
            self::$pdoCnxBase = new PDO(
                'mysql:host=' . MysqlConfig::SERVEUR . ';dbname=' . MysqlConfig::BASE . ';charset=utf8mb4',
                MysqlConfig::UTILISATEUR,
                MysqlConfig::MOT_DE_PASSE,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            return true;
        } catch (PDOException $e) {
            // Les identifiants ne doivent jamais apparaître dans la page
            error_log('[ModelePDO] Connexion impossible : ' . $e->getMessage());
            self::$pdoCnxBase = null;
            return false;
        }
    }

    /**
     * Indique si la connexion à la base est disponible.
     */
    protected static function connexionOK(): bool
    {
        return self::seConnecter();
    }

    #endregion

    #region Exécution des requêtes

    /**
     * Exécute une requête préparée.
     *
     * @param string $requete    Requête SQL avec des marqueurs nommés
     * @param array  $parametres Valeurs à associer
     * @return PDOStatement|null
     */
    protected static function executer(string $requete, array $parametres = []): ?PDOStatement
    {
        if (!self::connexionOK()) {
            return null;
        }

        self::$requete = $requete;
        self::$pdoStResults = self::$pdoCnxBase->prepare($requete);
        self::$pdoStResults->execute($parametres);
        return self::$pdoStResults;
    }

    /**
     * Exécute une requête et renvoie toutes les lignes.
     *
     * @param string $requete
     * @param array  $parametres
     * @param int    $mode PDO::FETCH_OBJ (défaut) ou PDO::FETCH_ASSOC
     * @return array
     */
    protected static function recupererTout(string $requete, array $parametres = [], int $mode = PDO::FETCH_OBJ): array
    {
        $stmt = self::executer($requete, $parametres);
        if ($stmt === null) {
            return [];
        }
        $lignes = $stmt->fetchAll($mode);
        $stmt->closeCursor();
        return $lignes;
    }

    /**
     * Exécute une requête et renvoie la première ligne (ou null).
     */
    protected static function recupererUn(string $requete, array $parametres = [], int $mode = PDO::FETCH_OBJ): mixed
    {
        $stmt = self::executer($requete, $parametres);
        if ($stmt === null) {
            return null;
        }
        $ligne = $stmt->fetch($mode);
        $stmt->closeCursor();
        return $ligne === false ? null : $ligne;
    }

    /**
     * Exécute une requête et renvoie la première colonne de la première ligne.
     */
    protected static function recupererValeur(string $requete, array $parametres = []): mixed
    {
        $stmt = self::executer($requete, $parametres);
        if ($stmt === null) {
            return null;
        }
        $valeur = $stmt->fetchColumn();
        $stmt->closeCursor();
        return $valeur === false ? null : $valeur;
    }

    #endregion
}
