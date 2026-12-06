<!-- Graphiques des statistiques d'accessibilité (ApexCharts) · Module 1 · Rayen Poletti -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof ApexCharts === 'undefined') { return; }
  var lire = function (el, cle) { try { return JSON.parse(el.dataset[cle] || '[]'); } catch (e) { return []; } };
  var base = { fontFamily: 'Outfit, sans-serif', toolbar: { show: false } };
  var vert = '#0D9488';

  var ev = document.getElementById('chartEvolution');
  if (ev) {
    new ApexCharts(ev, {
      chart: Object.assign({ type: 'line', height: 300 }, base),
      series: [{ name: 'Score moyen', type: 'line', data: lire(ev, 'scores') }, { name: 'Audits validés', type: 'column', data: lire(ev, 'nombres') }],
      xaxis: { categories: lire(ev, 'labels') },
      yaxis: [{ min: 0, max: 5, tickAmount: 5, title: { text: 'Score / 5' } }, { opposite: true, min: 0, tickAmount: 4, title: { text: 'Audits' } }],
      stroke: { width: [3, 0], curve: 'straight' }, markers: { size: 5 }, colors: [vert, '#C7D2FE'],
      dataLabels: { enabled: false }, legend: { position: 'top' }
    }).render();
  }

  var ma = document.getElementById('chartManques');
  if (ma) {
    new ApexCharts(ma, {
      chart: Object.assign({ type: 'bar', height: 320 }, base),
      series: [{ name: 'Lieux sans ce critère', data: lire(ma, 'valeurs') }],
      xaxis: { categories: lire(ma, 'labels'), max: 100, labels: { formatter: function (v) { return v + ' %'; } } },
      yaxis: { labels: { maxWidth: 220 } },
      plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
      colors: ['#F97362'], dataLabels: { enabled: true, formatter: function (v) { return v + ' %'; } },
      tooltip: { y: { formatter: function (v) { return v + ' % des lieux'; } } }
    }).render();
  }

  var vi = document.getElementById('chartVilles');
  if (vi) {
    new ApexCharts(vi, {
      chart: Object.assign({ type: 'bar', height: 280 }, base),
      series: [{ name: 'Score moyen', data: lire(vi, 'valeurs') }],
      xaxis: { categories: lire(vi, 'labels') }, yaxis: { min: 0, max: 5, tickAmount: 5 },
      plotOptions: { bar: { columnWidth: '45%', borderRadius: 5, distributed: true } },
      colors: [vert, '#6366F1', '#F59E0B', '#F97362', '#38BDF8'], legend: { show: false }, dataLabels: { enabled: true }
    }).render();
  }

  var bu = document.getElementById('chartBudget');
  if (bu) {
    var valeurs = lire(bu, 'valeurs');
    if (!valeurs.length) { bu.innerHTML = '<p class="py-10 text-center text-theme-sm text-gray-500">Aucun travail en cours.</p>'; return; }
    new ApexCharts(bu, {
      chart: Object.assign({ type: 'donut', height: 300 }, base),
      series: valeurs, labels: lire(bu, 'labels'),
      colors: [vert, '#6366F1', '#F59E0B', '#F97362', '#38BDF8', '#A855F7', '#22C55E', '#64748B'],
      legend: { position: 'bottom' },
      tooltip: { y: { formatter: function (v) { return v.toLocaleString('fr-FR') + ' DT'; } } }
    }).render();
  }
});
</script>
