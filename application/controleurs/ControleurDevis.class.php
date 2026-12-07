<?php

/**
 * Contrôleur du formulaire de demande de devis.
 *
 * Validation serveur, enregistrement en base, puis envoi des e-mails.
 * L'envoi d'e-mail est « best effort » : un serveur SMTP absent ne doit pas
 * empêcher l'enregistrement d'une demande client.
 *
 * URL : index.php?controleur=Devis&action=envoyer (POST, JSON)
 */
class ControleurDevis extends Controleur
{
    /** Taille maximale d'une photo (en octets) */
    private const TAILLE_MAX_PHOTO = 10 * 1024 * 1024;

    /** Nombre maximal de photos par demande */
    private const NB_MAX_PHOTOS = 5;

    /** Types MIME acceptés pour les photos */
    private const TYPES_PHOTO = ['image/jpeg', 'image/png', 'image/webp'];

    /** Nombre maximal de demandes envoyées par session */
    private const NB_MAX_PAR_SESSION = 3;

    /** Fenêtre de limitation, en secondes (10 minutes) */
    private const FENETRE_ANTISPAM = 600;

    /** Délai minimal de remplissage, en millisecondes */
    private const DELAI_MINIMAL = 3000;

    #region Traitement de la demande

    /**
     * Traite la demande de devis.
     */
    public function envoyer(): void
    {
        if (!$this->estPost()) {
            $this->json(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
        }

        // La validation du panier est réservée aux clients connectés :
        // la vérification est faite ici, côté serveur, et pas seulement dans
        // la page (un envoi direct de la requête est donc refusé).
        if (!SessionClient::estConnecte()) {
            $this->json([
                'success'   => false,
                'message'   => 'Votre panier ne peut être validé que depuis un compte client. Merci de vous connecter.',
                'connexion' => 'index.php?controleur=Compte&action=connexion&retour=' . rawurlencode('index.php#contact'),
            ], 401);
        }

        $donnees = [
            'prenom'      => (string) $this->parametre('prenom', ''),
            'nom'         => (string) $this->parametre('nom', ''),
            'email'       => (string) $this->parametre('email', ''),
            'phone'       => (string) $this->parametre('phone', ''),
            'projet'      => (string) $this->parametre('projet', ''),
            'materiau'    => (string) $this->parametre('materiau', ''),
            'description' => (string) $this->parametre('description', ''),
        ];

        // ----- Anti-spam (champ piège, délai de saisie, limitation par session) -----
        $refus = $this->motifRefusRobot();
        if ($refus !== null) {
            $this->json(['success' => false, 'message' => $refus], 400);
        }

        // ----- Validation serveur (la validation JavaScript ne suffit pas) -----
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $this->json(['success' => false, 'message' => implode(' ', $erreurs)], 422);
        }

        // ----- Gestion des photos -----
        $photos = $this->enregistrerPhotos();

        // ----- Récupération du panier (relu en base, jamais fait confiance au navigateur) -----
        $panier = $this->normaliserPanier((string) $this->parametre('panier', '[]'));

        // ----- Enregistrement en base -----
        $idDevis = GestionBoutique::ajouterDevis(
            $donnees['prenom'],
            $donnees['nom'],
            $donnees['email'],
            $donnees['phone'],
            $donnees['projet'],
            $donnees['materiau'],
            $donnees['description'],
            (string) json_encode($panier, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            (string) json_encode($photos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            SessionClient::id()
        );

        if ($idDevis === null) {
            $this->json([
                'success' => false,
                'message' => 'La demande n\'a pas pu être enregistrée. Merci de réessayer ou de nous appeler.',
            ], 500);
        }

        $this->memoriserEnvoi();

        // ----- Envoi des e-mails (facultatif) -----
        $donnees['panier'] = $panier;
        $donnees['photos'] = $photos;

        $emailEnvoye = false;
        try {
            require_once Chemins::LIBS . 'mail.php';
            $resultat    = Mail::envoyerDevis($donnees);
            $emailEnvoye = (bool) ($resultat['success'] ?? false);
        } catch (Throwable $e) {
            error_log('[Devis] Envoi e-mail impossible : ' . $e->getMessage());
        }

        $this->json([
            'success'      => true,
            'id'           => $idDevis,
            'email_envoye' => $emailEnvoye,
            'message'      => $emailEnvoye
                ? 'Votre demande a été envoyée. Vous recevrez une réponse sous 24 h.'
                : 'Votre demande a bien été enregistrée. Nous vous recontactons sous 24 h.',
        ]);
    }

    #endregion

    #region Anti-spam

    /**
     * Renvoie le motif de refus si la requête ressemble à un robot, sinon null.
     *
     * Trois barrières légères, sans dépendance externe ni CAPTCHA :
     *   1. un champ caché que seul un robot remplit ;
     *   2. un délai minimal entre l'affichage du formulaire et son envoi ;
     *   3. un quota de demandes par session.
     */
    private function motifRefusRobot(): ?string
    {
        if ((string) $this->parametre('siteweb', '') !== '') {
            return 'Votre demande n\'a pas pu être traitée.';
        }

        $horodatage = (int) $this->parametre('horodatage', 0);
        if ($horodatage > 0 && (microtime(true) * 1000 - $horodatage) < self::DELAI_MINIMAL) {
            return 'Merci de prendre le temps de vérifier votre demande avant de l\'envoyer.';
        }

        if (count($this->envoisRecents()) >= self::NB_MAX_PAR_SESSION) {
            return 'Trop de demandes envoyées coup sur coup. Merci de nous appeler au 02 35 12 34 56.';
        }

        return null;
    }

    /**
     * Horodatages des demandes envoyées récemment depuis cette session.
     *
     * @return array<int, float>
     */
    private function envoisRecents(): array
    {
        $maintenant = microtime(true);
        $recents    = array_filter(
            (array) ($_SESSION['devis_envois'] ?? []),
            static fn (float $date): bool => ($maintenant - $date) < self::FENETRE_ANTISPAM
        );

        $_SESSION['devis_envois'] = $recents;

        return array_values($recents);
    }

    /**
     * Mémorise l'envoi courant pour la limitation par session.
     */
    private function memoriserEnvoi(): void
    {
        $_SESSION['devis_envois'][] = microtime(true);
    }

    #endregion

    #region Panier

    /**
     * Reconstruit le panier à partir des seuls identifiants et quantités.
     *
     * Le nom et le prix affichés dans l'e-mail sont relus en base : un visiteur
     * ne peut donc pas injecter un faux libellé (HTML dans le mail) ni un faux
     * prix en modifiant le JSON envoyé par le navigateur.
     *
     * @return array<int, array{id:int, name:string, prix:string, qty:int}>
     */
    private function normaliserPanier(string $panierJson): array
    {
        $brut = json_decode($panierJson, true);
        if (!is_array($brut)) {
            return [];
        }

        $lignes = [];

        foreach ($brut as $item) {
            if (!is_array($item)) {
                continue;
            }

            $idProduit = (int) ($item['id'] ?? 0);
            $quantite  = (int) ($item['qty'] ?? 0);

            if ($idProduit <= 0 || $quantite <= 0) {
                continue;
            }

            $produit = GestionBoutique::getProduitById($idProduit);
            if ($produit === null || (int) ($produit['active'] ?? 1) !== 1) {
                continue;
            }

            $quantite = min(Panier::QUANTITE_MAX, $quantite);
            $quantite += $lignes[$idProduit]['qty'] ?? 0;

            $lignes[$idProduit] = [
                'id'    => $idProduit,
                'name'  => (string) $produit['name'],
                'prix'  => (string) $produit['prix'],
                'qty'   => min(Panier::QUANTITE_MAX, $quantite),
            ];
        }

        return array_values($lignes);
    }

    #endregion

    #region Validation

    /**
     * Valide les champs obligatoires.
     *
     * @param array<string, string> $donnees
     * @return array<int, string> Messages d'erreur
     */
    private function valider(array $donnees): array
    {
        $erreurs = [];

        if ($donnees['prenom'] === '' || mb_strlen($donnees['prenom']) < 2) {
            $erreurs[] = 'Le prénom est obligatoire.';
        }
        if ($donnees['nom'] === '' || mb_strlen($donnees['nom']) < 2) {
            $erreurs[] = 'Le nom est obligatoire.';
        }
        if (!filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'L\'adresse e-mail est invalide.';
        }
        if ($donnees['phone'] !== '' && preg_match('/^[0-9+\s().-]{9,20}$/', $donnees['phone']) !== 1) {
            $erreurs[] = 'Le numéro de téléphone est invalide.';
        }
        if ($donnees['projet'] === '') {
            $erreurs[] = 'Merci de préciser le type de projet.';
        }
        if (mb_strlen($donnees['description']) < 10) {
            $erreurs[] = 'La description doit contenir au moins 10 caractères.';
        }

        return $erreurs;
    }

    #endregion

    #region Photos

    /**
     * Enregistre les photos envoyées et renvoie leurs chemins.
     *
     * Le type réel du fichier est vérifié (finfo + getimagesize) et non le
     * type annoncé par le navigateur, qui peut être falsifié.
     *
     * @return array<int, string>
     */
    private function enregistrerPhotos(): array
    {
        if (empty($_FILES['photoInput']['name'][0])) {
            return [];
        }

        $dossier = Chemins::UPLOADS;
        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }

        $enregistrees = [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $nombre = min(count($_FILES['photoInput']['name']), self::NB_MAX_PHOTOS);

        for ($i = 0; $i < $nombre; $i++) {
            if (($_FILES['photoInput']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }

            $fichierTemporaire = $_FILES['photoInput']['tmp_name'][$i];
            $taille            = (int) $_FILES['photoInput']['size'][$i];

            if ($taille > self::TAILLE_MAX_PHOTO || !is_uploaded_file($fichierTemporaire)) {
                continue;
            }

            $typeReel = (string) $finfo->file($fichierTemporaire);
            if (!in_array($typeReel, self::TYPES_PHOTO, true) || getimagesize($fichierTemporaire) === false) {
                continue;
            }

            $extension = match ($typeReel) {
                'image/png'  => 'png',
                'image/webp' => 'webp',
                default      => 'jpg',
            };

            $nomFichier = 'devis_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

            if (move_uploaded_file($fichierTemporaire, $dossier . $nomFichier)) {
                $enregistrees[] = $dossier . $nomFichier;
            }
        }

        return $enregistrees;
    }

    #endregion

    #region Téléchargement du devis (PDF)

    /**
     * Télécharge le devis au format PDF.
     *
     * URL : index.php?controleur=Devis&action=pdf&id=7&token=...
     *
     * Le jeton (32 caractères aléatoires, unique en base) fait office de mot
     * de passe : sans lui, impossible d'ouvrir le devis d'un autre client.
     * Un administrateur connecté peut consulter n'importe quelle demande.
     */
    public function pdf(): void
    {
        $demande = GestionBoutique::getDevisParId((int) $this->parametre('id', 0));
        $jeton   = (string) $this->parametre('token', '');

        $estAdmin = isset($_SESSION['utilisateur'])
            && ($_SESSION['utilisateur']['role'] ?? '') === 'admin';
        $jetonValide = $demande !== null && $jeton !== ''
            && hash_equals((string) ($demande->token ?? ''), $jeton);

        if ($demande === null || (!$estAdmin && !$jetonValide)) {
            $this->pageIntrouvable('Ce devis n\'est pas accessible sans son lien personnel.');
        }

        require_once Chemins::LIBS . 'PdfDevis.class.php';
        (new PdfDevis($demande))->envoyer();
        exit;
    }

    #endregion
}
