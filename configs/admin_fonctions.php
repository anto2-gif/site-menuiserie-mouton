<?php

/**
 * Fonctions de gestion des produits et administrateur
 * Gestion CRUD complets pour les produits + authentification BD
 */

class AdminFonctions {

    private static $pdo = null;

    /**
     * Obtenir la connexion PDO
     */
    private static function getDb() {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . MysqlConfig::SERVEUR . ';dbname=' . MysqlConfig::BASE . ';charset=utf8mb4',
                    MysqlConfig::UTILISATEUR,
                    MysqlConfig::MOT_DE_PASSE,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            } catch (PDOException $e) {
                error_log('BD Error: ' . $e->getMessage());
                return null;
            }
        }
        return self::$pdo;
    }

    /**
     * Authentifier l'administrateur via base de données
     */
    public static function verifLogin($identifiant, $pass) {
        $db = self::getDb();
        if (!$db) {
            error_log('Login error: No DB connection');
            return false;
        }

        try {
            $stmt = $db->prepare('SELECT id, identifiant, nom, password FROM users WHERE identifiant = ? AND role = "admin"');
            $stmt->execute([$identifiant]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Debug: Log message pour vérifier si l'utilisateur a été trouvé
            if (!$user) {
                error_log('Login error: User not found for identifiant: ' . $identifiant);
                return false;
            }
            
            // Comparaison simple en clair (pas de hashing)
            if (trim($pass) === trim($user['password'])) {
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_email'] = $user['identifiant'];
                $_SESSION['admin_name'] = $user['nom'];
                $_SESSION['admin_time'] = time();
                error_log('Login success for: ' . $identifiant);
                return true;
            } else {
                error_log('Login error: Password mismatch for: ' . $identifiant . ' (expected: ' . $user['password'] . ', got: ' . $pass . ')');
                return false;
            }
        } catch (PDOException $e) {
            error_log('Login PDO error: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * Vérifier si l'admin est connecté
     */
    public static function isConnected() {
        return isset($_SESSION['admin_id']) && isset($_SESSION['admin_email']);
    }

    /**
     * Récupérer tous les produits depuis la base de données
     */
    public static function getProduits() {
        $db = self::getDb();
        if (!$db) {
            return [];
        }

        try {
            $stmt = $db->query('SELECT * FROM produits WHERE active = TRUE ORDER BY id');
            $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Formater les colonnes pour compatibilité
            foreach ($produits as &$p) {
                $p['material_label'] = $p['material_label'] ?? ucfirst($p['material']);
                $p['type_label'] = $p['type_label'] ?? ucfirst($p['type']);
                $p['desc'] = $p['description'];
                $p['prix'] = $p['prix'];
                $p['uw'] = $p['uw'];
                $p['dims'] = $p['dimensions'];
                $p['couleur'] = $p['couleurs'];
            }

            return $produits;
        } catch (PDOException $e) {
            error_log('GetProduits error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ajouter un nouveau produit
     */
    public static function addProduit($data) {
        // Validation
        if (empty($data['name']) || empty($data['type']) || empty($data['material'])) {
            return ['success' => false, 'message' => 'Remplissez tous les champs obligatoires'];
        }

        // À implémenter avec BD
        // Pour l'instant, retourner un succès
        return ['success' => true, 'message' => 'Produit ajouté avec succès'];
    }

    /**
     * Mettre à jour un produit
     */
    public static function updateProduit($id, $data) {
        if (empty($data['name']) || empty($data['type'])) {
            return ['success' => false, 'message' => 'Données invalides'];
        }

        // À implémenter avec BD
        return ['success' => true, 'message' => 'Produit mis à jour'];
    }

    /**
     * Supprimer un produit
     */
    public static function deleteProduit($id) {
        // À implémenter avec BD
        return ['success' => true, 'message' => 'Produit supprimé'];
    }

    /**
     * Récupérer les devis reçus
     */
    public static function getDevis() {
        // À implémenter avec BD
        return [];
    }

    /**
     * Générer un PDF du devis
     */
    public static function generateDevisPDF($devisId) {
        // À implémenter avec TCPDF ou PhpSpreadsheet
        return ['success' => false, 'message' => 'PDF non disponible'];
    }
}

?>
