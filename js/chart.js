/* ResolveAI — Hand-Drawn HTML5 Canvas Status Chart (Exp 06) */
(function () {
  let lastCounts = { Open: 5, 'In Progress': 3, Resolved: 8 };

  function drawStatusChart(canvas, counts) {
    if (!canvas || !canvas.getContext) return;
    lastCounts = counts || lastCounts;
    const ctx = canvas.getContext('2d');
    const isDark = document.body.classList.contains('dark');

    const w = canvas.width;
    const h = canvas.height;
    const padLeft = 40;
    const padRight = 24;
    const padTop = 26;
    const padBottom = 38;
    const plotW = w - padLeft - padRight;
    const plotH = h - padTop - padBottom;

    ctx.clearRect(0, 0, w, h);

    const entries = [
      { label: 'Open', value: Number(lastCounts.Open || 0), color: '#ef4444' },
      { label: 'In Progress', value: Number(lastCounts['In Progress'] || 0), color: '#f59e0b' },
      { label: 'Resolved', value: Number(lastCounts.Resolved || 0), color: '#10b981' },
    ];

    const maxVal = Math.max(5, ...entries.map((e) => e.value));

    // Horizontal guide lines
    ctx.strokeStyle = isDark ? '#334155' : '#e2e8f0';
    ctx.lineWidth = 1;
    ctx.font = '12px system-ui, sans-serif';
    ctx.fillStyle = isDark ? '#94a3b8' : '#64748b';
    ctx.textAlign = 'right';

    for (let step = 0; step <= 4; step++) {
      const y = padTop + (plotH * step) / 4;
      const tickVal = Math.round(maxVal * (1 - step / 4));
      ctx.beginPath();
      ctx.moveTo(padLeft, y);
      ctx.lineTo(w - padRight, y);
      ctx.stroke();
      ctx.fillText(String(tickVal), padLeft - 8, y + 4);
    }

    // Bars
    const slotW = plotW / entries.length;
    const barW = Math.min(64, slotW * 0.55);

    entries.forEach((item, i) => {
      const barH = (item.value / maxVal) * plotH;
      const x = padLeft + i * slotW + (slotW - barW) / 2;
      const y = padTop + plotH - barH;

      ctx.fillStyle = item.color;
      ctx.fillRect(x, y, barW, barH);

      // Value above bar
      ctx.fillStyle = isDark ? '#f1f5f9' : '#0f172a';
      ctx.font = 'bold 13px system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(String(item.value), x + barW / 2, Math.max(14, y - 6));

      // Label below axis
      ctx.fillStyle = isDark ? '#cbd5e1' : '#334155';
      ctx.font = '12px system-ui, sans-serif';
      ctx.fillText(item.label, x + barW / 2, h - 12);
    });
  }

  window.ResolveChart = { drawStatusChart };

  document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.querySelector('#statusChart');
    if (canvas && !canvas.dataset.remote) {
      drawStatusChart(canvas, lastCounts);
    }
  });

  window.addEventListener('resolveai:themechange', () => {
    const canvas = document.querySelector('#statusChart');
    if (canvas) drawStatusChart(canvas, lastCounts);
  });
})();
