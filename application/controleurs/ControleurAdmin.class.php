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

    /** Nombre d'essais de connexion autorisés avant temporisation */
    private const TENTATIVES_MAX = 5;

    /** Fenêtre d'observation des tentatives, en secondes (15 minutes) */
    private const TENTATIVES_FENETRE = 900;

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

        // Limitation des tentatives : au-delà de TENTATIVES_MAX échecs dans la
        // fenêtre, la connexion est suspendue pour cet identifiant et cette IP.
        $cleTentatives = $this->cleTentatives($identifiant);
        $attente       = $this->attenteRestante($cleTentatives);

        if ($attente > 0) {
            $minutes = (int) ceil($attente / 60);
            $this->afficherConnexion(
                'Trop de tentatives de connexion. Merci de réessayer dans '
                . $minutes . ' minute' . ($minutes > 1 ? 's' : '') . '.',
                429
            );
        }

        $utilisateur = GestionUtilisateur::verifierIdentifiants($identifiant, $motDePasse);

        // Cas 1 : identifiants incorrects
        if ($utilisateur === null) {
            $this->enregistrerEchec($cleTentatives);
            $restantes = max(0, self::TENTATIVES_MAX - count($this->echecsRecents($cleTentatives)));

            $this->afficherConnexion(
                'Identifiant ou mot de passe incorrect.'
                . ($restantes > 0
                    ? ' Il reste ' . $restantes . ' tentative' . ($restantes > 1 ? 's' : '') . '.'
                    : ' Connexion suspendue quelques minutes.')
            );
        }

        // Cas 2 : compte valide mais sans les droits d'administration
        if (!GestionUtilisateur::estAdministrateur($utilisateur)) {
            $this->afficherConnexion('Ce compte n\'a pas les droits d\'administration.');
        }

        // Cas 3 : connexion acceptée — le compteur d'échecs est remis à zéro
        $this->reinitialiserTentatives($cleTentatives);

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
    private function afficherConnexion(string $erreur = '', int $code = 401): never
    {
        http_response_code($erreur === '' ? 200 : $code);
        $messageErreur = $erreur;
        // Messages laisses par exigerAdministrateur() (« Acces reserve… »)
        $flashes       = self::recupererFlashes();
        require Chemins::VUES_ADMIN . 'v_connexion.inc.php';
        exit;
    }

    /**
     * Clé de comptage des tentatives : identifiant saisi + adresse IP.
     */
    private function cleTentatives(string $identifiant): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');

        return mb_strtolower(trim($identifiant)) . '|' . $ip;
    }

    /**
     * Échecs encore compris dans la fenêtre d'observation.
     *
     * @return array<int, int> horodatages des échecs retenus
     */
    private function echecsRecents(string $cle): array
    {
        $limite  = time() - self::TENTATIVES_FENETRE;
        $recents = [];

        foreach ((array) ($_SESSION['connexion_echecs'][$cle] ?? []) as $horodatage) {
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

        // On patiente à partir du dernier essai : la fenêtre glisse avec lui.
        return max(0, (int) max($echecs) + self::TENTATIVES_FENETRE - time());
    }

    /**
     * Enregistre un échec de connexion (seuls les derniers sont conservés).
     */
    private function enregistrerEchec(string $cle): void
    {
        $echecs   = $this->echecsRecents($cle);
        $echecs[] = time();

        $_SESSION['connexion_echecs'][$cle] = array_slice($echecs, -self::TENTATIVES_MAX);
    }

    /**
     * Efface le compteur après une connexion réussie.
     */
    private function reinitialiserTentatives(string $cle): void
    {
        unset($_SESSION['connexion_echecs'][$cle]);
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
            'stats'       => GestionBoutique::getStatistiques(),
            'compteurs'   => GestionBoutique::getCompteursDevis(),
            'evolution'   => GestionBoutique::getEvolutionMensuelle(6),
            'topProduits' => GestionBoutique::getProduitsLesPlusDemandes(4),
            'derniers'    => array_slice(GestionBoutique::getLesDevis(), 0, 5),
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
     * Modifie une réalisation existante.
     */
    public function modifierRealisation(): void
    {
        $this->exigerAdministrateur();
        $this->exigerPostEtCsrf();

        $id    = (int) $this->parametre('idRealisation', 0);
        $titre = (string) $this->parametre('titre', '');

        if ($id <= 0 || $titre === '') {
            $this->messageFlash('error', 'Données incomplètes : modification annulée.');
            $this->rediriger('index.php?controleur=Admin&action=realisations');
        }

        $ok = GestionBoutique::modifierRealisation(
            $id,
            $titre,
            (string) $this->parametre('lieu', ''),
            (string) $this->parametre('annee', ''),
            (string) $this->parametre('materiau', ''),
            (string) $this->parametre('description', ''),
            (string) $this->parametre('image', '')
        );

        $this->messageFlash($ok ? 'success' : 'error', $ok ? 'Réalisation mise à jour.' : 'Mise à jour impossible.');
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

        // Filtre par statut : ?statut=nouveau (les valeurs inconnues sont ignorées)
        $filtre  = (string) $this->parametre('statut', '');
        $connus  = ['nouveau', 'contacte', 'visite', 'accepte', 'refuse'];
        $filtre  = in_array($filtre, $connus, true) ? $filtre : '';

        $this->rendre('v_gestion_devis.inc.php', 'Demandes de devis', 'devis', [
            'devis'     => GestionBoutique::getLesDevis($filtre !== '' ? $filtre : null),
            'compteurs' => GestionBoutique::getCompteursDevis(),
            'filtre'    => $filtre,
        ]);
    }

    /**
     * Télécharge une demande au format PDF (réservé à l'administration).
     *
     * URL : index.php?controleur=Admin&action=pdfDevis&id=7
     */
    public function pdfDevis(): void
    {
        $this->exigerAdministrateur();

        $demande = GestionBoutique::getDevisParId((int) $this->parametre('id', 0));
        if ($demande === null) {
            $this->messageFlash('error', 'Demande introuvable.');
            $this->rediriger('index.php?controleur=Admin&action=devis');
        }

        require_once Chemins::LIBS . 'PdfDevis.class.php';
        (new PdfDevis($demande))->envoyer();
        exit;
    }

    /**
     * Exporte toutes les demandes de devis au format CSV (ouvrable dans Excel).
     *
     * URL : index.php?controleur=Admin&action=exporterDevis
     */
    public function exporterDevis(): void
    {
        $this->exigerAdministrateur();

        $demandes   = GestionBoutique::getLesDevis();
        $nomFichier = 'demandes_devis_' . date('Ymd_His') . '.csv';

        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
            header('Cache-Control: no-store');
        }

        $sortie = fopen('php://output', 'wb');
        if ($sortie === false) {
            $this->rediriger('index.php?controleur=Admin&action=devis');
        }

        // BOM UTF-8 : sans lui, Excel affiche les accents en caractères bizarres
        fwrite($sortie, "\xEF\xBB\xBF");

        fputcsv($sortie, [
            'Date', 'Prénom', 'Nom', 'E-mail', 'Téléphone', 'Projet', 'Matériau',
            'Description', 'Statut', 'Panier', 'Photos',
        ], ';');

        $statuts = [
            'nouveau'  => 'Nouveau',
            'contacte' => 'Contacté',
            'visite'   => 'Visite planifiée',
            'accepte'  => 'Accepté',
            'refuse'   => 'Refusé',
        ];

        foreach ($demandes as $demande) {
            $panier = json_decode((string) ($demande->panier_json ?? '[]'), true);
            $lignes = [];
            foreach (is_array($panier) ? $panier : [] as $item) {
                $lignes[] = ($item['name'] ?? 'Produit') . ' x' . ($item['qty'] ?? 1);
            }

            $photos = json_decode((string) ($demande->photos ?? '[]'), true);
            $fichiers = array_map(
                static fn (string $chemin): string => basename($chemin),
                is_array($photos) ? $photos : []
            );

            fputcsv($sortie, [
                (string) ($demande->created_at ?? ''),
                (string) ($demande->prenom ?? ''),
                (string) ($demande->nom ?? ''),
                (string) ($demande->email ?? ''),
                (string) ($demande->phone ?? ''),
                (string) ($demande->projet ?? ''),
                (string) ($demande->materiau ?? ''),
                (string) ($demande->description ?? ''),
                $statuts[(string) ($demande->status ?? 'nouveau')] ?? (string) ($demande->status ?? ''),
                implode(' | ', $lignes),
                implode(' | ', $fichiers),
            ], ';');
        }

        fclose($sortie);
        exit;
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
        $titreAdmin      = $titre;
        $actionActiveVue = $actionActive;
        $utilisateur     = $_SESSION['utilisateur'];
        $flashes         = self::recupererFlashes();
        // Pastille « nouvelles demandes » affichée dans le menu
        $nbDevisNouveaux = GestionBoutique::getNbDevisNouveaux();

        extract($donnees, EXTR_SKIP);

        require Chemins::VUES_ADMIN . 'v_admin_head.inc.php';
        require Chemins::VUES_ADMIN . $vue;
        require Chemins::VUES_ADMIN . 'v_admin_foot.inc.php';
        exit;
    }

    #endregion
}
