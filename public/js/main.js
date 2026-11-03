/**
 * Main JavaScript for Menuiserie Mouton website
 * Handles navigation, filtering, modals, and form interactions
 */

// Variable globale pour le panier
let currentProductForCart = null;

(function() {
  'use strict';

  // ===== NAV SCROLL EFFECT =====
  const nav = document.getElementById('nav');
  if (nav) {
    window.addEventListener('scroll', () => {
      nav.classList.toggle('scrolled', window.scrollY > 40);
    });
  }

  // ===== MOBILE BURGER MENU =====
  const burger = document.getElementById('burgerBtn');
  const navDrawer = document.getElementById('navDrawer');
  
  if (burger && navDrawer) {
    burger.addEventListener('click', () => {
      const isOpen = navDrawer.classList.toggle('open');
      burger.setAttribute('aria-expanded', isOpen);
      document.body.style.overflow = isOpen ? 'hidden' : '';
    });

    document.querySelectorAll('.nav-drawer-link').forEach(link => {
      link.addEventListener('click', () => {
        navDrawer.classList.remove('open');
        burger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
      });
    });
  }

  // ===== SCROLL REVEAL ANIMATION =====
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { 
    threshold: 0.12, 
    rootMargin: '0px 0px -40px 0px' 
  });

  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

  // ===== CATALOGUE FILTER =====
  const filterBtns = document.querySelectorAll('.filter-btn');
  const productCards = document.querySelectorAll('#productsGrid .product-card');

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      
      const filter = btn.dataset.filter;
      productCards.forEach(card => {
        const material = card.dataset.material;
        const type = card.dataset.type;
        const isVisible = filter === 'all' || material === filter || type === filter;
        
        card.style.display = isVisible ? '' : 'none';
        if (isVisible) {
          card.style.animation = 'fadeIn 0.3s ease';
        }
      });
    });
  });

  // ===== PRODUCT MODAL =====
  const modalOverlay = document.getElementById('modalOverlay');
  const modalClose = document.getElementById('modalClose');

  function openModal(card) {
    document.getElementById('modalName').textContent = card.dataset.name;
    document.getElementById('modalType').textContent = 
      card.dataset.materialLabel + ' · ' + card.dataset.typeLabel;
    document.getElementById('modalDesc').textContent = card.dataset.desc;

    const imgEl = document.getElementById('modalImg');
    const imgElement = card.querySelector('.product-image img');
    const bgElement = card.querySelector('.product-image-bg');

    // Réinitialiser le style
    imgEl.style.background = '';
    imgEl.style.backgroundImage = '';
    imgEl.innerHTML = '';

    if (imgElement) {
      // Create an img tag inside the modal-img div to ensure it displays correctly
      imgEl.innerHTML = `<img src="${imgElement.src}" alt="Image du produit" style="width: 100%; height: 100%; object-fit: cover; display: block;">`;
    } else if (bgElement) {
      imgEl.style.background = bgElement.style.background;
    }

    const specsEl = document.getElementById('modalSpecs');
    specsEl.innerHTML = `
      <dl class="modal-spec">
        <dt>Prix</dt>
        <dd>${card.dataset.prix}</dd>
      </dl>
      <dl class="modal-spec">
        <dt>Isolation</dt>
        <dd>${card.dataset.uw}</dd>
      </dl>
      <dl class="modal-spec">
        <dt>Dimensions</dt>
        <dd>${card.dataset.dims}</dd>
      </dl>
      <dl class="modal-spec">
        <dt>Options</dt>
        <dd>${card.dataset.couleur}</dd>
      </dl>
    `;

    if (modalOverlay) {
      modalOverlay.classList.add('active');
      document.body.style.overflow = 'hidden';
      if (modalClose) {
        modalClose.focus();
      }
    }
  }

  function closeModal() {
    if (modalOverlay) {
      modalOverlay.classList.remove('active');
      document.body.style.overflow = '';
    }
  }

  // Product card click handlers
  productCards.forEach(card => {
    card.addEventListener('click', () => openModal(card));
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openModal(card);
      }
    });
    card.setAttribute('tabindex', '0');
    card.setAttribute('role', 'button');
    card.setAttribute('aria-label', 'Voir les détails : ' + card.dataset.name);
  });

  // Modal close handlers
  if (modalClose) {
    modalClose.addEventListener('click', closeModal);
  }
  
  if (modalOverlay) {
    modalOverlay.addEventListener('click', e => {
      if (e.target === modalOverlay) {
        closeModal();
      }
    });
  }

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      closeModal();
    }
  });

  const modalCTA = document.getElementById('modalCta');
  if (modalCTA) {
    modalCTA.addEventListener('click', closeModal);
  }

  // ===== PHOTO UPLOAD AREA =====
  const uploadArea = document.querySelector('.upload-area');
  const photoInput = document.getElementById('photoInput');

  if (uploadArea && photoInput) {
    uploadArea.addEventListener('click', () => photoInput.click());
    uploadArea.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        photoInput.click();
      }
    });

    uploadArea.addEventListener('dragover', e => {
      e.preventDefault();
      uploadArea.style.borderColor = 'var(--oak)';
      uploadArea.style.background = 'var(--oak-pale)';
    });

    uploadArea.addEventListener('dragleave', () => {
      uploadArea.style.borderColor = '';
      uploadArea.style.background = '';
    });

    uploadArea.addEventListener('drop', e => {
      e.preventDefault();
      uploadArea.style.borderColor = '';
      uploadArea.style.background = '';
      
      const count = e.dataTransfer.files.length;
      const plural = count > 1 ? 's' : '';
      uploadArea.querySelector('p').textContent = 
        `${count} photo${plural} sélectionnée${plural}`;
    });

    photoInput.addEventListener('change', () => {
      const count = photoInput.files.length;
      if (count) {
        const plural = count > 1 ? 's' : '';
        uploadArea.querySelector('p').textContent = 
          `${count} photo${plural} sélectionnée${plural}`;
      }
    });
  }

  // ===== FORM VALIDATION =====
  const devisForm = document.getElementById('devisForm');
  
  // Custom validation messages
  const validationMessages = {
    prenom: 'Le prénom est requis',
    nom: 'Le nom est requis',
    email: 'Un email valide est requis (ex: email@exemple.fr)',
    phone: 'Le numéro de téléphone doit être valide (ex: 06 XX XX XX XX)',
    projet: 'Veuillez sélectionner un type de projet',
    description: 'La description du projet est requise (minimum 10 caractères)'
  };

  // Add real-time validation feedback
  if (devisForm) {
    const formInputs = devisForm.querySelectorAll('input, select, textarea');
    
    formInputs.forEach(input => {
      input.addEventListener('blur', () => {
        validateField(input, devisForm);
      });
      
      input.addEventListener('input', () => {
        if (input.classList.contains('field-error')) {
          validateField(input, devisForm);
        }
      });
    });

    // Form submission with validation
    devisForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      
      // Validate all fields
      let isValid = true;
      const requiredInputs = devisForm.querySelectorAll('[required]');
      
      requiredInputs.forEach(input => {
        if (!validateField(input, devisForm)) {
          isValid = false;
        }
      });

      if (!isValid) {
        // Show error message and scroll to first error
        const firstError = devisForm.querySelector('.field-error');
        if (firstError) {
          firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstError.focus();
        }
        return;
      }

      const submitBtn = document.getElementById('submitBtn');
      submitBtn.textContent = 'Envoi en cours…';
      submitBtn.disabled = true;

      try {
        const formData = new FormData(devisForm);
        
        // Ajouter le panier aux données
        if (typeof panier !== 'undefined' && panier) {
          formData.set('panier', JSON.stringify(panier.getData()));
        }
        
        const response = await fetch('api/send-devis.php', {
          method: 'POST',
          body: formData
        });

        const data = await response.json();

        if (data.success) {
          submitBtn.textContent = '✓ Devis envoyé — vous recevrez un email !';
          submitBtn.style.background = '#3A7A4A';
          devisForm.reset();
          
          // Clear error states
          devisForm.querySelectorAll('.field-error').forEach(el => {
            el.classList.remove('field-error');
          });
          
          // Mettre à jour le résumé du panier
          const summary = document.getElementById('panierSummary');
          if (summary) {
            summary.innerHTML = '<em>Panier vidé après envoi</em>';
          }
          
          // Vider le panier après quelques secondes
          if (typeof panier !== 'undefined' && panier) {
            panier.items = [];
            panier.updateUI();
          }
        } else {
          submitBtn.textContent = '❌ ' + (data.message || 'Erreur lors de l\'envoi');
          submitBtn.style.background = '#C33';
        }
      } catch (err) {
        console.error('Erreur:', err);
        submitBtn.textContent = '❌ Erreur de connexion';
        submitBtn.style.background = '#C33';
      } finally {
        setTimeout(() => {
          submitBtn.disabled = false;
          submitBtn.style.background = '';
          submitBtn.textContent = '✉️ Envoyer ma demande de devis';
        }, 3000);
      }
    });
  }

  // Validation function
  function validateField(input, form) {
    const fieldName = input.name;
    let isValid = true;
    let errorMsg = validationMessages[fieldName] || 'Champ invalide';

    // Remove existing error message
    const existingError = input.parentElement.querySelector('.field-error-msg');
    if (existingError) {
      existingError.remove();
    }

    // Check required fields
    if (input.hasAttribute('required') && !input.value.trim()) {
      isValid = false;
    }

    // Email validation
    if (fieldName === 'email' && input.value.trim()) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(input.value)) {
        isValid = false;
      }
    }

    // Phone validation (basic)
    if (fieldName === 'phone' && input.value.trim()) {
      const phoneRegex = /^[\d\s\-\+\(\)]{9,}$/;
      if (!phoneRegex.test(input.value.replace(/\s/g, ''))) {
        isValid = false;
        errorMsg = 'Format de téléphone invalide';
      }
    }

    // Description minimum length
    if (fieldName === 'description' && input.value.trim()) {
      if (input.value.trim().length < 10) {
        isValid = false;
        errorMsg = 'La description doit contenir au moins 10 caractères';
      }
    }

    // Update UI
    if (!isValid) {
      input.classList.add('field-error');
      const errorEl = document.createElement('div');
      errorEl.className = 'field-error-msg';
      errorEl.textContent = errorMsg;
      errorEl.style.cssText = 'color: #C33; font-size: 12px; margin-top: 4px; display: block;';
      input.parentElement.appendChild(errorEl);
    } else {
      input.classList.remove('field-error');
    }

    return isValid;
  }


  // ===== SMOOTH SCROLL LINKS =====
  document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener('click', e => {
      const target = document.querySelector(link.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth' });
      }
    });
  });

  // ===== PANIER ADD BUTTON MODAL =====
  document.querySelectorAll('[data-add-panier]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const card = btn.closest('[data-product-id]');
      if (card) {
        currentProductForCart = card;
        document.getElementById('qtyProductName').textContent = card.dataset.name;
        document.getElementById('qtyProductPrice').textContent = card.dataset.prix;
        document.getElementById('qtyInput').value = '1';
        updateQtyDisplay();
        document.getElementById('qtyModal').classList.add('active');
        document.body.style.overflow = 'hidden';
        document.getElementById('qtyInput').focus();
      }
    });
  });
  
  // Empêcher le clic sur le bouton détails d'ouvrir la modal si on y ajoute un bouton panier
  document.querySelectorAll('.product-card').forEach(card => {
    const detailBtn = card.querySelector('[data-details-btn]');
    if (detailBtn) {
      detailBtn.addEventListener('click', (e) => {
        e.stopPropagation();
      });
    }
  });

})();

// Fonction conforme d'ajout au panier avec quantité
async function confirmAddToCart() {
  if (!currentProductForCart) return;
  
  const qty = parseInt(document.getElementById('qtyInput').value) || 1;
  const card = currentProductForCart;
  const productId = card.dataset.productId;
  
  if (typeof panier !== 'undefined' && panier) {
    const success = await panier.ajouter(productId, qty);
    if (!success) {
      alert('Impossible d’ajouter le produit au panier. Vérifiez la console ou rechargez la page.');
      return;
    }
  }
  
  document.getElementById('qtyModal').classList.remove('active');
  document.getElementById('panierModal').classList.add('active');
  document.body.style.overflow = 'hidden';
  currentProductForCart = null;
}

// Ouvrir le modal quantité depuis les détails du produit
function openQtyModalFromDetails() {
  const modalName = document.getElementById('modalName').textContent;
  
  // Trouver la carte de produit correspondante
  const card = Array.from(document.querySelectorAll('[data-product-id]')).find(c => c.dataset.name === modalName);
  
  if (card) {
    currentProductForCart = card;
    document.getElementById('qtyProductName').textContent = card.dataset.name;
    document.getElementById('qtyProductPrice').textContent = card.dataset.prix;
    document.getElementById('qtyInput').value = '1';
    updateQtyDisplay();
    document.getElementById('modalOverlay').classList.remove('active');
    document.getElementById('qtyModal').classList.add('active');
    document.body.style.overflow = 'hidden';
    document.getElementById('qtyInput').focus();
  }
}

// Mettre à jour l'affichage du prix en fonction de la quantité
function updateQtyDisplay(delta = 0) {
  const qtyInput = document.getElementById('qtyInput');
  let qty = parseInt(qtyInput.value) || 1;
  
  if (delta) {
    qty = Math.max(1, qty + delta);
    qtyInput.value = qty;
  }
  
  if (!currentProductForCart) return;
  
  // Extraire le prix numérique du texte (ex: "à partir de 1 800 €" → 1800, "à partir de 650 €" → 650)
  const prixText = currentProductForCart.dataset.prix || 'à partir de 0 €';
  // Match numbers with potential spaces between them (e.g., "1 800" or "10 000")
  const prixMatch = prixText.match(/(\d+(?:\s+\d+)*)/);
  const unitPrice = prixMatch ? parseInt(prixMatch[0].replace(/\s+/g, '')) : 0;
  const totalPrice = unitPrice * qty;
  
  // Afficher le prix total
  const totalPriceEl = document.getElementById('qtyTotalPrice');
  if (totalPriceEl) {
    totalPriceEl.textContent = `À partir de ${totalPrice} €`;
  }
}


