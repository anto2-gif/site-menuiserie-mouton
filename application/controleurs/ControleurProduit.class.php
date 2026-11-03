<?php

/**
 * Contrôleur des produits.
 *
 * - afficher()   : page « catalogue » (tous les produits ou une catégorie)
 * - rechercher() : recherche Ajax (JSON) — utilisée par la barre de recherche
 */
class ControleurProduit extends Controleur
{
    /**
     * Affiche le catalogue, éventuellement filtré sur une catégorie.
     *
     * URL : index.php?controleur=Produit&action=afficher[&categorie=Portes]
     */
    public function afficher(): void
    {
        $libelle = (string) $this->parametre('categorie', '');

        if ($libelle !== '' && GestionBoutique::getCategorieByLibelle($libelle) === null) {
            $this->pageIntrouvable('La catégorie demandée n\'existe pas.');
        }

        VariablesGlobales::$lesCategories     = GestionBoutique::getLesCategories();
        VariablesGlobales::$prefixeAncre      = 'index.php';
        VariablesGlobales::$categorieCourante = $libelle;
        VariablesGlobales::$lesProduits       = $libelle === ''
            ? GestionBoutique::getLesProduits()
            : GestionBoutique::getLesProduitsByCategorie($libelle);

        VariablesGlobales::$titrePage = $libelle === ''
            ? 'Catalogue des menuiseries - Menuiserie Mouton'
            : 'Menuiseries ' . $libelle . ' - Menuiserie Mouton';

        VariablesGlobales::$descriptionPage = 'Decouvrez notre catalogue de menuiseries sur mesure : '
            . ($libelle === '' ? 'fenetres, portes, baies vitrees et volets' : mb_strtolower($libelle))
            . ' en bois, PVC et aluminium.';

        require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
        require Chemins::VUES . 'v_produits.inc.php';
        require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
    }

    /**
     * Recherche Ajax : renvoie les identifiants des produits correspondants.
     *
     * URL : index.php?controleur=Produit&action=rechercher&q=chene
     *
     * Le filtrage est realise par la procedure stockee sp_rechercher_produits
     * (voir configs/Mouton_boutique.sql).
     */
    public function rechercher(): void
    {
        $motCle   = (string) $this->parametre('q', '');
        $material = (string) $this->parametre('material', '');

        $produits = GestionBoutique::rechercherProduits($motCle, $material);

        $this->json([
            'success' => true,
            'q'       => $motCle,
            'total'   => count($produits),
            'ids'     => array_map(static fn (array $p): int => (int) $p['id'], $produits),
            'noms'    => array_map(static fn (array $p): string => (string) $p['name'], $produits),
        ]);
    }
}
