(function () {
  const root = document.getElementById('caisse-desk');
  if (!root) return;

  const stateUrl = root.dataset.stateUrl;
  let fingerprint = root.dataset.fingerprint;

  async function refresh() {
    try {
      const response = await fetch(stateUrl, { headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const data = await response.json();
      if (data.fingerprint && data.fingerprint !== fingerprint) {
        window.location.reload();
      }
    } catch (e) {}
  }

  setInterval(refresh, 4000);
})();
