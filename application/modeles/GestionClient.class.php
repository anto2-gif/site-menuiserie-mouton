<?php

/**
 * Modèle des comptes clients (table « client »).
 *
 * Les clients de l'entreprise sont enregistrés dans la table `client`, avec
 * leur identifiant de connexion et leur mot de passe : ce sont eux, et eux
 * seuls, qui peuvent valider un panier sur le site.
 *
 * La table `users` reste réservée à l'administration (artisan, vendeurs) et
 * n'accueille aucun compte client : ControleurAdmin s'y connecte, l'espace
 * client s'authentifie ici.
 *
 * Le mot de passe est stocké au format commun aux deux applications,
 * PBKDF2$itérations$sel$empreinte (voir GestionUtilisateur::hacherMotDePasse) :
 * un même mot de passe fonctionne donc sur le site et dans l'application
 * Windows. Les anciennes empreintes BCRYPT restent acceptées et sont
 * converties en PBKDF2 à la première connexion réussie.
 */
class GestionClient extends ModelePDO
{
    #region Authentification

    /**
     * Vérifie un couple identifiant / mot de passe d'un client.
     *
     * Seules les fiches disposant d'un identifiant peuvent se connecter :
     * un client simplement saisi par le magasin n'a pas encore de compte.
     *
     * @return object|null Le client (id, identifiant, prenom, nom, email) ou null
     */
    public static function verifierIdentifiants(string $identifiant, string $motDePasse): ?object
    {
        $client = self::recupererUn(
            'SELECT id, identifiant, prenom, nom, email, password
               FROM client
              WHERE identifiant = :identifiant
              LIMIT 1',
            ['identifiant' => $identifiant]
        );

        if ($client === null
            || !GestionUtilisateur::verifierEmpreinte($motDePasse, (string) ($client->password ?? ''))) {
            return null;
        }

        // Empreinte ramenée au format commun PBKDF2 dès que le client s'est
        // authentifié correctement (BCRYPT et SHA-1 sont ainsi résorbés).
        if (!GestionUtilisateur::formatMotDePasseCanonique((string) $client->password)) {
            self::mettreAJourMotDePasse((int) $client->id, $motDePasse);
        }

        unset($client->password);

        return $client;
    }

    /**
     * Un client par son identifiant technique (null s'il n'existe plus).
     *
     * Utilisé à chaque requête pour vérifier que la session client
     * correspond toujours à une fiche existante.
     */
    public static function getParId(int $id): ?object
    {
        return self::recupererUn(
            'SELECT id, identifiant, prenom, nom, email, rue, codePostal, ville, tel
               FROM client
              WHERE id = :id
              LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * Enregistre une nouvelle empreinte PBKDF2 pour un client.
     */
    public static function mettreAJourMotDePasse(int $idClient, string $motDePasse): bool
    {
        $stmt = self::executer(
            'UPDATE client SET password = :password WHERE id = :id',
            [
                'password' => GestionUtilisateur::hacherMotDePasse($motDePasse),
                'id'       => $idClient,
            ]
        );

        return $stmt !== null;
    }

    #endregion

    #region Création de compte

    /**
     * L'identifiant est-il déjà utilisé par un client ?
     */
    public static function pseudoExiste(string $identifiant): bool
    {
        $total = self::recupererValeur(
            'SELECT COUNT(*) FROM client WHERE identifiant = :identifiant',
            ['identifiant' => $identifiant]
        );

        return (int) $total > 0;
    }

    /**
     * Une adresse e-mail est-elle déjà rattachée à une fiche client ?
     */
    public static function emailExiste(string $email): bool
    {
        $total = self::recupererValeur(
            'SELECT COUNT(*) FROM client WHERE email = :email',
            ['email' => $email]
        );

        return (int) $total > 0;
    }

    /**
     * Crée le compte d'un client (fiche + identifiant + mot de passe).
     *
     * Si une fiche porte déjà l'adresse e-mail (client saisi par le magasin,
     * sans compte), le compte est ajouté à cette fiche au lieu de créer un
     * doublon : le client retrouve ainsi son historique de commandes.
     *
     * @return int|null Identifiant de la fiche client, ou null si l'opération
     *                  échoue (identifiant ou e-mail déjà pris par exemple)
     */
    public static function creer(
        string $identifiant,
        string $prenom,
        string $nom,
        string $email,
        string $motDePasse
    ): ?int {
        $email = trim($email);

        try {
            $fiche = $email !== ''
                ? self::recupererUn(
                    'SELECT id, identifiant FROM client WHERE email = :email LIMIT 1',
                    ['email' => $email]
                )
                : null;

            if ($fiche !== null) {
                // Une fiche sans identifiant est un client du magasin qui
                // n'avait pas encore de compte : on lui ajoute le sien.
                if (($fiche->identifiant ?? null) !== null) {
                    return null;
                }

                $stmt = self::executer(
                    'UPDATE client
                        SET identifiant = :identifiant, password = :password
                      WHERE id = :id',
                    [
                        'identifiant' => $identifiant,
                        'password'    => GestionUtilisateur::hacherMotDePasse($motDePasse),
                        'id'          => (int) $fiche->id,
                    ]
                );

                return $stmt === null ? null : (int) $fiche->id;
            }

            $stmt = self::executer(
                'INSERT INTO client (nom, prenom, email, identifiant, password)
                 VALUES (:nom, :prenom, :email, :identifiant, :password)',
                [
                    'nom'         => $nom,
                    'prenom'      => $prenom,
                    'email'       => $email !== '' ? $email : null,
                    'identifiant' => $identifiant,
                    'password'    => GestionUtilisateur::hacherMotDePasse($motDePasse),
                ]
            );
        } catch (PDOException $e) {
            // Identifiant ou e-mail déjà pris (index UNIQUE) : le contrôleur
            // affiche un message explicite plutôt qu'une erreur serveur.
            error_log('[GestionClient] Création du compte impossible : ' . $e->getMessage());
            return null;
        }

        return $stmt === null ? null : (int) self::$pdoCnxBase->lastInsertId();
    }

    #endregion
}
