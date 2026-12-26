/* Applique le thème (clair / sombre) mémorisé AVANT l'affichage de la page. */
(function () {
  var t = null;
  try { t = localStorage.getItem('sanad-theme'); } catch (e) { /* stockage indisponible */ }
  if (!t) {
    t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  document.documentElement.setAttribute('data-bs-theme', t);
})();
