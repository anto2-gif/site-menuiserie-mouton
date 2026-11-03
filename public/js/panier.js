/**
 * Gestion du panier en JavaScript
 * Frontend + Intégration API panier-api.php
 */

class Panier {
    constructor() {
        this.items = [];
        this.loadFromSession();
        this.initUI();
    }

    /**
     * Charger le panier depuis le serveur
     */
    async loadFromSession() {
        try {
            const res = await fetch('index.php?action=api&endpoint=panier&panier_action=get', { credentials: 'same-origin' });
            const data = await res.json();
            if (res.ok && data.success) {
                this.items = data.panier || [];
            } else {
                console.warn('Panier get erreur:', res.status, data);
                this.items = [];
            }
            this.updateUI();
        } catch (e) {
            console.error('Erreur chargement panier:', e);
        }
    }

    /**
     * Initialiser l'interface du panier
     */
    initUI() {
        // Les boutons data-add-panier sont gérés par main.js avec un modal de quantité
        
        // Panier modal
        this.setupPanierModal();
        
        // Délégation d'événements pour les boutons du panier (une fois seulement)
        this.setupPanierEvents();
    }

    /**
     * Configurer les événements du panier avec délégation
     */
    setupPanierEvents() {
        const panierContent = document.getElementById('panierContent');
        if (!panierContent) return;
        
        panierContent.addEventListener('click', (e) => {
            const btn = e.target.closest('.qty-btn');
            if (!btn) return;
            
            const id = parseInt(btn.dataset.id);
            const action = btn.dataset.action;
            const item = this.items.find(i => i.id === id);
            
            if (!item) return;
            
            if (action === 'less' && item.qty > 1) {
                this.updateQty(id, item.qty - 1);
            } else if (action === 'more') {
                this.updateQty(id, item.qty + 1);
            } else if (action === 'delete') {
                this.retirer(id);
            }
        });
    }

    /**
     * Ajouter un produit au panier
     */
    async ajouter(id, qty) {
        try {
            const res = await fetch('index.php?action=api&endpoint=panier&panier_action=ajouter', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, qty })
            });
            
            const text = await res.text();
            console.log('Panier API raw response:', text);
            
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Failed to parse JSON:', e, 'Response was:', text);
                return false;
            }
            
            if (!res.ok) {
                console.error('Panier API erreur HTTP:', res.status, data);
                return false;
            }

            if (data.success) {
                this.items = data.panier;
                this.updateUI();
                this.showNotification(`✓ ${data.message}`);
                return true;
            }
            console.warn('Panier API retour non-success:', data);
            return false;
        } catch (e) {
            console.error('Erreur ajout panier:', e);
            return false;
        }
    }

    /**
     * Retirer un produit
     */
    async retirer(id) {
        try {
            const res = await fetch('index.php?action=api&endpoint=panier&panier_action=retirer', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.items = data.panier;
            } else {
                console.warn('Panier retrait erreur:', res.status, data);
            }
            this.updateUI();
        } catch (e) {
            console.error('Erreur retrait:', e);
        }
    }

    /**
     * Mettre à jour la quantité
     */
    async updateQty(id, qty) {
        try {
            const res = await fetch('index.php?action=api&endpoint=panier&panier_action=updateQty', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, qty })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.items = data.panier;
            } else {
                console.warn('Panier updateQty erreur:', res.status, data);
            }
            this.updateUI();
        } catch (e) {
            console.error('Erreur update qty:', e);
        }
    }

    /**
     * Vider le panier
     */
    async vider() {
        if (!confirm('Vider le panier ?')) return;
        
        try {
            const res = await fetch('index.php?action=api&endpoint=panier&panier_action=vider', {
                method: 'POST',
                credentials: 'same-origin'
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.items = [];
            } else {
                console.warn('Panier vider erreur:', res.status, data);
            }
            this.updateUI();
        } catch (e) {
            console.error('Erreur vidage:', e);
        }
    }

    /**
     * Mettre à jour l'affichage du panier
     */
    updateUI() {
        // Badge du panier en header
        const badge = document.getElementById('panierCount');
        if (badge) {
            badge.textContent = this.items.length;
            badge.style.display = this.items.length > 0 ? 'flex' : 'none';
        }

        // Contenu du panier modal
        const panierContent = document.getElementById('panierContent');
        if (panierContent) {
            if (this.items.length === 0) {
                panierContent.innerHTML = `
                    <div style="text-align: center; color: #999; padding: 40px 20px;">
                        <div style="font-size: 48px; margin-bottom: 15px;">🛒</div>
                        <p style="font-size: 16px; margin-bottom: 5px;"><strong>Votre panier est vide</strong></p>
                        <p style="font-size: 13px;">Ajoutez des produits du catalogue pour commencer</p>
                    </div>`;
            } else {
                let html = `<div style="padding: 0;">`;
                
                this.items.forEach(item => {
                    html += `
                    <div style="display: grid; grid-template-columns: 1fr auto; gap: 15px; padding: 15px; border-bottom: 1px solid #EEE; align-items: center;">
                        <div>
                            <div style="font-weight: 600; color: #2C2B28; margin-bottom: 5px;">${item.name}</div>
                            <div style="font-size: 12px; color: #999; margin-bottom: 8px;">
                                ${item.type} · ${item.material}
                            </div>
                            <div style="font-size: 13px; color: #C8A96E; font-weight: 600;">${item.prix}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="display: flex; gap: 5px; margin-bottom: 8px; align-items: center; justify-content: flex-end;">
                                <button class="qty-btn" data-id="${item.id}" data-action="less" style="width: 28px; height: 28px; padding: 0; border: 1px solid #DDD; background: white; cursor: pointer; border-radius: 3px;">−</button>
                                <input type="number" value="${item.qty}" style="width: 45px; text-align: center; border: 1px solid #DDD; padding: 4px 6px; border-radius: 3px; font-weight: 600;" data-id="${item.id}" data-qty readonly>
                                <button class="qty-btn" data-id="${item.id}" data-action="more" style="width: 28px; height: 28px; padding: 0; border: 1px solid #DDD; background: white; cursor: pointer; border-radius: 3px;">+</button>
                            </div>
                            <button class="qty-btn delete" data-id="${item.id}" data-action="delete" style="width: 100%; padding: 6px 8px; background: #FFE5E5; border: 1px solid #FFB3B3; color: #C33; cursor: pointer; border-radius: 3px; font-size: 12px; font-weight: 600;">Retirer</button>
                        </div>
                    </div>`;
                });

                // Total
                let total = 0;
                this.items.forEach(item => {
                    const prixMatch = item.prix.match(/(\d+(?:\s+\d+)*)/);
                    const prix = prixMatch ? parseInt(prixMatch[0].replace(/\s+/g, '')) : 0;
                    total += prix * item.qty;
                });

                html += `
                    <div style="padding: 15px; background: #F7F4EE; border-top: 2px solid #C8A96E; border-bottom: 2px solid #C8A96E;">
                        <div style="display: flex; justify-content: space-between; font-weight: 600; color: #2C2B28;">
                            <span>Total estimé:</span>
                            <span style="color: #C8A96E; font-size: 16px;">À partir de ${total} €</span>
                        </div>
                        <div style="font-size: 11px; color: #999; margin-top: 5px;">*Prix indicatif basé sur tarif de base</div>
                    </div>
                </div>`;

                panierContent.innerHTML = html;
                // Les event listeners sont gérés par setupPanierEvents() avec délégation
            }
        }

        // Passer le panier au formulaire
        this.syncToForm();
    }

    /**
     * Synchroniser le panier avec le formulaire de devis
     */
    syncToForm() {
        const panierInput = document.getElementById('panierData');
        if (panierInput) {
            panierInput.value = JSON.stringify(this.items);
        }
    }

    /**
     * Configurer le modal du panier
     */
    setupPanierModal() {
        const panierBtn = document.getElementById('panierBtn');
        const panierBtnContact = document.getElementById('panierBtnContact');
        const panierModal = document.getElementById('panierModal');
        const panierClose = document.getElementById('panierClose');

        const openPanierModal = () => {
            panierModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        };

        const closePanierModal = () => {
            panierModal.classList.remove('active');
            document.body.style.overflow = '';
        };

        if (panierBtn) {
            panierBtn.addEventListener('click', openPanierModal);
        }

        if (panierBtnContact) {
            panierBtnContact.addEventListener('click', openPanierModal);
        }

        if (panierClose) {
            panierClose.addEventListener('click', closePanierModal);
        }

        if (panierModal) {
            panierModal.addEventListener('click', (e) => {
                if (e.target === panierModal) {
                    closePanierModal();
                }
            });
        }
    }

    /**
     * Afficher une notification
     */
    showNotification(msg) {
        const notif = document.createElement('div');
        notif.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #3A7A4A;
            color: white;
            padding: 15px 20px;
            border-radius: 4px;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        `;
        notif.textContent = msg;
        document.body.appendChild(notif);
        
        setTimeout(() => {
            notif.style.opacity = '0';
            notif.style.transition = 'opacity 0.3s';
            setTimeout(() => notif.remove(), 300);
        }, 3000);
    }

    /**
     * Récupérer le contenu du panier pour le formulaire
     */
    getData() {
        return this.items;
    }
}

// Initialiser le panier au chargement
let panier = null;
document.addEventListener('DOMContentLoaded', () => {
    panier = new Panier();
});
