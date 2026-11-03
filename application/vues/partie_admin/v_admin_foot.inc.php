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
   * Vérifie en Ajax si une valeur (libellé de catégorie, nom de produit)
   * existe déjà en base, pendant la saisie.
   */
  const verificationsExistence = [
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

  document.addEventListener('DOMContentLoaded', () => {
    verificationsExistence.forEach((verification) => {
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
            const url = verification.url + '&' + verification.parametre + '=' + encodeURIComponent(valeur);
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
  });
</script>
</body>
</html>
