<?php
/**
 * Section « Demande de devis ».
 *
 * La validation du panier est réservée aux clients connectés : le bouton
 * d'envoi est remplacé par un lien de connexion et le serveur refuse de
 * toute façon l'enregistrement (ControleurDevis).
 */
$clientConnecte      = isset($_SESSION['client']);
$client              = $clientConnecte ? $_SESSION['client'] : null;
$urlConnexionDevis   = 'index.php?controleur=Compte&amp;action=connexion&amp;retour=' . urlencode('index.php#contact');
$urlInscriptionDevis = 'index.php?controleur=Compte&amp;action=inscription&amp;retour=' . urlencode('index.php#contact');
?>
<!-- ========== CONTACT ========== -->
<section class="contact" id="contact" aria-label="Demande de devis">
  <div class="container">
    <div class="contact-wrapper">

      <div class="contact-info reveal">
        <h2>Votre projet<br><em>commence ici.</em></h2>
        <p>Décrivez-nous votre projet et joignez des photos de l'existant. Nous vous recontactons sous 24h pour fixer un rendez-vous de mesure gratuit.</p>
        <div class="contact-details">
          <div class="contact-detail">
            <div class="contact-detail-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>
              </svg>
            </div>
            <div>
              <strong>Zone d'intervention</strong>
              <span>Rayon 30 km autour de Rouen (76)</span>
            </div>
          </div>
          <div class="contact-detail">
            <div class="contact-detail-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.8 19.79 19.79 0 01.1 1.22 2 2 0 012.07 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.1a16 16 0 006 6l.36-.36a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/>
              </svg>
            </div>
            <div>
              <strong>Téléphone</strong>
              <span>02 35 12 34 56</span>
            </div>
          </div>
          <div class="contact-detail">
            <div class="contact-detail-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
              </svg>
            </div>
            <div>
              <strong>E-mail</strong>
              <span>contact@menuiserie-mouton.fr</span>
            </div>
          </div>
          <div class="contact-detail">
            <div class="contact-detail-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
              </svg>
            </div>
            <div>
              <strong>Horaires</strong>
              <span>Lun–Ven : 8h–18h · Sam : 9h–12h</span>
            </div>
          </div>
        </div>
      </div>

      <form class="devis-form reveal reveal-delay-1" id="devisForm" novalidate aria-label="Formulaire de devis"
            data-connecte="<?php echo $clientConnecte ? '1' : '0'; ?>"
            data-url-connexion="<?php echo $urlConnexionDevis; ?>">

        <?php if (!$clientConnecte): ?>
          <div class="devis-connexion" role="note">
            <strong>🔒 Un compte client est nécessaire</strong>
            <p>
              Créez votre compte ou connectez-vous pour valider votre panier et envoyer votre
              demande de devis. Votre panier est conservé pendant la connexion.
            </p>
            <div class="devis-connexion-actions">
              <a class="btn-primary" href="<?php echo $urlConnexionDevis; ?>">Se connecter</a>
              <a class="btn-ghost" href="<?php echo $urlInscriptionDevis; ?>">Créer un compte</a>
            </div>
          </div>
        <?php endif; ?>

        <!-- Anti-spam : champ invisible pour un humain, rempli par les robots -->
        <div class="champ-piege" aria-hidden="true">
          <label for="siteweb">Votre site web</label>
          <input type="text" id="siteweb" name="siteweb" tabindex="-1" autocomplete="off" />
        </div>
        <!-- Anti-spam : horodatage rempli au chargement de la page -->
        <input type="hidden" name="horodatage" id="horodatage" value="" />
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="prenom">Prénom</label>
            <input class="form-input" type="text" id="prenom" name="prenom"
                   value="<?php echo htmlspecialchars((string) ($client['prenom'] ?? '')); ?>"
                   placeholder="Jean" autocomplete="given-name" required />
          </div>
          <div class="form-group">
            <label class="form-label" for="nom">Nom</label>
            <input class="form-input" type="text" id="nom" name="nom"
                   value="<?php echo htmlspecialchars((string) ($client['nom'] ?? '')); ?>"
                   placeholder="Dupont" autocomplete="family-name" required />
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="email">E-mail</label>
            <input class="form-input" type="email" id="email" name="email"
                   value="<?php echo htmlspecialchars((string) ($client['email'] ?? '')); ?>"
                   placeholder="jean@exemple.fr" autocomplete="email" required />
          </div>
          <div class="form-group">
            <label class="form-label" for="phone">Téléphone</label>
            <input class="form-input" type="tel" id="phone" name="phone" placeholder="06 XX XX XX XX" autocomplete="tel" />
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="projet">Type de projet</label>
            <select class="form-select" id="projet" name="projet" required>
              <option value="">Choisir…</option>
              <option value="fenetre">Fenêtres</option>
              <option value="porte">Porte d'entrée</option>
              <option value="baie">Baie vitrée</option>
              <option value="volet">Volets / Stores</option>
              <option value="autre">Autre sur-mesure</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="materiau">Matériau souhaité</label>
            <select class="form-select" id="materiau" name="materiau">
              <option value="">Je ne sais pas encore</option>
              <option value="bois">Bois</option>
              <option value="pvc">PVC</option>
              <option value="alu">Aluminium</option>
              <option value="bois-alu">Mixte Bois-Alu</option>
            </select>
          </div>
        </div>

        <!-- SECTION PANIER -->
        <div style="background: #F7F4EE; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #C8A96E;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <label class="form-label" style="margin: 0;"><strong>🛒 Mon panier</strong></label>
            <button type="button" id="panierBtnContact" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; background: var(--oak); color: var(--anthracite); border: none; border-radius: 4px; cursor: pointer;">
              Voir le panier
            </button>
          </div>
          <div id="panierSummary" style="font-size: 13px; color: #6B6860;">
            <em>Aucun produit sélectionné</em><br>
            <small>Vous pouvez ajouter des produits du catalogue ci-dessus en cliquant sur les cartes produits.</small>
          </div>
          <input type="hidden" id="panierData" name="panier" value="[]" />
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Description du projet</label>
          <textarea class="form-textarea" id="description" name="description" placeholder="Décrivez votre projet : nombre d'ouvertures, dimensions approximatives, contexte (rénovation, construction neuve)…" required></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Photos (facultatif)</label>
          <div class="upload-area" role="button" tabindex="0" aria-label="Zone de dépôt de fichiers photos">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin: 0 auto 0.5rem; display: block; color: var(--oak);">
              <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            <p>Glissez vos photos ici ou cliquez pour parcourir</p>
            <span>JPG, PNG · Max 10 Mo par fichier</span>
            <ul class="upload-liste" id="uploadListe" aria-live="polite"></ul>
            <input type="file" name="photoInput[]" id="photoInput" multiple
                   accept="image/jpeg,image/png,image/webp" style="display:none" aria-hidden="true" tabindex="-1" />
          </div>
        </div>

        <?php if ($clientConnecte): ?>
          <button type="submit" class="form-submit" id="submitBtn">
            ✉️ Envoyer ma demande de devis
          </button>
        <?php else: ?>
          <a href="<?php echo $urlConnexionDevis; ?>" class="form-submit form-submit-lien" id="submitBtn">
            🔒 Se connecter pour valider ma demande
          </a>
        <?php endif; ?>
      </form>
    </div>
  </div>
</section>
