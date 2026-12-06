/** Rapport imprimable d'un lieu · Module 1 · Rayen Poletti : bouton « Imprimer / PDF » */
(function () {
  'use strict';
  var bouton = document.getElementById('btnImprimer');
  if (bouton) { bouton.addEventListener('click', function () { window.print(); }); }
})();
