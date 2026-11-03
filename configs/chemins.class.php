<?php

/**
 * Chemins de l'application (relatifs à la racine du site).
 *
 * index.php appelle chdir(__DIR__) : ces chemins restent donc valides quel que
 * soit le dossier d'exécution.
 */
class Chemins
{
    const MODELES = 'application/modeles/';

    const VUES = 'application/vues/';
    const VUES_ADMIN = 'application/vues/partie_admin/';
    const VUES_PERMANENTES = 'application/vues/permanentes/';

    const CONTROLEURS = 'application/controleurs/';

    const IMAGES = 'public/images/';
    const IMAGES_PRODUITS = 'public/images/produits/';
    const IMAGES_REALISATIONS = 'public/images/realisations/';
    const JS = 'public/js/';
    const STYLES = 'public/styles/';
    const UPLOADS = 'public/uploads/';

    const CONFIGS = 'configs/';
    const LIBS = 'libs/';
}
