    </main>
  </div>
</div>

<script>
  /**
   * Affiche / masque une ligne d'édition en ligne.
   */
  function toggleEditRow(id) {
    const ligne = document.getElementById(id);
    if (!ligne) return;
    const ouverte = ligne.style.display !== 'none';
    ligne.style.display = ouverte ? 'none' : 'table-row';
    if (!ouverte) {
      const premierChamp = ligne.querySelector('input, select, textarea');
      if (premierChamp) premierChamp.focus();
    }
  }

  /**
   * Vérifie en Ajax si un libellé de catégorie existe déjà.
   */
  document.addEventListener('DOMContentLoaded', () => {
    const champ = document.getElementById('libelleCateg');
    const zoneMessage = document.getElementById('verifCategorie');
    if (!champ || !zoneMessage) return;

    let minuteur = null;
    champ.addEventListener('input', () => {
      clearTimeout(minuteur);
      const libelle = champ.value.trim();
      if (libelle.length < 2) {
        zoneMessage.textContent = '';
        zoneMessage.className = 'form-hint';
        return;
      }
      minuteur = setTimeout(async () => {
        try {
          const url = 'index.php?controleur=Admin&action=verifierCategorie&libelle=' + encodeURIComponent(libelle);
          const reponse = await fetch(url, { credentials: 'same-origin' });
          const donnees = await reponse.json();
          zoneMessage.textContent = donnees.message || '';
          zoneMessage.className = donnees.existe ? 'form-hint form-hint-erreur' : 'form-hint form-hint-ok';
        } catch (e) {
          zoneMessage.textContent = '';
        }
      }, 300);
    });
  });
</script>
</body>
</html>
