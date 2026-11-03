<?php

/**
 * Contrôleur des produits.
 *
 * - afficher()   : page « catalogue » (tous les produits ou une catégorie)
 * - rechercher() : recherche Ajax (JSON) — utilisée par la barre de recherche
 */
class ControleurProduit extends Controleur
{
    #region Affichage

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

        VariablesGlobales::$descriptionPage = 'Découvrez notre catalogue de menuiseries sur mesure : '
            . ($libelle === '' ? 'fenêtres, portes, baies vitrées et volets' : mb_strtolower($libelle))
            . ' en bois, PVC et aluminium.';

        require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
        require Chemins::VUES . 'v_produits.inc.php';
        require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
    }

    #endregion

    #region Recherche Ajax

    /**
     * Recherche Ajax : renvoie les identifiants des produits correspondants
     * et la liste de suggestions utilisée par l'autocomplétion du champ.
     *
     * URL : index.php?controleur=Produit&action=rechercher&q=chene
     *
     * Le filtrage est réalisé par la procédure stockée sp_rechercher_produits
     * (voir configs/Mouton_boutique.sql).
     */
    public function rechercher(): void
    {
        $motCle   = (string) $this->parametre('q', '');
        $material = (string) $this->parametre('material', '');

        $produits = GestionBoutique::rechercherProduits($motCle, $material);

        $this->json([
            'success'     => true,
            'q'           => $motCle,
            'total'       => count($produits),
            'ids'         => array_map(static fn (array $p): int => (int) $p['id'], $produits),
            'noms'        => array_map(static fn (array $p): string => (string) $p['name'], $produits),
            'suggestions' => array_map(
                static fn (array $p): array => [
                    'id'      => (int) $p['id'],
                    'nom'     => (string) $p['name'],
                    'details' => trim(
                        (string) ($p['material_label'] ?: $p['material']) . ' · '
                        . (string) ($p['type_label'] ?: $p['type']),
                        ' ·'
                    ),
                    'prix'    => (string) ($p['prix'] ?? ''),
                ],
                array_slice($produits, 0, 6)
            ),
        ]);
    }

    #endregion
}
