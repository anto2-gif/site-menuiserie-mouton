<!-- ========== PAGE ADMIN COMPLÈTE ========== -->
<section class="admin-page" style="min-height: 100vh; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
    <div class="container" style="max-width: 1400px; margin: 0 auto; padding: 20px;">

        <!-- HEADER ADMIN -->
        <div class="admin-header" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <div style="font-size: 48px;">🔐</div>
                <div>
                    <h1 style="margin: 0; font-size: 28px; color: #2C2B28; font-family: 'Cormorant Garamond', serif;">Administration</h1>
                    <p style="margin: 5px 0 0 0; color: #666; font-size: 16px;">Bienvenue, <strong><?php echo htmlspecialchars($_SESSION['login_admin']); ?></strong></p>
                </div>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="index.php" style="display: inline-block; padding: 12px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 6px; font-weight: 600; transition: background 0.3s;">
                    🏠 Retour au site
                </a>
                <a href="index.php?action=admin&cas=seDeconnecter" style="display: inline-block; padding: 12px 20px; background: #dc3545; color: white; text-decoration: none; border-radius: 6px; font-weight: 600; transition: background 0.3s;">
                    🚪 Déconnexion
                </a>
            </div>
        </div>

        <!-- CONTENU PRINCIPAL -->
        <div class="admin-content" style="display: grid; grid-template-columns: 300px 1fr; gap: 30px;">

            <!-- MENU LATÉRAL -->
            <div class="admin-sidebar" style="background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); padding: 20px;">
                <h3 style="margin: 0 0 20px 0; color: #2C2B28; font-size: 18px;">📋 Gestion du site</h3>
                <nav>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <li style="margin-bottom: 10px;">
                            <a href="#" onclick="showSection('dashboard')" class="admin-nav-link active" style="display: block; padding: 12px 15px; background: #f8f9fa; color: #2C2B28; text-decoration: none; border-radius: 6px; transition: all 0.3s;">
                                📊 Dashboard
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="#" onclick="showSection('products')" class="admin-nav-link" style="display: block; padding: 12px 15px; background: #f8f9fa; color: #2C2B28; text-decoration: none; border-radius: 6px; transition: all 0.3s;">
                                📦 Produits
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="#" onclick="showSection('categories')" class="admin-nav-link" style="display: block; padding: 12px 15px; background: #f8f9fa; color: #2C2B28; text-decoration: none; border-radius: 6px; transition: all 0.3s;">
                                📁 Catégories
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="#" onclick="showSection('realisations')" class="admin-nav-link" style="display: block; padding: 12px 15px; background: #f8f9fa; color: #2C2B28; text-decoration: none; border-radius: 6px; transition: all 0.3s;">
                                🖼️ Réalisations
                            </a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="#" onclick="showSection('devis')" class="admin-nav-link" style="display: block; padding: 12px 15px; background: #f8f9fa; color: #2C2B28; text-decoration: none; border-radius: 6px; transition: all 0.3s;">
                                📋 Devis
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- CONTENU PRINCIPAL -->
            <div class="admin-main" style="background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); padding: 30px;">

                <!-- DASHBOARD -->
                <div id="dashboard-section" class="admin-section active" style="display: block;">
                    <h2 style="margin: 0 0 30px 0; color: #2C2B28; font-size: 24px;">📊 Dashboard</h2>

                    <!-- STATS RAPIDES -->
                    <div class="admin-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px;">
                        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 12px; text-align: center;">
                            <div style="font-size: 36px; margin-bottom: 10px;">📦</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;" id="totalProducts">0</div>
                            <div style="opacity: 0.9; font-size: 14px;">Produits</div>
                        </div>
                        <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 25px; border-radius: 12px; text-align: center;">
                            <div style="font-size: 36px; margin-bottom: 10px;">📁</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;" id="totalCategories">0</div>
                            <div style="opacity: 0.9; font-size: 14px;">Catégories</div>
                        </div>
                        <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 25px; border-radius: 12px; text-align: center;">
                            <div style="font-size: 36px; margin-bottom: 10px;">🖼️</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;" id="totalRealisations">0</div>
                            <div style="opacity: 0.9; font-size: 14px;">Réalisations</div>
                        </div>
                        <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 25px; border-radius: 12px; text-align: center;">
                            <div style="font-size: 36px; margin-bottom: 10px;">📋</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;" id="totalDevis">0</div>
                            <div style="opacity: 0.9; font-size: 14px;">Devis</div>
                        </div>
                    </div>

                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center;">
                        <h3 style="margin: 0 0 10px 0; color: #2C2B28;">Bienvenue dans votre espace d'administration</h3>
                        <p style="margin: 0; color: #666;">Utilisez le menu latéral pour naviguer entre les différentes sections de gestion.</p>
                    </div>
                </div>

                <!-- PRODUITS -->
                <div id="products-section" class="admin-section" style="display: none;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                        <h2 style="margin: 0; color: #2C2B28; font-size: 24px;">📦 Gestion des Produits</h2>
                        <button onclick="showAddProductModal()" style="padding: 12px 20px; background: #28a745; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">
                            ➕ Ajouter un produit
                        </button>
                    </div>

                    <div id="productsList" style="display: grid; gap: 15px;">
                        <!-- Produits chargés dynamiquement -->
                    </div>
                </div>

                <!-- CATÉGORIES -->
                <div id="categories-section" class="admin-section" style="display: none;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                        <h2 style="margin: 0; color: #2C2B28; font-size: 24px;">📁 Gestion des Catégories</h2>
                        <button onclick="showAddCategoryModal()" style="padding: 12px 20px; background: #007bff; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">
                            ➕ Ajouter une catégorie
                        </button>
                    </div>

                    <div id="categoriesList" style="display: grid; gap: 15px;">
                        <!-- Catégories chargées dynamiquement -->
                    </div>
                </div>

                <!-- RÉALISATIONS -->
                <div id="realisations-section" class="admin-section" style="display: none;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                        <h2 style="margin: 0; color: #2C2B28; font-size: 24px;">🖼️ Gestion des Réalisations</h2>
                        <button onclick="showAddRealisationModal()" style="padding: 12px 20px; background: #6f42c1; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">
                            ➕ Ajouter une réalisation
                        </button>
                    </div>

                    <div id="realisationsList" style="display: grid; gap: 15px;">
                        <!-- Réalisations chargées dynamiquement -->
                    </div>
                </div>

                <!-- DEVIS -->
                <div id="devis-section" class="admin-section" style="display: none;">
                    <h2 style="margin: 0 0 30px 0; color: #2C2B28; font-size: 24px;">📋 Gestion des Devis</h2>

                    <div id="devisList" style="display: grid; gap: 15px;">
                        <!-- Devis chargés dynamiquement -->
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<!-- MODALS POUR LES FORMULAIRES -->
<!-- Modal Ajouter Produit -->
<div class="modal-overlay" id="addProductModal" style="display: none;">
    <div class="modal" style="max-width: 600px;">
        <div class="modal-header">
            <h3>➕ Ajouter un produit</h3>
            <button class="modal-close" onclick="closeModal('addProductModal')">×</button>
        </div>
        <div class="modal-body" style="padding: 20px;">
            <form id="addProductForm">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Nom du produit</label>
                    <input type="text" name="name" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Type</label>
                        <select name="type" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                            <option value="">-- Sélectionner --</option>
                            <option value="fenetre">Fenêtre</option>
                            <option value="porte">Porte</option>
                            <option value="baie">Baie vitrée</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Matériau</label>
                        <select name="material" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                            <option value="">-- Sélectionner --</option>
                            <option value="bois">Bois</option>
                            <option value="pvc">PVC</option>
                            <option value="alu">Aluminium</option>
                        </select>
                    </div>
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Description</label>
                    <textarea name="description" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-height: 80px;"></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Prix</label>
                        <input type="text" name="prix" placeholder="à partir de 650 €" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Uw</label>
                        <input type="text" name="uw" placeholder="Uw 1.1 W/m²K" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                    </div>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeModal('addProductModal')" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;">Annuler</button>
                    <button type="submit" style="padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer;">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.admin-nav-link.active {
    background: #C8A96E !important;
    color: white !important;
}

.admin-section {
    display: none;
}

.admin-section.active {
    display: block;
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal {
    background: white;
    border-radius: 8px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #EEE;
    background: #F7F4EE;
}

.modal-header h3 {
    margin: 0;
    color: #2C2B28;
    font-family: 'Cormorant Garamond', serif;
    font-size: 20px;
}

.modal-close {
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: #999;
}

.modal-close:hover {
    color: #2C2B28;
}

.modal-body {
    padding: 20px;
}
</style>

<script>
// Gestion de la navigation
function showSection(sectionName) {
    // Masquer toutes les sections
    document.querySelectorAll('.admin-section').forEach(section => {
        section.classList.remove('active');
        section.style.display = 'none';
    });

    // Désactiver tous les liens
    document.querySelectorAll('.admin-nav-link').forEach(link => {
        link.classList.remove('active');
    });

    // Afficher la section demandée
    const targetSection = document.getElementById(sectionName + '-section');
    if (targetSection) {
        targetSection.classList.add('active');
        targetSection.style.display = 'block';
    }

    // Activer le lien correspondant
    const targetLink = document.querySelector(`[onclick="showSection('${sectionName}')"]`);
    if (targetLink) {
        targetLink.classList.add('active');
    }

    // Charger les données si nécessaire
    if (sectionName === 'products') loadProducts();
    if (sectionName === 'categories') loadCategories();
    if (sectionName === 'realisations') loadRealisations();
    if (sectionName === 'devis') loadDevis();
}

// Gestion des modals
function showAddProductModal() {
    document.getElementById('addProductModal').style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Charger les statistiques du dashboard
async function loadDashboardStats() {
    try {
        // Produits
        const productsRes = await fetch('index.php?action=api&endpoint=admin-product&action=list');
        const productsData = await productsRes.json();
        if (productsData.success) {
            document.getElementById('totalProducts').textContent = productsData.produits.length;
        }

        // Catégories (à implémenter)
        document.getElementById('totalCategories').textContent = 'N/A';

        // Réalisations (à implémenter)
        document.getElementById('totalRealisations').textContent = 'N/A';

        // Devis (à implémenter)
        document.getElementById('totalDevis').textContent = 'N/A';

    } catch (e) {
        console.error('Erreur chargement stats:', e);
    }
}

// Charger les produits
async function loadProducts() {
    const list = document.getElementById('productsList');
    list.innerHTML = '<div style="text-align: center; padding: 40px; color: #666;">Chargement des produits...</div>';

    try {
        const res = await fetch('index.php?action=api&endpoint=admin-product&action=list');
        const data = await res.json();

        if (!data.success) {
            list.innerHTML = `<div style="text-align: center; padding: 40px; color: #C33;">${data.message || 'Erreur de chargement'}</div>`;
            return;
        }

        if (data.produits && data.produits.length > 0) {
            list.innerHTML = data.produits.map(p => `
                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #C8A96E;">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div style="flex: 1;">
                            <h4 style="margin: 0 0 10px 0; color: #2C2B28;">${p.name}</h4>
                            <p style="margin: 0 0 10px 0; color: #666; font-size: 14px;">${p.description}</p>
                            <div style="display: flex; gap: 15px; font-size: 13px; color: #666;">
                                <span>📦 ${p.type_label}</span>
                                <span>🏗️ ${p.material_label}</span>
                                <span>💰 ${p.prix}</span>
                            </div>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button onclick="editProduct(${p.id})" style="padding: 8px 12px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;">✏️ Modifier</button>
                            <button onclick="deleteProduct(${p.id})" style="padding: 8px 12px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;">🗑️ Supprimer</button>
                        </div>
                    </div>
                </div>
            `).join('');
        } else {
            list.innerHTML = '<div style="text-align: center; padding: 40px; color: #666;">Aucun produit trouvé.</div>';
        }
    } catch (e) {
        list.innerHTML = '<div style="text-align: center; padding: 40px; color: #C33;">Erreur de connexion au serveur.</div>';
    }
}

// Fonctions pour les autres sections (à implémenter)
function loadCategories() {
    document.getElementById('categoriesList').innerHTML = '<div style="text-align: center; padding: 40px; color: #666;">Section catégories à implémenter</div>';
}

function loadRealisations() {
    document.getElementById('realisationsList').innerHTML = '<div style="text-align: center; padding: 40px; color: #666;">Section réalisations à implémenter</div>';
}

function loadDevis() {
    document.getElementById('devisList').innerHTML = '<div style="text-align: center; padding: 40px; color: #666;">Section devis à implémenter</div>';
}

function editProduct(id) {
    alert('Fonction de modification à implémenter pour le produit ID: ' + id);
}

async function deleteProduct(id) {
    if (!confirm('Confirmer la suppression de ce produit ?')) return;

    try {
        const res = await fetch(`index.php?action=api&endpoint=admin-product&action=delete&id=${id}`, { method: 'POST' });
        const data = await res.json();

        if (data.success) {
            loadProducts();
            alert('Produit supprimé avec succès');
        } else {
            alert(data.message || 'Erreur lors de la suppression');
        }
    } catch (e) {
        alert('Erreur de connexion au serveur');
    }
}

function showAddCategoryModal() {
    alert('Fonction d\'ajout de catégorie à implémenter');
}

function showAddRealisationModal() {
    alert('Fonction d\'ajout de réalisation à implémenter');
}

// Gestion du formulaire d'ajout de produit
document.getElementById('addProductForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    try {
        const res = await fetch('index.php?action=api&endpoint=admin-product&action=add', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            closeModal('addProductModal');
            e.target.reset();
            loadProducts();
            alert('Produit ajouté avec succès');
        } else {
            alert(data.message || 'Erreur lors de l\'ajout');
        }
    } catch (e) {
        alert('Erreur de connexion au serveur');
    }
});

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    loadDashboardStats();
    showSection('dashboard');
});
</script>