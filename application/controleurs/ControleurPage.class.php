<?php

/**
 * Contrôleur des pages institutionnelles (mentions légales, RGPD).
 */
class ControleurPage extends Controleur
{
    #region Pages institutionnelles

    /**
     * Mentions légales.
     */
    public function mentions(): void
    {
        $this->rendre(
            'v_page_mentions.inc.php',
            'Mentions légales - Menuiserie Mouton',
            'Mentions légales du site de la Menuiserie Mouton : éditeur, hébergeur et propriété intellectuelle.'
        );
    }

    /**
     * Politique de confidentialité (RGPD).
     */
    public function confidentialite(): void
    {
        $this->rendre(
            'v_page_confidentialite.inc.php',
            'Politique de confidentialité - Menuiserie Mouton',
            'Traitement des données personnelles collectées par le formulaire de demande de devis.'
        );
    }

    #endregion

    #region Gabarit

    /**
     * Affiche une page statique dans le gabarit du site.
     */
    private function rendre(string $vue, string $titre, string $description): never
    {
        VariablesGlobales::$titrePage       = $titre;
        VariablesGlobales::$descriptionPage = $description;
        VariablesGlobales::$prefixeAncre    = 'index.php';
        VariablesGlobales::$lesCategories   = GestionBoutique::getLesCategories();

        require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
        require Chemins::VUES . $vue;
        require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
        exit;
    }

    #endregion
}
