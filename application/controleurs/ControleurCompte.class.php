<?php

/**
 * Contrôleur de l'espace client.
 *
 * Permet de créer un compte, de se connecter et de se déconnecter. La
 * validation du panier (envoi de la demande de devis) est réservée aux
 * clients connectés : ControleurDevis vérifie la session avant d'enregistrer.
 *
 * URL type : index.php?controleur=Compte&action=connexion
 */
class ControleurCompte extends Controleur
{
    /** Clé de session du client connecté */
    public const SESSION_CLIENT = 'client';

    /** Nombre d'essais de connexion autorisés avant temporisation */
    private const TENTATIVES_MAX = 5;

    /** Fenêtre d'observation des tentatives, en secondes (15 minutes) */
    private const TENTATIVES_FENETRE = 900;

    #region Affichage

    /**
     * Espace personnel du client connecté.
     */
    public function afficher(): void
    {
        if (!$this->estConnecte()) {
            $this->rediriger('index.php?controleur=Compte&action=connexion');
        }

        $this->afficherVue('compte');
    }

    /**
     * Formulaire de connexion.
     */
    public function connexion(): void
    {
        if ($this->estConnecte()) {
            $this->rediriger('index.php?controleur=Compte&action=afficher');
        }

        $this->afficherVue('connexion');
    }

    /**
     * Formulaire de création de compte.
     */
    public function inscription(): void
    {
        if ($this->estConnecte()) {
            $this->rediriger('index.php?controleur=Compte&action=afficher');
        }

        $this->afficherVue('inscription');
    }

    #endregion

    #region Connexion

    /**
     * Vérifie les identifiants envoyés par le formulaire de connexion.
     */
    public function verifierConnexion(): void
    {
        if (!$this->estPost() || !$this->csrfValide()) {
            $this->afficherVue('connexion', 'Votre session a expiré. Merci de recommencer.');
        }

        $identifiant = (string) $this->parametre('identifiant', '');
        $motDePasse  = (string) ($_POST['mot_de_passe'] ?? '');
        $valeurs     = ['identifiant' => $identifiant];

        if ($identifiant === '' || $motDePasse === '') {
            $this->afficherVue(
                'connexion',
                'Merci de renseigner votre pseudo et votre mot de passe.',
                $valeurs
            );
        }

        $cle     = $this->cleTentatives($identifiant);
        $attente = $this->attenteRestante($cle);

        if ($attente > 0) {
            $minutes = (int) ceil($attente / 60);
            $this->afficherVue(
                'connexion',
                'Trop de tentatives de connexion. Merci de réessayer dans '
                . $minutes . ' minute' . ($minutes > 1 ? 's' : '') . '.',
                $valeurs
            );
        }

        $utilisateur = GestionUtilisateur::verifierIdentifiantsClient($identifiant, $motDePasse);

        if ($utilisateur === null) {
            $this->enregistrerEchec($cle);
            $restantes = max(0, self::TENTATIVES_MAX - count($this->echecsRecents($cle)));

            $this->afficherVue(
                'connexion',
                'Pseudo ou mot de passe incorrect.'
                . ($restantes > 0
                    ? ' Il reste ' . $restantes . ' tentative' . ($restantes > 1 ? 's' : '') . '.'
                    : ' Connexion suspendue quelques minutes.'),
                $valeurs
            );
        }

        $this->reinitialiserTentatives($cle);
        $this->ouvrirSession($utilisateur);

        $this->messageFlash(
            'success',
            'Connexion réussie. Bonjour ' . $this->prenomAffiche() . ' !'
        );
        $this->rediriger($this->retour());
    }

    /**
     * Déconnecte le client (le panier de la session est conservé).
     */
    public function deconnexion(): void
    {
        unset($_SESSION[self::SESSION_CLIENT]);
        session_regenerate_id(true);

        $this->rediriger('index.php');
    }

    #endregion

    #region Inscription

    /**
     * Crée le compte client après validation des champs.
     */
    public function enregistrer(): void
    {
        if (!$this->estPost() || !$this->csrfValide()) {
            $this->afficherVue('inscription', 'Votre session a expiré. Merci de recommencer.');
        }

        $identifiant = (string) $this->parametre('identifiant', '');
        $prenom      = (string) $this->parametre('prenom', '');
        $nom         = (string) $this->parametre('nom', '');
        $email       = (string) $this->parametre('email', '');
        $motDePasse  = (string) ($_POST['mot_de_passe'] ?? '');
        $confirmation = (string) ($_POST['confirmation'] ?? '');

        $valeurs = [
            'identifiant' => $identifiant,
            'prenom'      => $prenom,
            'nom'         => $nom,
            'email'       => $email,
        ];

        $erreurs = $this->validerInscription(
            $identifiant,
            $prenom,
            $nom,
            $email,
            $motDePasse,
            $confirmation
        );

        if ($erreurs !== []) {
            $this->afficherVue('inscription', implode(' ', $erreurs), $valeurs);
        }

        $idClient = GestionUtilisateur::creerClient($identifiant, $prenom, $nom, $email, $motDePasse);

        if ($idClient === null) {
            $this->afficherVue(
                'inscription',
                'Ce compte n\'a pas pu être créé : le pseudo ou l\'adresse e-mail est déjà utilisé.',
                $valeurs
            );
        }

        $utilisateur = (object) [
            'id'          => $idClient,
            'identifiant' => $identifiant,
            'prenom'      => $prenom,
            'nom'         => $nom,
            'email'       => $email,
            'role'        => 'user',
        ];

        $this->ouvrirSession($utilisateur);
        $this->messageFlash('success', 'Votre compte client est créé. Bienvenue ' . $prenom . ' !');
        $this->rediriger($this->retour());
    }

    /**
     * Contrôles serveur du formulaire d'inscription.
     *
     * @return array<int, string> Messages d'erreur
     */
    private function validerInscription(
        string $identifiant,
        string $prenom,
        string $nom,
        string $email,
        string $motDePasse,
        string $confirmation
    ): array {
        $erreurs = [];

        if (preg_match('/^[A-Za-z0-9_-]{3,20}$/', $identifiant) !== 1) {
            $erreurs[] = 'Le pseudo doit contenir de 3 à 20 caractères (lettres, chiffres, tiret ou souligné).';
        } elseif (GestionUtilisateur::pseudoExiste($identifiant)) {
            $erreurs[] = 'Ce pseudo est déjà utilisé. Merci d\'en choisir un autre.';
        }

        if (mb_strlen($prenom) < 2) {
            $erreurs[] = 'Le prénom est obligatoire.';
        }
        if (mb_strlen($nom) < 2) {
            $erreurs[] = 'Le nom est obligatoire.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'L\'adresse e-mail est invalide.';
        } elseif (GestionUtilisateur::emailExiste($email)) {
            $erreurs[] = 'Cette adresse e-mail est déjà rattachée à un compte.';
        }

        if (mb_strlen($motDePasse) < 8) {
            $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($motDePasse !== $confirmation) {
            $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
        }

        return $erreurs;
    }

    #endregion

    #region Vérification Ajax du pseudo

    /**
     * Indique en JSON si un pseudo est disponible.
     *
     * URL : index.php?controleur=Compte&action=pseudo&pseudo=antonin
     */
    public function pseudo(): void
    {
        $pseudo = (string) $this->parametre('pseudo', '');

        if (preg_match('/^[A-Za-z0-9_-]{3,20}$/', $pseudo) !== 1) {
            $this->json([
                'success'    => true,
                'pseudo'     => $pseudo,
                'disponible' => false,
                'message'    => '3 à 20 caractères : lettres, chiffres, tiret ou souligné.',
            ]);
        }

        $disponible = !GestionUtilisateur::pseudoExiste($pseudo);

        $this->json([
            'success'    => true,
            'pseudo'     => $pseudo,
            'disponible' => $disponible,
            'message'    => $disponible
                ? 'Ce pseudo est disponible.'
                : 'Ce pseudo est déjà utilisé.',
        ]);
    }

    #endregion

    #region Outils internes

    /**
     * Un client est-il connecté ?
     */
    private function estConnecte(): bool
    {
        return isset($_SESSION[self::SESSION_CLIENT]['id']);
    }

    /**
     * Ouvre la session client (l'identifiant de session est renouvelé pour
     * empêcher la fixation de session).
     */
    private function ouvrirSession(object $utilisateur): void
    {
        session_regenerate_id(true);

        $_SESSION[self::SESSION_CLIENT] = [
            'id'          => (int) $utilisateur->id,
            'identifiant' => (string) $utilisateur->identifiant,
            'prenom'      => (string) ($utilisateur->prenom ?? ''),
            'nom'         => (string) ($utilisateur->nom ?? ''),
            'email'       => (string) ($utilisateur->email ?? ''),
        ];

        // Le panier enregistré sur le compte est fusionné avec celui de la
        // session, puis réenregistré : le client retrouve ses articles après
        // une déconnexion ou sur un autre navigateur.
        $panier = new Panier();
        $panier->restaurerPourCompte((int) $utilisateur->id);
        $panier->sauvegarderPourCompte((int) $utilisateur->id);
    }

    /**
     * Prénom (ou pseudo) affiché dans les messages de bienvenue.
     */
    private function prenomAffiche(): string
    {
        $client = $_SESSION[self::SESSION_CLIENT] ?? [];

        return (string) (($client['prenom'] ?? '') !== '' ? $client['prenom'] : ($client['identifiant'] ?? ''));
    }

    /**
     * Adresse de retour après connexion ou inscription.
     *
     * Seules les URL internes au site sont acceptées (pas de redirection
     * vers un autre domaine).
     */
    private function retour(): string
    {
        $defaut = 'index.php?controleur=Compte&action=afficher';
        $retour = (string) $this->parametre('retour', '');

        if ($retour === '' || preg_match('/^index\.php(\?[A-Za-z0-9=&%._+#-]*)?$/', $retour) !== 1) {
            return $defaut;
        }

        return $retour;
    }

    /**
     * Affiche la vue du compte entourée de l'en-tête et du pied de page.
     *
     * @param string               $mode    connexion|inscription|compte
     * @param string               $erreur  Message d'erreur à afficher
     * @param array<string, mixed> $valeurs Valeurs à replacer dans le formulaire
     */
    private function afficherVue(string $mode, string $erreur = '', array $valeurs = []): never
    {
        http_response_code($erreur === '' ? 200 : 422);

        VariablesGlobales::$lesCategories   = GestionBoutique::getLesCategories();
        VariablesGlobales::$prefixeAncre    = 'index.php';
        VariablesGlobales::$pageActive      = 'compte';
        VariablesGlobales::$titrePage       = match ($mode) {
            'inscription' => 'Créer un compte client - Menuiserie Mouton',
            'compte'      => 'Mon compte client - Menuiserie Mouton',
            default       => 'Connexion client - Menuiserie Mouton',
        };
        VariablesGlobales::$descriptionPage = 'Créez votre compte client Menuiserie Mouton pour valider '
            . 'votre panier et envoyer votre demande de devis.';

        $modeVue    = $mode;
        $erreurVue  = $erreur;
        $valeursVue = $valeurs;
        $valeursVue['retour'] = $this->retour();
        $flashes    = self::recupererFlashes();

        require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
        require Chemins::VUES . 'v_compte.inc.php';
        require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
        exit;
    }

    /**
     * Clé de comptage des tentatives : pseudo saisi + adresse IP.
     */
    private function cleTentatives(string $identifiant): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');

        return mb_strtolower(trim($identifiant)) . '|' . $ip;
    }

    /**
     * Échecs encore compris dans la fenêtre d'observation.
     *
     * @return array<int, int> Horodatages des échecs retenus
     */
    private function echecsRecents(string $cle): array
    {
        $limite  = time() - self::TENTATIVES_FENETRE;
        $recents = [];

        foreach ((array) ($_SESSION['compte_echecs'][$cle] ?? []) as $horodatage) {
            if ((int) $horodatage > $limite) {
                $recents[] = (int) $horodatage;
            }
        }

        return $recents;
    }

    /**
     * Nombre de secondes restantes avant de pouvoir réessayer (0 = autorisé).
     */
    private function attenteRestante(string $cle): int
    {
        $echecs = $this->echecsRecents($cle);

        if (count($echecs) < self::TENTATIVES_MAX) {
            return 0;
        }

        return max(0, (int) max($echecs) + self::TENTATIVES_FENETRE - time());
    }

    /**
     * Enregistre un échec de connexion (seuls les derniers sont conservés).
     */
    private function enregistrerEchec(string $cle): void
    {
        $echecs   = $this->echecsRecents($cle);
        $echecs[] = time();

        $_SESSION['compte_echecs'][$cle] = array_slice($echecs, -self::TENTATIVES_MAX);
    }

    /**
     * Efface le compteur après une connexion réussie.
     */
    private function reinitialiserTentatives(string $cle): void
    {
        unset($_SESSION['compte_echecs'][$cle]);
    }

    #endregion
}
