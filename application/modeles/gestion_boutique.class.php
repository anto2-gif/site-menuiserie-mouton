<?php
// require_once '../../configs/mysql_config.class.php';

#region Champs static
class GestionBoutique
{
    /**
     * Objet de la classe PDO
     * @var PDO
     */
    private static $pdoCnxBase = null;
    /**
     * Objet de la classe PDOStatement
     * @var PDOStatement
     */
    private static $pdoStResults = null;

    private static $requete = ""; //texte de la requête

    private static $resultat = null;//résultat de la requête
 #endregion

#region Méthodes static
    /**
     * Permet de se connecter à la base de données
     */
    public static function seConnecter()
    {
        if (self::$pdoCnxBase instanceof PDO) {
            return true;
        }

        $basesPossibles = array_values(array_unique([
            MysqlConfig::BASE,
            strtolower(MysqlConfig::BASE),
            ucfirst(strtolower(MysqlConfig::BASE))
        ]));

        $dernierErreur = null;

        foreach ($basesPossibles as $base) {
            try {
                self::$pdoCnxBase = new PDO(
                    'mysql:host=' . MysqlConfig::SERVEUR . ';dbname=' . $base . ';charset=utf8mb4',
                    MysqlConfig::UTILISATEUR,
                    MysqlConfig::MOT_DE_PASSE
                );
                self::$pdoCnxBase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdoCnxBase->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
                return true;
            } catch (PDOException $e) {
                self::$pdoCnxBase = null;
                $dernierErreur = $e;
            }
        }

        if ($dernierErreur !== null) {
            echo 'Erreur : ' . $dernierErreur->getMessage() . '<br />';
            echo 'Code : ' . $dernierErreur->getCode();
        }

        return false;
    }

    private static function connexionOK()
    {
        return self::seConnecter() && self::$pdoCnxBase instanceof PDO;
    }

    public static function getLesCategories()
    {
        if (!self::connexionOK()) {
            return [];
        }

        self::$requete = "SELECT * FROM categorie";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetchAll();
        self::$pdoStResults->closeCursor();
        return self::$resultat;
    }

    public static function getLesProduits()
    {
        if (!self::connexionOK()) {
            return [];
        }

        self::$requete = "SELECT p.*, c.libelle FROM produits p LEFT JOIN categorie c ON p.categorie_id = c.id WHERE p.active = TRUE ORDER BY p.id";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetchAll(PDO::FETCH_ASSOC);
        self::$pdoStResults->closeCursor();
        return self::$resultat;
    }

    public static function getLesTuplesByTable($table)
    {
        // Sécurité : liste blanche des tables autorisées
        $tablesAutorisees = ['categorie', 'produit', 'client', 'users'];
        if (!in_array($table, $tablesAutorisees)) {
            return [];
        }
        if (!self::connexionOK()) {
            return [];
        }
        // Les noms de tables ne peuvent PAS être des paramètres PDO, on construit la requête directement
        self::$requete = "SELECT * FROM " . $table;
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetchAll();
        self::$pdoStResults->closeCursor();
        return self::$resultat;
    }

    public static function getLesProduitsByCategorie($libelleCategorie)
    {
        if (!self::connexionOK()) {
            return [];
        }

        self::$requete = "SELECT * FROM produits P,Categorie C where P.idCategorie = C.id
 AND libelle = :libCateg";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('libCateg', $libelleCategorie);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetchAll();
        self::$pdoStResults->closeCursor();
        return self::$resultat;
    }

    public static function getProduitById($idProduit)
    {
        if (!self::connexionOK()) {
            return null;
        }

        self::$requete = "SELECT * FROM produits where id = :idProduit";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('idProduit', $idProduit);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetch();
        self::$pdoStResults->closeCursor();
        return self::$resultat;
    }

    public static function getNbProduits()
    {
        if (!self::connexionOK()) {
            return 0;
        }

        self::$requete = "SELECT Count(*) AS nbProduits FROM produits";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetch();
        self::$pdoStResults->closeCursor();
        return self::$resultat->nbProduits;
    }

    public static function getNbCategories()
    {
        if (!self::connexionOK()) {
            return 0;
        }

        self::$requete = "SELECT Count(*) AS nbCategories FROM Categorie";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetch();
        self::$pdoStResults->closeCursor();
        return self::$resultat->nbCategories;
    }

    /**
     * Ajoute une ligne dans la table Catégorie
     * @param type $libelleCateg Libellé de la Catégorie
     */
    public static function ajouterCategorie($libelleCateg)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "insert into Categorie(libelle) values(:libelle)";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('libelle', $libelleCateg);
        return self::$pdoStResults->execute();
    }

    /**
     * Modifie le libellé d'une catégorie
     * @param type $libelleCateg Nouveau libellé
     * @param type $idCateg      ID de la catégorie à modifier
     */
    public static function modifierCategorie($libelleCateg, $idCateg)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "UPDATE Categorie SET libelle = :libelle WHERE id = :idCateg";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('libelle', $libelleCateg);
        self::$pdoStResults->bindValue('idCateg', $idCateg);
        return self::$pdoStResults->execute();
    }

    /**
     * Supprime une catégorie
     * @param type $idCateg ID de la catégorie à supprimer
     */
    public static function supprimerCategorie($idCateg)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "DELETE FROM Categorie WHERE id = :idCateg";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('idCateg', $idCateg);
        return self::$pdoStResults->execute();
    }

    /**
     * Ajoute une ligne dans la table Produit
     * @param type $nomProduit Nom du Produit
     */
    /**
     * Ajoute un produit complet dans la table Produit
     */
    public static function ajouterProduit($nomProduit, $descProduit, $prixProduit, $imageProduit, $idCateg, $type, $material, $uw, $dimensions, $couleurs)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "INSERT INTO produits (name, description, prix, image, type, material, uw, dimensions, couleurs, categorie_id) VALUES(:name, :description, :prix, :image, :type, :material, :uw, :dimensions, :couleurs, :categorie_id)";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('name', $nomProduit);
        self::$pdoStResults->bindValue('description', $descProduit);
        self::$pdoStResults->bindValue('prix', $prixProduit);
        self::$pdoStResults->bindValue('image', $imageProduit);
        self::$pdoStResults->bindValue('type', $type);
        self::$pdoStResults->bindValue('material', $material);
        self::$pdoStResults->bindValue('uw', $uw);
        self::$pdoStResults->bindValue('dimensions', $dimensions);
        self::$pdoStResults->bindValue('couleurs', $couleurs);
        self::$pdoStResults->bindValue('categorie_id', $idCateg);
        return self::$pdoStResults->execute();
    }

    /**
     * Modifie tous les champs d'un produit
     */
    public static function modifierProduit($nomProduit, $descProduit, $prixProduit, $imageProduit, $idCateg, $type, $material, $uw, $dimensions, $couleurs, $idProduit)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "UPDATE produits SET name = :name, description = :description, prix = :prix, image = :image, type = :type, material = :material, uw = :uw, dimensions = :dimensions, couleurs = :couleurs, categorie_id = :categorie_id WHERE id = :idProduit";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('name', $nomProduit);
        self::$pdoStResults->bindValue('description', $descProduit);
        self::$pdoStResults->bindValue('prix', $prixProduit);
        self::$pdoStResults->bindValue('image', $imageProduit);
        self::$pdoStResults->bindValue('type', $type);
        self::$pdoStResults->bindValue('material', $material);
        self::$pdoStResults->bindValue('uw', $uw);
        self::$pdoStResults->bindValue('dimensions', $dimensions);
        self::$pdoStResults->bindValue('couleurs', $couleurs);
        self::$pdoStResults->bindValue('categorie_id', $idCateg);
        self::$pdoStResults->bindValue('idProduit', $idProduit);
        return self::$pdoStResults->execute();
    }

    /**
     * Supprime un produit par son ID
     */
    public static function supprimerProduit($idProduit)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "DELETE FROM produits WHERE id = :idProduit";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('idProduit', $idProduit);
        return self::$pdoStResults->execute();
    }

    /**
     * Récupère les devis envoyés via le formulaire de contact
     * @return array
     */
    public static function getLesDevis()
    {
        if (!self::connexionOK()) {
            return [];
        }

        self::$requete = "SELECT * FROM devis ORDER BY created_at DESC";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetchAll();
        self::$pdoStResults->closeCursor();
        return self::$resultat;
    }

    /**
     * Enregistre un devis dans la base de données
     * @param string $prenom
     * @param string $nom
     * @param string $email
     * @param string $phone
     * @param string $projet
     * @param string $materiau
     * @param string $description
     * @param string $panierJson
     * @return bool
     */
    public static function ajouterDevis($prenom, $nom, $email, $phone, $projet, $materiau, $description, $panierJson)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "INSERT INTO devis (prenom, nom, email, phone, projet, materiau, description, panier_json) VALUES (:prenom, :nom, :email, :phone, :projet, :materiau, :description, :panier_json)";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('prenom', $prenom);
        self::$pdoStResults->bindValue('nom', $nom);
        self::$pdoStResults->bindValue('email', $email);
        self::$pdoStResults->bindValue('phone', $phone);
        self::$pdoStResults->bindValue('projet', $projet);
        self::$pdoStResults->bindValue('materiau', $materiau);
        self::$pdoStResults->bindValue('description', $description);
        self::$pdoStResults->bindValue('panier_json', $panierJson);
        return self::$pdoStResults->execute();
    }

    /**
     * Récupère les réalisations enregistrées
     * @return array
     */
    public static function getLesRealisations()
    {
        if (!self::connexionOK()) {
            return [];
        }

        self::$requete = "SELECT * FROM realisations ORDER BY annee DESC, id DESC";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetchAll();
        self::$pdoStResults->closeCursor();
        return self::$resultat;
    }

    /**
     * Ajoute une réalisation dans la base
     */
    public static function ajouterRealisation($titre, $lieu, $annee, $materiau, $description, $image)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "INSERT INTO realisations (titre, lieu, annee, materiau, description, image) VALUES (:titre, :lieu, :annee, :materiau, :description, :image)";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('titre', $titre);
        self::$pdoStResults->bindValue('lieu', $lieu);
        self::$pdoStResults->bindValue('annee', $annee);
        self::$pdoStResults->bindValue('materiau', $materiau);
        self::$pdoStResults->bindValue('description', $description);
        self::$pdoStResults->bindValue('image', $image);
        return self::$pdoStResults->execute();
    }

    /**
     * Supprime une réalisation par son ID
     */
    public static function supprimerRealisation($idRealisation)
    {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "DELETE FROM realisations WHERE id = :idRealisation";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('idRealisation', $idRealisation);
        return self::$pdoStResults->execute();
    }

    /**
     * Vérifie si l'utilisateur est un administrateur présent dans la base
     * @param type $login Login de l'utilisateur
     * @param type $passe Passe de l'utilisateur
     * @return type Booléen
     */
    public static function isAdminOK($login, $passe) {
        if (!self::connexionOK()) {
            return false;
        }

        self::$requete = "SELECT * FROM users WHERE identifiant=:login AND role='admin'";
        self::$pdoStResults = self::$pdoCnxBase->prepare(self::$requete);
        self::$pdoStResults->bindValue('login', $login);
        self::$pdoStResults->execute();
        self::$resultat = self::$pdoStResults->fetch(PDO::FETCH_ASSOC);
        self::$pdoStResults->closeCursor();
        
        // Vérifier si l'utilisateur existe ET si le mot de passe correspond
        // Supporte password_hash() (bcrypt) ET sha1() (ancien hash, migration progressive)
        if (self::$resultat) {
            $hash = self::$resultat['password'];
            if (is_string($hash) && password_verify((string)$passe, $hash)) {
                return true; // Nouveau hash bcrypt
            }
            if (is_string($hash) && sha1((string)$passe) === $hash) {
                return true; // Ancien hash sha1 (compatibilité temporaire)
            }
        }
        return false;
    }
}

// Fin de classe GestionBoutique
#endregion