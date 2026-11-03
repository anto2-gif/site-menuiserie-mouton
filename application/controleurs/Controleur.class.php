<?php

/**
 * Contrôleur de base : outils communs à tous les contrôleurs.
 *
 * Fournit la lecture des paramètres, les réponses JSON, les redirections,
 * les messages flash et la protection CSRF des formulaires.
 *
 * @author  Antonin Mouton
 * @version 2.0
 */
abstract class Controleur
{
    /** Clé de session qui stocke le jeton CSRF */
    private const CLE_CSRF = 'csrf_jeton';

    /** Clé de session des messages flash */
    private const CLE_FLASH = 'flash';

    /**
     * La requête courante est-elle un POST ?
     */
    protected function estPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /**
     * Lit un paramètre (POST prioritaire, puis GET).
     */
    protected function parametre(string $cle, mixed $defaut = null): mixed
    {
        if (isset($_POST[$cle])) {
            return is_string($_POST[$cle]) ? trim($_POST[$cle]) : $_POST[$cle];
        }
        if (isset($_GET[$cle])) {
            return is_string($_GET[$cle]) ? trim($_GET[$cle]) : $_GET[$cle];
        }
        return $defaut;
    }

    /**
     * Envoie une réponse JSON et termine le script.
     *
     * @param array<string, mixed> $donnees
     */
    protected function json(array $donnees, int $code = 200): never
    {
        if (!headers_sent()) {
            http_response_code($code);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Redirige vers une URL interne et termine le script.
     */
    protected function rediriger(string $url): never
    {
        if (!headers_sent()) {
            header('Location: ' . $url);
        }
        exit;
    }

    #region CSRF

    /**
     * Renvoie le jeton CSRF de la session (créé au besoin).
     */
    public static function jetonCsrf(): string
    {
        if (empty($_SESSION[self::CLE_CSRF])) {
            $_SESSION[self::CLE_CSRF] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CLE_CSRF];
    }

    /**
     * Champ caché à insérer dans chaque formulaire protégé.
     */
    public static function champCsrf(): string
    {
        return '<input type="hidden" name="csrf" value="' . htmlspecialchars(self::jetonCsrf(), ENT_QUOTES) . '">';
    }

    /**
     * Vérifie le jeton CSRF envoyé par le formulaire.
     */
    protected function csrfValide(): bool
    {
        $envoye = (string) ($_POST['csrf'] ?? '');
        $attendu = (string) ($_SESSION[self::CLE_CSRF] ?? '');
        return $envoye !== '' && $attendu !== '' && hash_equals($attendu, $envoye);
    }

    /**
     * Interrompt le traitement si le jeton CSRF est absent ou invalide.
     */
    protected function exigerCsrf(): void
    {
        if (!$this->csrfValide()) {
            $this->messageFlash('error', 'Votre session a expiré. Merci de recommencer.');
            $this->rediriger('index.php?controleur=Admin&action=index');
        }
    }

    #endregion

    #region Messages flash

    /**
     * Enregistre un message affiché à la requête suivante.
     *
     * @param string $type success|error|info
     */
    protected function messageFlash(string $type, string $texte): void
    {
        $_SESSION[self::CLE_FLASH][] = ['type' => $type, 'texte' => $texte];
    }

    /**
     * Récupère (et vide) les messages flash de la session.
     *
     * @return array<int, array{type:string, texte:string}>
     */
    public static function recupererFlashes(): array
    {
        $messages = $_SESSION[self::CLE_FLASH] ?? [];
        unset($_SESSION[self::CLE_FLASH]);
        return is_array($messages) ? $messages : [];
    }

    #endregion

    #region Erreurs

    /**
     * Affiche la page 404 avec le bon code HTTP.
     */
    protected function pageIntrouvable(string $message = ''): never
    {
        http_response_code(404);
        VariablesGlobales::$titrePage     = 'Page introuvable — Menuiserie Mouton';
        VariablesGlobales::$prefixeAncre  = 'index.php';
        VariablesGlobales::$codeErreur    = 404;
        VariablesGlobales::$titreErreur   = 'Page introuvable';
        VariablesGlobales::$lesCategories = GestionBoutique::getLesCategories();
        VariablesGlobales::$messageErreur = $message !== '' ? $message : 'La page demandée n\'existe pas ou plus.';
        require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
        require Chemins::VUES . 'v_erreur404.inc.php';
        require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
        exit;
    }

    #endregion
}
