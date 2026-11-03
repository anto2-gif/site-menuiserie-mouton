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

    #region Traitement de la demande

    /**
     * Traite la demande de devis.
     */
    public function envoyer(): void
    {
        if (!$this->estPost()) {
            $this->json(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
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

        // ----- Validation serveur (la validation JavaScript ne suffit pas) -----
        $erreurs = $this->valider($donnees);
        if ($erreurs !== []) {
            $this->json(['success' => false, 'message' => implode(' ', $erreurs)], 422);
        }

        // ----- Gestion des photos -----
        $photos = $this->enregistrerPhotos();

        // ----- Récupération du panier -----
        $panier = json_decode((string) $this->parametre('panier', '[]'), true);
        $panier = is_array($panier) ? $panier : [];

        // ----- Enregistrement en base -----
        $idDevis = GestionBoutique::ajouterDevis(
            $donnees['prenom'],
            $donnees['nom'],
            $donnees['email'],
            $donnees['phone'],
            $donnees['projet'],
            $donnees['materiau'],
            $donnees['description'],
            json_encode($panier, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        if ($idDevis === null) {
            $this->json([
                'success' => false,
                'message' => 'La demande n\'a pas pu être enregistrée. Merci de réessayer ou de nous appeler.',
            ], 500);
        }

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
}
