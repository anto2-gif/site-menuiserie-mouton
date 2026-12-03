<?php

/**
 * Classe Panier — gestion du panier en session.
 *
 * Les produits ne sont pas stockés « en dur » : à chaque ajout, l'identifiant
 * est vérifié en base (le prix et le libellé sont relus côté serveur), ce qui
 * empêche un visiteur de falsifier un prix depuis le navigateur.
 *
 * @author  Antonin Mouton
 * @version 2.0
 */
class Panier
{
    /** Clé de stockage du panier dans la session */
    private const CLE_SESSION = 'panier';

    /** Quantité maximale par ligne de panier */
    public const QUANTITE_MAX = 20;

    /** @var array<int, array<string, mixed>> Lignes du panier indexées par id produit */
    private array $items = [];

    #region Lecture du panier

    public function __construct()
    {
        $this->charger();
    }

    /**
     * Recharge le panier depuis la session.
     */
    public function charger(): void
    {
        $contenu = $_SESSION[self::CLE_SESSION] ?? [];
        $this->items = is_array($contenu) ? $contenu : [];
    }

    /**
     * Enregistre le panier en session.
     */
    private function enregistrer(): void
    {
        $_SESSION[self::CLE_SESSION] = $this->items;
    }

    /**
     * Contenu du panier.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getContenu(): array
    {
        return array_values($this->items);
    }

    /**
     * Nombre total d'articles (somme des quantités).
     */
    public function getNombre(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += (int) $item['qty'];
        }
        return $total;
    }

    /**
     * Montant estimé du panier (prix « à partir de » × quantité).
     */
    public function getTotal(): float
    {
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += ((float) $item['prix_num']) * ((int) $item['qty']);
        }
        return round($total, 2);
    }

    #endregion

    #region Modification du panier

    /**
     * Ajoute un produit au panier (ou augmente sa quantité).
     *
     * @param int $idProduit
     * @param int $quantite
     * @return bool false si le produit n'existe pas
     */
    public function ajouter(int $idProduit, int $quantite = 1): bool
    {
        if ($idProduit <= 0) {
            return false;
        }

        $quantite = max(1, min(self::QUANTITE_MAX, $quantite));
        $produit = GestionBoutique::getProduitById($idProduit);

        // Un produit retiré du catalogue (ou désactivé) ne peut pas entrer
        // dans le panier.
        if ($produit === null || (int) ($produit['active'] ?? 1) !== 1) {
            return false;
        }

        if (isset($this->items[$idProduit])) {
            $nouvelleQuantite = (int) $this->items[$idProduit]['qty'] + $quantite;
            $this->items[$idProduit]['qty'] = min(self::QUANTITE_MAX, $nouvelleQuantite);
        } else {
            $this->items[$idProduit] = $this->ligneDepuisProduit($produit, $quantite);
        }

        $this->enregistrer();
        return true;
    }

    /**
     * Retire un produit du panier.
     */
    public function retirer(int $idProduit): void
    {
        unset($this->items[$idProduit]);
        $this->enregistrer();
    }

    /**
     * Modifie la quantité d'une ligne (0 = suppression).
     */
    public function modifierQuantite(int $idProduit, int $quantite): void
    {
        if (!isset($this->items[$idProduit])) {
            return;
        }

        if ($quantite <= 0) {
            $this->retirer($idProduit);
            return;
        }

        $this->items[$idProduit]['qty'] = min(self::QUANTITE_MAX, $quantite);
        $this->enregistrer();
    }

    /**
     * Vide entièrement le panier.
     */
    public function vider(): void
    {
        $this->items = [];
        $this->enregistrer();
    }

    #endregion

    #region Panier du compte client

    /**
     * Construit une ligne de panier à partir d'un produit lu en base.
     *
     * @param array<string, mixed> $produit
     * @return array<string, mixed>
     */
    private function ligneDepuisProduit(array $produit, int $quantite): array
    {
        return [
            'id'       => (int) $produit['id'],
            'name'     => (string) $produit['name'],
            'prix'     => (string) $produit['prix'],
            'prix_num' => (float) $produit['prix_num'],
            'type'     => (string) $produit['type'],
            'material' => (string) $produit['material'],
            'image'    => (string) ($produit['image'] ?? ''),
            'qty'      => $quantite,
        ];
    }

    /**
     * Restaure le panier enregistré sur le compte client.
     *
     * Les lignes déjà présentes dans la session (panier rempli avant la
     * connexion) sont conservées : on garde la plus grande des quantités
     * pour ne pas doubler un article.
     */
    public function restaurerPourCompte(int $idUtilisateur): void
    {
        foreach (GestionBoutique::getPanierClient($idUtilisateur) as $ligne) {
            $idProduit = (int) $ligne->idProduit;
            $quantite  = max(1, min(self::QUANTITE_MAX, (int) $ligne->quantite));

            if (isset($this->items[$idProduit])) {
                $this->items[$idProduit]['qty'] = max((int) $this->items[$idProduit]['qty'], $quantite);
                continue;
            }

            $produit = GestionBoutique::getProduitById($idProduit);
            if ($produit !== null && (int) ($produit['active'] ?? 1) === 1) {
                $this->items[$idProduit] = $this->ligneDepuisProduit($produit, $quantite);
            }
        }

        $this->enregistrer();
    }

    /**
     * Enregistre le panier courant sur le compte client.
     *
     * Les lignes dont le produit a disparu du catalogue (ou a été désactivé)
     * sont retirées : sinon la clé étrangère ferait échouer tout
     * l'enregistrement du panier.
     */
    public function sauvegarderPourCompte(int $idUtilisateur): void
    {
        $valides = [];

        foreach ($this->items as $idProduit => $item) {
            $produit = GestionBoutique::getProduitById((int) $idProduit);
            if ($produit !== null && (int) ($produit['active'] ?? 1) === 1) {
                $valides[$idProduit] = $item;
            }
        }

        if (count($valides) !== count($this->items)) {
            $this->items = $valides;
            $this->enregistrer();
        }

        GestionBoutique::enregistrerPanierClient($idUtilisateur, $this->items);
    }

    #endregion

    #region Export JSON

    /**
     * Représentation du panier pour les réponses JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'items'  => $this->getContenu(),
            'count'  => $this->getNombre(),
            'total'  => $this->getTotal(),
        ];
    }

    #endregion
}
