/**
 * Sanad · carte.js — petites fonctions autour de Leaflet (carte OpenStreetMap).
 * Si Leaflet n'a pas pu être chargé (pas d'Internet), la page reste utilisable : un message remplace la carte.
 */
(function () {
  'use strict';

  var TUNISIE = [34.6, 9.6];

  function indisponible(el) {
    var vide = el.querySelector('.sn-carte-vide') || document.createElement('div');
    vide.className = 'sn-carte-vide';
    vide.innerHTML = '<div><i class="bi bi-wifi-off fs-3 d-block mb-2"></i>Carte indisponible (connexion Internet nécessaire).<br>Les autres fonctions restent utilisables.</div>';
    if (!vide.parentNode) { el.appendChild(vide); }
    return null;
  }

  window.SanadCarte = {
    disponible: function () { return typeof window.L !== 'undefined'; },

    /** Crée une carte dans l'élément donné (centrée sur la Tunisie par défaut). */
    creer: function (el, options) {
      if (!el) { return null; }
      if (!this.disponible()) { return indisponible(el); }
      var vide = el.querySelector('.sn-carte-vide');
      if (vide) { vide.remove(); }
      var carte = L.map(el, { scrollWheelZoom: false, zoomControl: true });
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; contributeurs <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
      }).addTo(carte);
      carte.setView((options && options.centre) || TUNISIE, (options && options.zoom) || 6);
      // La molette ne zoome qu'après un clic sur la carte (le défilement de la page reste confortable)
      carte.on('click', function () { carte.scrollWheelZoom.enable(); });
      el.addEventListener('mouseleave', function () { carte.scrollWheelZoom.disable(); });
      return carte;
    },

    /** Icône de marqueur aux couleurs de Sanad. */
    icone: function (actif) {
      return L.divIcon({
        className: '',
        html: '<div class="sn-marqueur' + (actif ? ' actif' : '') + '"><i class="bi bi-hospital"></i></div>',
        iconSize: [38, 38], iconAnchor: [19, 38], popupAnchor: [0, -36]
      });
    },

    echapper: function (t) {
      var d = document.createElement('div');
      d.textContent = t == null ? '' : String(t);
      return d.innerHTML;
    }
  };
})();
