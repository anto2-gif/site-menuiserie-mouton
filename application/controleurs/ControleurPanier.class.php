<?php

/**
 * Contrôleur du panier — API JSON appelée en Ajax.
 *
 * Toutes les actions renvoient un objet JSON :
 *   { success, message, items, count, total }
 *
 * URL type : index.php?controleur=Panier&action=ajouter
 */
class ControleurPanier extends Controleur
{
    #region Actions du panier

    /**
     * Contenu courant du panier (appelé au chargement de la page).
     */
    public function lister(): void
    {
        $this->repondre(new Panier());
    }

    /**
     * Ajoute un produit au panier.
     */
    public function ajouter(): void
    {
        if (!$this->estPost()) {
            $this->json(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
        }

        $donnees   = $this->donneesJson();
        $idProduit = (int) ($donnees['id'] ?? 0);
        $quantite  = (int) ($donnees['qty'] ?? 1);

        $panier = new Panier();

        if (!$panier->ajouter($idProduit, $quantite)) {
            $this->json(['success' => false, 'message' => 'Produit introuvable.'], 404);
        }

        $this->synchroniser($panier);
        $this->repondre($panier, 'Produit ajouté au panier.');
    }

    /**
     * Retire un produit du panier.
     */
    public function retirer(): void
    {
        if (!$this->estPost()) {
            $this->json(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
        }

        $donnees = $this->donneesJson();
        $panier  = new Panier();
        $panier->retirer((int) ($donnees['id'] ?? 0));

        $this->synchroniser($panier);
        $this->repondre($panier, 'Produit retiré du panier.');
    }

    /**
     * Modifie la quantité d'une ligne (0 = suppression).
     */
    public function modifierQuantite(): void
    {
        if (!$this->estPost()) {
            $this->json(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
        }

        $donnees = $this->donneesJson();
        $panier  = new Panier();
        $panier->modifierQuantite((int) ($donnees['id'] ?? 0), (int) ($donnees['qty'] ?? 0));

        $this->synchroniser($panier);
        $this->repondre($panier, 'Quantité mise à jour.');
    }

    /**
     * Vide le panier.
     */
    public function vider(): void
    {
        if (!$this->estPost()) {
            $this->json(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
        }

        $panier = new Panier();
        $panier->vider();

        $this->synchroniser($panier);
        $this->repondre($panier, 'Panier vidé.');
    }

    #endregion

    #region Outils internes

    /**
     * Enregistre le panier en base lorsque la requête vient d'un client
     * connecté : le panier suit alors le compte, pas seulement la session.
     */
    private function synchroniser(Panier $panier): void
    {
        $idClient = (int) ($_SESSION[ControleurCompte::SESSION_CLIENT]['id'] ?? 0);

        if ($idClient > 0) {
            $panier->sauvegarderPourCompte($idClient);
        }
    }

    /**
     * Lit les données envoyées : corps JSON (fetch) ou formulaire classique.
     *
     * @return array<string, mixed>
     */
    private function donneesJson(): array
    {
        $brut = file_get_contents('php://input');
        if (is_string($brut) && $brut !== '') {
            $decode = json_decode($brut, true);
            if (is_array($decode)) {
                return $decode;
            }
        }
        return $_POST;
    }

    /**
     * Envoie l'état du panier en JSON.
     */
    private function repondre(Panier $panier, string $message = ''): never
    {
        $etat = $panier->toArray();

        $this->json([
            'success' => true,
            'message' => $message,
            'items'   => $etat['items'],
            'panier'  => $etat['items'],
            'count'   => $etat['count'],
            'total'   => $etat['total'],
        ]);
    }

    #endregion
}
