/**
 * compte.js — contrôles du formulaire de compte client.
 *
 * - vérifie en Ajax la disponibilité du pseudo pendant la saisie ;
 * - contrôle les champs avant l'envoi (mêmes règles que le serveur) ;
 * - le serveur refait tous les contrôles (ControleurCompte).
 */

'use strict';

(function () {
    const formulaire = document.getElementById('compteForm');
    if (!formulaire) return;

    const champPseudo = document.getElementById('identifiant');
    const statutPseudo = document.getElementById('pseudoStatut');
    const urlPseudo = champPseudo ? champPseudo.dataset.urlPseudo : '';

    let pseudoDisponible = null;
    let minuteur = null;

    /**
     * Interroge le serveur sur la disponibilité du pseudo (inscription).
     */
    async function verifierPseudo() {
        if (!champPseudo || !statutPseudo || !urlPseudo) return;

        const pseudo = champPseudo.value.trim();

        if (pseudo.length < 3) {
            statutPseudo.textContent = '';
            statutPseudo.className = 'compte-statut';
            champPseudo.classList.remove('field-error');
            pseudoDisponible = null;
            return;
        }

        statutPseudo.textContent = 'Vérification du pseudo…';
        statutPseudo.className = 'compte-statut';

        try {
            const reponse = await fetch(urlPseudo + '&pseudo=' + encodeURIComponent(pseudo), {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const resultat = await reponse.json();

            // Une réponse plus ancienne ne doit pas écraser la saisie en cours
            if (champPseudo.value.trim() !== pseudo) return;

            pseudoDisponible = resultat.disponible === true;
            statutPseudo.textContent = (pseudoDisponible ? '✓ ' : '✕ ') + (resultat.message || '');
            statutPseudo.className = 'compte-statut ' + (pseudoDisponible ? 'est-ok' : 'est-erreur');
            champPseudo.classList.toggle('field-error', !pseudoDisponible);
            champPseudo.setAttribute('aria-invalid', pseudoDisponible ? 'false' : 'true');
        } catch (erreur) {
            console.error('[Compte] Vérification du pseudo impossible :', erreur);
            statutPseudo.textContent = '';
            statutPseudo.className = 'compte-statut';
            pseudoDisponible = null;
        }
    }

    if (champPseudo && urlPseudo) {
        champPseudo.addEventListener('input', () => {
            clearTimeout(minuteur);
            // Tant que la nouvelle valeur n'est pas vérifiée, on ne bloque pas
            // l'envoi sur l'ancien résultat.
            pseudoDisponible = null;
            minuteur = setTimeout(verifierPseudo, 400);
        });
        champPseudo.addEventListener('blur', verifierPseudo);
    }

    /**
     * Message d'erreur d'un champ (mêmes règles que ControleurCompte).
     */
    function messageErreur(champ) {
        const valeur = champ.value;
        const propre = valeur.trim();

        if (champ.hasAttribute('required') && propre === '') {
            return 'Ce champ est obligatoire.';
        }

        if (champ.name === 'identifiant' && !/^[A-Za-z0-9_-]{3,20}$/.test(propre)) {
            return '3 à 20 caractères : lettres, chiffres, tiret ou souligné.';
        }
        if ((champ.name === 'prenom' || champ.name === 'nom') && propre.length < 2) {
            return '2 caractères minimum.';
        }
        if (champ.name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(propre)) {
            return 'Adresse e-mail invalide.';
        }
        if (champ.name === 'mot_de_passe' && formulaire.querySelector('#confirmation')) {
            if (valeur.length < 12) {
                return '12 caractères minimum.';
            }
            if (!/[A-Z]/.test(valeur) || !/[a-z]/.test(valeur) ||
                !/[0-9]/.test(valeur) || !/[^A-Za-z0-9]/.test(valeur)) {
                return 'Majuscule, minuscule, chiffre et caractère spécial requis.';
            }
        }
        if (champ.name === 'confirmation') {
            const motDePasse = document.getElementById('mot_de_passe');
            if (motDePasse && valeur !== motDePasse.value) {
                return 'Les deux mots de passe ne correspondent pas.';
            }
        }

        return '';
    }

    /**
     * Affiche ou retire le message sous un champ.
     */
    function marquerChamp(champ, message) {
        const ancien = champ.parentElement.querySelector('.field-error-msg');
        if (ancien) ancien.remove();

        if (message === '') {
            champ.classList.remove('field-error');
            champ.removeAttribute('aria-invalid');
            return;
        }

        champ.classList.add('field-error');
        champ.setAttribute('aria-invalid', 'true');

        const alerte = document.createElement('span');
        alerte.className = 'field-error-msg';
        alerte.textContent = message;
        champ.parentElement.appendChild(alerte);
    }

    formulaire.addEventListener('submit', (evenement) => {
        if (pseudoDisponible === false) {
            evenement.preventDefault();
            if (champPseudo) champPseudo.focus();
            return;
        }

        let valide = true;
        let premierChamp = null;

        formulaire.querySelectorAll('input').forEach((champ) => {
            const message = messageErreur(champ);
            marquerChamp(champ, message);
            if (message !== '') {
                valide = false;
                premierChamp = premierChamp || champ;
            }
        });

        if (!valide) {
            evenement.preventDefault();
            if (premierChamp) premierChamp.focus();
        }
    });
})();
