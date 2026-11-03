<?php
session_start(); // Démarrage de la session AVANT tout HTML

ob_start(); // Pour éviter erreur COOKIES

require_once 'configs/chemins.class.php';
require_once Chemins::CONFIGS . 'mysql_config.class.php';
require_once Chemins::MODELES . 'gestion_boutique.class.php';
require_once Chemins::CONFIGS . 'variables_globales.class.php';

// Route selon la requête
$action = $_GET['action'] ?? 'home';

// ===== GESTION DES APIS AJAX =====
if ($action === 'api') {
    $endpoint = $_GET['endpoint'] ?? '';
    header('Content-Type: application/json; charset=utf-8');

    switch ($endpoint) {
        case 'panier':
            require_once Chemins::LIBS . 'panier-api.php';
            exit;

        default:
            echo json_encode(['success' => false, 'message' => 'Endpoint inconnu']);
            exit;
    }
}

// ===== PAGE PUBLIQUE =====
if ($action === 'home' || $action === '') {
    require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
    require_once(Chemins::VUES . "v_accueil.inc.php");
    require_once(Chemins::VUES . "v_catalogue.inc.php");
    require_once(Chemins::VUES . "v_realisations.inc.php");
    require_once(Chemins::VUES . "v_avis.inc.php");
    require_once(Chemins::VUES . "v_contact.inc.php");
    require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
}

// ===== ESPACE ADMIN =====
elseif ($action === 'admin') {

    // Restaurer session depuis cookie
    if (isset($_COOKIE['login_admin']) && !isset($_SESSION['login_admin'])) {
        $_SESSION['login_admin'] = $_COOKIE['login_admin'];
    }

    $cas = $_GET['cas'] ?? 'afficherIndexAdmin';
    $error = '';
    $success = '';

    // Shortcut : helpers pour le layout admin
    $adminHead = fn() => require Chemins::VUES_ADMIN . 'v_admin_head.inc.php';
    $adminFoot = fn() => require Chemins::VUES_ADMIN . 'v_admin_foot.inc.php';

    // ─── Vérification connexion (POST) ───────────────────────────────────────
    if ($cas === 'verifierConnexion') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $passe = $_POST['passe'] ?? '';

            if (GestionBoutique::isAdminOK($login, $passe)) {
                $_SESSION['login_admin'] = $login;
                if (!empty($_POST['connexion_auto'])) {
                    setcookie('login_admin', $login, time() + 7 * 24 * 3600, '/', '', false, true);
                }
                header('Location: index.php?action=admin&cas=afficherIndexAdmin');
                exit;
            } else {
                $error = 'Identifiant ou mot de passe incorrect.';
                require Chemins::VUES_ADMIN . 'v_connexion.inc.php';
            }
        } else {
            header('Location: index.php?action=admin');
            exit;
        }
        exit;
    }

    // ─── Déconnexion ─────────────────────────────────────────────────────────
    if ($cas === 'seDeconnecter') {
        $_SESSION = [];
        session_destroy();
        setcookie('login_admin', '', time() - 3600, '/');
        header('Location: index.php');
        exit;
    }

    // ─── Garde : tous les autres cas nécessitent d'être connecté ─────────────
    if (!isset($_SESSION['login_admin'])) {
        require Chemins::VUES_ADMIN . 'v_connexion.inc.php';
        exit;
    }

    // ─── Chargement ControleurAdmin pour les actions CRUD ────────────────────
    require_once Chemins::CONTROLEURS . 'ControleurAdmin.class.php';

    switch ($cas) {

        // ── DASHBOARD ──────────────────────────────────────────────────────
        case 'afficherIndexAdmin':
            $adminHead();
            require Chemins::VUES_ADMIN . 'v_index_admin.inc.php';
            $adminFoot();
            break;

        // ── CATÉGORIES ─────────────────────────────────────────────────────
        case 'afficherGestionCategories':
            $adminHead();
            require Chemins::VUES_ADMIN . 'v_gestion_categories.inc.php';
            $adminFoot();
            break;

        case 'ajouterCategorie':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Location: index.php?action=admin&cas=afficherGestionCategories');
                exit;
            }
            $libelle = trim($_POST['libelleCateg'] ?? '');
            if ($libelle)
                GestionBoutique::ajouterCategorie($libelle);
            header('Location: index.php?action=admin&cas=afficherGestionCategories');
            exit;

        case 'modifierCategorie':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Location: index.php?action=admin&cas=afficherGestionCategories');
                exit;
            }
            $idCateg = (int) ($_POST['idCateg'] ?? 0);
            $libelle = trim($_POST['libelleCateg'] ?? '');
            if ($idCateg && $libelle)
                GestionBoutique::modifierCategorie($libelle, $idCateg);
            header('Location: index.php?action=admin&cas=afficherGestionCategories');
            exit;

        case 'supprimerCategorie':
            $idCateg = (int) ($_GET['idCateg'] ?? 0);
            if ($idCateg)
                GestionBoutique::supprimerCategorie($idCateg);
            header('Location: index.php?action=admin&cas=afficherGestionCategories');
            exit;

        // ── PRODUITS ───────────────────────────────────────────────────────
        case 'afficherGestionProduits':
            $adminHead();
            require Chemins::VUES_ADMIN . 'v_gestion_produits.inc.php';
            $adminFoot();
            break;

        case 'ajouterProduit':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Location: index.php?action=admin&cas=afficherGestionProduits');
                exit;
            }
            $nom = trim($_POST['nomProduit'] ?? '');
            $idC = (int) ($_POST['idCateg'] ?? 0);
            if ($nom && $idC) {
                GestionBoutique::ajouterProduit(
                    $nom,
                    trim($_POST['descProduit'] ?? ''),
                    trim($_POST['prixProduit'] ?? ''),
                    trim($_POST['imageProduit'] ?? ''),
                    $idC,
                    trim($_POST['type'] ?? ''),
                    trim($_POST['material'] ?? ''),
                    trim($_POST['uw'] ?? ''),
                    trim($_POST['dimensions'] ?? ''),
                    trim($_POST['couleurs'] ?? '')
                );
            }
            header('Location: index.php?action=admin&cas=afficherGestionProduits');
            exit;

        case 'modifierProduit':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Location: index.php?action=admin&cas=afficherGestionProduits');
                exit;
            }
            $idP = (int) ($_POST['idProduit'] ?? 0);
            $nom = trim($_POST['nomProduit'] ?? '');
            if ($idP && $nom) {
                GestionBoutique::modifierProduit(
                    $nom,
                    trim($_POST['descProduit'] ?? ''),
                    trim($_POST['prixProduit'] ?? ''),
                    trim($_POST['imageProduit'] ?? ''),
                    (int) ($_POST['idCateg'] ?? 0),
                    trim($_POST['type'] ?? ''),
                    trim($_POST['material'] ?? ''),
                    trim($_POST['uw'] ?? ''),
                    trim($_POST['dimensions'] ?? ''),
                    trim($_POST['couleurs'] ?? ''),
                    $idP
                );
            }
            header('Location: index.php?action=admin&cas=afficherGestionProduits');
            exit;

        case 'supprimerProduit':
            $idP = (int) ($_GET['idProduit'] ?? 0);
            if ($idP)
                GestionBoutique::supprimerProduit($idP);
            header('Location: index.php?action=admin&cas=afficherGestionProduits');
            exit;

        // ── RÉALISATIONS ───────────────────────────────────────────────────
        case 'afficherGestionRealisations':
            $lesRealisations = GestionBoutique::getLesRealisations();
            $adminHead();
            require Chemins::VUES_ADMIN . 'v_gestion_realisations.inc.php';
            $adminFoot();
            break;

        case 'ajouterRealisation':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Location: index.php?action=admin&cas=afficherGestionRealisations');
                exit;
            }
            $titre = trim($_POST['titre'] ?? '');
            if ($titre) {
                GestionBoutique::ajouterRealisation(
                    $titre,
                    trim($_POST['lieu'] ?? ''),
                    trim($_POST['annee'] ?? ''),
                    trim($_POST['materiau'] ?? ''),
                    trim($_POST['description'] ?? ''),
                    trim($_POST['image'] ?? '')
                );
            }
            header('Location: index.php?action=admin&cas=afficherGestionRealisations');
            exit;

        case 'supprimerRealisation':
            $idR = (int) ($_GET['idRealisation'] ?? 0);
            if ($idR)
                GestionBoutique::supprimerRealisation($idR);
            header('Location: index.php?action=admin&cas=afficherGestionRealisations');
            exit;

        // ── DEVIS ──────────────────────────────────────────────────────────
        case 'afficherGestionDevis':
            $lesDevis = GestionBoutique::getLesDevis();
            $adminHead();
            require Chemins::VUES_ADMIN . 'v_gestion_devis.inc.php';
            $adminFoot();
            break;

        // ── DÉFAUT ─────────────────────────────────────────────────────────
        default:
            header('Location: index.php?action=admin&cas=afficherIndexAdmin');
            exit;
    }
}
