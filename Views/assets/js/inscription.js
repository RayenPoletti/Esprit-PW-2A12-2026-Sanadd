/**
 * Sanad · inscription.js — formulaire d'inscription :
 *  - affiche le bloc « professionnel » selon le type de compte choisi (les champs masqués sont désactivés) ;
 *  - choix de l'emplacement du cabinet sur la carte (clic, « Ma position » ou saisie des coordonnées) ;
 *  - photo de la carte professionnelle : aperçu, ou prise de vue avec la webcam.
 */
(function () {
  'use strict';

  var form = document.getElementById('formInscription');
  if (!form) { return; }
  var bloc = document.getElementById('blocPro');
  var ville = document.getElementById('ville');
  var lat = document.getElementById('latitude');
  var lng = document.getElementById('longitude');
  var carte = null;
  var marqueur = null;

  // ------------------------------------------------------------ Type de compte
  function estPro() {
    var r = form.querySelector('input[name="role"]:checked');
    return r && r.value === 'professionnel';
  }
  function majBloc() {
    var pro = estPro();
    bloc.classList.toggle('visible', pro);
    bloc.querySelectorAll('input, select, textarea, button').forEach(function (c) { c.disabled = !pro; });
    // La ville devient obligatoire pour un professionnel (adresse du cabinet)
    if (pro) { ville.setAttribute('data-required', ''); } else { ville.removeAttribute('data-required'); }
    document.querySelectorAll('.sn-si-pro').forEach(function (s) { s.hidden = !pro; });
    if (pro) { initialiserCarte(); }
  }
  form.querySelectorAll('input[name="role"]').forEach(function (r) { r.addEventListener('change', majBloc); });

  // ------------------------------------------------------------ Emplacement du cabinet
  function placer(la, lo, centrer) {
    if (!carte) { return; }
    if (!marqueur) {
      marqueur = L.marker([la, lo], { icon: SanadCarte.icone(true), draggable: true }).addTo(carte);
      marqueur.on('dragend', function () {
        var p = marqueur.getLatLng();
        remplir(p.lat, p.lng);
      });
    } else {
      marqueur.setLatLng([la, lo]);
    }
    if (centrer) { carte.setView([la, lo], 15); }
  }
  function remplir(la, lo) {
    lat.value = la.toFixed(6);
    lng.value = lo.toFixed(6);
    [lat, lng].forEach(function (c) { c.dispatchEvent(new Event('input', { bubbles: true })); });
  }
  function initialiserCarte() {
    if (carte || !window.SanadCarte) { if (carte) { carte.invalidateSize(); } return; }
    var el = document.getElementById('carteChoix');
    carte = SanadCarte.creer(el);
    if (!carte) { return; }
    carte.on('click', function (e) {
      placer(e.latlng.lat, e.latlng.lng, false);
      remplir(e.latlng.lat, e.latlng.lng);
    });
    var la = parseFloat((lat.value || '').replace(',', '.'));
    var lo = parseFloat((lng.value || '').replace(',', '.'));
    if (!isNaN(la) && !isNaN(lo)) { placer(la, lo, true); }
    setTimeout(function () { carte.invalidateSize(); }, 200);
  }
  [lat, lng].forEach(function (c) {
    c.addEventListener('change', function () {
      var la = parseFloat(lat.value.replace(',', '.'));
      var lo = parseFloat(lng.value.replace(',', '.'));
      if (!isNaN(la) && !isNaN(lo)) { placer(la, lo, true); }
    });
  });
  var boutonPos = document.getElementById('maPosition');
  if (boutonPos) {
    boutonPos.addEventListener('click', function () {
      if (!navigator.geolocation) { window.sanadToast('La géolocalisation n’est pas disponible sur ce navigateur.'); return; }
      boutonPos.disabled = true;
      navigator.geolocation.getCurrentPosition(function (p) {
        boutonPos.disabled = false;
        remplir(p.coords.latitude, p.coords.longitude);
        placer(p.coords.latitude, p.coords.longitude, true);
      }, function () {
        boutonPos.disabled = false;
        window.sanadToast('Position refusée ou introuvable : cliquez directement sur la carte.');
      }, { enableHighAccuracy: true, timeout: 10000 });
    });
  }

  // ------------------------------------------------------------ Photo de la carte professionnelle
  var champ = document.getElementById('carte');
  var apercu = document.getElementById('apercuCarte');
  function montrerApercu(fichier) {
    if (!fichier || !/^image\//.test(fichier.type)) { apercu.hidden = true; return; }
    apercu.src = URL.createObjectURL(fichier);
    apercu.hidden = false;
  }
  champ.addEventListener('change', function () { montrerApercu(champ.files[0]); });

  var zone = document.getElementById('zoneCamera');
  var video = document.getElementById('videoCamera');
  var flux = null;
  function arreterCamera() {
    if (flux) { flux.getTracks().forEach(function (t) { t.stop(); }); flux = null; }
    zone.hidden = true;
  }
  document.getElementById('ouvrirCamera').addEventListener('click', function () {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      window.sanadToast('Webcam non disponible : choisissez une photo.');
      return;
    }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1600 } }, audio: false })
      .then(function (f) { flux = f; video.srcObject = f; zone.hidden = false; })
      .catch(function () { window.sanadToast('Accès à la caméra refusé : choisissez une photo.'); });
  });
  document.getElementById('fermerCamera').addEventListener('click', arreterCamera);
  document.getElementById('prendrePhoto').addEventListener('click', function () {
    var canvas = document.createElement('canvas');
    canvas.width = video.videoWidth || 1280;
    canvas.height = video.videoHeight || 720;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.toBlob(function (blob) {
      // On place la photo dans le champ fichier, comme si elle avait été choisie à la main
      var fichier = new File([blob], 'carte-professionnelle.jpg', { type: 'image/jpeg' });
      var dt = new DataTransfer();
      dt.items.add(fichier);
      champ.files = dt.files;
      champ.dispatchEvent(new Event('change', { bubbles: true }));
      arreterCamera();
    }, 'image/jpeg', 0.9);
  });

  majBloc();
})();
