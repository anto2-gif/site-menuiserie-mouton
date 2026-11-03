# Menuiserie Mouton — site vitrine et back-office

Site vitrine d'une menuiserie artisanale (fenêtres, portes, volets sur mesure) avec
catalogue, panier de devis, formulaire de demande et espace d'administration complet.

Projet réalisé dans le cadre de l'atelier professionnel **BTS SIO option SLAM**
(grille `zAP1_SIO2_SEMESTRE1_ATELIERPRO_WEB_AUTO_EVALUATION.docx`).

---

## 1. Stack technique

| Élément | Choix |
|---|---|
| Langage | PHP 8.1 (orienté objet, `declare(strict_types=1)`) |
| Base de données | MySQL 8.0 / MariaDB — PDO, requêtes préparées |
| Architecture | MVC maison, contrôleur frontal unique (`index.php`) |
| Front | HTML5 sémantique, CSS3 (variables, grille, `clamp()`), JavaScript ES6 natif |
| Dépendances | **aucune** (pas de Composer, pas de framework, pas de CDN JS) |

---

## 2. Installation

1. **Copier** le dossier dans la racine web de WAMP (`www/`).
2. **Créer la base** et importer le script fourni (il contient la structure, les
   données de démonstration, la fonction, les procédures et les triggers) :

   ```bash
   mysql -u root < configs/Mouton_boutique.sql
   ```

   En ligne de commande WAMP :

   ```bash
   C:\wamp64\bin\mysql\mysql8.0.31\bin\mysql.exe -u root < configs/Mouton_boutique.sql
   ```

3. **Configurer l'accès MySQL** : copier le modèle puis renseigner les identifiants.

   ```bash
   cp configs/mysql_config.example.class.php configs/mysql_config.class.php
   ```

   ```php
   class MySqlConfig {
       const HOST     = 'localhost';
       const DBNAME   = 'mouton_boutique';
       const USER     = 'root';
       const PASSWORD = '';
       const PORT     = '3306';
   }
   ```

   `configs/mysql_config.class.php` est exclu du dépôt par `.gitignore`
   (il contient les identifiants) : c'est le fichier à créer sur chaque poste.

4. **Ouvrir** `http://localhost/<dossier>/index.php`.

Le dossier `public/uploads/` doit être accessible en écriture (photos jointes aux
demandes de devis).

---

## 3. Comptes de démonstration

| Identifiant | Mot de passe | Rôle | Accès |
|---|---|---|---|
| `grandChef` | `MoutonAdmin2026!` | admin | back-office complet |
| `petitChef` | `MoutonPetitChef2026!` | admin | back-office complet |
| `commercial` | `MoutonCommercial2026!` | user | **refusé** (démonstration du contrôle d'accès par rôle) |

Les mots de passe sont stockés en **bcrypt** (`password_hash`). Le compte
`commercial` permet de montrer en soutenance qu'un utilisateur authentifié mais
non administrateur est rejeté (401 + message).

---

## 4. Architecture

```
index.php                     Contrôleur frontal : session, autoload, routage, erreurs
configs/
  chemins.class.php           Constantes de chemins (Chemins::VUES, MODELES, ...)
  variables_globales.class.php Données partagées par les vues (menu, catégories)
  mysql_config.example.class.php  Modèle de configuration à copier
  Mouton_boutique.sql         Script complet : structure + données + routines + triggers
  migration_v2.sql            Migration seule (ALTER users, fonction, procédures, triggers)
application/
  controleurs/                1 classe par domaine fonctionnel
    Controleur.class.php        Classe mère : CSRF, réponses JSON, messages flash, 404
    ControleurAccueil.class.php Accueil (produits, réalisations, avis)
    ControleurProduit.class.php Catalogue, page catégorie, recherche Ajax
    ControleurPanier.class.php  Panier en session (ajouter / modifier / retirer / vider / lister)
    ControleurDevis.class.php   Formulaire de devis (validation serveur + upload)
    ControleurAdmin.class.php   Connexion, tableau de bord, CRUD, devis, Ajax
    ControleurPage.class.php    Mentions légales, politique de confidentialité
  modeles/
    ModelePDO.class.php         Classe mère : connexion unique, requêtes préparées
    GestionBoutique.class.php   Produits, catégories, réalisations, devis, statistiques
    GestionUtilisateur.class.php Authentification multi-format + jeton « rester connecté »
    Panier.class.php            Logique du panier (ajout, quantités, totaux)
  vues/                       Gabarits publics + `partie_admin/` (back-office)
public/
  styles/style.css            Charte graphique (couleurs, typographie, mise en page)
  styles/composants.css       Composants (cartes, boutons, modales, formulaires, messages)
  styles/admin.css            Back-office (barre latérale, tableaux, édition en ligne)
  js/panier.js                Classe Panier (appels Ajax, modales, badge)
  js/main.js                  Recherche Ajax, validation du formulaire, menu mobile
  images/                     Images des produits + favicon
```

**Héritage** : `GestionBoutique`, `GestionUtilisateur` et `Panier` étendent
`ModelePDO` ; les sept contrôleurs étendent `Controleur`.

---

## 5. URL principales

| URL | Contenu |
|---|---|
| `index.php` | Accueil (hero, services, catalogue, réalisations, avis, devis) |
| `index.php?controleur=Produit&action=afficher` | Catalogue complet + recherche |
| `index.php?controleur=Produit&action=afficher&categorie=Fenêtres` | Page d'une catégorie (paramètre = libellé) |
| `index.php?controleur=Produit&action=rechercher&q=pvc` | Recherche Ajax (JSON) : identifiants filtrés + suggestions d'autocomplétion |
| `index.php?controleur=Panier&action=lister` | Contenu du panier (JSON) |
| `index.php?controleur=Admin&action=connexion` | Connexion au back-office |
| `index.php?controleur=Admin&action=index` | Tableau de bord (statistiques) |
| `index.php?controleur=Admin&action=produits` | CRUD produits (édition en ligne) |
| `index.php?controleur=Admin&action=categories` | CRUD catégories |
| `index.php?controleur=Admin&action=realisations` | CRUD réalisations |
| `index.php?controleur=Admin&action=devis` | Demandes de devis + changement de statut |
| `index.php?controleur=Page&action=mentions` | Mentions légales |
| `index.php?controleur=Page&action=confidentialite` | Politique de confidentialité |

Les anciennes URL (`index.php?action=admin&cas=...`, `index.php?action=api&...`)
restent acceptées et redirigées en interne : aucun lien déjà diffusé ne casse.

---

## 6. Base de données

Tables : `produits`, `categorie`, `realisations`, `devis`, `users`, plus les tables
héritées de la première version (`client`, `commande`, `ligne_commande`,
`produit`, `statut`).

**Objets programmés (traitement délégué au SGBD) :**

| Objet | Type | Rôle |
|---|---|---|
| `fn_prix_numerique(texte)` | fonction | Extrait le prix numérique de `"à partir de 1 800 €"` → `1800.00` (utilisée par les tris et statistiques) |
| `sp_rechercher_produits(mot)` | procédure | Recherche un produit sur nom, description, matériau et type |
| `sp_stats_boutique_v2()` | procédure | Renvoie en une requête les compteurs du tableau de bord |
| `sp_stats_boutique()` | procédure | Statistiques de la première version (conservée) |
| `trg_produits_avant_insertion` | trigger | Renseigne automatiquement `type_label` et `material_label` à l'insertion |
| `trg_produits_avant_maj` | trigger | Maintient les mêmes libellés à la mise à jour |

Les triggers évitent de dupliquer la table de correspondance code → libellé dans
le PHP : la cohérence est garantie au niveau de la base.

---

## 7. Sécurité mise en place

- **Mots de passe** : `bcrypt` en base, vérification via `password_verify`.
  Les anciens formats (`PBKDF2`, `SHA-1`) restent acceptés puis **rehachés**
  automatiquement en bcrypt à la première connexion réussie.
- **SQL** : 100 % de requêtes préparées (`prepare`/`execute`), jamais de
  concaténation de variables dans une requête.
- **XSS** : `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` sur toutes les sorties,
  y compris dans les attributs HTML et les réponses JSON.
- **CSRF** : jeton aléatoire en session, champ caché dans chaque formulaire et
  vérification systématique côté serveur (`hash_equals`).
- **Session** : cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS,
  `session_regenerate_id(true)` à la connexion.
- **« Rester connecté »** : jeton aléatoire de 32 octets ; seule son empreinte
  SHA-256 est stockée en base, le cookie ne contient jamais l'identifiant.
  Le jeton est supprimé à la déconnexion et expire au bout de 7 jours.
- **Contrôle d'accès** : vérification du rôle à chaque action du back-office,
  pas seulement à l'affichage du menu.
- **Uploads** : le type réel du fichier est vérifié avec `finfo` **et**
  `getimagesize` (le type annoncé par le navigateur n'est pas utilisé), l'extension
  est réimposée d'après ce type, la taille est plafonnée et le nom de fichier est
  régénéré aléatoirement (`devis_AAAAMMJJ_xxxx.jpg`).

---

## 8. Guide des captures d'écran

Captures à réaliser en **1440 px** de large (desktop) et **390 px** (mobile,
mode responsive des outils de développement). Chaque ligne correspond à un point
de la grille d'auto-évaluation.

| # | Ce qu'il faut montrer | Où |
|---|---|---|
| 1 | Page d'accueil complète (hero + services) | `index.php` |
| 2 | Navigation : menu fixe, lien actif, menu mobile (burger ouvert) | `index.php` puis 390 px |
| 3 | Pied de page : plan du site, coordonnées, liens légaux | bas de `index.php` |
| 4 | Catalogue : recherche, filtres par matériau et par type, compteur | `index.php?controleur=Produit&action=afficher` |
| 5 | Recherche Ajax en action (taper « pvc » → 2 résultats, sans rechargement) | catalogue, champ « Rechercher un produit » |
| 6 | Page d'une catégorie + fil d'Ariane | `index.php?controleur=Produit&action=afficher&categorie=Fenêtres` |
| 7 | Ajout au panier : modale de quantité (total qui se met à jour) | catalogue → « ➕ PANIER » |
| 8 | Panier rempli : lignes, quantités, total, bouton vider | icône panier en haut à droite |
| 9 | Formulaire de devis prérempli avec le panier | section « Votre projet commence ici » |
| 10 | Validation serveur : message d'erreur du formulaire | envoyer un devis incomplet |
| 11 | Pages légales (mentions, RGPD) | liens du pied de page |
| 12 | Page 404 personnalisée | `index.php?controleur=Produit&action=afficher&categorie=999` |
| 13 | Connexion au back-office + message d'erreur si mauvais mot de passe | `index.php?controleur=Admin&action=connexion` |
| 14 | Tableau de bord : statistiques + dernières demandes | après connexion (`grandChef`) |
| 15 | CRUD produits : tableau + ligne d'édition ouverte | `Admin&action=produits` |
| 16 | Contrôle de saisie Ajax : « Cette catégorie existe déjà. » / « Un produit porte déjà ce nom. » | `Admin&action=categories` puis `Admin&action=produits`, pendant la saisie |
| 17 | Gestion des devis : tableau, statut modifiable | `Admin&action=devis` |
| 18 | Accès refusé pour un compte non administrateur | connexion avec `commercial` |
| 19 | Code : classe mère `ModelePDO`, requêtes préparées | `application/modeles/ModelePDO.class.php` |
| 20 | Code : fonction, procédures et triggers | `configs/migration_v2.sql` |
| 21 | Base de données : structure et routines | phpMyAdmin, onglet « Routines » |

---

## 9. Tests de recette effectués

- Pages publiques : accueil, catalogue, catégorie, mentions, confidentialité → **200**.
- Recherche Ajax : `pvc` → `{"total":2}` ; filtrage du DOM sans rechargement.
- Panier : ajout (quantité 2), modification, retrait, vidage, totaux recalculés,
  badge et résumé du formulaire de devis synchronisés.
- Devis : données invalides → **422** + messages ; données valides → **200**,
  enregistrement en base et e-mail (désactivé en local, `mail()` indisponible).
- Back-office : accès sans session → **302** ; mauvais mot de passe → **401** ;
  compte `user` → **401** ; CSRF invalide → rejet ; suppression d'une catégorie
  non vide → refusée avec message.
- 404 : catégorie, produit et page inexistants.
- Responsive : 1440 px, 768 px et 390 px, aucun débordement horizontal.
- Autocomplétion : « chene » → 2 suggestions, navigation clavier (flèches,
  Entrée, Échap), grille filtrée sur le produit choisi.
- Contrôle d'existence Ajax : nom déjà pris → `existe: true` ; nom libre →
  `existe: false` ; appel sans session → **401**.
- Images : 6 photos de produits, 0 image cassée, 2 en WebP (1875 → 88 Ko,
  2237 → 98 Ko, 3038 → 201 Ko).
- Contrastes : 93 éléments textuels mesurés sur le catalogue et 169 sur
  l'accueil, **aucun** sous le seuil WCAG AA hors texte posé sur la photo du
  hero (`--text-light` → #736F66, doré de texte → #7F6029).

---

## 10. Limites connues

- L'envoi d'e-mail (`libs/mail.php`) nécessite un serveur SMTP : en local, la
  demande est enregistrée en base et la réponse indique `email_envoye: false`.
- Les photos jointes sont stockées dans `public/uploads/` (non versionné).
- Le site n'est pas encore déployé en ligne : la procédure d'hébergement
  (transfert FTP + import SQL + adaptation de `mysql_config`) reste à faire.
- `robots.txt` est prêt à la racine ; `sitemap.xml` doit être généré **après**
  la mise en ligne, une fois le domaine connu :
  `php tools/generer_sitemap.php https://www.votre-domaine.fr`, puis décommenter
  la ligne `Sitemap:` du `robots.txt`.
- L'autocomplétion ne porte que sur la section catalogue de l'accueil : la page
  `Produit&action=afficher` conserve les filtres mais pas le champ de recherche.
