/* ResolveAI — Geolocation, AJAX Ticket Board & AI Assistant (Exp 08–11) */
(function () {
  function initGeolocation() {
    const btn = document.querySelector('#locateBtn');
    const input = document.querySelector('#locationInput');
    const status = document.querySelector('#geoStatus');
    if (!btn || !input) return;

    btn.addEventListener('click', () => {
      if (!navigator.geolocation) {
        if (status) status.textContent = 'Geolocation is not supported by your browser. Enter room/lab manually.';
        return;
      }
      btn.disabled = true;
      if (status) status.textContent = 'Detecting campus coordinates...';

      navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
          input.value = `${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)}`;
          if (status) status.textContent = 'Location attached successfully.';
          btn.disabled = false;
        },
        (err) => {
          if (status) {
            status.textContent =
              err.code === 1
                ? 'Location permission denied. You can still type your room (e.g. Lab 302).'
                : 'Unable to fetch location right now. Type your room manually.';
          }
          btn.disabled = false;
        },
        { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 }
      );
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initGeolocation();
  });
})();
