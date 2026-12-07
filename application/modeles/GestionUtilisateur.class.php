<?php

/**
 * Modèle de gestion des comptes utilisateurs (administrateurs).
 *
 * Hérite de ModelePDO : la connexion à la base est mutualisée.
 *
 * Le format d'empreinte retenu est PBKDF2-HMAC-SHA256 :
 *   PBKDF2$itérations$sel_hex$empreinte_hex
 * C'est le seul que l'application Windows sait calculer et vérifier (elle
 * n'embarque pas de bibliothèque BCRYPT). L'utiliser ici garantit qu'un même
 * compte d'administration fonctionne sur le site ET dans l'application.
 *
 * Seules les empreintes BCRYPT déjà en base restent acceptées, le temps
 * d'être converties en PBKDF2 au premier branchement réussi.
 */
class GestionUtilisateur extends ModelePDO
{
    /** Durée de validité du cookie « rester connecté » (7 jours) */
    public const DUREE_SOUVENIR = 7 * 24 * 3600;

    /** Itérations PBKDF2 (identiques à celles de l'application Windows) */
    private const ITERATIONS_PBKDF2 = 100000;

    /** Taille de la clé dérivée, en octets */
    private const TAILLE_CLE = 32;

    /** Taille du sel, en octets */
    private const TAILLE_SEL = 16;

    /** Longueur minimale d'un mot de passe (celle de l'application Windows) */
    public const LONGUEUR_MINIMALE_MOT_DE_PASSE = 12;

    #region Authentification

    /**
     * Vérifie un couple identifiant / mot de passe.
     *
     * @return object|null L'utilisateur (id, identifiant, nom, role) ou null
     */
    public static function verifierIdentifiants(string $identifiant, string $motDePasse): ?object
    {
        $utilisateur = self::recupererUn(
            'SELECT id, identifiant, prenom, nom, email, role, password FROM users WHERE identifiant = :identifiant LIMIT 1',
            ['identifiant' => $identifiant]
        );

        if ($utilisateur === null || !self::verifierEmpreinte($motDePasse, (string) $utilisateur->password)) {
            return null;
        }

        // Empreinte ramenée au format commun PBKDF2 : l'application Windows
        // doit pouvoir vérifier le même mot de passe (elle ne sait pas lire
        // une empreinte BCRYPT).
        if (!self::formatMotDePasseCanonique((string) $utilisateur->password)) {
            self::mettreAJourMotDePasse((int) $utilisateur->id, $motDePasse);
        }

        unset($utilisateur->password);
        return $utilisateur;
    }

    /**
     * Compare un mot de passe en clair à une empreinte stockée.
     *
     * Deux formats existent en base : PBKDF2 (format commun aux deux
     * applications) et BCRYPT (anciens comptes, convertis à la connexion).
     */
    public static function verifierEmpreinte(string $motDePasse, string $empreinte): bool
    {
        if ($empreinte === '') {
            return false;
        }

        if (str_starts_with($empreinte, '$')) {
            return password_verify($motDePasse, $empreinte);
        }

        $parties = explode('$', $empreinte);
        if (count($parties) !== 4 || $parties[0] !== 'PBKDF2') {
            return false;
        }

        [, $iterations, $selHex, $attendu] = $parties;

        // Empreinte corrompue : on refuse la connexion au lieu de laisser
        // hash_pbkdf2() lever une erreur (itérations nulles, hexadécimal
        // impair, caractères non hexadécimaux...).
        if ((int) $iterations < 1
            || strlen($selHex) % 2 !== 0 || strlen($attendu) % 2 !== 0
            || !ctype_xdigit($selHex) || !ctype_xdigit($attendu)) {
            return false;
        }

        $calcule = bin2hex(hash_pbkdf2('sha256', $motDePasse, (string) hex2bin($selHex), (int) $iterations, self::TAILLE_CLE, true));

        return hash_equals(strtolower($attendu), $calcule);
    }

    /**
     * Calcule l'empreinte d'un mot de passe au format commun aux deux
     * applications : PBKDF2$itérations$sel_hex$empreinte_hex.
     *
     * PBKDF2-HMAC-SHA256, sel aléatoire de 16 octets, clé de 32 octets :
     * exactement ce que calcule l'application Windows (GestionUtilisateurs.cs).
     */
    public static function hacherMotDePasse(string $motDePasse): string
    {
        $sel       = random_bytes(self::TAILLE_SEL);
        $empreinte = hash_pbkdf2('sha256', $motDePasse, $sel, self::ITERATIONS_PBKDF2, self::TAILLE_CLE, true);

        return 'PBKDF2$' . self::ITERATIONS_PBKDF2 . '$' . bin2hex($sel) . '$' . bin2hex($empreinte);
    }

    /**
     * Contrôle la robustesse d'un mot de passe : 12 caractères au moins, avec
     * majuscule, minuscule, chiffre et caractère spécial.
     *
     * C'est la règle de GestionUtilisateurs.MotDePasseRobuste() côté Windows :
     * un compte créé sur le site est donc accepté par l'application, et
     * inversement.
     *
     * @return string|null Message d'erreur, ou null si le mot de passe convient
     */
    public static function controlerMotDePasse(string $motDePasse): ?string
    {
        if (mb_strlen($motDePasse) < self::LONGUEUR_MINIMALE_MOT_DE_PASSE) {
            return 'Le mot de passe doit contenir au moins '
                . self::LONGUEUR_MINIMALE_MOT_DE_PASSE . ' caractères.';
        }

        if (preg_match('/[A-Z]/', $motDePasse) !== 1
            || preg_match('/[a-z]/', $motDePasse) !== 1
            || preg_match('/[0-9]/', $motDePasse) !== 1
            || preg_match('/[^A-Za-z0-9]/', $motDePasse) !== 1) {
            return 'Le mot de passe doit contenir au moins une majuscule, une minuscule, '
                . 'un chiffre et un caractère spécial.';
        }

        return null;
    }

    /**
     * L'empreinte est-elle déjà au format commun (PBKDF2, itérations à jour) ?
     *
     * Sert aux deux modèles (administration et clients) pour décider s'il faut
     * réécrire l'empreinte après une connexion réussie.
     */
    public static function formatMotDePasseCanonique(string $empreinte): bool
    {
        $parties = explode('$', $empreinte);

        return count($parties) === 4
            && $parties[0] === 'PBKDF2'
            && (int) $parties[1] >= self::ITERATIONS_PBKDF2;
    }

    /**
     * Enregistre une nouvelle empreinte PBKDF2 pour un utilisateur.
     */
    public static function mettreAJourMotDePasse(int $idUtilisateur, string $motDePasse): bool
    {
        $stmt = self::executer(
            'UPDATE users SET password = :password WHERE id = :id',
            [
                'password' => self::hacherMotDePasse($motDePasse),
                'id'       => $idUtilisateur,
            ]
        );
        return $stmt !== null;
    }

    /**
     * Le compte possède-t-il le rôle administrateur ?
     */
    public static function estAdministrateur(?object $utilisateur): bool
    {
        return $utilisateur !== null && ($utilisateur->role ?? '') === 'admin';
    }

    #endregion


    #region Cookie de connexion automatique

    /*
     * Le cookie ne contient JAMAIS l'identifiant seul (il suffirait alors de le
     * falsifier pour devenir administrateur). Il contient un jeton aléatoire
     * dont seule l'empreinte SHA-256 est stockée en base.
     */

    /**
     * Crée un jeton de connexion automatique et renvoie la valeur du cookie.
     */
    public static function creerJetonSouvenir(int $idUtilisateur): ?string
    {
        $jeton = bin2hex(random_bytes(32));
        $stmt = self::executer(
            'UPDATE users SET jeton_remember = :empreinte WHERE id = :id',
            [
                'empreinte' => hash('sha256', $jeton),
                'id'        => $idUtilisateur,
            ]
        );
        return $stmt === null ? null : $jeton;
    }

    /**
     * Retrouve l'utilisateur associé à un jeton de connexion automatique.
     */
    public static function utilisateurParJeton(string $jeton): ?object
    {
        if ($jeton === '') {
            return null;
        }
        return self::recupererUn(
            'SELECT id, identifiant, nom, role FROM users WHERE jeton_remember = :empreinte LIMIT 1',
            ['empreinte' => hash('sha256', $jeton)]
        );
    }

    /**
     * Invalide le jeton de connexion automatique d'un utilisateur.
     */
    public static function supprimerJetonSouvenir(int $idUtilisateur): void
    {
        self::executer('UPDATE users SET jeton_remember = NULL WHERE id = :id', ['id' => $idUtilisateur]);
    }

    #endregion
}
