<?php

/**
 * Variables d'affichage transmises par les contrôleurs aux vues.
 *
 * Aucune vue ne doit interroger directement un modèle : les contrôleurs
 * remplissent ces propriétés, les vues se contentent de les afficher.
 */
class VariablesGlobales
{
    /** @var array<int, object> Catégories du catalogue */
    public static array $lesCategories = [];

    /** @var string Catégorie actuellement affichée ('' = tout le catalogue) */
    public static string $categorieCourante = '';

    /** @var array<int, array<string, mixed>> Produits à afficher */
    public static array $lesProduits = [];

    /** @var array<int, object> Réalisations du portfolio */
    public static array $lesRealisations = [];

    /** @var object|null Statistiques du tableau de bord */
    public static ?object $stats = null;

    /** @var string Préfixe des liens d'ancre ('' sur l'accueil, 'index.php' ailleurs) */
    public static string $prefixeAncre = '';

    /** @var string Section mise en avant dans la navigation ('' = aucune) */
    public static string $pageActive = '';

    /** @var array<string, mixed>|null Produit affiché sur sa fiche détaillée */
    public static ?array $leProduit = null;

    /** @var string Titre de la page (balise <title>) */
    public static string $titrePage = 'Menuiserie Mouton - Le meilleur choix pour votre maison';

    /** @var string Meta description de la page */
    public static string $descriptionPage = 'Artisan menuisier depuis plus de 25 ans : fenetres, portes et volets sur mesure en bois, PVC et aluminium.';

    /** @var int Code HTTP de la page d'erreur */
    public static int $codeErreur = 404;

    /** @var string Titre de la page d'erreur */
    public static string $titreErreur = 'Page introuvable';

    /** @var string Message de la page d'erreur */
    public static string $messageErreur = '';
}
