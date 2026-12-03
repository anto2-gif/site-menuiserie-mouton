# Menuiserie Mouton — site marchand avec demande de devis

Site vitrine et de demande de devis pour une menuiserie artisanale, en **PHP 8 / MySQL 8**
avec une architecture **MVC maison** (contrôleur frontal unique, modèles, vues séparées).

Réalisé dans le cadre de l'atelier professionnel **BTS SIO option SLAM**.

---

## 1. Fonctionnalités

**Côté visiteur**

- Catalogue de menuiseries filtrable par matériau et par type, avec recherche instantanée (Ajax)
- Fiche produit par URL dédiée (`?controleur=Produit&action=detail&id=3`)
- Panier en session (Ajax), modale de quantité, récapitulatif dans le formulaire
- Visionneuse plein écran sur les photos de produits et de réalisations
- Formulaire de demande de devis : validation en direct, photos (5 max, 10 Mo), anti-spam
- Devis téléchargeable en PDF par le client, via un lien personnel

**Côté administrateur**

- Tableau de bord : demandes à traiter, en cours, acceptées, évolution sur 6 mois,
  menuiseries les plus demandées (indicateurs calculés en SQL)
- Gestion des produits, catégories et réalisations (ajout, modification en ligne, suppression)
- Demandes de devis : filtre par statut, changement de statut, export CSV, PDF, lien client
- Connexion protégée : mot de passe haché, jeton CSRF, cookie de session `HttpOnly`

---

## 2. Installation en local (WAMP / XAMPP / MAMP)

1. Copier le dossier dans la racine web (`www/` ou `htdocs/`).
2. Créer la base et importer le schéma :

   ```bash
   mysql -u root -p < configs/Mouton_boutique.sql
   ```

3. Renseigner les identifiants MySQL dans `configs/mysql_config.class.php`
   (fichier non versionné, à créer à partir de l'exemple ci-dessous) :

   ```php
   <?php
   class MysqlConfig
   {
       const HOST = 'localhost';
       const DB   = 'mouton_boutique';
       const USER = 'root';
       const PASS = '';
   }
   ```

4. Créer un compte administrateur dans la table `users` (mot de passe haché avec
   `password_hash($motDePasse, PASSWORD_DEFAULT)`, rôle `admin`).
5. Ouvrir `http://localhost/<dossier>/index.php`, l'administration est sur
   `index.php?controleur=Admin&action=connexion`.

> Les bases existantes créées avant la version 3 doivent jouer
> `configs/migration_v3.sql` (colonne `token` des devis).

---

## 3. Mise en ligne sur un hébergement mutualisé

1. **FTP** : envoyer tout le dossier à la racine du site (`www/` ou `public_html/`).
2. **Base** : créer une base MySQL depuis le panneau de l'hébergeur, puis importer
   `configs/Mouton_boutique.sql` (phpMyAdmin ou SSH).
3. **Configuration** : écrire `configs/mysql_config.class.php` avec les identifiants
   fournis par l'hébergeur.
4. **HTTPS** : activer le certificat (Let's Encrypt, gratuit chez la plupart des
   hébergeurs). Le fichier `.htaccess` force ensuite la redirection et applique les
   en-têtes de sécurité.
5. **Vérifications** : page d'accueil, connexion admin, envoi d'un devis de test,
   téléchargement du PDF, `robots.txt` et `sitemap.xml` (`tools/generer_sitemap.php`).

   Le `sitemap.xml` versionné utilise `https://www.menuiserie-mouton.fr`, adresse
   supposée tant que l'hébergement n'est pas choisi : le régénérer avec l'URL réelle
   (`php tools/generer_sitemap.php https://…`) et reporter cette URL sur la ligne
   `Sitemap:` de `robots.txt`.

### À propos de GitHub

Un dépôt GitHub sert à **versionner le code et à le partager**, pas à l'exécuter :
GitHub Pages ne prend en charge que des fichiers statiques, or ce site est en PHP
avec une base MySQL. Le dépôt peut donc être public sans que le site soit en ligne ;
l'hébergement PHP reste l'étape nécessaire pour le critère « site accessible ».

---

## 4. Structure

```
index.php                  Contrôleur frontal (routage, session, erreurs)
application/
  controleurs/             Accueil, Produit, Panier, Devis, Page, Admin
  modeles/                 GestionBoutique, Panier, GestionUtilisateur, DbConnect
  vues/                    Pages publiques, parties permanentes, back-office
configs/                   Chemins, configuration MySQL, dump SQL, migrations
libs/                      Mail, PdfDevis et FPDF embarqué
public/                    CSS, JS, images, photos envoyées par les clients
tools/                     Générateur de sitemap
```

---

## 5. Sécurité

| Mesure | Où |
|---|---|
| Requêtes préparées (PDO) partout | `application/modeles/` |
| Échappement HTML systématique | `htmlspecialchars()` dans les vues |
| Jeton CSRF sur tous les formulaires d'écriture | `Controleur::champCsrf()` / `csrfValide()` |
| Régénération de l'identifiant de session à la connexion | `ControleurAdmin::verifierConnexion()` |
| Cookie de session `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS | `index.php` |
| Mots de passe hachés | `GestionUtilisateur` |
| Contrôle du type réel des photos (finfo + getimagesize) | `ControleurDevis::enregistrerPhotos()` |
| Anti-spam (champ piège, délai, quota) | `ControleurDevis` |
| Jeton de téléchargement des devis | `devis.token` |
| En-têtes CSP, X-Frame-Options, nosniff | `.htaccess` |
| Injection de contrôleur impossible | liste blanche `preg_match` dans `index.php` |

---

## 6. Auteur

Antonin Mouton — projet d'atelier professionnel, BTS SIO SLAM.
