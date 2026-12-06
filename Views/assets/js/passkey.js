/**
 * Sanad · passkey.js — Face ID / Touch ID / Windows Hello / empreinte (WebAuthn).
 *  - page Connexion : bouton « Se connecter avec Face ID / empreinte » ;
 *  - page Sécurité  : diagnostic de l'appareil + formulaire « Activer sur cet appareil ».
 * Le navigateur demande lui-même le visage, le doigt ou le code de l'appareil : le site ne voit jamais ces données.
 */
(function () {
  'use strict';

  var meta = document.querySelector('meta[name="csrf-token"]');
  var csrf = meta ? meta.getAttribute('content') : '';
  var api = !!(window.PublicKeyCredential && navigator.credentials && navigator.credentials.create);

  // ------------------------------------------------------------ Outils
  function versBuffer(b64url) {
    var b64 = b64url.replace(/-/g, '+').replace(/_/g, '/');
    while (b64.length % 4) { b64 += '='; }
    var bin = atob(b64);
    var t = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) { t[i] = bin.charCodeAt(i); }
    return t.buffer;
  }
  function versB64(buffer) {
    var octets = new Uint8Array(buffer);
    var bin = '';
    for (var i = 0; i < octets.length; i++) { bin += String.fromCharCode(octets[i]); }
    return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  function envoyer(page, donnees) {
    return fetch('index.php?page=' + page, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(donnees || {})
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { throw new Error(j.erreur || 'Erreur du serveur (' + r.status + ').'); }
        return j;
      });
    });
  }
  function messageErreur(e, contexte) {
    var n = e && e.name;
    if (n === 'NotAllowedError') {
      return contexte === 'connexion'
        ? 'Opération annulée, délai dépassé, ou aucune passkey Sanad sur cet appareil. Si vous n’avez jamais activé Face ID pour votre compte : connectez-vous avec votre mot de passe, puis menu de votre nom › « Sécurité et Face ID » › « Activer sur cet appareil ».'
        : 'Opération annulée ou délai dépassé. Vérifiez que Windows Hello / Face ID / l’empreinte est configuré sur cet appareil, puis réessayez.';
    }
    if (n === 'InvalidStateError') { return 'Cet appareil est déjà enregistré pour votre compte.'; }
    if (n === 'SecurityError') { return 'Face ID ne fonctionne qu’en HTTPS ou avec l’adresse http://localhost (pas 127.0.0.1 ni une adresse IP).'; }
    if (n === 'NotSupportedError') { return 'Cet appareil ne propose pas de méthode compatible (Face ID, empreinte, Windows Hello).'; }
    return (e && e.message) || 'Erreur inattendue.';
  }
  function afficher(zone, message, type) {
    if (!zone) { window.sanadToast(message); return; }
    zone.textContent = message;
    if (type) { zone.className = 'alert alert-' + type + ' small'; }
    zone.hidden = false;
  }

  /**
   * Diagnostic : contexte sécurisé, prise en charge par le navigateur, Face ID / Windows Hello configuré.
   * @return Promise<{ok: boolean, plateforme: boolean, message: string}>
   */
  function diagnostiquer() {
    if (!window.isSecureContext) {
      return Promise.resolve({ ok: false, plateforme: false, message:
        'Face ID n’est disponible qu’en HTTPS ou sur http://localhost. Vous êtes sur « ' + location.host + ' » : ouvrez le site avec http://localhost/… .' });
    }
    // Une adresse IP (127.0.0.1, 192.168…) ne peut pas porter de passkey : il faut un nom de domaine (localhost)
    if (/^[\d.]+$/.test(location.hostname) || location.hostname.indexOf(':') !== -1) {
      return Promise.resolve({ ok: false, plateforme: false, message:
        'Face ID ne fonctionne pas avec une adresse IP (« ' + location.hostname + ' »). Ouvrez le site avec http://localhost/… à la place.' });
    }
    if (!api) {
      return Promise.resolve({ ok: false, plateforme: false, message: 'Ce navigateur ne gère pas les passkeys. Utilisez Chrome, Edge, Safari ou Firefox à jour.' });
    }
    var test = window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable
      ? window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable() : Promise.resolve(false);
    return test.then(function (dispo) {
      return dispo
        ? { ok: true, plateforme: true, message: 'Cet appareil est compatible (Face ID, Touch ID, Windows Hello ou empreinte).' }
        : { ok: true, plateforme: false, message: 'Aucun Face ID / Windows Hello configuré sur cet appareil. Sous Windows : Paramètres › Comptes › Options de connexion › Windows Hello (code PIN, visage ou empreinte). Vous pouvez aussi utiliser votre téléphone : le navigateur affichera un QR code.' };
    }).catch(function () {
      return { ok: true, plateforme: false, message: 'Impossible de vérifier l’appareil ; vous pouvez quand même essayer.' };
    });
  }

  // ------------------------------------------------------------ Connexion
  var bouton = document.getElementById('connexionPasskey');
  var zoneErreur = document.getElementById('erreurPasskey');
  if (bouton) {
    diagnostiquer().then(function (d) {
      if (!d.ok) {
        afficher(document.getElementById('passkeyIndisponible'), d.message, 'warning');
        return;
      }
      bouton.hidden = false;
    });
    bouton.addEventListener('click', function () {
      bouton.disabled = true;
      if (zoneErreur) { zoneErreur.hidden = true; }
      var champEmail = document.getElementById('email');
      envoyer('passkey-options-connexion', { email: champEmail ? champEmail.value.trim() : '' }).then(function (o) {
        o.challenge = versBuffer(o.challenge);
        o.allowCredentials = (o.allowCredentials || []).map(function (x) { return { type: x.type, id: versBuffer(x.id) }; });
        return navigator.credentials.get({ publicKey: o });
      }).then(function (c) {
        return envoyer('passkey-connexion', {
          id: c.id,
          response: {
            clientDataJSON: versB64(c.response.clientDataJSON),
            authenticatorData: versB64(c.response.authenticatorData),
            signature: versB64(c.response.signature),
            userHandle: c.response.userHandle ? versB64(c.response.userHandle) : null
          }
        });
      }).then(function (r) {
        window.location.href = r.redirection;
      }).catch(function (e) {
        bouton.disabled = false;
        afficher(zoneErreur, messageErreur(e, 'connexion'));
      });
    });
  }

  // ------------------------------------------------------------ Enregistrement (page Sécurité)
  var form = document.getElementById('formPasskey');
  if (form) {
    var etat = document.getElementById('diagnosticPasskey');
    diagnostiquer().then(function (d) {
      if (etat) {
        etat.className = 'alert small mb-3 alert-' + (!d.ok ? 'danger' : (d.plateforme ? 'success' : 'warning'));
        etat.textContent = d.message;
        etat.hidden = false;
      }
      if (!d.ok) { form.querySelector('button').disabled = true; }
    });
    form.addEventListener('submit', function (evt) {
      evt.preventDefault();
      var nom = form.querySelector('[name="nom"]').value.trim();
      var b = form.querySelector('button');
      b.disabled = true;
      envoyer('passkey-options-creation').then(function (o) {
        o.challenge = versBuffer(o.challenge);
        o.user.id = versBuffer(o.user.id);
        o.excludeCredentials = (o.excludeCredentials || []).map(function (x) { return { type: x.type, id: versBuffer(x.id) }; });
        return navigator.credentials.create({ publicKey: o });
      }).then(function (c) {
        return envoyer('passkey-enregistrer', {
          nom: nom,
          id: c.id,
          response: {
            clientDataJSON: versB64(c.response.clientDataJSON),
            attestationObject: versB64(c.response.attestationObject)
          }
        });
      }).then(function () {
        window.location.reload();
      }).catch(function (e) {
        b.disabled = false;
        afficher(document.getElementById('erreurPasskey'), messageErreur(e, 'creation'), 'danger');
      });
    });
  }
})();
