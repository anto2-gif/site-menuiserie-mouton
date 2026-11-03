<?php


// Fonction pour récupérer un produit
function getProduct($id)
{
    try {
        // Essayer avec GestionBoutique d'abord
        $product = GestionBoutique::getProduitById($id);
        if ($product)
            return $product;
    } catch (Exception $e) {
        // Ignorer l'erreur et continuer
    }

    // Fallback : créer une connexion directe
    try {
        $pdo = new PDO(
            'mysql:host=' . MysqlConfig::SERVEUR . ';dbname=' . MysqlConfig::BASE . ';charset=utf8mb4',
            MysqlConfig::UTILISATEUR,
            MysqlConfig::MOT_DE_PASSE,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Essayer la nouvelle table uniquement
        $stmt = $pdo->prepare('SELECT * FROM produits WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
}

// Initialiser le panier en session si non existant
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$action = $_GET['action'] ?? null;

switch ($action) {

    // AJOUTER UN PRODUIT AU PANIER
    case 'ajouter':
        $data = json_decode(file_get_contents('php://input'), true);
        $productId = intval($data['id'] ?? 0);
        $qty = intval($data['qty'] ?? 1);

        if ($productId <= 0 || $qty <= 0) {
            echo json_encode(['success' => false, 'message' => 'Données invalides']);
            break;
        }

        // Récupérer le produit depuis la DB
        $product = getProduct($productId);

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Produit non trouvé']);
            break;
        }

        // Normaliser les données du produit (gérer les deux schémas)
        $productForCart = [
            'id' => intval($product['id'] ?? $productId),
            'name' => $product['name'] ?? $product['nom'] ?? 'Produit',
            'prix' => $product['prix'] ?? '0 €',
            'qty' => $qty,
            'type' => $product['type'] ?? 'N/A',
            'material' => $product['material'] ?? 'N/A'
        ];

        // Ajouter ou mettre à jour au panier
        $found = false;
        foreach ($_SESSION['panier'] as &$item) {
            if ($item['id'] == $productForCart['id']) {
                $item['qty'] += $qty;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $_SESSION['panier'][] = $productForCart;
        }

        echo json_encode([
            'success' => true,
            'message' => $productForCart['name'] . ' ajouté au panier',
            'count' => count($_SESSION['panier']),
            'panier' => array_values($_SESSION['panier'])
        ]);
        break;

    // RETIRER UN PRODUIT DU PANIER
    case 'retirer':
        $data = json_decode(file_get_contents('php://input'), true);
        $productId = intval($data['id'] ?? 0);

        $_SESSION['panier'] = array_filter($_SESSION['panier'], function ($item) use ($productId) {
            return $item['id'] != $productId;
        });

        echo json_encode([
            'success' => true,
            'message' => 'Produit retiré',
            'count' => count($_SESSION['panier']),
            'panier' => array_values($_SESSION['panier'])
        ]);
        break;

    // METTRE À JOUR LA QUANTITÉ
    case 'updateQty':
        $data = json_decode(file_get_contents('php://input'), true);
        $productId = intval($data['id'] ?? 0);
        $qty = intval($data['qty'] ?? 1);

        if ($qty <= 0) {
            // Supprimer si qté = 0
            $_SESSION['panier'] = array_filter($_SESSION['panier'], function ($item) use ($productId) {
                return $item['id'] != $productId;
            });
        } else {
            foreach ($_SESSION['panier'] as &$item) {
                if ($item['id'] == $productId) {
                    $item['qty'] = $qty;
                    break;
                }
            }
        }

        echo json_encode([
            'success' => true,
            'count' => count($_SESSION['panier']),
            'panier' => array_values($_SESSION['panier'])
        ]);
        break;

    // VIDER LE PANIER
    case 'vider':
        $_SESSION['panier'] = [];
        echo json_encode([
            'success' => true,
            'message' => 'Panier vidé',
            'count' => 0,
            'panier' => []
        ]);
        break;

    // RÉCUPÉRER LE CONTENU DU PANIER
    case 'get':
        echo json_encode([
            'success' => true,
            'count' => count($_SESSION['panier']),
            'panier' => array_values($_SESSION['panier'])
        ]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action inconnue']);
}
