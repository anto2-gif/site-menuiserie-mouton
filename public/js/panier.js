/**
 * panier.js — gestion du panier côté navigateur.
 *
 * Communique en Ajax (JSON) avec ControleurPanier :
 *   index.php?controleur=Panier&action=lister|ajouter|retirer|modifierQuantite|vider
 *
 * Le panier est stocké en session PHP : les prix ne viennent jamais du
 * navigateur, ils sont relus en base à chaque ajout.
 */

'use strict';

class Panier {
    constructor() {
        this.items = [];
        this.total = 0;
        this.enCours = false;

        this.initUI();
        this.charger();
    }

    /**
     * Construit l'URL d'une action du contrôleur Panier.
     */
    static url(action) {
        return 'index.php?controleur=Panier&action=' + encodeURIComponent(action);
    }

    /**
     * Charge le panier depuis la session.
     */
    async charger() {
        try {
            const reponse = await fetch(Panier.url('lister'), { credentials: 'same-origin' });
            const donnees = await reponse.json();
            if (donnees.success) {
                this.appliquer(donnees);
            }
        } catch (erreur) {
            console.error('[Panier] Chargement impossible :', erreur);
        }
    }

    /**
     * Ajoute un produit (quantité optionnelle).
     */
    async ajouter(idProduit, quantite = 1) {
        return this.envoyer('ajouter', { id: Number(idProduit), qty: Number(quantite) }, true);
    }

    /**
     * Retire un produit.
     */
    async retirer(idProduit) {
        return this.envoyer('retirer', { id: Number(idProduit) });
    }

    /**
     * Modifie la quantité d'une ligne (0 = suppression).
     */
    async modifierQuantite(idProduit, quantite) {
        return this.envoyer('modifierQuantite', { id: Number(idProduit), qty: Number(quantite) });
    }

    /**
     * Vide le panier.
     */
    async vider(forcer = false) {
        if (!forcer && !confirm('Vider entièrement votre panier ?')) {
            return false;
        }
        return this.envoyer('vider', {});
    }

    /**
     * Envoie une action au serveur et met l'interface à jour.
     */
    async envoyer(action, donnees, notifier = false) {
        if (this.enCours) {
            return false;
        }
        this.enCours = true;

        try {
            const reponse = await fetch(Panier.url(action), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(donnees)
            });

            const resultat = await reponse.json();

            if (!reponse.ok || !resultat.success) {
                console.warn('[Panier] Action refusée :', resultat.message || reponse.status);
                this.notifier('❌ ' + (resultat.message || 'Action impossible'), 'erreur');
                return false;
            }

            this.appliquer(resultat);

            if (notifier && resultat.message) {
                this.notifier('✓ ' + resultat.message);
            }
            return true;
        } catch (erreur) {
            console.error('[Panier] Erreur réseau :', erreur);
            this.notifier('❌ Connexion au serveur impossible', 'erreur');
            return false;
        } finally {
            this.enCours = false;
        }
    }

    /**
     * Met à jour l'état local et l'affichage.
     */
    appliquer(donnees) {
        this.items = donnees.items || donnees.panier || [];
        this.total = Number(donnees.total || 0);
        this.afficher();
    }

    /**
     * Branche les boutons d'ouverture / fermeture du panier.
     */
    initUI() {
        const modal       = document.getElementById('panierModal');
        const bouton      = document.getElementById('panierBtn');
        const boutonContact = document.getElementById('panierBtnContact');
        const fermer      = document.getElementById('panierClose');
        const vider       = document.getElementById('panierVider');

        const ouvrir = () => {
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        };
        const fermerModal = () => {
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        };

        if (bouton) bouton.addEventListener('click', ouvrir);
        if (boutonContact) boutonContact.addEventListener('click', ouvrir);
        if (fermer) fermer.addEventListener('click', fermerModal);
        if (vider) vider.addEventListener('click', () => this.vider());

        // « Continuer vers le devis » : le panier se ferme et le visiteur
        // arrive directement sur le formulaire, sans modale par-dessus.
        const lienDevis = document.getElementById('panierDevis');
        if (lienDevis) {
            lienDevis.addEventListener('click', (evenement) => {
                const cible = document.getElementById('contact');
                if (!cible || (lienDevis.getAttribute('href') || '').indexOf('#contact') === -1) return;

                evenement.preventDefault();
                fermerModal();
                cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) fermerModal();
            });
        }

        // Délégation d'événements sur le contenu du panier
        const contenu = document.getElementById('panierContent');
        if (contenu) {
            contenu.addEventListener('click', (e) => {
                const boutonAction = e.target.closest('[data-panier-action]');
                if (!boutonAction) return;

                const id = Number(boutonAction.dataset.id);
                const action = boutonAction.dataset.panierAction;

                if (action === 'plus') this.modifierQuantite(id, this.quantiteDe(id) + 1);
                if (action === 'moins') this.modifierQuantite(id, this.quantiteDe(id) - 1);
                if (action === 'supprimer') this.retirer(id);
            });

            contenu.addEventListener('change', (e) => {
                const champ = e.target.closest('[data-quantite]');
                if (!champ) return;
                this.modifierQuantite(Number(champ.dataset.quantite), Number(champ.value));
            });
        }
    }

    /**
     * Quantité actuelle d'une ligne.
     */
    quantiteDe(idProduit) {
        const ligne = this.items.find((item) => Number(item.id) === Number(idProduit));
        return ligne ? Number(ligne.qty) : 1;
    }

    /**
     * Affiche le badge et le contenu du panier.
     */
    afficher() {
        const nombre = this.items.reduce((cumul, item) => cumul + Number(item.qty), 0);

        // Badge du header
        const badge = document.getElementById('panierCount');
        if (badge) {
            badge.textContent = String(nombre);
            badge.hidden = nombre === 0;
        }

        // Contenu du modal
        const contenu = document.getElementById('panierContent');
        if (contenu) {
            contenu.innerHTML = this.items.length === 0 ? this.gabaritVide() : this.gabaritLignes();
        }

        // Bouton "continuer vers le devis" désactivé si panier vide
        const lienDevis = document.getElementById('panierDevis');
        if (lienDevis) {
            lienDevis.classList.toggle('desactive', this.items.length === 0);
        }

        // Prévient le reste de la page (résumé dans le formulaire de devis)
        document.dispatchEvent(new CustomEvent('panier:maj', { detail: { items: this.items, total: this.total } }));
    }

    gabaritVide() {
        return `
          <div class="panier-vide">
            <div class="panier-vide-icon" aria-hidden="true">🛒</div>
            <p><strong>Votre panier est vide</strong></p>
            <p class="panier-vide-aide">Ajoutez des produits du catalogue pour préparer votre demande de devis.</p>
            <a href="index.php?controleur=Produit&amp;action=afficher" class="btn-ghost">Voir le catalogue</a>
          </div>`;
    }

    gabaritLignes() {
        const lignes = this.items.map((item) => `
          <div class="panier-ligne">
            <div class="panier-ligne-infos">
              <div class="panier-ligne-nom">${this.echapper(item.name)}</div>
              <div class="panier-ligne-detail">${this.echapper(item.type || '')} · ${this.echapper(item.material || '')}</div>
              <div class="panier-ligne-prix">${this.formaterPrix(item)}</div>
            </div>
            <div class="panier-ligne-actions">
              <div class="panier-qte">
                <button type="button" data-panier-action="moins" data-id="${item.id}" aria-label="Diminuer la quantité">−</button>
                <input type="number" min="1" max="20" value="${item.qty}"
                       data-quantite="${item.id}" aria-label="Quantité pour ${this.echapper(item.name)}">
                <button type="button" data-panier-action="plus" data-id="${item.id}" aria-label="Augmenter la quantité">+</button>
              </div>
              <button type="button" class="panier-supprimer" data-panier-action="supprimer" data-id="${item.id}">
                🗑️ Retirer
              </button>
            </div>
          </div>`).join('');

        return `
          <div class="panier-lignes">${lignes}</div>
          <div class="panier-total">
            <span>Total estimé</span>
            <strong>À partir de ${this.formaterMontant(this.total)} €</strong>
          </div>
          <p class="panier-mention">Prix indicatifs « à partir de ». Le devis définitif est établi après mesure.</p>`;
    }

    /**
     * Prix d'une ligne, toujours avec deux décimales (19,90 € / 650,00 €).
     */
    formaterPrix(item) {
        const montant = Number(item.prix_num);
        if (Number.isFinite(montant) && montant > 0) {
            return this.formaterMontant(montant) + ' €';
        }
        return String(item.prix || '');
    }

    /**
     * Montant au format français avec deux décimales, même quand elles valent 0.
     */
    formaterMontant(montant) {
        return new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(Number(montant) || 0);
    }

    /**
     * Échappe le HTML (les libellés viennent du serveur mais restent non fiables).
     */
    echapper(texte) {
        const div = document.createElement('div');
        div.textContent = String(texte ?? '');
        return div.innerHTML;
    }

    /**
     * Petite notification en bas de l'écran.
     */
    notifier(message, type = 'succes') {
        const notification = document.createElement('div');
        notification.className = 'notification notification-' + type;
        notification.setAttribute('role', 'status');
        notification.textContent = message;
        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        }, 2600);
    }
}

// Instance globale utilisée par main.js
window.panier = null;
document.addEventListener('DOMContentLoaded', () => {
    window.panier = new Panier();
});
