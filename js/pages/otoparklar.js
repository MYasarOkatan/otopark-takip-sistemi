App.boot().then(async function () {
  try {
    const data = await App.api('parkings.php');
    const map = await App.map('map');
    const list = document.getElementById('list');
    if (!data.parkings.length) list.innerHTML = '<li>Henüz konumu kayıtlı otopark yok.</li>';
    data.parkings.forEach(function (p) {
      const slots = Object.keys(p.floors).map(function (f) {
        return '<p><b>' + App.esc(f) + ':</b> ' + p.floors[f].map(App.esc).join(', ') + '</p>';
      }).join('') || '<p>Boş yer yok.</p>';
      const marker = L.circleMarker([p.lat, p.lng], { radius: 10, color: '#0f4c81', fillColor: '#f57c1f', fillOpacity: 1 })
        .addTo(map).bindPopup('<b>' + App.esc(p.name) + '</b><br>' + p.empty + ' boş yer' + slots, { maxHeight: 220 });
      const li = document.createElement('li');
      li.innerHTML = '<button type="button" class="w-full rounded-xl bg-white p-4 text-left shadow"><b>' + App.esc(p.name) + '</b><br>' + p.empty + ' boş yer</button>';
      li.firstChild.addEventListener('click', function () { map.setView([p.lat, p.lng], 15); marker.openPopup(); });
      list.appendChild(li);
    });
  } catch (e) { App.notice('error', e.message); }
});
