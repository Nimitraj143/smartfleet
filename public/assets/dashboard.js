// Live map: asks the server for the latest positions every 5 seconds (AJAX) and moves the markers.
(function () {
  const base = document.body.dataset.base || '';
  const map = L.map('map').setView([28.5355, 77.3910], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors', maxZoom: 19 }).addTo(map);

  const markers = {};
  const colors = { moving: '#1a9b57', stopped: '#e8890c', offline: '#8a94a3' };
  let fitted = false;

  function icon(status, over) {
    const c = over ? '#d6336c' : colors[status] || '#8a94a3';
    return L.divIcon({ className: '', iconSize: [20, 20], iconAnchor: [10, 10],
      html: `<div style="width:20px;height:20px;border-radius:50%;background:${c};border:3px solid #fff;box-shadow:0 0 4px rgba(0,0,0,.5)"></div>` });
  }
  const esc = s => String(s ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

  function render(vehicles) {
    const list = document.getElementById('vehicleList');
    list.innerHTML = '';
    let moving = 0;
    const pts = [];
    vehicles.forEach(v => {
      if (v.status === 'moving') moving++;
      const speed = v.speed === null ? '—' : Math.round(v.speed) + ' km/h';
      const popup = `<b>${esc(v.name)}</b><br>${esc(v.plate)}<br>Speed: ${speed}<br>Driver: ${esc(v.driver_name || '—')}`;
      if (v.lat !== null) {
        const ll = [parseFloat(v.lat), parseFloat(v.lng)];
        pts.push(ll);
        if (!markers[v.id]) markers[v.id] = L.marker(ll, { icon: icon(v.status, v.overspeed) }).addTo(map);
        markers[v.id].setLatLng(ll).setIcon(icon(v.status, v.overspeed)).bindPopup(popup);
      }
      const card = document.createElement('div');
      card.className = 'vcard';
      card.innerHTML = `<b>${esc(v.name)}</b><small>${esc(v.plate)} · ${esc(v.driver_name || 'No driver')}</small><br>` +
        `<span class="pill ${v.status}">${v.status}</span> ${v.overspeed ? '<span class="pill overspeed">overspeed</span>' : ''} <small>${speed}</small>`;
      card.onclick = () => { if (markers[v.id]) { map.setView(markers[v.id].getLatLng(), 14); markers[v.id].openPopup(); } };
      list.appendChild(card);
    });
    if (!vehicles.length) list.innerHTML = '<p class="muted">No vehicles.</p>';
    document.getElementById('movingCount').textContent = moving;
    if (!fitted && pts.length) { map.fitBounds(pts, { padding: [40, 40], maxZoom: 14 }); fitted = true; }
  }

  async function poll() {
    try {
      const res = await fetch(base + '/api/v1/vehicles/latest', { headers: { Accept: 'application/json' } });
      if (res.status === 401) { location.href = base + '/login'; return; }
      render((await res.json()).data);
    } catch (e) { console.warn('Refresh failed', e); }
  }
  poll();
  setInterval(poll, 5000);
})();
