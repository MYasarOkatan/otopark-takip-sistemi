/* Park yeri seçimi (FR-03) */
App.boot({ roles: ['driver'] }).then(function () {
  const esc = App.esc;
  const UI = App.UI;
  const box = document.getElementById('floors');
  const warning = document.getElementById('active-warning');
  let hasActive = false;
  let busy = false;
  let parks = [], here = null, myCity = '', chosen = false;
  const q = document.getElementById('q'), city = document.getElementById('city'), where = document.getElementById('where');
  App.fillCities(city);

  function km(p) {
    if (!here || !p.lat) return Infinity;
    const r = Math.PI / 180, a = Math.sin((p.lat - here.latitude) * r / 2) ** 2
      + Math.cos(here.latitude * r) * Math.cos(p.lat * r) * Math.sin((p.lng - here.longitude) * r / 2) ** 2;
    return 12742 * Math.asin(Math.sqrt(a));
  }

  async function load() {
    if (busy) return;
    try {
      const d = await App.api('slots.php');
      hasActive = d.has_active;
      warning.classList.toggle('hidden', !hasActive);

      parks = d.parkings;
      render();
    } catch (e) {
      App.notice('error', e.message);
    }
  }

  function floorHtml(p, f) {
    return '<div class="mt-4"><div class="flex justify-between gap-2"><h3 class="font-semibold">' + esc(f.name)
      + '</h3><span class="' + UI.badge + '">' + App.money(f.rate) + '/saat</span></div>'
      + '<div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-5 md:grid-cols-8">'
      + f.slots.map(function (s) {
          return '<button type="button" data-id="' + s.id + '" data-label="' + esc(p.name + ' / ' + f.name + ' / ' + s.number) + '"'
            + ' class="slot-btn w-full rounded-lg border border-emerald-300 bg-emerald-50 px-2 py-3 text-sm font-semibold text-emerald-800 disabled:opacity-50"'
            + (hasActive ? ' disabled' : '') + '>' + esc(s.number) + '</button>';
        }).join('') + '</div></div>';
  }
  function render() {
    const low = function (v) { return String(v || '').toLocaleLowerCase('tr'); };
    const list = parks.filter(function (p) {
      const text = [p.name, p.city, p.district].concat(p.floors.map(function (f) { return f.name; })).join(' ');
      return (!city.value || p.city === city.value) && low(text).includes(low(q.value.trim()));
    }).sort(function (a, b) { return km(a) - km(b) || 0; });
    box.innerHTML = list.map(function (p) {
      return '<section class="' + UI.card + '"><h2 class="text-lg font-bold">' + esc(p.name) + '</h2>'
        + '<p class="text-sm text-slate-600">' + esc([p.district, p.city].filter(Boolean).join(', '))
        + (km(p) < Infinity ? ' (' + km(p).toFixed(1) + ' km)' : '') + '</p>'
        + p.floors.map(function (f) { return floorHtml(p, f); }).join('') + '</section>';
    }).join('') || '<p class="rounded-lg bg-white p-6 shadow">Bu aramaya uygun boş yer yok.</p>';
  }
  q.addEventListener('input', render);
  city.addEventListener('change', function () { chosen = true; render(); });
  function autoCity() {
    if (chosen || !myCity) return;
    const has = parks.some(function (p) { return p.city === myCity; });
    city.value = has ? myCity : '';
    where.textContent = has ? 'Konumunuz: ' + myCity : myCity + ' içinde boş yer yok, en yakın otoparklar gösteriliyor.';
    render();
  }
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(async function (pos) {
      here = pos.coords;
      render();
      try { myCity = (await App.reverse(here.latitude, here.longitude)).city; await load(); autoCity(); }
      catch (e) { where.textContent = 'Şehir belirlenemedi, listeden seçebilirsiniz.'; }
    }, function () { where.textContent = 'Konum izni yok, şehri listeden seçebilirsiniz.'; });
  }

  box.addEventListener('click', async function (ev) {
    const btn = ev.target.closest('.slot-btn');
    if (!btn || btn.disabled) return;
    if (!confirm(btn.dataset.label + ' yerini seçmek istiyor musunuz?')) return;

    busy = true;
    try {
      const d = await App.api('select_slot.php', { method: 'POST', json: { slot_id: Number(btn.dataset.id) } });
      App.flash('success', d.message);
      location.href = 'driver_dashboard.html';
    } catch (e) {
      busy = false;
      App.clearNotices();
      App.notice('error', e.message);
      load();
    }
  });

  App.every(load, 30);
});
