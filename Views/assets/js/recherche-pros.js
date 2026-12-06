/**
 * Sanad · recherche-pros.js — recherche dynamique des professionnels + carte des cabinets.
 * Chaque frappe (après 250 ms de pause) ou changement de filtre interroge ?page=api/professionnels (JSON),
 * puis met à jour la liste, le compteur, les marqueurs de la carte et l'adresse de la page (lien partageable).
 */
(function () {
  'use strict';

  var form = document.getElementById('formRecherche');
  if (!form) { return; }
  var champ = document.getElementById('q');
  var zone = document.getElementById('zoneRecherche');
  var liste = document.getElementById('listePros');
  var compteur = document.getElementById('compteurResultats');
  var aucun = document.getElementById('aucunResultat');
  var esc = function (t) { return window.SanadCarte ? SanadCarte.echapper(t) : String(t == null ? '' : t); };

  // ------------------------------------------------------------ Carte
  var carte = window.SanadCarte ? SanadCarte.creer(document.getElementById('cartePros')) : null;
  var marqueurs = {};

  function nombreFr(n) { return String(Math.round(n * 10) / 10).replace('.', ','); }

  function majCarte(pros) {
    if (!carte) { return; }
    Object.keys(marqueurs).forEach(function (id) { carte.removeLayer(marqueurs[id]); });
    marqueurs = {};
    var points = [];
    pros.forEach(function (p) {
      if (p.lat === null || p.lng === null) { return; }
      var m = L.marker([p.lat, p.lng], { icon: SanadCarte.icone(false), title: p.nom }).addTo(carte);
      m.bindPopup('<strong>' + esc(p.nom) + '</strong><br>' + esc(p.specialite) + '<br><small>' + esc(p.adresse) + '</small>'
        + (p.score !== null ? '<br>★ ' + nombreFr(p.score) + ' / 5' : '')
        + '<br><a href="index.php?page=rendezvous&amp;pro=' + encodeURIComponent(p.id) + '">Prendre rendez-vous</a>');
      m.on('click', function () { activer(p.id, false); });
      marqueurs[p.id] = m;
      points.push([p.lat, p.lng]);
    });
    if (points.length === 1) { carte.setView(points[0], 14); }
    else if (points.length > 1) { carte.fitBounds(points, { padding: [40, 40], maxZoom: 14 }); }
  }

  /** Met en avant une fiche et son marqueur (clic sur l'un ou l'autre). */
  function activer(id, depuisListe) {
    liste.querySelectorAll('.sn-pro').forEach(function (c) { c.classList.toggle('actif', c.getAttribute('data-id') === String(id)); });
    Object.keys(marqueurs).forEach(function (k) { marqueurs[k].setIcon(SanadCarte.icone(k === String(id))); });
    var m = marqueurs[id];
    if (depuisListe && m) {
      carte.setView(m.getLatLng(), Math.max(carte.getZoom(), 13), { animate: true });
      m.openPopup();
    }
    if (!depuisListe) {
      var c = liste.querySelector('.sn-pro[data-id="' + id + '"]');
      if (c) { c.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
    }
  }
  liste.addEventListener('click', function (e) {
    if (e.target.closest('a')) { return; }
    var c = e.target.closest('.sn-pro');
    if (c && carte) { activer(c.getAttribute('data-id'), true); }
  });
  liste.addEventListener('keydown', function (e) {
    var c = e.target.closest('.sn-pro');
    if (c && e.key === 'Enter' && e.target === c && carte) { activer(c.getAttribute('data-id'), true); }
  });

  // ------------------------------------------------------------ Liste
  function surligner(texte, mots) {
    var html = esc(texte);
    mots.forEach(function (m) {
      if (m.length < 2) { return; }
      var re = new RegExp('(' + esc(m).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
      html = html.replace(re, '<mark>$1</mark>');
    });
    return html;
  }

  function carteHtml(p, mots, peutAuditer) {
    return '<article class="team-member sn-pro reveal visible" data-id="' + esc(p.id) + '" tabindex="0">'
      + '<div class="sanad-avatar" aria-hidden="true">' + esc(p.initiales) + '</div>'
      + '<div class="member-info flex-grow-1">'
      + '<h2 class="h5 mb-0">' + surligner(p.nom, mots) + '</h2>'
      + '<span>' + surligner(p.specialite, mots) + ' · ' + surligner(p.adresse, mots) + '</span>'
      + '<p class="small mb-1 mt-1">' + (p.score !== null
        ? '<strong><i class="bi bi-star-fill text-warning"></i> ' + nombreFr(p.score) + ' / 5</strong> · ' + esc(p.nbAudits) + ' audit(s)'
        : '<em>Pas encore audité</em>') + '</p>'
      + '<div class="d-flex flex-wrap gap-1">' + p.criteres.map(function (c) {
        return '<span class="badge rounded-pill sanad-chip"><i class="bi bi-check2"></i> ' + esc(c) + '</span>';
      }).join('') + '</div>'
      + '<div class="mt-2 d-flex flex-wrap gap-2"><a href="index.php?page=rendezvous&amp;pro=' + encodeURIComponent(p.id) + '" class="sn-btn sn-btn-primary sn-btn-sm">Prendre rendez-vous</a>'
      + (peutAuditer ? '<a href="index.php?page=audits&amp;lieu=' + encodeURIComponent(p.lieuId) + '" class="sn-btn sn-btn-light sn-btn-sm">Auditer ce lieu</a>' : '')
      + '</div></div></article>';
  }

  function squelettes() {
    liste.innerHTML = [1, 2, 3].map(function () { return '<div class="sn-squelette" style="height:130px"></div>'; }).join('');
  }

  // ------------------------------------------------------------ Requête
  var minuterie = null;
  var controleur = null;

  function parametres() {
    var p = new URLSearchParams();
    p.set('q', champ.value.trim());
    p.set('specialite', document.getElementById('specialite').value);
    p.set('ville', document.getElementById('ville').value);
    var passeport = document.getElementById('monPasseport');
    p.set('passeport', passeport && passeport.checked ? '1' : '0');
    return p;
  }

  function rechercher() {
    if (controleur) { controleur.abort(); } // on annule la requête précédente si l'utilisateur tape encore
    controleur = new AbortController();
    var p = parametres();
    zone.classList.add('en-cours');
    if (!liste.children.length) { squelettes(); }
    fetch('index.php?page=api/professionnels&' + p.toString(), { signal: controleur.signal, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
      .then(function (d) {
        var mots = window.sanadNormaliser ? champ.value.trim().split(/\s+/) : [];
        liste.innerHTML = d.resultats.map(function (x) { return carteHtml(x, mots, d.peutAuditer); }).join('');
        compteur.textContent = d.total + ' résultat' + (d.total > 1 ? 's' : '');
        aucun.hidden = d.total !== 0;
        var info = document.getElementById('infoPasseport');
        if (info) { info.hidden = !d.appliquer; }
        majCarte(d.resultats);
        // Adresse de la page mise à jour : on peut partager ou recharger la recherche
        p.set('page', 'professionnels');
        history.replaceState(null, '', 'index.php?' + p.toString());
      })
      .catch(function (e) { if (e.name !== 'AbortError') { window.sanadToast('Recherche indisponible, réessayez.'); } })
      .then(function () { zone.classList.remove('en-cours'); });
  }

  champ.addEventListener('input', function () {
    clearTimeout(minuterie);
    minuterie = setTimeout(rechercher, 250);
  });
  form.querySelectorAll('select, input[type=checkbox]').forEach(function (c) { c.addEventListener('change', rechercher); });
  form.addEventListener('submit', function (e) { e.preventDefault(); rechercher(); });

  // Carte de départ : données rendues par PHP (pas de requête supplémentaire)
  try {
    majCarte(JSON.parse(document.getElementById('donneesPros').textContent));
  } catch (e) { /* données absentes */ }
})();
