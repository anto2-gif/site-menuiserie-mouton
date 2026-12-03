/**
 * main.js — interactions du site public Menuiserie Mouton.
 *
 * Sommaire :
 *  1. Navigation (scroll, menu mobile)
 *  2. Animations d'apparition
 *  3. Catalogue : filtres + recherche Ajax (ControleurProduit::rechercher)
 *  4. Modale produit et modale quantité
 *  5. Formulaire de devis (validation + envoi Ajax)
 *  6. Résumé du panier dans le formulaire
 *  7. Visionneuse : photos produits et réalisations en grand
 */

'use strict';

/** Produit en cours d'ajout au panier */
let currentProductForCart = null;

/** État du catalogue : filtre actif et résultat de recherche (null = pas de recherche) */
const etatCatalogue = {
    filtre: 'all',
    idsRecherches: null
};

document.addEventListener('DOMContentLoaded', () => {
    initialiserNavigation();
    initialiserAnimations();
    initialiserCatalogue();
    initialiserModales();
    initialiserFormulaireDevis();
    initialiserResumePanier();
    initialiserVisionneuse();
});

/* =========================================================
   1. NAVIGATION
   ========================================================= */
function initialiserNavigation() {
    const nav = document.getElementById('nav');
    if (nav) {
        const surScroll = () => nav.classList.toggle('scrolled', window.scrollY > 40);
        window.addEventListener('scroll', surScroll, { passive: true });
        surScroll();
    }

    const burger = document.getElementById('burgerBtn');
    const tiroir = document.getElementById('navDrawer');
    if (!burger || !tiroir) return;

    const basculer = (ouvrir) => {
        tiroir.classList.toggle('open', ouvrir);
        burger.setAttribute('aria-expanded', String(ouvrir));
        document.body.style.overflow = ouvrir ? 'hidden' : '';
    };

    burger.addEventListener('click', () => basculer(!tiroir.classList.contains('open')));
    tiroir.querySelectorAll('a').forEach((lien) => lien.addEventListener('click', () => basculer(false)));

    document.addEventListener('keydown', (evenement) => {
        if (evenement.key === 'Escape') basculer(false);
    });
}

/* =========================================================
   2. ANIMATIONS
   ========================================================= */
function initialiserAnimations() {
    const elements = document.querySelectorAll('.reveal');
    if (elements.length === 0) return;

    if (!('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('visible'));
        return;
    }

    const observateur = new IntersectionObserver((entrees) => {
        entrees.forEach((entree) => {
            if (entree.isIntersecting) {
                entree.target.classList.add('visible');
                observateur.unobserve(entree.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    elements.forEach((element) => observateur.observe(element));
}

/* =========================================================
   3. CATALOGUE : FILTRES + RECHERCHE AJAX
   ========================================================= */
function initialiserCatalogue() {
    const grille = document.getElementById('productsGrid');
    if (!grille) return;

    // --- Filtres par matériau / type ---
    const boutonsFiltre = document.querySelectorAll('.filter-btn');
    boutonsFiltre.forEach((bouton) => {
        bouton.addEventListener('click', () => {
            boutonsFiltre.forEach((autre) => autre.classList.remove('active'));
            bouton.classList.add('active');
            etatCatalogue.filtre = bouton.dataset.filter || 'all';
            appliquerFiltres();
        });
    });

    // --- Recherche Ajax (débounce 300 ms) ---
    const champ = document.getElementById('rechercheProduit');
    const statut = document.getElementById('rechercheStatut');
    const reinitialiser = document.getElementById('reinitialiserRecherche');

    if (champ) {
        let minuteur = null;
        const suggestionnaire = initialiserSuggestions(champ, statut);

        champ.addEventListener('input', () => {
            clearTimeout(minuteur);
            const recherche = champ.value.trim();

            if (recherche.length < 2) {
                etatCatalogue.idsRecherches = null;
                if (statut) statut.textContent = '';
                suggestionnaire.fermer();
                appliquerFiltres();
                return;
            }

            minuteur = setTimeout(async () => {
                try {
                    const url = champ.dataset.urlRecherche + '&q=' + encodeURIComponent(recherche);
                    const reponse = await fetch(url, { credentials: 'same-origin' });
                    const donnees = await reponse.json();

                    etatCatalogue.idsRecherches = donnees.success ? donnees.ids.map(Number) : null;

                    if (statut) {
                        statut.textContent = donnees.success
                            ? donnees.total + ' résultat' + (donnees.total > 1 ? 's' : '')
                            : '';
                    }
                    suggestionnaire.afficher(donnees.success ? donnees.suggestions : []);
                    appliquerFiltres();
                } catch (erreur) {
                    console.error('[Recherche] Erreur :', erreur);
                    if (statut) statut.textContent = '';
                    suggestionnaire.fermer();
                }
            }, 250);
        });

        // Fermer la liste dès que le champ perd le focus (clic ailleurs)
        champ.addEventListener('blur', () => window.setTimeout(suggestionnaire.fermer, 120));

        if (reinitialiser) {
            reinitialiser.addEventListener('click', () => {
                champ.value = '';
                etatCatalogue.idsRecherches = null;
                if (statut) statut.textContent = '';
                suggestionnaire.fermer();
                appliquerFiltres();
                champ.focus();
            });
        }
    }

    appliquerFiltres();
}

/**
 * Applique le filtre actif ET le résultat de recherche sur les cartes affichées.
 */
function appliquerFiltres() {
    const grille = document.getElementById('productsGrid');
    if (!grille) return;

    const cartes = grille.querySelectorAll('.product-card');
    let visibles = 0;

    cartes.forEach((carte) => {
        const correspondFiltre =
            etatCatalogue.filtre === 'all' ||
            carte.dataset.material === etatCatalogue.filtre ||
            carte.dataset.type === etatCatalogue.filtre;

        const correspondRecherche =
            etatCatalogue.idsRecherches === null ||
            etatCatalogue.idsRecherches.includes(Number(carte.dataset.productId));

        const afficher = correspondFiltre && correspondRecherche;
        carte.hidden = !afficher;
        carte.style.display = afficher ? '' : 'none';

        if (afficher) visibles++;
    });

    const compteur = document.getElementById('catalogueCompteur');
    if (compteur) {
        compteur.textContent = visibles + ' produit' + (visibles > 1 ? 's' : '') + ' affiché' + (visibles > 1 ? 's' : '');
    }

    const messageVide = document.getElementById('catalogueVide');
    if (messageVide) messageVide.hidden = visibles !== 0;
}

/**
 * Autocomplétion du champ de recherche (motif ARIA combobox + listbox).
 *
 * Les suggestions viennent de la même requête Ajax que le filtrage :
 * ControleurProduit::rechercher renvoie « ids » (grille) et « suggestions »
 * (liste déroulante). Le clavier est entièrement supporté : flèches, Entrée,
 * Échap.
 *
 * @param {HTMLInputElement} champ
 * @param {HTMLElement|null} statut
 * @returns {{afficher: Function, fermer: Function}}
 */
function initialiserSuggestions(champ, statut) {
    const liste = document.getElementById('suggestionsProduit');
    const inactif = { afficher: () => {}, fermer: () => {} };
    if (!liste) return inactif;

    let suggestions = [];
    let actif = -1;

    const fermer = () => {
        liste.hidden = true;
        liste.innerHTML = '';
        suggestions = [];
        actif = -1;
        champ.setAttribute('aria-expanded', 'false');
        champ.removeAttribute('aria-activedescendant');
    };

    const surligner = (index) => {
        const options = liste.querySelectorAll('[role="option"]');
        options.forEach((option, i) => option.setAttribute('aria-selected', String(i === index)));
        actif = index;
        if (options[index]) {
            champ.setAttribute('aria-activedescendant', options[index].id);
            options[index].scrollIntoView({ block: 'nearest' });
        } else {
            champ.removeAttribute('aria-activedescendant');
        }
    };

    const choisir = (index) => {
        const suggestion = suggestions[index];
        if (!suggestion) return;

        champ.value = suggestion.nom;
        etatCatalogue.idsRecherches = [Number(suggestion.id)];
        if (statut) statut.textContent = '1 résultat';
        appliquerFiltres();
        fermer();

        const carte = document.querySelector('.product-card[data-product-id="' + suggestion.id + '"]');
        if (carte) carte.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    const afficher = (donnees) => {
        suggestions = Array.isArray(donnees) ? donnees : [];
        actif = -1;
        liste.innerHTML = '';

        if (suggestions.length === 0) {
            fermer();
            return;
        }

        suggestions.forEach((suggestion, index) => {
            const option = document.createElement('li');
            option.className = 'suggestion-item';
            option.id = 'suggestion-' + suggestion.id;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');

            const nom = document.createElement('span');
            nom.className = 'suggestion-nom';
            nom.textContent = suggestion.nom;

            const details = document.createElement('span');
            details.className = 'suggestion-details';
            details.textContent = [suggestion.details, suggestion.prix].filter(Boolean).join(' · ');

            option.append(nom, details);
            option.addEventListener('mousedown', (evenement) => {
                evenement.preventDefault();
                choisir(index);
            });

            liste.appendChild(option);
        });

        liste.hidden = false;
        champ.setAttribute('aria-expanded', 'true');
    };

    champ.addEventListener('keydown', (evenement) => {
        if (liste.hidden) {
            if (evenement.key === 'ArrowDown' && suggestions.length > 0) {
                evenement.preventDefault();
                afficher(suggestions);
                surligner(0);
            }
            return;
        }

        switch (evenement.key) {
            case 'ArrowDown':
                evenement.preventDefault();
                surligner((actif + 1) % suggestions.length);
                break;
            case 'ArrowUp':
                evenement.preventDefault();
                surligner(actif <= 0 ? suggestions.length - 1 : actif - 1);
                break;
            case 'Enter':
                if (actif >= 0) {
                    evenement.preventDefault();
                    choisir(actif);
                }
                break;
            case 'Escape':
                fermer();
                break;
            default:
                break;
        }
    });

    return { afficher, fermer };
}

/* =========================================================
   4. MODALES
   ========================================================= */
function initialiserModales() {
    const surcouche = document.getElementById('modalOverlay');
    const fermer = document.getElementById('modalClose');

    const fermerModal = () => {
        if (surcouche) surcouche.classList.remove('active');
        document.body.style.overflow = '';
    };

    if (fermer) fermer.addEventListener('click', fermerModal);
    if (surcouche) {
        surcouche.addEventListener('click', (e) => {
            if (e.target === surcouche) fermerModal();
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach((bouton) => {
        bouton.addEventListener('click', () => {
            const modal = document.getElementById(bouton.dataset.closeModal);
            if (modal) modal.classList.remove('active');
            document.body.style.overflow = '';
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('.modal-overlay.active').forEach((modal) => {
            modal.classList.remove('active');
        });
        document.body.style.overflow = '';
    });

    // Boutons « Ajouter au panier » des cartes produit
    document.querySelectorAll('[data-add-panier]').forEach((bouton) => {
        bouton.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const carte = bouton.closest('[data-product-id]');
            if (carte) ouvrirModalQuantite(carte);
        });
    });

    // Bouton « Détails » des cartes produit
    document.querySelectorAll('[data-details-btn]').forEach((bouton) => {
        bouton.addEventListener('click', () => openModal(bouton.closest('[data-product-id]')));
    });

    // Modale quantité : boutons +/-, saisie et confirmation
    document.querySelectorAll('[data-qty-pas]').forEach((bouton) => {
        bouton.addEventListener('click', () => updateQtyDisplay(Number(bouton.dataset.qtyPas)));
    });

    const champQuantite = document.getElementById('qtyInput');
    if (champQuantite) champQuantite.addEventListener('input', () => updateQtyDisplay());

    const boutonConfirmer = document.getElementById('qtyConfirmBtn');
    if (boutonConfirmer) boutonConfirmer.addEventListener('click', confirmAddToCart);

    const boutonPanierDetails = document.getElementById('modalAddToCart');
    if (boutonPanierDetails) boutonPanierDetails.addEventListener('click', openQtyModalFromDetails);
}

/**
 * Affiche la modale de détail d'un produit.
 */
function openModal(carte) {
    if (!carte) return;

    const surcouche = document.getElementById('modalOverlay');
    if (!surcouche) return;

    document.getElementById('modalName').textContent = carte.dataset.name || '';
    document.getElementById('modalType').textContent =
        (carte.dataset.materialLabel || '') + ' · ' + (carte.dataset.typeLabel || '');
    document.getElementById('modalDesc').textContent = carte.dataset.desc || '';

    const zoneImage = document.getElementById('modalImg');
    const image = carte.querySelector('.product-image img');
    const fond = carte.querySelector('.product-image-bg');
    zoneImage.innerHTML = '';

    if (image) {
        const balise = document.createElement('img');
        balise.src = image.src;
        balise.alt = image.alt;
        balise.loading = 'lazy';
        zoneImage.appendChild(balise);
    } else if (fond) {
        zoneImage.className = 'modal-img ' + (fond.className || '');
    }

    const specifications = [
        ['Prix indicatif', carte.dataset.prix],
        ['Isolation', carte.dataset.uw],
        ['Dimensions', carte.dataset.dims],
        ['Coloris', carte.dataset.couleur]
    ].filter(([, valeur]) => valeur && valeur.trim() !== '');

    document.getElementById('modalSpecs').innerHTML = specifications
        .map(([libelle, valeur]) => `
          <dl class="modal-spec">
            <dt>${libelle}</dt>
            <dd>${valeur}</dd>
          </dl>`)
        .join('');

    surcouche.classList.add('active');
    document.body.style.overflow = 'hidden';
}

/**
 * Ouvre la modale de choix de quantité pour une carte produit.
 */
function ouvrirModalQuantite(carte) {
    currentProductForCart = carte;

    document.getElementById('qtyProductName').textContent = carte.dataset.name || '';
    document.getElementById('qtyProductPrice').textContent = carte.dataset.prix || '';
    document.getElementById('qtyInput').value = '1';
    updateQtyDisplay();

    const modal = document.getElementById('qtyModal');
    if (modal) modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    document.getElementById('qtyInput').focus();
}

/**
 * Ouvre la modale quantité depuis la fiche produit détaillée.
 */
function openQtyModalFromDetails() {
    const nom = document.getElementById('modalName').textContent;
    const carte = Array.from(document.querySelectorAll('[data-product-id]'))
        .find((c) => c.dataset.name === nom);

    if (carte) {
        document.getElementById('modalOverlay').classList.remove('active');
        ouvrirModalQuantite(carte);
    }
}

/**
 * Met à jour l'affichage du prix en fonction de la quantité saisie.
 */
function updateQtyDisplay(delta = 0) {
    const champ = document.getElementById('qtyInput');
    if (!champ) return;

    let quantite = parseInt(champ.value, 10);
    if (Number.isNaN(quantite)) quantite = 1;

    if (delta) {
        quantite = Math.max(1, Math.min(20, quantite + delta));
        champ.value = String(quantite);
    }

    if (!currentProductForCart) return;

    const prixUnitaire = parseFloat(currentProductForCart.dataset.prixNum) || 0;
    const total = prixUnitaire * quantite;

    const zoneTotal = document.getElementById('qtyTotalPrice');
    if (zoneTotal) {
        zoneTotal.textContent = total > 0
            ? 'À partir de ' + new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(total) + ' €'
            : 'Sur devis';
    }
}

/**
 * Valide l'ajout au panier puis ouvre le récapitulatif.
 */
async function confirmAddToCart() {
    if (!currentProductForCart) return;

    const quantite = parseInt(document.getElementById('qtyInput').value, 10) || 1;
    const idProduit = Number(currentProductForCart.dataset.productId);

    const bouton = document.getElementById('qtyConfirmBtn');
    if (bouton) bouton.disabled = true;

    const succes = window.panier
        ? await window.panier.ajouter(idProduit, quantite)
        : false;

    if (bouton) bouton.disabled = false;

    if (!succes) {
        alert('Impossible d\'ajouter ce produit au panier. Merci de réessayer.');
        return;
    }

    document.getElementById('qtyModal').classList.remove('active');
    document.getElementById('panierModal').classList.add('active');
    currentProductForCart = null;
}

/* =========================================================
   5. FORMULAIRE DE DEVIS
   ========================================================= */
function initialiserFormulaireDevis() {
    const formulaire = document.getElementById('devisForm');
    if (!formulaire) return;

    initialiserZonePhotos();
    horodaterFormulaire();

    const messages = {
        prenom: 'Le prénom est requis (2 caractères minimum).',
        nom: 'Le nom est requis (2 caractères minimum).',
        email: 'Une adresse e-mail valide est requise.',
        phone: 'Le numéro de téléphone est invalide.',
        projet: 'Merci de choisir un type de projet.',
        description: 'Décrivez votre projet en 10 caractères minimum.'
    };

    formulaire.querySelectorAll('input, select, textarea').forEach((champ) => {
        champ.addEventListener('blur', () => validerChamp(champ, messages));
        champ.addEventListener('input', () => {
            if (champ.classList.contains('field-error')) validerChamp(champ, messages);
        });
    });

    formulaire.addEventListener('submit', async (evenement) => {
        evenement.preventDefault();

        // La demande ne peut être envoyée que depuis un compte client.
        // Le serveur refuse aussi l'envoi (ControleurDevis), ce contrôle
        // évite seulement d'afficher une erreur brute au visiteur.
        if (formulaire.dataset.connecte !== '1') {
            window.location.href = formulaire.dataset.urlConnexion
                || 'index.php?controleur=Compte&action=connexion';
            return;
        }

        let valide = true;
        formulaire.querySelectorAll('input, select, textarea').forEach((champ) => {
            if (!validerChamp(champ, messages)) valide = false;
        });

        if (!valide) {
            const premiereErreur = formulaire.querySelector('.field-error');
            if (premiereErreur) {
                premiereErreur.scrollIntoView({ behavior: 'smooth', block: 'center' });
                premiereErreur.focus();
            }
            return;
        }

        const bouton = document.getElementById('submitBtn');
        const texteInitial = bouton.textContent;
        bouton.disabled = true;
        bouton.textContent = 'Envoi en cours…';

        try {
            const donnees = new FormData(formulaire);
            if (window.panier) {
                donnees.set('panier', JSON.stringify(window.panier.items));
            }

            const reponse = await fetch('index.php?controleur=Devis&action=envoyer', {
                method: 'POST',
                body: donnees
            });
            const resultat = await reponse.json();

            // Session client expirée pendant la saisie : on renvoie vers la
            // connexion, le panier de la session est conservé.
            if (reponse.status === 401 && resultat.connexion) {
                window.location.href = resultat.connexion;
                return;
            }

            if (resultat.success) {
                bouton.textContent = '✓ Demande envoyée !';
                bouton.style.background = '#2E7D4F';
                formulaire.reset();
                afficherPhotosChoisies();
                horodaterFormulaire();

                const resume = document.getElementById('panierSummary');
                if (resume) resume.innerHTML = '<em>Demande envoyée — panier remis à zéro.</em>';

                // Le panier de session est vidé côté serveur : sinon il
                // réapparaîtrait au prochain chargement de page.
                if (window.panier) await window.panier.vider(true);
            } else {
                bouton.textContent = '❌ ' + (resultat.message || 'Erreur lors de l\'envoi');
                bouton.style.background = '#C0392B';
            }
        } catch (erreur) {
            console.error('[Devis] Erreur :', erreur);
            bouton.textContent = '❌ Connexion au serveur impossible';
            bouton.style.background = '#C0392B';
        } finally {
            setTimeout(() => {
                bouton.disabled = false;
                bouton.style.background = '';
                bouton.textContent = texteInitial;
            }, 4000);
        }
    });
}

/**
 * Renseigne l'horodatage du formulaire (contrôle anti-spam côté serveur).
 */
function horodaterFormulaire() {
    const champ = document.getElementById('horodatage');
    if (champ) {
        champ.value = String(Date.now());
    }
}

/**
 * Valide un champ et affiche / retire le message d'erreur.
 */
function validerChamp(champ, messages) {
    const nom = champ.name;
    let valide = true;
    let message = messages[nom] || 'Champ invalide.';
    const valeur = (champ.value || '').trim();

    if (champ.hasAttribute('required') && valeur === '') {
        valide = false;
    } else if (valeur !== '') {
        if (nom === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(valeur)) {
            valide = false;
        }
        if (nom === 'phone' && !/^[0-9+\s().-]{9,20}$/.test(valeur)) {
            valide = false;
            message = 'Format de téléphone invalide (ex : 06 12 34 56 78).';
        }
        if (nom === 'prenom' && valeur.length < 2) valide = false;
        if (nom === 'nom' && valeur.length < 2) valide = false;
        if (nom === 'description' && valeur.length < 10) {
            valide = false;
            message = 'La description doit contenir au moins 10 caractères.';
        }
    }

    const ancienMessage = champ.parentElement.querySelector('.field-error-msg');
    if (ancienMessage) ancienMessage.remove();

    if (!valide) {
        champ.classList.add('field-error');
        champ.setAttribute('aria-invalid', 'true');
        const alerte = document.createElement('span');
        alerte.className = 'field-error-msg';
        alerte.textContent = message;
        champ.parentElement.appendChild(alerte);
    } else {
        champ.classList.remove('field-error');
        champ.removeAttribute('aria-invalid');
    }

    return valide;
}

/* =========================================================
   5 bis. ZONE DE DÉPÔT DES PHOTOS
   ========================================================= */

/** Nombre maximal de photos (identique à ControleurDevis::NB_MAX_PHOTOS) */
const PHOTOS_MAX = 5;

/** Taille maximale d'une photo (identique à ControleurDevis::TAILLE_MAX_PHOTO) */
const PHOTO_TAILLE_MAX = 10 * 1024 * 1024;

/**
 * Rend la zone « Photos » réellement utilisable : clic, clavier et glisser-déposer.
 */
function initialiserZonePhotos() {
    const zone = document.querySelector('.upload-area');
    const champ = document.getElementById('photoInput');
    if (!zone || !champ) return;

    zone.addEventListener('click', (evenement) => {
        // Évite la boucle : le clic programmé sur le champ remonte jusqu'à la zone
        if (evenement.target === champ) return;
        champ.click();
    });

    zone.addEventListener('keydown', (evenement) => {
        if (evenement.key === 'Enter' || evenement.key === ' ') {
            evenement.preventDefault();
            champ.click();
        }
    });

    champ.addEventListener('change', afficherPhotosChoisies);

    ['dragenter', 'dragover'].forEach((type) => {
        zone.addEventListener(type, (evenement) => {
            evenement.preventDefault();
            zone.classList.add('upload-area-active');
        });
    });

    zone.addEventListener('dragleave', () => zone.classList.remove('upload-area-active'));

    zone.addEventListener('drop', (evenement) => {
        evenement.preventDefault();
        zone.classList.remove('upload-area-active');
        if (!evenement.dataTransfer || evenement.dataTransfer.files.length === 0) return;

        const transfert = new DataTransfer();
        Array.from(evenement.dataTransfer.files)
            .filter((fichier) => fichier.type.startsWith('image/'))
            .slice(0, PHOTOS_MAX)
            .forEach((fichier) => transfert.items.add(fichier));

        champ.files = transfert.files;
        afficherPhotosChoisies();
    });
}

/**
 * Liste les photos retenues et signale celles qui dépassent la limite.
 */
function afficherPhotosChoisies() {
    const champ = document.getElementById('photoInput');
    const liste = document.getElementById('uploadListe');
    if (!champ || !liste) return;

    const fichiers = Array.from(champ.files || []);
    liste.innerHTML = '';

    fichiers.forEach((fichier, index) => {
        const tropLourde = fichier.size > PHOTO_TAILLE_MAX;
        const ligne = document.createElement('li');
        ligne.className = tropLourde ? 'upload-item upload-item-erreur' : 'upload-item';
        ligne.textContent = (index + 1) + '. ' + fichier.name
            + ' — ' + Math.round(fichier.size / 1024) + ' Ko'
            + (tropLourde ? ' (dépasse 10 Mo)' : '')
            + (index >= PHOTOS_MAX ? ' (seules 5 photos sont envoyées)' : '');
        liste.appendChild(ligne);
    });

    const message = document.querySelector('.upload-area p');
    if (message) {
        message.textContent = fichiers.length > 0
            ? fichiers.length + ' photo(s) prête(s) à être envoyée(s)'
            : 'Glissez vos photos ici ou cliquez pour parcourir';
    }
}

/* =========================================================
   6. RÉSUMÉ DU PANIER DANS LE FORMULAIRE
   ========================================================= */
function initialiserResumePanier() {
    const resume = document.getElementById('panierSummary');
    const champCache = document.getElementById('panierData');
    if (!resume) return;

    const rafraichir = (items) => {
        if (!items || items.length === 0) {
            resume.innerHTML = '<em>Aucun produit sélectionné</em><br>'
                + '<small>Ajoutez des produits depuis le catalogue pour les joindre à votre demande.</small>';
            if (champCache) champCache.value = '[]';
            return;
        }

        const lignes = items
            .map((item) => '<li>' + echapperHtml(item.name) + ' (×' + item.qty + ')</li>')
            .join('');

        resume.innerHTML = '<strong>' + items.length + ' produit(s) dans votre demande :</strong>'
            + '<ul class="resume-liste">' + lignes + '</ul>';

        if (champCache) champCache.value = JSON.stringify(items);
    };

    document.addEventListener('panier:maj', (evenement) => rafraichir(evenement.detail.items));
}

/* =========================================================
   7. VISIONNEUSE (photos en grand)
   ========================================================= */

/**
 * Agrandit une photo produit ou réalisation dans une visionneuse plein écran.
 *
 * Les liens portent déjà l'URL de l'image : sans JavaScript, un clic ouvre
 * simplement la photo dans le navigateur, rien n'est perdu.
 *
 * Navigation : flèches ← →, glisser sur mobile, boutons, Échap pour fermer.
 * Le groupe (`data-visionneuse` = « produits » ou « realisations ») limite
 * le défilement aux photos du même bloc.
 */
function initialiserVisionneuse() {
    const liens = Array.from(document.querySelectorAll('[data-visionneuse]'));
    if (liens.length === 0) return;

    const boite = document.createElement('div');
    boite.id = 'visionneuse';
    boite.className = 'visionneuse';
    boite.setAttribute('role', 'dialog');
    boite.setAttribute('aria-modal', 'true');
    boite.setAttribute('aria-label', 'Photo agrandie');
    boite.innerHTML = [
        '<button type="button" class="visionneuse-fermer" aria-label="Fermer la photo (Échap)">✕</button>',
        '<button type="button" class="visionneuse-fleche visionneuse-prec" aria-label="Photo précédente">‹</button>',
        '<figure class="visionneuse-cadre">',
        '  <img class="visionneuse-image" alt="">',
        '  <figcaption class="visionneuse-legende"></figcaption>',
        '</figure>',
        '<button type="button" class="visionneuse-fleche visionneuse-suiv" aria-label="Photo suivante">›</button>',
        '<p class="visionneuse-compteur" aria-live="polite"></p>'
    ].join('');
    document.body.appendChild(boite);

    const image = boite.querySelector('.visionneuse-image');
    const legende = boite.querySelector('.visionneuse-legende');
    const compteur = boite.querySelector('.visionneuse-compteur');
    const boutonFermer = boite.querySelector('.visionneuse-fermer');
    const flechePrec = boite.querySelector('.visionneuse-prec');
    const flecheSuiv = boite.querySelector('.visionneuse-suiv');

    let lienActif = null;
    let focusAvant = null;

    /** Photos du même groupe réellement visibles (une carte filtrée est ignorée). */
    const photosDuGroupe = (groupe) => liens.filter((lien) =>
        lien.dataset.visionneuse === groupe && lien.getClientRects().length > 0);

    const ouvrir = (lien) => {
        if (!lien) return;
        if (!boite.classList.contains('open')) focusAvant = document.activeElement;

        lienActif = lien;
        const texte = lien.dataset.legende || '';

        image.src = lien.getAttribute('href') || '';
        image.alt = texte;
        legende.textContent = texte;

        const liste = photosDuGroupe(lien.dataset.visionneuse);
        const rang = liste.indexOf(lien);

        compteur.textContent = liste.length > 1 ? (rang + 1) + ' / ' + liste.length : '';
        boite.classList.toggle('visionneuse-unique', liste.length < 2);

        boite.classList.add('open');
        document.body.classList.add('visionneuse-ouverte');
        boutonFermer.focus();
    };

    const fermer = () => {
        if (!boite.classList.contains('open')) return;
        boite.classList.remove('open');
        document.body.classList.remove('visionneuse-ouverte');
        image.removeAttribute('src');

        const retour = focusAvant && document.contains(focusAvant) ? focusAvant : lienActif;
        if (retour) retour.focus({ preventScroll: true });

        focusAvant = null;
        lienActif = null;
    };

    const deplacer = (pas) => {
        if (!lienActif) return;
        const liste = photosDuGroupe(lienActif.dataset.visionneuse);
        if (liste.length < 2) return;

        const rang = liste.indexOf(lienActif);
        ouvrir(liste[(rang + pas + liste.length) % liste.length]);
    };

    liens.forEach((lien) => {
        lien.addEventListener('click', (evenement) => {
            // On laisse le navigateur gérer « ouvrir dans un nouvel onglet »
            if (evenement.button !== 0 || evenement.metaKey || evenement.ctrlKey
                || evenement.shiftKey || evenement.altKey) return;
            evenement.preventDefault();
            ouvrir(lien);
        });
    });

    boutonFermer.addEventListener('click', fermer);
    flechePrec.addEventListener('click', () => deplacer(-1));
    flecheSuiv.addEventListener('click', () => deplacer(1));
    boite.addEventListener('click', (evenement) => {
        if (evenement.target === boite) fermer();
    });

    document.addEventListener('keydown', (evenement) => {
        if (!boite.classList.contains('open')) return;

        if (evenement.key === 'Escape') {
            evenement.preventDefault();
            fermer();
        } else if (evenement.key === 'ArrowLeft') {
            evenement.preventDefault();
            deplacer(-1);
        } else if (evenement.key === 'ArrowRight') {
            evenement.preventDefault();
            deplacer(1);
        } else if (evenement.key === 'Tab') {
            // Le focus tourne entre les trois boutons, sans sortir de la boîte
            const boutons = [boutonFermer, flechePrec, flecheSuiv];
            const rang = boutons.indexOf(document.activeElement);
            evenement.preventDefault();
            boutons[(rang + (evenement.shiftKey ? -1 : 1) + boutons.length) % boutons.length].focus();
        }
    });
}

/**
 * Échappe une chaîne avant insertion dans le DOM.
 */
function echapperHtml(texte) {
    const conteneur = document.createElement('div');
    conteneur.textContent = String(texte ?? '');
    return conteneur.innerHTML;
}
