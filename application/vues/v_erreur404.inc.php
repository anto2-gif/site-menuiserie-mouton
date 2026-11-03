<?php
/**
 * Page d'erreur générique (404 ou 500).
 *
 * Données : VariablesGlobales::$codeErreur, ::$titreErreur, ::$messageErreur
 */
$code    = VariablesGlobales::$codeErreur;
$titre   = VariablesGlobales::$titreErreur;
$message = VariablesGlobales::$messageErreur;
?>
<section class="page-erreur" aria-labelledby="titre-erreur">
  <div class="container page-erreur-contenu">
    <p class="page-erreur-code" aria-hidden="true"><?php echo (int) $code; ?></p>
    <h1 id="titre-erreur" class="page-titre"><?php echo htmlspecialchars($titre); ?></h1>
    <p class="page-sous-titre"><?php echo htmlspecialchars($message); ?></p>

    <div class="page-erreur-actions">
      <a href="index.php" class="btn-primary">Retour à l'accueil</a>
      <a href="index.php?controleur=Produit&amp;action=afficher" class="btn-ghost">Voir le catalogue</a>
      <a href="index.php#contact" class="btn-ghost">Demander un devis</a>
    </div>
  </div>
</section>
