/* ResolveAI — HTML5 Canvas Queue Analytics Chart */
(function () {
  let lastCounts = { Open: 0, 'In Progress': 0, 'Waiting on Customer': 0, Resolved: 0 };

  function drawStatusChart(canvas, counts) {
    if (!canvas || !canvas.getContext) return;
    lastCounts = counts || lastCounts;
    const ctx = canvas.getContext('2d');
    const isDark = document.body.classList.contains('dark');

    const w = canvas.width;
    const h = canvas.height;
    const padLeft = 36;
    const padRight = 18;
    const padTop = 26;
    const padBottom = 38;
    const plotW = w - padLeft - padRight;
    const plotH = h - padTop - padBottom;

    ctx.clearRect(0, 0, w, h);

    const entries = [
      { label: 'Open', value: Number(lastCounts.Open || 0), color: '#ef4444' },
      { label: 'In Progress', value: Number(lastCounts['In Progress'] || 0), color: '#f59e0b' },
      { label: 'Waiting', value: Number(lastCounts['Waiting on Customer'] || 0), color: '#8b5cf6' },
      { label: 'Resolved', value: Number(lastCounts.Resolved || 0), color: '#10b981' },
    ];

    const maxVal = Math.max(4, ...entries.map((e) => e.value));

    ctx.strokeStyle = isDark ? '#263248' : '#e2e8f0';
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

    const slotW = plotW / entries.length;
    const barW = Math.min(54, slotW * 0.54);

    entries.forEach((item, i) => {
      const barH = (item.value / maxVal) * plotH;
      const x = padLeft + i * slotW + (slotW - barW) / 2;
      const y = padTop + plotH - barH;

      ctx.fillStyle = item.color;
      ctx.fillRect(x, y, barW, barH);

      ctx.fillStyle = isDark ? '#f1f5f9' : '#0f172a';
      ctx.font = 'bold 13px system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(String(item.value), x + barW / 2, Math.max(14, y - 6));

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
