/**
 * Sanad · comportements communs du site (aucune dépendance) :
 * écran de chargement, en-tête au défilement, menu mobile, thème clair/sombre,
 * apparition animée des blocs, bouton « haut de page », recherche dynamique dans une liste, petits messages (toasts).
 * La validation des formulaires est dans validation.js.
 */
(function () {
  'use strict';

  // ------------------------------------------------------------ Écran de chargement
  window.addEventListener('load', function () {
    var p = document.querySelector('#preloader');
    if (p) {
      p.classList.add('cache');
      setTimeout(function () { p.remove(); }, 450);
    }
  });

  // ------------------------------------------------------------ En-tête compact + bouton « haut de page »
  var scrollTop = document.querySelector('.scroll-top');
  function surDefilement() {
    var bas = window.scrollY > 60;
    document.body.classList.toggle('scrolled', bas);
    if (scrollTop) { scrollTop.classList.toggle('active', window.scrollY > 300); }
  }
  document.addEventListener('scroll', surDefilement, { passive: true });
  surDefilement();
  if (scrollTop) {
    scrollTop.addEventListener('click', function (evt) {
      evt.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // ------------------------------------------------------------ Menu mobile
  var burger = document.querySelector('.mobile-nav-toggle');
  function basculerMenu(ouvrir) {
    var ouvert = typeof ouvrir === 'boolean' ? ouvrir : !document.body.classList.contains('mobile-nav-active');
    document.body.classList.toggle('mobile-nav-active', ouvert);
    if (burger) {
      burger.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
      var i = burger.querySelector('i');
      if (i) { i.className = ouvert ? 'bi bi-x-lg' : 'bi bi-list'; }
    }
  }
  if (burger) { burger.addEventListener('click', function () { basculerMenu(); }); }
  document.querySelectorAll('#navmenu a').forEach(function (a) {
    a.addEventListener('click', function () { basculerMenu(false); });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { basculerMenu(false); } });

  // ------------------------------------------------------------ Thème clair / sombre (mémorisé dans le navigateur)
  var boutonTheme = document.getElementById('themeToggle');
  function majIconeTheme() {
    if (!boutonTheme) { return; }
    var sombre = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    boutonTheme.innerHTML = sombre ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
  }
  if (boutonTheme) {
    majIconeTheme();
    boutonTheme.addEventListener('click', function () {
      var t = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-bs-theme', t);
      try { localStorage.setItem('sanad-theme', t); } catch (e) { /* stockage indisponible */ }
      majIconeTheme();
    });
  }

  // ------------------------------------------------------------ Apparition des blocs au défilement
  var aAnimer = document.querySelectorAll(
    '.section-title, .sanad-card, .sn-card, .service-item, .icon-box, .team-member, .why-box, .sn-hero-texte > *, [data-reveal]'
  );
  if ('IntersectionObserver' in window) {
    var obs = new IntersectionObserver(function (entrees) {
      entrees.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('visible');
          obs.unobserve(en.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
    aAnimer.forEach(function (el, i) {
      // Les éléments d'une même rangée apparaissent en cascade
      var freres = el.parentElement ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
      el.style.setProperty('--delai', (Math.min(freres, 6) * 0.07) + 's');
      el.classList.add('reveal');
      obs.observe(el);
    });
  }

  // ------------------------------------------------------------ Compteurs animés (0 → valeur) quand ils deviennent visibles
  var compteurs = document.querySelectorAll('[data-compteur]');
  if ('IntersectionObserver' in window && compteurs.length && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var obsC = new IntersectionObserver(function (entrees) {
      entrees.forEach(function (en) {
        if (!en.isIntersecting) { return; }
        obsC.unobserve(en.target);
        var cible = parseInt(en.target.getAttribute('data-compteur'), 10) || 0;
        var debut = null;
        var etape = function (t) {
          if (!debut) { debut = t; }
          var p = Math.min((t - debut) / 900, 1);
          en.target.textContent = Math.round(cible * (1 - Math.pow(1 - p, 3)));
          if (p < 1) { requestAnimationFrame(etape); }
        };
        requestAnimationFrame(etape);
      });
    });
    compteurs.forEach(function (c) { obsC.observe(c); });
  }

  // ------------------------------------------------------------ Petits messages (toasts)
  window.sanadToast = function (message) {
    var zone = document.querySelector('.sn-toast-zone');
    if (!zone) {
      zone = document.createElement('div');
      zone.className = 'sn-toast-zone';
      zone.setAttribute('role', 'status');
      zone.setAttribute('aria-live', 'polite');
      document.body.appendChild(zone);
    }
    var t = document.createElement('div');
    t.className = 'sn-toast';
    t.textContent = message;
    zone.appendChild(t);
    setTimeout(function () { t.remove(); }, 3500);
  };

  // ------------------------------------------------------------ Recherche dynamique dans une liste déjà affichée
  /*
   * <input data-filtre="#maListe">  filtre en direct les éléments [data-recherche] de #maListe
   * (texte cherché sans accents ni majuscules). [data-filtre-compteur] et [data-filtre-vide] sont mis à jour.
   */
  function normaliser(t) {
    return (t || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  }
  window.sanadNormaliser = normaliser;
  document.querySelectorAll('[data-filtre]').forEach(function (champ) {
    var liste = document.querySelector(champ.getAttribute('data-filtre'));
    if (!liste) { return; }
    var compteur = document.querySelector('[data-filtre-compteur="' + champ.getAttribute('data-filtre') + '"]');
    var vide = document.querySelector('[data-filtre-vide="' + champ.getAttribute('data-filtre') + '"]');
    var selects = document.querySelectorAll('[data-filtre-select="' + champ.getAttribute('data-filtre') + '"]');
    function filtrer() {
      var mots = normaliser(champ.value).split(/\s+/).filter(Boolean);
      var n = 0;
      liste.querySelectorAll('[data-recherche]').forEach(function (el) {
        var texte = normaliser(el.getAttribute('data-recherche'));
        var ok = mots.every(function (m) { return texte.indexOf(m) !== -1; });
        selects.forEach(function (s) {
          if (s.value && normaliser(el.getAttribute('data-' + s.getAttribute('data-champ'))) !== normaliser(s.value)) { ok = false; }
        });
        el.hidden = !ok;
        if (ok) { n++; }
      });
      if (compteur) { compteur.textContent = n + ' résultat' + (n > 1 ? 's' : ''); }
      if (vide) { vide.hidden = n !== 0; }
    }
    champ.addEventListener('input', filtrer);
    selects.forEach(function (s) { s.addEventListener('change', filtrer); });
    // Le formulaire n'a plus besoin d'être envoyé : la recherche est instantanée
    var form = champ.closest('form');
    if (form) { form.addEventListener('submit', function (e) { e.preventDefault(); filtrer(); }); }
    filtrer();
  });
})();

/* Bouton « Copier » : <button data-copier="#champ"> copie la valeur du champ ciblé. */
document.querySelectorAll('[data-copier]').forEach(function (b) {
  b.addEventListener('click', function () {
    var champ = document.querySelector(b.getAttribute('data-copier'));
    if (!champ) { return; }
    champ.select();
    (navigator.clipboard ? navigator.clipboard.writeText(champ.value) : Promise.reject())
      .catch(function () { document.execCommand('copy'); })
      .then(function () { window.sanadToast('Adresse copiée.'); });
  });
});
