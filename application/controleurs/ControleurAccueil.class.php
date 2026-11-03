<?php

/**
 * Contrôleur de la page d'accueil.
 *
 * Charge les données via le modèle puis délègue l'affichage aux vues.
 * Les vues ne contiennent AUCUN appel au modèle (règle MVC).
 */
class ControleurAccueil extends Controleur
{
    #region Affichage

    /**
     * Page d'accueil : hero, services, catalogue, réalisations, avis, contact.
     */
    public function afficher(): void
    {
        VariablesGlobales::$lesCategories   = GestionBoutique::getLesCategories();
        VariablesGlobales::$lesProduits     = GestionBoutique::getLesProduits();
        VariablesGlobales::$lesRealisations = GestionBoutique::getLesRealisations();

        VariablesGlobales::$titrePage       = 'Menuiserie Mouton — Fenêtres, portes et volets sur mesure en Normandie';
        VariablesGlobales::$descriptionPage = 'Artisan menuisier depuis plus de 25 ans : pose de fenêtres, portes d\'entrée, '
            . 'volets et baies vitrées sur mesure en bois, PVC et aluminium. Devis gratuit sous 24 h.';

        require Chemins::VUES_PERMANENTES . 'v_entete.inc.php';
        require Chemins::VUES . 'v_accueil.inc.php';
        require Chemins::VUES . 'v_catalogue.inc.php';
        require Chemins::VUES . 'v_realisations.inc.php';
        require Chemins::VUES . 'v_avis.inc.php';
        require Chemins::VUES . 'v_contact.inc.php';
        require Chemins::VUES_PERMANENTES . 'v_pied.inc.php';
    }

    #endregion
}
