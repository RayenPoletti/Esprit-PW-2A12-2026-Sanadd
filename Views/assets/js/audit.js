/**
 * Sanad · audit.js — Module 1 · formulaire d'audit :
 *  - score pondéré calculé en direct pendant que l'ambassadeur coche les critères ;
 *  - alerte si la largeur mesurée contredit la case « Porte de 90 cm ou plus » ;
 *  - aperçu de la photo.
 * Les mêmes règles sont revérifiées côté serveur (AuditController).
 */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var form = document.getElementById('formAudit');
  if (!form) { return; }
  var cases = form.querySelectorAll('input[name="criteres[]"]');
  var affichage = document.getElementById('scoreDirect');
  var total = 0;
  cases.forEach(function (c) { total += parseInt(c.getAttribute('data-poids'), 10) || 1; });

  function majScore() {
    var obtenu = 0;
    cases.forEach(function (c) { if (c.checked) { obtenu += parseInt(c.getAttribute('data-poids'), 10) || 1; } });
    var score = Math.round(obtenu * 50 / total) / 10;
    affichage.textContent = 'Score : ' + String(score).replace('.', ',') + ' / 5';
    affichage.className = 'sn-pill ' + (score >= 4 ? 'text-success' : (score >= 2.5 ? 'text-warning-emphasis' : 'text-danger'));
  }

  var largeur = document.getElementById('largeurPorte');
  var porte = document.getElementById('c-porteLarge');
  var alerte = document.getElementById('alertePorte');
  function majPorte() {
    var cm = parseInt(largeur.value, 10);
    alerte.hidden = !(cm > 0 && cm < 90 && porte.checked);
  }

  cases.forEach(function (c) { c.addEventListener('change', function () { majScore(); majPorte(); }); });
  largeur.addEventListener('input', majPorte);
  majScore();
  majPorte();

  var photo = document.getElementById('photo');
  var apercu = document.getElementById('apercuPhoto');
  photo.addEventListener('change', function () {
    var f = photo.files[0];
    if (f && /^image\//.test(f.type)) { apercu.src = URL.createObjectURL(f); apercu.hidden = false; } else { apercu.hidden = true; }
  });
});
