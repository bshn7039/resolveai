/* ResolveAI — Live Canvas Propagation Graph, Scroll Reveals & 3-View Switcher */
(function () {
  function initScrollReveals() {
    const els = document.querySelectorAll('[data-reveal]');
    if (!els.length) return;

    if (!('IntersectionObserver' in window)) {
      els.forEach((el) => el.classList.add('is-visible'));
      return;
    }

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const delay = entry.target.dataset.delay || '0';
            entry.target.style.transitionDelay = `${delay}ms`;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12 }
    );

    els.forEach((el) => observer.observe(el));
  }

  function initViewSwitcher() {
    const buttons = document.querySelectorAll('[data-view-tab]');
    const panels = document.querySelectorAll('[data-view-panel]');
    if (!buttons.length || !panels.length) return;

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.viewTab;
        buttons.forEach((b) => {
          const active = b.dataset.viewTab === target;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', String(active));
        });
        panels.forEach((p) => {
          p.classList.toggle('is-active', p.dataset.viewPanel === target);
        });
      });
    });
  }

  function initPropagationGraph() {
    const canvas = document.querySelector('#propagationCanvas');
    if (!canvas || !canvas.getContext) return;
    const ctx = canvas.getContext('2d');
    const telemetryEl = document.querySelector('#graphTelemetry');
    const simBtn = document.querySelector('#simulatePacketBtn');

    let hoveredId = null;
    let simCounter = 1041;

    const nodes = [
      { id: 'vpn', label: 'VPN Issue', rx: 0.14, ry: 0.2, col: 'in', meta: 'Urgent network drop -> Routed to team' },
      { id: 'sso', label: 'Login Help', rx: 0.14, ry: 0.43, col: 'in', meta: 'SSO setup question -> Answered by AI' },
      { id: 'api', label: 'Billing Query', rx: 0.14, ry: 0.66, col: 'in', meta: 'Webhook timeout -> Ticket created' },
      { id: 'mdm', label: 'Setup Guide', rx: 0.14, ry: 0.87, col: 'in', meta: 'Device enrollment -> Resolved in chat' },
      { id: 'core', label: 'ResolveAI Bot', rx: 0.5, ry: 0.52, col: 'hub', meta: 'Answers instantly or creates a ticket' },
      { id: 'deflect', label: 'Solved in Chat', rx: 0.85, ry: 0.23, col: 'out', meta: '48% resolved before reaching your inbox' },
      { id: 'biz', label: 'Team Inbox', rx: 0.85, ry: 0.52, col: 'out', meta: 'Clean ticket with full chat history' },
      { id: 'admin', label: 'Priority SLA', rx: 0.85, ry: 0.81, col: 'out', meta: 'Urgent issues flagged automatically' },
    ];

    const edges = [
      { from: 'vpn', to: 'core', color: '#e11d48' },
      { from: 'sso', to: 'core', color: '#4f46e5' },
      { from: 'api', to: 'core', color: '#f59e0b' },
      { from: 'mdm', to: 'core', color: '#10b981' },
      { from: 'core', to: 'deflect', color: '#10b981' },
      { from: 'core', to: 'biz', color: '#4f46e5' },
      { from: 'core', to: 'admin', color: '#e11d48' },
    ];

    const particles = edges.map((edge, idx) => ({
      edgeIndex: idx,
      t: (idx * 0.17) % 1,
      speed: 0.0045 + (idx % 3) * 0.0012,
      burst: false,
    }));

    function spawnBurst() {
      simCounter += 1;
      const inIdx = simCounter % 4;
      const outIdx = 4 + (simCounter % 3);
      particles.push({ edgeIndex: inIdx, t: 0, speed: 0.012, burst: true });
      setTimeout(() => {
        particles.push({ edgeIndex: outIdx, t: 0, speed: 0.012, burst: true });
      }, 450);

      if (telemetryEl) {
        const srcNode = nodes[inIdx];
        const dstNode = nodes[outIdx + 1];
        telemetryEl.textContent = `INC-${simCounter} · ${srcNode.label} -> ${dstNode.label} (${srcNode.meta})`;
      }
    }

    simBtn?.addEventListener('click', spawnBurst);
    canvas.addEventListener('click', spawnBurst);

    canvas.addEventListener('mousemove', (e) => {
      const rect = canvas.getBoundingClientRect();
      const mx = e.clientX - rect.left;
      const my = e.clientY - rect.top;
      let found = null;
      nodes.forEach((n) => {
        const nx = n.rx * rect.width;
        const ny = n.ry * rect.height;
        if (Math.hypot(mx - nx, my - ny) < (n.col === 'hub' ? 36 : 26)) {
          found = n;
        }
      });
      hoveredId = found ? found.id : null;
      if (found && telemetryEl) {
        telemetryEl.textContent = `${found.label}: ${found.meta}`;
      }
    });

    canvas.addEventListener('mouseleave', () => {
      hoveredId = null;
    });

    function bezierPoint(x0, y0, cx1, cy1, cx2, cy2, x1, y1, t) {
      const u = 1 - t;
      return {
        x: u * u * u * x0 + 3 * u * u * t * cx1 + 3 * u * t * t * cx2 + t * t * t * x1,
        y: u * u * u * y0 + 3 * u * u * t * cy1 + 3 * u * t * t * cy2 + t * t * t * y1,
      };
    }

    let pulse = 0;

    function render() {
      const dpr = window.devicePixelRatio || 1;
      const w = canvas.clientWidth;
      const h = canvas.clientHeight;
      if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
      }

      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, w, h);

      const isDark = document.body.classList.contains('dark');
      const nodeMap = {};
      nodes.forEach((n) => {
        nodeMap[n.id] = { ...n, x: n.rx * w, y: n.ry * h };
      });

      // Draw edges
      edges.forEach((edge) => {
        const a = nodeMap[edge.from];
        const b = nodeMap[edge.to];
        const cx1 = a.x + (b.x - a.x) * 0.5;
        const cy1 = a.y;
        const cx2 = a.x + (b.x - a.x) * 0.5;
        const cy2 = b.y;
        const active = !hoveredId || hoveredId === edge.from || hoveredId === edge.to;

        ctx.beginPath();
        ctx.moveTo(a.x, a.y);
        ctx.bezierCurveTo(cx1, cy1, cx2, cy2, b.x, b.y);
        ctx.strokeStyle = active
          ? edge.color
          : isDark
            ? 'rgba(255,255,255,0.08)'
            : 'rgba(17,19,24,0.1)';
        ctx.globalAlpha = active ? 0.42 : 0.3;
        ctx.lineWidth = hoveredId && active ? 2.4 : 1.5;
        ctx.stroke();
        ctx.globalAlpha = 1;
      });

      // Animate flowing packets
      for (let i = particles.length - 1; i >= 0; i--) {
        const p = particles[i];
        p.t += p.speed;
        if (p.t >= 1) {
          if (p.burst) {
            particles.splice(i, 1);
            continue;
          }
          p.t = 0;
        }
        const edge = edges[p.edgeIndex];
        const a = nodeMap[edge.from];
        const b = nodeMap[edge.to];
        const pt = bezierPoint(a.x, a.y, a.x + (b.x - a.x) * 0.5, a.y, a.x + (b.x - a.x) * 0.5, b.y, b.x, b.y, p.t);

        ctx.beginPath();
        ctx.arc(pt.x, pt.y, p.burst ? 5.5 : 3.5, 0, Math.PI * 2);
        ctx.fillStyle = edge.color;
        ctx.fill();

        if (p.burst) {
          ctx.beginPath();
          ctx.arc(pt.x, pt.y, 10, 0, Math.PI * 2);
          ctx.fillStyle = 'rgba(225, 29, 72, 0.18)';
          ctx.fill();
        }
      }

      pulse += 0.035;

      // Draw nodes
      Object.values(nodeMap).forEach((n) => {
        const isHub = n.col === 'hub';
        const isHovered = hoveredId === n.id;

        if (isHub) {
          const ringR = 28 + Math.sin(pulse) * 4;
          ctx.beginPath();
          ctx.arc(n.x, n.y, ringR, 0, Math.PI * 2);
          ctx.fillStyle = isDark ? 'rgba(251, 113, 133, 0.14)' : 'rgba(225, 29, 72, 0.11)';
          ctx.fill();
        }

        const pillW = isHub ? 124 : 104;
        const pillH = isHub ? 38 : 30;
        const px = n.x - pillW / 2;
        const py = n.y - pillH / 2;

        ctx.beginPath();
        ctx.roundRect(px, py, pillW, pillH, 10);
        ctx.fillStyle = isHub
          ? '#e11d48'
          : isDark
            ? '#181d2b'
            : '#ffffff';
        ctx.fill();
        ctx.lineWidth = isHovered ? 2 : 1.2;
        ctx.strokeStyle = isHub
          ? '#e11d48'
          : isHovered
            ? '#e11d48'
            : isDark
              ? '#2e374d'
              : '#d8d2c5';
        ctx.stroke();

        ctx.fillStyle = isHub ? '#ffffff' : isDark ? '#f3f4f6' : '#111318';
        ctx.font = `${isHub ? '700 12px' : '600 11px'} Inter, system-ui, sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(n.label, n.x, n.y);
      });

      requestAnimationFrame(render);
    }

    requestAnimationFrame(render);
  }

  document.addEventListener('DOMContentLoaded', () => {
    initScrollReveals();
    initViewSwitcher();
    initPropagationGraph();
  });
})();
