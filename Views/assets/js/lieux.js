/**
 * Page « Lieux de soin » · Module 1 · Rayen Poletti
 * - filtres instantanés : texte, ville, score minimum (sans recharger la page)
 * - carte Leaflet : un marqueur coloré par score, seuls les lieux filtrés restent affichés
 */
(function () {
  'use strict';
  var cartes = Array.prototype.slice.call(document.querySelectorAll('.sn-lieu'));
  if (!cartes.length) { return; }
  var texte = document.getElementById('filtreLieux');
  var ville = document.getElementById('filtreVille');
  var scoreMin = document.getElementById('filtreScore');
  var compteur = document.getElementById('compteurLieux');
  var vide = document.getElementById('aucunLieu');

  // Normalisation : minuscules, sans accents
  var norm = function (s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  var couleur = function (score) {
    if (score === '') { return '#94a3b8'; }
    var n = parseFloat(score);
    return n >= 4 ? '#16a34a' : (n >= 2.5 ? '#f59e0b' : '#dc2626');
  };

  // ---------- Carte ----------
  var carte = null, groupe = null, marqueurs = {};
  var zone = document.getElementById('carteLieux');
  if (zone && typeof L !== 'undefined') {
    carte = L.map(zone, { scrollWheelZoom: false }).setView([36.4, 10.0], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18, attribution: '&copy; OpenStreetMap'
    }).addTo(carte);
    groupe = L.featureGroup().addTo(carte);
    cartes.forEach(function (c) {
      var lat = parseFloat(c.dataset.lat), lng = parseFloat(c.dataset.lng);
      if (isNaN(lat) || isNaN(lng)) { return; }
      var m = L.circleMarker([lat, lng], { radius: 10, color: '#fff', weight: 2, fillColor: couleur(c.dataset.score), fillOpacity: 0.95 });
      var lien = document.createElement('a');
      lien.href = 'index.php?page=lieu&id=' + encodeURIComponent(c.dataset.id);
      lien.textContent = c.dataset.nom;
      var bloc = document.createElement('div');
      var titre = document.createElement('strong');
      titre.appendChild(lien);
      bloc.appendChild(titre);
      bloc.appendChild(document.createElement('br'));
      bloc.appendChild(document.createTextNode(c.dataset.score !== '' ? 'Score : ' + parseFloat(c.dataset.score).toFixed(1).replace('.', ',') + ' / 5' : 'Pas encore audité'));
      m.bindPopup(bloc);
      marqueurs[c.dataset.id] = m;
      m.addTo(groupe);
    });
    if (groupe.getLayers().length) { carte.fitBounds(groupe.getBounds().pad(0.2)); }
  } else if (zone) {
    zone.classList.add('sn-carte-indispo');
    zone.textContent = 'Carte indisponible (connexion internet nécessaire pour charger le fond de carte).';
  }

  // ---------- Filtres ----------
  function filtrer() {
    var t = norm(texte && texte.value), v = ville ? ville.value : '', s = scoreMin && scoreMin.value !== '' ? parseFloat(scoreMin.value) : null;
    var visibles = 0;
    cartes.forEach(function (c) {
      var ok = (!t || norm(c.dataset.recherche).indexOf(t) !== -1)
        && (!v || c.dataset.ville === v)
        && (s === null || (c.dataset.score !== '' && parseFloat(c.dataset.score) >= s));
      c.hidden = !ok;
      if (ok) { visibles++; }
      var m = marqueurs[c.dataset.id];
      if (m && groupe) {
        if (ok && !groupe.hasLayer(m)) { m.addTo(groupe); }
        if (!ok && groupe.hasLayer(m)) { groupe.removeLayer(m); }
      }
    });
    if (compteur) { compteur.textContent = visibles + ' lieu(x) affiché(s) sur ' + cartes.length; }
    if (vide) { vide.hidden = visibles > 0; }
    if (carte && groupe.getLayers().length) { carte.fitBounds(groupe.getBounds().pad(0.2), { maxZoom: 13 }); }
  }
  [texte, ville, scoreMin].forEach(function (el) {
    if (el) { el.addEventListener('input', filtrer); el.addEventListener('change', filtrer); }
  });
  var form = document.getElementById('filtresLieux');
  if (form) { form.addEventListener('submit', function (e) { e.preventDefault(); }); }
  filtrer();
})();
