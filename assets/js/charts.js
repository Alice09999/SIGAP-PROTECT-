// charts.js — Konfigurasi Chart.js untuk SIGAP PROTECT

window.SIGAPCharts = (function() {
  const COLORS = {
    orange: '#F97316',
    orangeSoft: 'rgba(249, 115, 22, 0.2)',
    red: '#DC2626',
    redSoft: 'rgba(220, 38, 38, 0.2)',
    yellow: '#D97706',
    yellowSoft: 'rgba(217, 119, 6, 0.2)',
    border: '#F3E7DB',
    textMuted: '#877466',
    dark: '#29231F'
  };

  function createInsidenChart(canvasId, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return null;

    return new Chart(ctx, {
      type: 'bar',
      data: {
        labels: data.map(d => d.label),
        datasets: [
          {
            label: 'Pelanggaran APD',
            data: data.map(d => d.pelanggaran),
            backgroundColor: COLORS.orange,
            borderRadius: 4,
            maxBarThickness: 24,
          },
          {
            label: 'Dugaan Jatuh',
            data: data.map(d => d.jatuh),
            backgroundColor: COLORS.red,
            borderRadius: 4,
            maxBarThickness: 24,
          },
          {
            label: 'SOS',
            data: data.map(d => d.sos),
            backgroundColor: COLORS.yellow,
            borderRadius: 4,
            maxBarThickness: 24,
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'top',
            labels: { boxWidth: 12, font: { size: 11, family: 'Inter' }, color: COLORS.textMuted }
          },
          tooltip: {
            backgroundColor: COLORS.dark,
            titleColor: '#FFFFFF',
            bodyColor: '#FFF9F3',
            padding: 10,
            cornerRadius: 8
          }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: COLORS.textMuted, font: { size: 11 } }
          },
          y: {
            beginAtZero: true,
            grid: { color: COLORS.border },
            ticks: { color: COLORS.textMuted, font: { size: 11 }, stepSize: 1 }
          }
        }
      }
    });
  }

  return {
    createInsidenChart,
    COLORS
  };
})();
