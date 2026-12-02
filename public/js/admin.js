/**
 * admin.js — interactions du back-office Menuiserie Mouton.
 *
 * Aucun gestionnaire n'est écrit dans le HTML : tout passe par des attributs
 * data-* et une écoute déléguée, ce qui permet une Content-Security-Policy
 * stricte (script-src 'self').
 *
 *  data-bascule="id"   → affiche / masque la ligne d'édition en ligne
 *  data-confirmer="…"  → demande confirmation avant l'envoi du formulaire
 *  data-soumettre      → envoie le formulaire dès que la valeur change
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    initialiserEditeurs();
    initialiserConfirmations();
    initialiserSoumissionAuto();
    initialiserVerificationsExistence();
});

/**
 * Affiche / masque une ligne d'édition en ligne (produits, catégories,
 * réalisations).
 */
function basculerLigne(id) {
    const ligne = document.getElementById(id);
    if (!ligne) return;

    const ouverte = ligne.style.display !== 'none';
    ligne.style.display = ouverte ? 'none' : 'table-row';

    if (!ouverte) {
        const premierChamp = ligne.querySelector('input, select, textarea');
        if (premierChamp) premierChamp.focus();
    }
}

function initialiserEditeurs() {
    document.querySelectorAll('[data-bascule]').forEach((bouton) => {
        bouton.addEventListener('click', () => basculerLigne(bouton.dataset.bascule));
    });
}

/**
 * Confirmation avant une suppression : remplace les anciens
 * onsubmit="return confirm('…')".
 */
function initialiserConfirmations() {
    document.querySelectorAll('form[data-confirmer]').forEach((formulaire) => {
        formulaire.addEventListener('submit', (evenement) => {
            if (!window.confirm(formulaire.dataset.confirmer)) {
                evenement.preventDefault();
            }
        });
    });
}

/**
 * Envoi immédiat du formulaire quand un sélecteur change (statut d'un devis).
 */
function initialiserSoumissionAuto() {
    document.querySelectorAll('[data-soumettre]').forEach((champ) => {
        champ.addEventListener('change', () => {
            if (champ.form) champ.form.submit();
        });
    });
}

/**
 * Vérifie en Ajax si une valeur (libellé de catégorie, nom de produit)
 * existe déjà en base, pendant la saisie.
 */
function initialiserVerificationsExistence() {
    const verifications = [
        {
            champ: 'libelleCateg',
            zone: 'verifCategorie',
            url: 'index.php?controleur=Admin&action=verifierCategorie',
            parametre: 'libelle'
        },
        {
            champ: 'nomProduit',
            zone: 'verifProduit',
            url: 'index.php?controleur=Admin&action=verifierProduit',
            parametre: 'nom'
        }
    ];

    verifications.forEach((verification) => {
        const champ = document.getElementById(verification.champ);
        const zoneMessage = document.getElementById(verification.zone);
        if (!champ || !zoneMessage) return;

        let minuteur = null;

        champ.addEventListener('input', () => {
            clearTimeout(minuteur);
            const valeur = champ.value.trim();

            if (valeur.length < 2) {
                zoneMessage.textContent = '';
                zoneMessage.className = 'form-hint';
                return;
            }

            minuteur = setTimeout(async () => {
                try {
                    const url = verification.url + '&' + verification.parametre
                        + '=' + encodeURIComponent(valeur);
                    const reponse = await fetch(url, { credentials: 'same-origin' });
                    const donnees = await reponse.json();
                    zoneMessage.textContent = donnees.message || '';
                    zoneMessage.className = donnees.existe
                        ? 'form-hint form-hint-erreur'
                        : 'form-hint form-hint-ok';
                } catch (erreur) {
                    zoneMessage.textContent = '';
                }
            }, 300);
        });
    });
}
