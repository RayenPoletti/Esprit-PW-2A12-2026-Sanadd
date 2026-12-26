/**
 * Boutique solidaire · Module 5 · Karim Bousetta
 * - recherche et filtre par état instantanés (le formulaire reste utilisable sans JavaScript)
 * - favoris gardés dans le navigateur (localStorage), bouton « Mes favoris »
 * - messages discrets (toast) au lieu des fenêtres d'alerte
 */
(function () {
  'use strict';
  var cartes = Array.prototype.slice.call(document.querySelectorAll('.sn-produit'));
  var recherche = document.getElementById('rechercheProduit');
  var etat = document.getElementById('filtreEtat');
  var boutonFavoris = document.getElementById('filtreFavoris');
  var compteur = document.getElementById('compteurProduits');
  var vide = document.getElementById('aucunProduit');
  var CLE = 'sanad-favoris-boutique';
  var seulementFavoris = false;

  var lire = function () { try { return JSON.parse(localStorage.getItem(CLE) || '[]'); } catch (e) { return []; } };
  var favoris = new Set(lire().map(String));
  var enregistrer = function () { try { localStorage.setItem(CLE, JSON.stringify(Array.from(favoris))); } catch (e) { /* navigation privée */ } };
  var norm = function (s) { return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };

  var minuterie;
  function message(texte) {
    var zone = document.getElementById('toastBoutique');
    if (!zone) {
      zone = document.createElement('div');
      zone.id = 'toastBoutique';
      zone.className = 'sn-toast-boutique';
      zone.setAttribute('role', 'status');
      zone.setAttribute('aria-live', 'polite');
      document.body.appendChild(zone);
    }
    zone.textContent = texte;
    zone.classList.add('visible');
    clearTimeout(minuterie);
    minuterie = setTimeout(function () { zone.classList.remove('visible'); }, 2500);
  }

  function peindre(bouton) {
    var actif = favoris.has(bouton.dataset.favori);
    bouton.textContent = actif ? '♥' : '♡';
    bouton.classList.toggle('actif', actif);
    bouton.setAttribute('aria-pressed', String(actif));
  }

  function filtrer() {
    var t = norm(recherche && recherche.value), e = etat ? etat.value : '', visibles = 0;
    cartes.forEach(function (c) {
      var ok = (!t || norm(c.dataset.recherche).indexOf(t) !== -1) && (!e || c.dataset.etat === e)
        && (!seulementFavoris || favoris.has(c.dataset.id));
      c.hidden = !ok;
      if (ok) { visibles++; }
    });
    if (compteur) { compteur.textContent = visibles + ' produit(s)' + (seulementFavoris ? ' en favoris' : ''); }
    if (vide) { vide.hidden = visibles > 0 || cartes.length === 0; }
  }

  document.querySelectorAll('[data-favori]').forEach(function (b) {
    b.hidden = false;
    peindre(b);
    b.addEventListener('click', function () {
      var id = b.dataset.favori;
      if (favoris.has(id)) { favoris.delete(id); message('Retiré de vos favoris'); } else { favoris.add(id); message('Ajouté à vos favoris'); }
      enregistrer();
      peindre(b);
      if (seulementFavoris) { filtrer(); }
    });
  });
  if (boutonFavoris) {
    boutonFavoris.hidden = false;
    boutonFavoris.addEventListener('click', function () {
      seulementFavoris = !seulementFavoris;
      boutonFavoris.setAttribute('aria-pressed', String(seulementFavoris));
      boutonFavoris.textContent = seulementFavoris ? '♥' : '♡';
      filtrer();
    });
  }
  [recherche, etat].forEach(function (el) { if (el) { el.addEventListener('input', filtrer); el.addEventListener('change', filtrer); } });
  var tri = document.getElementById('triProduits');
  if (tri) { tri.addEventListener('change', function () { tri.form.submit(); }); } // le tri se fait côté serveur
})();
