document.addEventListener('DOMContentLoaded', function () {
  if (!window.Chart) { return; } // hors ligne : les tableaux restent disponibles
  document.querySelectorAll('canvas[data-graphique]').forEach(function (canvas) {
    var d = JSON.parse(canvas.dataset.graphique);
    new Chart(canvas, {
      type: 'bar',
      data: { labels: d.labels, datasets: [{ data: d.valeurs, backgroundColor: '#606C38', borderRadius: 4 }] },
      options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
  });
});
