<?php

/**
 * Session du client connecté.
 *
 * Centralise la lecture de $_SESSION['client'] et vérifie que le compte
 * existe toujours en base : un compte supprimé pendant la session est
 * déconnecté au chargement de la page suivante.
 *
 * Les vues et les contrôleurs passent par cette classe au lieu de lire
 * $_SESSION directement.
 */
final class SessionClient
{
    /** Clé de la session PHP */
    private const CLE_SESSION = 'client';

    /** @var array<string, mixed>|null Client de la requête courante */
    private static ?array $client = null;

    /** La session a-t-elle déjà été lue pendant cette requête ? */
    private static bool $charge = false;

    /**
     * Client connecté, ou null.
     *
     * @return array{id:int, identifiant:string, prenom:string, nom:string, email:string}|null
     */
    public static function utilisateur(): ?array
    {
        if (self::$charge) {
            return self::$client;
        }
        self::$charge = true;

        $id = (int) ($_SESSION[self::CLE_SESSION]['id'] ?? 0);
        if ($id <= 0) {
            return null;
        }

        // La fiche client peut avoir été supprimée depuis la connexion : on ne
        // garde pas une session qui ne correspond plus à personne.
        $compte = GestionClient::getParId($id);
        if ($compte === null) {
            self::fermer();
            return null;
        }

        self::$client = [
            'id'          => (int) $compte->id,
            'identifiant' => (string) $compte->identifiant,
            'prenom'      => (string) ($compte->prenom ?? ''),
            'nom'         => (string) ($compte->nom ?? ''),
            'email'       => (string) ($compte->email ?? ''),
        ];
        $_SESSION[self::CLE_SESSION] = self::$client;

        return self::$client;
    }

    /**
     * Un client est-il connecté ?
     */
    public static function estConnecte(): bool
    {
        return self::utilisateur() !== null;
    }

    /**
     * Identifiant du client connecté (0 si personne).
     */
    public static function id(): int
    {
        return (int) (self::utilisateur()['id'] ?? 0);
    }

    /**
     * Ouvre la session client et récupère le panier enregistré sur le compte.
     */
    public static function ouvrir(object $utilisateur): void
    {
        session_regenerate_id(true);

        self::$client = [
            'id'          => (int) $utilisateur->id,
            'identifiant' => (string) $utilisateur->identifiant,
            'prenom'      => (string) ($utilisateur->prenom ?? ''),
            'nom'         => (string) ($utilisateur->nom ?? ''),
            'email'       => (string) ($utilisateur->email ?? ''),
        ];
        self::$charge = true;
        $_SESSION[self::CLE_SESSION] = self::$client;

        // Le panier enregistré sur le compte est fusionné avec celui de la
        // session, puis réenregistré : le client retrouve ses articles après
        // une déconnexion ou sur un autre navigateur.
        $panier = new Panier();
        $panier->restaurerPourCompte((int) $utilisateur->id);
        $panier->sauvegarderPourCompte((int) $utilisateur->id);
    }

    /**
     * Ferme la session client (le panier de session est conservé).
     */
    public static function fermer(): void
    {
        unset($_SESSION[self::CLE_SESSION]);

        self::$client = null;
        self::$charge = true;
    }
}
