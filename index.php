<?php

/**
 * Controleur frontal de l'application Menuiserie Mouton.
 *
 * Toutes les requetes passent par ce fichier unique :
 *   - site public   : index.php
 *                     index.php?controleur=Produit&action=afficher&categorie=Portes
 *   - panier (Ajax) : index.php?controleur=Panier&action=ajouter
 *   - devis  (Ajax) : index.php?controleur=Devis&action=envoyer
 *   - back-office   : index.php?controleur=Admin&action=index
 *
 * Les anciennes URL (index.php?action=admin&cas=..., index.php?action=api&...)
 * restent acceptees pour ne pas casser les liens deja diffuses.
 *
 * @author  Antonin Mouton
 * @version 2.0
 */

declare(strict_types=1);

/** Passer a true pour afficher les erreurs PHP pendant le developpement */
const MODE_DEBUG = false;

date_default_timezone_set('Europe/Paris');
mb_internal_encoding('UTF-8');

if (MODE_DEBUG) {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
error_reporting(E_ALL);

// Tous les chemins relatifs (Chemins::...) partent de la racine du site
chdir(__DIR__);

require_once __DIR__ . '/configs/chemins.class.php';

#region Session securisee

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,   // cookie inaccessible en JavaScript (protection XSS)
        'samesite' => 'Lax',  // limite les requetes inter-sites (protection CSRF)
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

ob_start();

#endregion

#region Chargement automatique des classes

/**
 * Charge une classe depuis les dossiers controleurs, modeles ou configs.
 */
spl_autoload_register(static function (string $classe): void {
    $dossiers = [Chemins::CONTROLEURS, Chemins::MODELES, Chemins::CONFIGS];
    foreach ($dossiers as $dossier) {
        $fichier = $dossier . $classe . '.class.php';
        if (is_file($fichier)) {
            require_once $fichier;
            return;
        }
    }
});

require_once Chemins::CONFIGS . 'mysql_config.class.php';
require_once Chemins::CONFIGS . 'variables_globales.class.php';

#endregion

#region Reconnexion automatique (cookie « rester connecte »)

if (!isset($_SESSION['utilisateur']) && !empty($_COOKIE[ControleurAdmin::COOKIE_SOUVENIR])) {
    $utilisateurSouvenir = GestionUtilisateur::utilisateurParJeton((string) $_COOKIE[ControleurAdmin::COOKIE_SOUVENIR]);
    if (GestionUtilisateur::estAdministrateur($utilisateurSouvenir)) {
        $_SESSION['utilisateur'] = [
            'id'          => (int) $utilisateurSouvenir->id,
            'identifiant' => (string) $utilisateurSouvenir->identifiant,
            'nom'         => (string) ($utilisateurSouvenir->nom ?? $utilisateurSouvenir->identifiant),
            'role'        => (string) $utilisateurSouvenir->role,
        ];
    }
}

#endregion

#region Routage

/**
 * Traduit les anciennes URL (action=admin&cas=...) vers le controleur Admin.
 */
function actionDepuisAncienCas(string $cas): string
{
    return [
        'afficherIndexAdmin'          => 'index',
        'afficherGestionProduits'     => 'produits',
        'afficherGestionCategories'   => 'categories',
        'afficherGestionRealisations' => 'realisations',
        'afficherGestionDevis'        => 'devis',
        'seDeconnecter'               => 'deconnexion',
    ][$cas] ?? $cas;
}

/**
 * Affiche la page d'erreur avec le code HTTP attendu.
 */
function afficherErreur(int $code, string $titre, string $message): never
{
    http_response_code($code);
    VariablesGlobales::$codeErreur    = $code;
    VariablesGlobales::$titreErreur   = $titre;
    VariablesGlobales::$messageErreur = $message;
    VariablesGlobales::$titrePage     = $titre . ' - Menuiserie Mouton';
    VariablesGlobales::$prefixeAncre  = 'index.php';
    VariablesGlobales::$lesCategories = GestionBoutique::getLesCategories();
    require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
    require Chemins::VUES . 'v_erreur404.inc.php';
    require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
    exit;
}

$controleurDemande = isset($_GET['controleur']) ? (string) $_GET['controleur'] : null;
$actionDemandee    = isset($_GET['action']) ? (string) $_GET['action'] : null;

// --- Anciennes URL du back-office : index.php?action=admin&cas=xxx ---
if ($controleurDemande === null && $actionDemandee === 'admin') {
    $controleurDemande = 'Admin';
    $actionDemandee    = actionDepuisAncienCas(isset($_GET['cas']) ? (string) $_GET['cas'] : 'index');
}

// --- Anciennes URL des API JSON : index.php?action=api&endpoint=xxx ---
if ($controleurDemande === null && $actionDemandee === 'api') {
    $endpoint = isset($_GET['endpoint']) ? (string) $_GET['endpoint'] : '';
    $controleurDemande = match ($endpoint) {
        'panier' => 'Panier',
        'devis'  => 'Devis',
        default  => '',
    };
    $actionDemandee = match ($endpoint) {
        'panier' => isset($_GET['panier_action']) ? (string) $_GET['panier_action'] : 'lister',
        'devis'  => 'envoyer',
        default  => '',
    };
}

try {
    // Page d'accueil
    if ($controleurDemande === null || $controleurDemande === '') {
        (new ControleurAccueil())->afficher();
        exit;
    }

    // Nom de controleur strictement alphabetique : empeche toute inclusion arbitraire
    if (preg_match('/^[A-Za-z]{3,40}$/', $controleurDemande) !== 1) {
        afficherErreur(404, 'Page introuvable', "L'adresse demandee n'est pas valide.");
    }

    $classeControleur  = 'Controleur' . ucfirst($controleurDemande);
    $fichierControleur = Chemins::CONTROLEURS . $classeControleur . '.class.php';

    if (!is_file($fichierControleur)) {
        afficherErreur(404, 'Page introuvable', "La page demandee n'existe pas ou plus.");
    }

    $objetControleur = new $classeControleur();
    $action = ($actionDemandee !== null && $actionDemandee !== '') ? $actionDemandee : 'afficher';

    // La methode doit exister ET etre publique (is_callable refuse protected/private)
    if (!is_callable([$objetControleur, $action])) {
        afficherErreur(404, 'Page introuvable', "Cette action n'existe pas.");
    }

    $objetControleur->$action();
} catch (Throwable $e) {
    error_log('[Erreur] ' . $e->getMessage() . ' dans ' . $e->getFile() . ':' . $e->getLine());

    if (MODE_DEBUG) {
        echo '<pre style="padding:20px;background:#111;color:#f66;font:13px/1.6 monospace;">';
        echo htmlspecialchars($e->getMessage() . "\n\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString());
        echo '</pre>';
        exit;
    }

    afficherErreur(500, 'Erreur interne', 'Une erreur inattendue est survenue. Merci de reessayer dans un instant.');
}

#endregion
