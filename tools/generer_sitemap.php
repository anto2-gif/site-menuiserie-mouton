<?php

/**
 * Génère le fichier sitemap.xml à la racine du site.
 *
 * Le protocole Sitemap impose des URL absolues : le domaine n'est donc pas
 * connu à l'avance et doit être passé en argument. Le script est prévu pour
 * être lancé en ligne de commande, APRÈS la mise en ligne :
 *
 *   php tools/generer_sitemap.php https://www.example.fr
 *
 * Il lit les catégories réellement présentes en base : le sitemap reste donc
 * à jour sans intervention manuelle.
 *
 * @author Antonin Mouton
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

$racine = dirname(__DIR__);

require $racine . '/configs/chemins.class.php';
require $racine . '/configs/mysql_config.class.php';
require $racine . '/application/modeles/ModelePDO.class.php';
require $racine . '/application/modeles/GestionBoutique.class.php';

$base = rtrim((string) ($argv[1] ?? ''), '/');

if ($base === '' || filter_var($base, FILTER_VALIDATE_URL) === false) {
    fwrite(STDERR, "Usage : php tools/generer_sitemap.php https://www.example.fr\n");
    exit(1);
}

/** @var array<int, array{url: string, priorite: string}> $pages */
$pages = [
    ['url' => $base . '/index.php', 'priorite' => '1.0'],
    ['url' => $base . '/index.php?controleur=Produit&action=afficher', 'priorite' => '0.9'],
];

foreach (GestionBoutique::getLesCategories() as $categorie) {
    $pages[] = [
        'url'      => $base . '/index.php?controleur=Produit&action=afficher&categorie='
            . rawurlencode((string) $categorie->libelle),
        'priorite' => '0.7',
    ];
}

// Une URL par produit : chaque fiche est partageable et indexable.
foreach (GestionBoutique::getLesProduits() as $produit) {
    $pages[] = [
        'url'      => $base . '/index.php?controleur=Produit&action=detail&id=' . (int) $produit['id'],
        'priorite' => '0.8',
    ];
}

$pages[] = ['url' => $base . '/index.php?controleur=Page&action=mentions', 'priorite' => '0.3'];
$pages[] = ['url' => $base . '/index.php?controleur=Page&action=confidentialite', 'priorite' => '0.3'];

$date = date('Y-m-d');

$xml  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
$xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

foreach ($pages as $page) {
    $xml .= "  <url>\n";
    $xml .= '    <loc>' . htmlspecialchars($page['url'], ENT_QUOTES | ENT_XML1, 'UTF-8') . "</loc>\n";
    $xml .= '    <lastmod>' . $date . "</lastmod>\n";
    $xml .= '    <priority>' . $page['priorite'] . "</priority>\n";
    $xml .= "  </url>\n";
}

$xml .= "</urlset>\n";

$destination = $racine . '/sitemap.xml';

if (file_put_contents($destination, $xml) === false) {
    fwrite(STDERR, "Impossible d'écrire " . $destination . "\n");
    exit(1);
}

echo 'sitemap.xml généré : ' . count($pages) . ' URL — ' . $destination . "\n";
