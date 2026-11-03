<?php

/**
 * Contrôleur du back-office.
 *
 * Regroupe l'authentification (session + cookie sécurisé) et les opérations
 * d'ajout / modification / suppression sur les catégories, les produits, les
 * réalisations et les demandes de devis.
 *
 * Toutes les actions d'écriture sont protégées par :
 *   - un contrôle de session (rôle « admin »)
 *   - un jeton CSRF
 *   - la méthode HTTP POST
 *
 * URL type : index.php?controleur=Admin&action=produits
 */
class ControleurAdmin extends Controleur
{
    /** Nom du cookie de connexion automatique */
    public const COOKIE_SOUVENIR = 'mouton_souvenir';

    #region Authentification

    /**
     * Affiche le formulaire de connexion.
     */
    public function connexion(): void
    {
        if (isset($_SESSION['utilisateur'])) {
            $this->rediriger('index.php?controleur=Admin&action=index');
        }
        $this->afficherConnexion();
    }

    /**
     * Vérifie les identifiants envoyés.
     */
    public function verifierConnexion(): void
    {
        if (!$this->estPost()) {
            $this->rediriger('index.php?controleur=Admin&action=connexion');
        }

        if (!$this->csrfValide()) {
            $this->afficherConnexion('Votre session a expiré, merci de réessayer.');
        }

        $identifiant = (string) $this->parametre('login', '');
        $motDePasse  = (string) ($_POST['passe'] ?? '');

        if ($identifiant === '' || $motDePasse === '') {
            $this->afficherConnexion('Merci de renseigner votre identifiant et votre mot de passe.');
        }

        $utilisateur = GestionUtilisateur::verifierIdentifiants($identifiant, $motDePasse);

        // Cas 1 : identifiants incorrects
        if ($utilisateur === null) {
            $this->afficherConnexion('Identifiant ou mot de passe incorrect.');
        }

        // Cas 2 : compte valide mais sans les droits d'administration
        if (!GestionUtilisateur::estAdministrateur($utilisateur)) {
            $this->afficherConnexion('Ce compte n\'a pas les droits d\'administration.');
        }

        // Cas 3 : connexion acceptée
        session_regenerate_id(true);
        $_SESSION['utilisateur'] = [
            'id'          => (int) $utilisateur->id,
            'identifiant' => (string) $utilisateur->identifiant,
            'nom'         => (string) ($utilisateur->nom ?? $utilisateur->identifiant),
            'role'        => (string) $utilisateur->role,
        ];

        // Cookie « rester connecté » : jeton aléatoire vérifié en base
        if (isset($_POST['connexion_auto'])) {
            $jeton = GestionUtilisateur::creerJetonSouvenir((int) $utilisateur->id);
            if ($jeton !== null) {
                setcookie(self::COOKIE_SOUVENIR, $jeton, [
                    'expires'  => time() + GestionUtilisateur::DUREE_SOUVENIR,
                    'path'     => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
        }

        $this->messageFlash('success', 'Connexion réussie. Bienvenue ' . $_SESSION['utilisateur']['nom'] . ' !');
        $this->rediriger('index.php?controleur=Admin&action=index');
    }

    /**
     * Déconnecte l'administrateur (session + cookie).
     */
    public function deconnexion(): void
    {
        if (isset($_SESSION['utilisateur']['id'])) {
            GestionUtilisateur::supprimerJetonSouvenir((int) $_SESSION['utilisateur']['id']);
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        setcookie(self::COOKIE_SOUVENIR, '', time() - 3600, '/');

        $this->rediriger('index.php');
    }

    /**
     * Affiche la vue de connexion avec un éventuel message d'erreur.
     */
    private function afficherConnexion(string $erreur = ''): never
    {
        http_response_code($erreur === '' ? 200 : 401);
        $messageErreur = $erreur;
        require Chemins::VUES_ADMIN . 'v_connexion.inc.php';
        exit;
    }

    #endregion

    #region Tableau de bord

    /**
     * Tableau de bord : compteurs et dernières demandes de devis.
     */
    public function index(): void
    {
        $this->exigerAdministrateur();

        $this->rendre('v_index_admin.inc.php', 'Tableau de bord', 'index', [
            'stats'    => GestionBoutique::getStatistiques(),
            'derniers' => array_slice(GestionBoutique::getLesDevis(), 0, 5),
        ]);
    }

    #endregion

    #region Produits

    /**
     * Liste des produits + formulaire d'ajout + édition en ligne.
     */
    public function produits(): void
    {
        $this->exigerAdministrateur();

        $this->rendre('v_gestion_produits.inc.php', 'Produits', 'produits', [
            'produits'     => GestionBoutique::getLesProduits(),
            'categories'   => GestionBoutique::getLesCategories(),
            'referentiels' => GestionBoutique::getReferentielsProduit(),
        ]);
    }

    /**
     * Ajoute un produit.
     */
    public function ajouterProduit(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $nom = (string) $this->parametre('nomProduit', '');
        $idCateg = (int) $this->parametre('idCateg', 0);

        if ($nom === '' || $idCateg <= 0) {
            $this->messageFlash('error', 'Le nom du produit et sa catégorie sont obligatoires.');
            $this->rediriger('index.php?controleur=Admin&action=produits');
        }

        $id = GestionBoutique::ajouterProduit(
            $nom,
            (string) $this->parametre('descProduit', ''),
            (string) $this->parametre('prixProduit', ''),
            (string) $this->parametre('imageProduit', ''),
            $idCateg,
            (string) $this->parametre('type', 'fenetre'),
            (string) $this->parametre('material', 'bois'),
            (string) $this->parametre('uw', ''),
            (string) $this->parametre('dimensions', ''),
            (string) $this->parametre('couleurs', '')
        );

        $this->messageFlash(
            $id === null ? 'error' : 'success',
            $id === null ? 'Le produit n\'a pas pu être ajouté.' : 'Produit « ' . $nom . ' » ajouté.'
        );

        $this->rediriger('index.php?controleur=Admin&action=produits');
    }

    /**
     * Modifie un produit existant.
     */
    public function modifierProduit(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $id  = (int) $this->parametre('idProduit', 0);
        $nom = (string) $this->parametre('nomProduit', '');

        if ($id <= 0 || $nom === '') {
            $this->messageFlash('error', 'Données incomplètes : modification annulée.');
            $this->rediriger('index.php?controleur=Admin&action=produits');
        }

        $ok = GestionBoutique::modifierProduit(
            $id,
            $nom,
            (string) $this->parametre('descProduit', ''),
            (string) $this->parametre('prixProduit', ''),
            (string) $this->parametre('imageProduit', ''),
            (int) $this->parametre('idCateg', 0),
            (string) $this->parametre('type', 'fenetre'),
            (string) $this->parametre('material', 'bois'),
            (string) $this->parametre('uw', ''),
            (string) $this->parametre('dimensions', ''),
            (string) $this->parametre('couleurs', '')
        );

        $this->messageFlash(
            $ok ? 'success' : 'error',
            $ok ? 'Produit « ' . $nom . ' » modifié.' : 'La modification a échoué.'
        );

        $this->rediriger('index.php?controleur=Admin&action=produits');
    }

    /**
     * Supprime un produit.
     */
    public function supprimerProduit(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $id = (int) $this->parametre('idProduit', 0);
        if ($id <= 0) {
            $this->messageFlash('error', 'Produit introuvable.');
            $this->rediriger('index.php?controleur=Admin&action=produits');
        }

        $ok = GestionBoutique::supprimerProduit($id);
        $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Produit supprimé.' : 'Suppression impossible.');

        $this->rediriger('index.php?controleur=Admin&action=produits');
    }

    /**
     * Vérifie en Ajax si un nom de produit existe déjà.
     *
     * URL : index.php?controleur=Admin&action=verifierProduit&nom=Fenêtre%20Chêne
     */
    public function verifierProduit(): void
    {
        if (!$this->estAdministrateurConnecte()) {
            $this->json(['success' => false, 'message' => 'Session expirée.'], 401);
        }

        $nom = (string) $this->parametre('nom', '');
        $id  = (int) $this->parametre('saufId', 0);

        $existe = $nom !== '' && GestionBoutique::compterProduitsParNom($nom, $id) > 0;

        $this->json([
            'success' => true,
            'nom'     => $nom,
            'existe'  => $existe,
            'message' => $existe ? 'Un produit porte déjà ce nom.' : 'Ce nom est disponible.',
        ]);
    }

    #endregion

    #region Catégories

    /**
     * Liste et gestion des catégories.
     */
    public function categories(): void
    {
        $this->exigerAdministrateur();

        $this->rendre('v_gestion_categories.inc.php', 'Catégories', 'categories', [
            'categories' => GestionBoutique::getLesCategories(),
        ]);
    }

    /**
     * Ajoute une catégorie.
     */
    public function ajouterCategorie(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $libelle = (string) $this->parametre('libelleCateg', '');

        if ($libelle === '') {
            $this->messageFlash('error', 'Le libellé est obligatoire.');
        } elseif (GestionBoutique::getCategorieByLibelle($libelle) !== null) {
            $this->messageFlash('error', 'La catégorie « ' . $libelle . ' » existe déjà.');
        } else {
            $ok = GestionBoutique::ajouterCategorie($libelle);
            $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Catégorie ajoutée.' : 'Ajout impossible.');
        }

        $this->rediriger('index.php?controleur=Admin&action=categories');
    }

    /**
     * Renomme une catégorie.
     */
    public function modifierCategorie(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $id      = (int) $this->parametre('idCateg', 0);
        $libelle = (string) $this->parametre('libelleCateg', '');

        if ($id <= 0 || $libelle === '') {
            $this->messageFlash('error', 'Données incomplètes : renommage annulé.');
        } else {
            $ok = GestionBoutique::modifierCategorie($libelle, $id);
            $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Catégorie renommée.' : 'Renommage impossible.');
        }

        $this->rediriger('index.php?controleur=Admin&action=categories');
    }

    /**
     * Supprime une catégorie (refusée si elle contient des produits).
     */
    public function supprimerCategorie(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $id = (int) $this->parametre('idCateg', 0);

        if ($id <= 0) {
            $this->messageFlash('error', 'Catégorie introuvable.');
        } elseif (GestionBoutique::getNbProduitsByCategorie($id) > 0) {
            $this->messageFlash('error', 'Suppression refusée : des produits sont rattachés à cette catégorie.');
        } else {
            $ok = GestionBoutique::supprimerCategorie($id);
            $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Catégorie supprimée.' : 'Suppression impossible.');
        }

        $this->rediriger('index.php?controleur=Admin&action=categories');
    }

    /**
     * Vérifie en Ajax si un libellé de catégorie existe déjà.
     *
     * URL : index.php?controleur=Admin&action=verifierCategorie&libelle=Portes
     */
    public function verifierCategorie(): void
    {
        if (!$this->estAdministrateurConnecte()) {
            $this->json(['success' => false, 'message' => 'Session expirée.'], 401);
        }

        $libelle = (string) $this->parametre('libelle', '');
        $existe  = $libelle !== '' && GestionBoutique::getCategorieByLibelle($libelle) !== null;

        $this->json([
            'success' => true,
            'libelle' => $libelle,
            'existe'  => $existe,
            'message' => $existe ? 'Cette catégorie existe déjà.' : 'Ce libellé est disponible.',
        ]);
    }

    #endregion

    #region Réalisations

    /**
     * Liste et gestion des réalisations.
     */
    public function realisations(): void
    {
        $this->exigerAdministrateur();

        $this->rendre('v_gestion_realisations.inc.php', 'Réalisations', 'realisations', [
            'realisations' => GestionBoutique::getLesRealisations(),
        ]);
    }

    /**
     * Ajoute une réalisation.
     */
    public function ajouterRealisation(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $titre = (string) $this->parametre('titre', '');

        if ($titre === '') {
            $this->messageFlash('error', 'Le titre est obligatoire.');
        } else {
            $ok = GestionBoutique::ajouterRealisation(
                $titre,
                (string) $this->parametre('lieu', ''),
                (string) $this->parametre('annee', ''),
                (string) $this->parametre('materiau', ''),
                (string) $this->parametre('description', ''),
                (string) $this->parametre('image', '')
            );
            $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Réalisation ajoutée.' : 'Ajout impossible.');
        }

        $this->rediriger('index.php?controleur=Admin&action=realisations');
    }

    /**
     * Supprime une réalisation.
     */
    public function supprimerRealisation(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $id = (int) $this->parametre('idRealisation', 0);
        $ok = $id > 0 && GestionBoutique::supprimerRealisation($id);

        $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Réalisation supprimée.' : 'Suppression impossible.');
        $this->rediriger('index.php?controleur=Admin&action=realisations');
    }

    #endregion

    #region Devis

    /**
     * Liste des demandes de devis.
     */
    public function devis(): void
    {
        $this->exigerAdministrateur();

        $this->rendre('v_gestion_devis.inc.php', 'Demandes de devis', 'devis', [
            'devis' => GestionBoutique::getLesDevis(),
        ]);
    }

    /**
     * Change le statut d'une demande de devis.
     */
    public function modifierStatutDevis(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $id     = (int) $this->parametre('idDevis', 0);
        $statut = (string) $this->parametre('statut', '');
        $ok     = $id > 0 && GestionBoutique::modifierStatutDevis($id, $statut);

        $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Statut mis à jour.' : 'Mise à jour impossible.');
        $this->rediriger('index.php?controleur=Admin&action=devis');
    }

    #endregion

    #region Outils internes

    /**
     * Un administrateur est-il connecté ? (sans redirection)
     */
    private function estAdministrateurConnecte(): bool
    {
        return isset($_SESSION['utilisateur']) && ($_SESSION['utilisateur']['role'] ?? '') === 'admin';
    }

    /**
     * Refuse l'accès aux visiteurs non authentifiés.
     */
    private function exigerAdministrateur(): void
    {
        if (!$this->estAdministrateurConnecte()) {
            $this->messageFlash('error', 'Accès réservé : merci de vous identifier.');
            $this->rediriger('index.php?controleur=Admin&action=connexion');
        }
    }

    /**
     * Vérifie la méthode POST et le jeton CSRF.
     */
    private function exigerPostEtCsrf(): void
    {
        if (!$this->estPost() || !$this->csrfValide()) {
            $this->messageFlash('error', 'Requête invalide ou session expirée.');
            $this->rediriger('index.php?controleur=Admin&action=index');
        }
    }

    /**
     * Affiche une vue du back-office entourée du gabarit (en-tête + pied).
     *
     * @param array<string, mixed> $donnees Variables transmises à la vue
     */
    private function rendre(string $vue, string $titre, string $actionActive, array $donnees = []): never
    {
        $titreAdmin    = $titre;
        $actionActiveVue = $actionActive;
        $utilisateur   = $_SESSION['utilisateur'];
        $flashes       = self::recupererFlashes();

        extract($donnees, EXTR_SKIP);

        require Chemins::VUES_ADMIN . 'v_admin_head.inc.php';
        require Chemins::VUES_ADMIN . $vue;
        require Chemins::VUES_ADMIN . 'v_admin_foot.inc.php';
        exit;
    }

    #endregion
}
