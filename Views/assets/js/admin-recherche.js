/**
 * Sanad · administration · recherche dynamique dans les tableaux.
 * Le champ « Rechercher… » de chaque liste filtre les lignes du tableau à chaque frappe (sans recharger la page),
 * sans tenir compte des accents ni des majuscules. Entrée relance la recherche côté serveur (PHP) comme avant.
 */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  function normaliser(t) {
    return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  }
  document.querySelectorAll('input[data-filtre-tableau]').forEach(function (champ) {
    var carte = champ.closest('.rounded-2xl');
    var corps = carte && carte.querySelector('tbody');
    if (!corps) { return; }
    var lignes = Array.prototype.slice.call(corps.querySelectorAll('tr'));
    var nbColonnes = (carte.querySelectorAll('thead th') || []).length || 1;
    var vide = document.createElement('tr');
    vide.hidden = true;
    vide.innerHTML = '<td colspan="' + nbColonnes + '" class="px-5 py-8 text-center text-theme-sm text-gray-500 dark:text-gray-400">Aucun résultat pour cette recherche.</td>';
    corps.appendChild(vide);
    var compteur = document.createElement('p');
    compteur.className = 'mt-1 text-theme-xs text-gray-500 dark:text-gray-400';
    compteur.setAttribute('aria-live', 'polite');
    champ.insertAdjacentElement('afterend', compteur);

    function filtrer() {
      var mots = normaliser(champ.value.trim()).split(/\s+/).filter(Boolean);
      var n = 0;
      lignes.forEach(function (tr) {
        var ok = mots.every(function (m) { return normaliser(tr.textContent).indexOf(m) !== -1; });
        tr.hidden = !ok;
        if (ok) { n++; }
      });
      vide.hidden = n !== 0 || lignes.length === 0;
      compteur.textContent = mots.length ? n + ' ligne(s) affichée(s)' : '';
    }
    champ.addEventListener('input', filtrer);
  });
});
