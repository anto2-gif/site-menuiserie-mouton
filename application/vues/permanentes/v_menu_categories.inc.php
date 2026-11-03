<nav id="menu_gauche">
            <h1>🔍 Explorer</h1>
            <ul>
                <?php
                    $lesCategories = GestionBoutique::getLesCategories();
                    foreach ($lesCategories as $uneCategorie)
                    {   
                ?>
                    <li>
                        <a href=index.php?controleur=Produit&action=afficher&categorie=<?php echo $uneCategorie->libelle;?>> <?php echo $uneCategorie->libelle;?></a>
                    </li>
                <?php
                }
                ?> 
            </ul>
        </nav>
