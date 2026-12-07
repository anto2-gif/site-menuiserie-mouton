<?php

/**
 * Modèle principal de la boutique Menuiserie Mouton.
 *
 * Hérite de ModelePDO : la connexion et les helpers de requêtes sont fournis
 * par la classe mère (aucune duplication de code PDO dans cette classe).
 *
 * Certains traitements sont délégués au SGBD (procédures stockées, fonction
 * fn_prix_numerique, triggers) : voir configs/Mouton_boutique.sql.
 *
 * @author  Antonin Mouton
 * @version 2.0
 */
class GestionBoutique extends ModelePDO
{
    #region Catégories

    /**
     * Renvoie toutes les catégories, triées par libellé.
     *
     * @return array<int, object>
     */
    public static function getLesCategories(): array
    {
        return self::recupererTout('SELECT id, libelle FROM categorie ORDER BY libelle ASC');
    }

    /**
     * Renvoie une catégorie à partir de son libellé.
     *
     * @param string $libelle
     * @return object|null
     */
    public static function getCategorieByLibelle(string $libelle): ?object
    {
        return self::recupererUn(
            'SELECT id, libelle FROM categorie WHERE libelle = :libelle LIMIT 1',
            ['libelle' => $libelle]
        );
    }

    /**
     * Ajoute une catégorie.
     *
     * @param string $libelle
     * @return bool
     */
    public static function ajouterCategorie(string $libelle): bool
    {
        return self::executer('INSERT INTO categorie (libelle) VALUES (:libelle)', ['libelle' => $libelle]) !== null;
    }

    /**
     * Modifie le libellé d'une catégorie.
     *
     * @param string $libelle Nouveau libellé
     * @param int    $idCateg Identifiant de la catégorie
     * @return bool
     */
    public static function modifierCategorie(string $libelle, int $idCateg): bool
    {
        return self::executer(
            'UPDATE categorie SET libelle = :libelle WHERE id = :idCateg',
            ['libelle' => $libelle, 'idCateg' => $idCateg]
        ) !== null;
    }

    /**
     * Supprime une catégorie (refusée si des produits y sont rattachés).
     *
     * @param int $idCateg
     * @return bool
     */
    public static function supprimerCategorie(int $idCateg): bool
    {
        if (self::getNbProduitsByCategorie($idCateg) > 0) {
            return false;
        }
        return self::executer('DELETE FROM categorie WHERE id = :idCateg', ['idCateg' => $idCateg]) !== null;
    }

    /**
     * Nombre de produits rattachés à une catégorie.
     */
    public static function getNbProduitsByCategorie(int $idCateg): int
    {
        return (int) self::recupererValeur(
            'SELECT COUNT(*) FROM produits WHERE categorie_id = :idCateg',
            ['idCateg' => $idCateg]
        );
    }

    #endregion

    #region Produits

    /**
     * Renvoie les produits actifs, avec leur catégorie et leur prix numérique
     * (calculé côté serveur par la fonction stockée fn_prix_numerique).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getLesProduits(): array
    {
        return self::recupererTout(
            'SELECT p.*,
                    c.libelle AS categorie_libelle,
                    fn_prix_numerique(p.prix) AS prix_num
               FROM produits p
          LEFT JOIN categorie c ON c.id = p.categorie_id
              WHERE p.active = 1
           ORDER BY c.libelle ASC, p.name ASC',
            [],
            PDO::FETCH_ASSOC
        );
    }

    /**
     * Renvoie les produits d'une catégorie donnée.
     *
     * @param string $libelleCategorie
     * @return array<int, array<string, mixed>>
     */
    public static function getLesProduitsByCategorie(string $libelleCategorie): array
    {
        return self::recupererTout(
            'SELECT p.*,
                    c.libelle AS categorie_libelle,
                    fn_prix_numerique(p.prix) AS prix_num
               FROM produits p
               JOIN categorie c ON c.id = p.categorie_id
              WHERE p.active = 1
                AND c.libelle = :libelle
           ORDER BY p.name ASC',
            ['libelle' => $libelleCategorie],
            PDO::FETCH_ASSOC
        );
    }

    /**
     * Recherche des produits par mot-clé et/ou matériau.
     *
     * Le filtrage est délégué à la procédure stockée sp_rechercher_produits
     * (voir configs/Mouton_boutique.sql).
     *
     * @param string $motCle
     * @param string $material Matériau exact ('' = tous)
     * @return array<int, array<string, mixed>>
     */
    public static function rechercherProduits(string $motCle, string $material = '', int $idCategorie = 0): array
    {
        // La procedure attend cinq parametres : mot-cle, categorie (0 = toutes),
        // fourchette de prix (NULL = pas de borne) et materiau ('' = tous).
        $stmt = self::executer(
            'CALL sp_rechercher_produits(:motCle, :idCategorie, :prixMin, :prixMax, :material)',
            [
                'motCle'      => $motCle,
                'idCategorie' => $idCategorie,
                'prixMin'     => null,
                'prixMax'     => null,
                'material'    => $material,
            ]
        );
        if ($stmt === null) {
            return [];
        }
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        return $produits;
    }

    /**
     * Renvoie un produit par son identifiant.
     *
     * @param int $idProduit
     * @return array<string, mixed>|null
     */
    public static function getProduitById(int $idProduit): ?array
    {
        return self::recupererUn(
            'SELECT p.*,
                    c.libelle AS categorie_libelle,
                    fn_prix_numerique(p.prix) AS prix_num
               FROM produits p
          LEFT JOIN categorie c ON c.id = p.categorie_id
              WHERE p.id = :idProduit',
            ['idProduit' => $idProduit],
            PDO::FETCH_ASSOC
        );
    }

    /**
     * Indique combien de produits portent déjà ce nom (hors produit $saufId).
     *
     * Utilisé par la vérification Ajax du formulaire d'ajout : deux produits
     * qui auraient exactement le même nom rendraient le catalogue ambigu.
     *
     * @param string $nomProduit Nom recherché
     * @param int    $saufId     Produit à ignorer (cas d'une modification)
     */
    public static function compterProduitsParNom(string $nomProduit, int $saufId = 0): int
    {
        $total = self::recupererValeur(
            'SELECT COUNT(*) FROM produits WHERE name = :name AND id <> :id',
            ['name' => $nomProduit, 'id' => $saufId]
        );
        return (int) $total;
    }

    /**
     * Ajoute un produit.
     *
     * Les libellés (type_label / material_label) ne sont pas passés : ils sont
     * renseignés automatiquement par le trigger trg_produits_before_insert.
     *
     * @return int|null Identifiant du produit créé
     */
    public static function ajouterProduit(
        string $nomProduit,
        string $descProduit,
        string $prixProduit,
        string $imageProduit,
        int $idCateg,
        string $type,
        string $material,
        string $uw,
        string $dimensions,
        string $couleurs
    ): ?int {
        $stmt = self::executer(
            'INSERT INTO produits (name, description, prix, image, type, material, uw, dimensions, couleurs, categorie_id)
             VALUES (:name, :description, :prix, :image, :type, :material, :uw, :dimensions, :couleurs, :categorie_id)',
            [
                'name'         => $nomProduit,
                'description'  => $descProduit,
                'prix'         => $prixProduit,
                'image'        => $imageProduit,
                'type'         => $type,
                'material'     => $material,
                'uw'           => $uw,
                'dimensions'   => $dimensions,
                'couleurs'     => $couleurs,
                'categorie_id' => $idCateg,
            ]
        );
        return $stmt === null ? null : (int) self::$pdoCnxBase->lastInsertId();
    }

    /**
     * Modifie un produit existant.
     */
    public static function modifierProduit(
        int $idProduit,
        string $nomProduit,
        string $descProduit,
        string $prixProduit,
        string $imageProduit,
        int $idCateg,
        string $type,
        string $material,
        string $uw,
        string $dimensions,
        string $couleurs
    ): bool {
        return self::executer(
            'UPDATE produits
                SET name = :name, description = :description, prix = :prix, image = :image,
                    type = :type, material = :material, uw = :uw, dimensions = :dimensions,
                    couleurs = :couleurs, categorie_id = :categorie_id
              WHERE id = :idProduit',
            [
                'name'         => $nomProduit,
                'description'  => $descProduit,
                'prix'         => $prixProduit,
                'image'        => $imageProduit,
                'type'         => $type,
                'material'     => $material,
                'uw'           => $uw,
                'dimensions'   => $dimensions,
                'couleurs'     => $couleurs,
                'categorie_id' => $idCateg,
                'idProduit'    => $idProduit,
            ]
        ) !== null;
    }

    /**
     * Supprime un produit.
     */
    public static function supprimerProduit(int $idProduit): bool
    {
        return self::executer('DELETE FROM produits WHERE id = :idProduit', ['idProduit' => $idProduit]) !== null;
    }

    /**
     * Libellés disponibles pour les formulaires (type et matériau).
     *
     * @return array{types: array<string,string>, materiaux: array<string,string>}
     */
    public static function getReferentielsProduit(): array
    {
        return [
            'types'     => [
                'fenetre'    => 'Fenêtre',
                'porte'      => 'Porte',
                'baie'       => 'Baie vitrée',
                'volet'      => 'Volet',
                'accessoire' => 'Accessoire',
            ],
            'materiaux' => ['bois' => 'Bois', 'pvc' => 'PVC', 'alu' => 'Aluminium', 'mixte' => 'Mixte bois-alu'],
        ];
    }

    #endregion

    #region Réalisations

    /**
     * Renvoie les réalisations, de la plus récente à la plus ancienne.
     *
     * @return array<int, object>
     */
    public static function getLesRealisations(): array
    {
        return self::recupererTout('SELECT * FROM realisations ORDER BY annee DESC, id DESC');
    }

    /**
     * Ajoute une réalisation.
     */
    public static function ajouterRealisation(
        string $titre,
        string $lieu,
        string $annee,
        string $materiau,
        string $description,
        string $image
    ): bool {
        return self::executer(
            'INSERT INTO realisations (titre, lieu, annee, materiau, description, image)
             VALUES (:titre, :lieu, :annee, :materiau, :description, :image)',
            compact('titre', 'lieu', 'annee', 'materiau', 'description', 'image')
        ) !== null;
    }

    /**
     * Modifie une réalisation.
     */
    public static function modifierRealisation(
        int $idRealisation,
        string $titre,
        string $lieu,
        string $annee,
        string $materiau,
        string $description,
        string $image
    ): bool {
        return self::executer(
            'UPDATE realisations
                SET titre = :titre, lieu = :lieu, annee = :annee, materiau = :materiau,
                    description = :description, image = :image
              WHERE id = :idRealisation',
            [
                'titre' => $titre, 'lieu' => $lieu, 'annee' => $annee, 'materiau' => $materiau,
                'description' => $description, 'image' => $image, 'idRealisation' => $idRealisation,
            ]
        ) !== null;
    }

    /**
     * Supprime une réalisation.
     */
    public static function supprimerRealisation(int $idRealisation): bool
    {
        return self::executer(
            'DELETE FROM realisations WHERE id = :idRealisation',
            ['idRealisation' => $idRealisation]
        ) !== null;
    }

    #endregion

    #region Devis

    /**
     * Renvoie toutes les demandes de devis (les plus récentes en premier).
     *
     * @return array<int, object>
     */
    public static function getLesDevis(?string $statut = null): array
    {
        if ($statut === null || $statut === '') {
            return self::recupererTout('SELECT * FROM devis ORDER BY created_at DESC, id DESC');
        }

        return self::recupererTout(
            'SELECT * FROM devis WHERE status = :statut ORDER BY created_at DESC, id DESC',
            ['statut' => $statut]
        );
    }

    /**
     * Une demande de devis par son identifiant.
     */
    public static function getDevisParId(int $id): ?object
    {
        return self::recupererUn('SELECT * FROM devis WHERE id = :id', ['id' => $id]);
    }

    /**
     * Enregistre une demande de devis.
     *
     * @param int|null $idClient Compte client à l'origine de la demande
     * @return int|null Identifiant du devis créé
     */
    public static function ajouterDevis(
        string $prenom,
        string $nom,
        string $email,
        string $phone,
        string $projet,
        string $materiau,
        string $description,
        string $panierJson,
        string $photosJson = '[]',
        ?int $idClient = null
    ): ?int {
        $stmt = self::executer(
            'INSERT INTO devis (client_id, prenom, nom, email, phone, projet, materiau, description, panier_json, photos, token)
             VALUES (:client_id, :prenom, :nom, :email, :phone, :projet, :materiau, :description, :panier_json, :photos, :token)',
            [
                'client_id'   => $idClient !== null && $idClient > 0 ? $idClient : null,
                'prenom'      => $prenom,
                'nom'         => $nom,
                'email'       => $email,
                'phone'       => $phone,
                'projet'      => $projet,
                'materiau'    => $materiau,
                'description' => $description,
                'panier_json' => $panierJson,
                'photos'      => $photosJson,
                // Jeton de téléchargement du PDF : 32 caractères aléatoires
                'token'       => bin2hex(random_bytes(16)),
            ]
        );
        return $stmt === null ? null : (int) self::$pdoCnxBase->lastInsertId();
    }

    /**
     * Nombre de demandes de devis encore au statut « nouveau ».
     *
     * Sert de pastille dans le menu du back-office : l'artisan voit tout de
     * suite qu'une demande attend une réponse.
     */
    public static function getNbDevisNouveaux(): int
    {
        return (int) self::recupererValeur("SELECT COUNT(*) FROM devis WHERE status = 'nouveau'");
    }

    /**
     * Change le statut d'une demande de devis.
     *
     * @param int    $idDevis
     * @param string $statut nouveau|contacte|visite|accepte|refuse
     */
    public static function modifierStatutDevis(int $idDevis, string $statut): bool
    {
        $statutsAutorises = ['nouveau', 'contacte', 'visite', 'accepte', 'refuse'];
        if (!in_array($statut, $statutsAutorises, true)) {
            return false;
        }
        return self::executer(
            'UPDATE devis SET status = :statut WHERE id = :idDevis',
            ['statut' => $statut, 'idDevis' => $idDevis]
        ) !== null;
    }

    #endregion

    #region Panier client

    /*
     * Le panier est conservé en session pour tous les visiteurs. Pour un
     * client connecté, il est également enregistré en base : il est ainsi
     * retrouvé après une déconnexion ou sur un autre navigateur.
     */

    /**
     * Lignes du panier enregistré pour un compte client.
     *
     * @return array<int, object{idProduit:int, quantite:int}>
     */
    public static function getPanierClient(int $idClient): array
    {
        return self::recupererTout(
            'SELECT idProduit, quantite FROM panier_client WHERE idClient = :idClient ORDER BY idProduit',
            ['idClient' => $idClient]
        );
    }

    /**
     * Remplace le panier enregistré d'un compte client.
     *
     * @param array<int, array<string, mixed>> $items Lignes du panier (id, qty)
     */
    public static function enregistrerPanierClient(int $idClient, array $items): bool
    {
        if (!self::connexionOK()) {
            return false;
        }

        try {
            self::$pdoCnxBase->beginTransaction();

            self::executer(
                'DELETE FROM panier_client WHERE idClient = :idClient',
                ['idClient' => $idClient]
            );

            foreach ($items as $item) {
                $idProduit = (int) ($item['id'] ?? 0);
                $quantite  = (int) ($item['qty'] ?? 0);

                if ($idProduit <= 0 || $quantite <= 0) {
                    continue;
                }

                self::executer(
                    'INSERT INTO panier_client (idClient, idProduit, quantite)
                     VALUES (:idClient, :idProduit, :quantite)',
                    [
                        'idClient'  => $idClient,
                        'idProduit' => $idProduit,
                        'quantite'  => min(Panier::QUANTITE_MAX, $quantite),
                    ]
                );
            }

            self::$pdoCnxBase->commit();
            return true;
        } catch (Throwable $e) {
            self::$pdoCnxBase->rollBack();
            error_log('[Panier] Enregistrement impossible : ' . $e->getMessage());
            return false;
        }
    }

    #endregion

    #region Statistiques

    /**
     * Compteurs du tableau de bord.
     *
     * Calculés par la procédure stockée sp_stats_boutique_v2.
     *
     * @return object{nbProduits:int, nbCategories:int, nbRealisations:int, nbDevis:int}
     */
    public static function getStatistiques(): object
    {
        $stats = self::recupererUn('CALL sp_stats_boutique_v2()');

        return (object) [
            'nbProduits'     => (int) ($stats->nbProduits ?? 0),
            'nbCategories'   => (int) ($stats->nbCategories ?? 0),
            'nbRealisations' => (int) ($stats->nbRealisations ?? 0),
            'nbDevis'        => (int) ($stats->nbDevis ?? 0),
        ];
    }

    /**
     * Compteurs des demandes de devis, calculés en SQL.
     *
     * Un seul GROUP BY pour la répartition, une seule requête pour le mois
     * en cours et le précédent : le tableau de bord reste rapide même avec
     * plusieurs milliers de demandes.
     *
     * @return array<string, mixed>
     */
    public static function getCompteursDevis(): array
    {
        $parStatut = ['nouveau' => 0, 'contacte' => 0, 'visite' => 0, 'accepte' => 0, 'refuse' => 0];

        foreach (self::recupererTout('SELECT status, COUNT(*) AS nb FROM devis GROUP BY status') as $ligne) {
            $cle = (string) ($ligne->status ?? '');
            if (array_key_exists($cle, $parStatut)) {
                $parStatut[$cle] = (int) $ligne->nb;
            }
        }

        $mois = self::recupererUn(
            "SELECT
                COALESCE(SUM(created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')), 0) AS ceMois,
                COALESCE(SUM(created_at >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01')
                         AND created_at < DATE_FORMAT(CURDATE(), '%Y-%m-01')), 0) AS moisPrecedent
               FROM devis"
        );

        $total    = array_sum($parStatut);
        $aTraiter = $parStatut['nouveau'];

        return [
            'parStatut'       => $parStatut,
            'total'           => $total,
            'aTraiter'        => $aTraiter,
            'enCours'         => $parStatut['contacte'] + $parStatut['visite'],
            'acceptes'        => $parStatut['accepte'],
            'refuses'         => $parStatut['refuse'],
            'ceMois'          => (int) ($mois->ceMois ?? 0),
            'moisPrecedent'   => (int) ($mois->moisPrecedent ?? 0),
            'tauxTraitement'  => $total > 0 ? (int) round((($total - $aTraiter) / $total) * 100) : 0,
            'tauxAcceptation' => $total > 0 ? (int) round(($parStatut['accepte'] / $total) * 100) : 0,
        ];
    }

    /**
     * Nombre de demandes par mois sur les N derniers mois (SQL + complétion).
     *
     * @return array<int, array{mois:string, libelle:string, nb:int}>
     */
    public static function getEvolutionMensuelle(int $nbMois = 6): array
    {
        $nbMois = max(1, min(12, $nbMois));
        $debut  = (new DateTimeImmutable('first day of -' . ($nbMois - 1) . ' month'))->format('Y-m-d');

        $resultats = self::recupererTout(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS mois, COUNT(*) AS nb
               FROM devis
              WHERE created_at >= :debut
              GROUP BY mois
              ORDER BY mois",
            ['debut' => $debut]
        );

        $parMois = [];
        foreach ($resultats as $ligne) {
            $parMois[(string) $ligne->mois] = (int) $ligne->nb;
        }

        $moisFr  = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        $serie   = [];
        $curseur = new DateTimeImmutable($debut);

        for ($i = 0; $i < $nbMois; $i++) {
            $cle     = $curseur->format('Y-m');
            $serie[] = [
                'mois'    => $cle,
                'libelle' => $moisFr[(int) $curseur->format('n')],
                'nb'      => $parMois[$cle] ?? 0,
            ];
            $curseur = $curseur->modify('+1 month');
        }

        return $serie;
    }

    /**
     * Menuiseries les plus demandées, d'après le panier joint aux demandes.
     *
     * Le panier est stocké en JSON : le décodage se fait en PHP plutôt qu'en
     * JSON_TABLE pour rester compatible avec MariaDB (hébergement mutualisé).
     *
     * @return array<string, int> nom du produit => quantité demandée
     */
    public static function getProduitsLesPlusDemandes(int $limite = 5): array
    {
        $compteur = [];

        foreach (self::recupererTout('SELECT panier_json FROM devis') as $ligne) {
            $items = json_decode((string) ($ligne->panier_json ?? '[]'), true);

            foreach (is_array($items) ? $items : [] as $item) {
                $nom = trim((string) ($item['name'] ?? ''));
                if ($nom === '') {
                    continue;
                }
                $compteur[$nom] = ($compteur[$nom] ?? 0) + max(1, (int) ($item['qty'] ?? 1));
            }
        }

        arsort($compteur);

        return array_slice($compteur, 0, max(1, $limite), true);
    }

    #endregion
}
