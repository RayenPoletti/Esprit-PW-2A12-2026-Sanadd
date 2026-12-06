/**
 * Sanad · espace-pro.js — interactions de l'espace professionnel, sans rechargement de page :
 *  - accepter / refuser / terminer un rendez-vous (fetch → JSON) avec animation ;
 *  - cocher une tâche ;
 *  - choisir l'emplacement du cabinet sur la carte.
 * Sans JavaScript, les mêmes formulaires fonctionnent normalement (rechargement de la page).
 */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  function envoyer(form) {
    return fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch' }
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { throw new Error(j.erreur || 'Erreur ' + r.status); }
        return j;
      });
    });
  }

  // ------------------------------------------------------------ Rendez-vous
  document.querySelectorAll('form.js-rdv').forEach(function (form) {
    form.addEventListener('submit', function (evt) {
      if (evt.defaultPrevented) { return; } // confirmation refusée (validation.js)
      evt.preventDefault();
      var ligne = form.closest('.sn-rdv');
      ligne.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
      envoyer(form).then(function (r) {
        window.sanadToast(r.message);
        var badge = ligne.querySelector('[data-statut]');
        if (badge) { badge.textContent = r.libelle; }
        // Sur « À traiter » et le tableau de bord, la demande traitée quitte la liste
        ligne.classList.add('sortie');
        setTimeout(function () {
          var liste = ligne.parentElement;
          ligne.remove();
          var carte = liste.closest('.sanad-card');
          if (liste && !liste.querySelector('.sn-rdv')) {
            var vide = carte && carte.querySelector('[data-vide]');
            if (vide) { vide.hidden = false; }
          }
        }, 450);
        var compteur = document.querySelector('[data-compteur-demandes]');
        if (compteur && (r.statut === 'confirme' || r.statut === 'refuse')) {
          var n = parseInt(compteur.textContent, 10) - 1;
          if (n > 0) { compteur.textContent = n; } else { compteur.remove(); }
        }
      }).catch(function (e) {
        ligne.querySelectorAll('button').forEach(function (b) { b.disabled = false; });
        window.sanadToast(e.message);
      });
    });
  });

  // ------------------------------------------------------------ Tâches
  document.querySelectorAll('form.js-tache').forEach(function (form) {
    form.addEventListener('submit', function (evt) {
      evt.preventDefault();
      var ligne = form.closest('.sn-tache');
      var bouton = form.querySelector('button');
      envoyer(form).then(function () {
        var faite = ligne.classList.toggle('faite');
        bouton.setAttribute('aria-pressed', faite ? 'true' : 'false');
        var compteur = document.querySelector('[data-restantes]');
        if (compteur) {
          var n = document.querySelectorAll('.sn-tache:not(.faite)').length;
          compteur.textContent = n + ' à faire';
        }
      }).catch(function (e) { window.sanadToast(e.message); });
    });
  });

  // ------------------------------------------------------------ Emplacement du cabinet
  var el = document.getElementById('carteCabinet');
  if (el && window.SanadCarte) {
    var lat = document.getElementById('latitude');
    var lng = document.getElementById('longitude');
    var la = parseFloat(lat.value);
    var lo = parseFloat(lng.value);
    var ok = !isNaN(la) && !isNaN(lo);
    var carte = SanadCarte.creer(el, ok ? { centre: [la, lo], zoom: 15 } : null);
    if (carte) {
      var marqueur = null;
      var placer = function (a, o) {
        if (!marqueur) {
          marqueur = L.marker([a, o], { icon: SanadCarte.icone(true), draggable: true }).addTo(carte);
          marqueur.on('dragend', function () { var p = marqueur.getLatLng(); remplir(p.lat, p.lng); });
        } else { marqueur.setLatLng([a, o]); }
      };
      var remplir = function (a, o) {
        lat.value = a.toFixed(6);
        lng.value = o.toFixed(6);
        [lat, lng].forEach(function (c) { c.dispatchEvent(new Event('input', { bubbles: true })); });
      };
      if (ok) { placer(la, lo); }
      carte.on('click', function (e) { placer(e.latlng.lat, e.latlng.lng); remplir(e.latlng.lat, e.latlng.lng); });
    }
  }
});
