<?php

/**
 * Modèle de gestion des comptes utilisateurs (administrateurs).
 *
 * Hérite de ModelePDO : la connexion à la base est mutualisée.
 *
 * Trois formats d'empreintes sont acceptés pour rester compatible avec les
 * comptes déjà en base, puis convertis automatiquement en BCRYPT au premier
 * branchement réussi :
 *   - BCRYPT / ARGON2  ($2y$..., $argon2id$...) via password_verify()
 *   - PBKDF2           (PBKDF2$iterations$sel$empreinte) — ancien format du TP
 *   - SHA-1             (40 caractères hexadécimaux) — très ancien format
 */
class GestionUtilisateur extends ModelePDO
{
    /** Durée de validité du cookie « rester connecté » (7 jours) */
    public const DUREE_SOUVENIR = 7 * 24 * 3600;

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

        // Migration transparente vers BCRYPT (bonne pratique : on ne garde pas
        // indéfiniment un algorithme obsolète en base).
        if (!str_starts_with((string) $utilisateur->password, '$')) {
            self::mettreAJourMotDePasse((int) $utilisateur->id, $motDePasse);
        } elseif (password_needs_rehash((string) $utilisateur->password, PASSWORD_DEFAULT)) {
            self::mettreAJourMotDePasse((int) $utilisateur->id, $motDePasse);
        }

        unset($utilisateur->password);
        return $utilisateur;
    }

    /**
     * Compare un mot de passe en clair à une empreinte stockée.
     */
    public static function verifierEmpreinte(string $motDePasse, string $empreinte): bool
    {
        if ($empreinte === '') {
            return false;
        }

        // 1. BCRYPT / ARGON2
        if (str_starts_with($empreinte, '$')) {
            return password_verify($motDePasse, $empreinte);
        }

        // 2. PBKDF2$iterations$sel_hex$empreinte_hex
        if (str_starts_with($empreinte, 'PBKDF2$')) {
            $parties = explode('$', $empreinte);
            if (count($parties) !== 4) {
                return false;
            }
            [, $iterations, $selHex, $attendu] = $parties;
            $calcule = bin2hex(hash_pbkdf2('sha256', $motDePasse, (string) hex2bin($selHex), (int) $iterations, 32, true));
            return hash_equals(strtolower($attendu), $calcule);
        }

        // 3. SHA-1 historique
        if (preg_match('/^[a-f0-9]{40}$/i', $empreinte) === 1) {
            return hash_equals(strtolower($empreinte), sha1($motDePasse));
        }

        return false;
    }

    /**
     * Enregistre une nouvelle empreinte BCRYPT pour un utilisateur.
     */
    public static function mettreAJourMotDePasse(int $idUtilisateur, string $motDePasse): bool
    {
        $stmt = self::executer(
            'UPDATE users SET password = :password WHERE id = :id',
            [
                'password' => password_hash($motDePasse, PASSWORD_DEFAULT),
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

    #region Comptes clients

    /*
     * Les clients sont enregistrés dans la table « users » avec le rôle
     * « user ». L'unicité du pseudo et de l'adresse e-mail est garantie par
     * les index de la table : les contrôles ci-dessous servent à afficher un
     * message clair avant l'insertion.
     */

    /**
     * Un compte par son identifiant technique (null s'il n'existe plus).
     *
     * Utilisé à chaque requête pour vérifier que la session client correspond
     * toujours à un compte existant.
     */
    public static function getParId(int $id): ?object
    {
        return self::recupererUn(
            'SELECT id, identifiant, prenom, nom, email, role FROM users WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * Le pseudo est-il déjà utilisé (compte client ou administration) ?
     */
    public static function pseudoExiste(string $identifiant): bool
    {
        $total = self::recupererValeur(
            'SELECT COUNT(*) FROM users WHERE identifiant = :identifiant',
            ['identifiant' => $identifiant]
        );

        return (int) $total > 0;
    }

    /**
     * Une adresse e-mail est-elle déjà rattachée à un compte ?
     */
    public static function emailExiste(string $email): bool
    {
        $total = self::recupererValeur(
            'SELECT COUNT(*) FROM users WHERE email = :email',
            ['email' => $email]
        );

        return (int) $total > 0;
    }

    /**
     * Crée un compte client (rôle « user »).
     *
     * @return int|null Identifiant du compte, ou null si l'insertion échoue
     *                  (pseudo ou e-mail déjà pris par exemple)
     */
    public static function creerClient(
        string $identifiant,
        string $prenom,
        string $nom,
        string $email,
        string $motDePasse
    ): ?int {
        try {
            $stmt = self::executer(
                'INSERT INTO users (identifiant, prenom, nom, email, password, role)
                 VALUES (:identifiant, :prenom, :nom, :email, :password, \'user\')',
                [
                    'identifiant' => $identifiant,
                    'prenom'      => $prenom,
                    'nom'         => $nom,
                    'email'       => $email,
                    'password'    => password_hash($motDePasse, PASSWORD_DEFAULT),
                ]
            );
        } catch (PDOException $e) {
            // Pseudo ou e-mail déjà pris (index UNIQUE) : le contrôleur
            // affiche un message explicite plutôt qu'une erreur serveur.
            error_log('[GestionUtilisateur] Création du compte impossible : ' . $e->getMessage());
            return null;
        }

        if ($stmt === null) {
            return null;
        }

        return (int) self::$pdoCnxBase->lastInsertId();
    }

    /**
     * Vérifie les identifiants d'un client.
     *
     * Les comptes d'administration sont refusés : ils disposent de leur
     * propre écran de connexion (ControleurAdmin).
     */
    public static function verifierIdentifiantsClient(string $identifiant, string $motDePasse): ?object
    {
        $utilisateur = self::verifierIdentifiants($identifiant, $motDePasse);

        if ($utilisateur === null || self::estAdministrateur($utilisateur)) {
            return null;
        }

        return $utilisateur;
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
