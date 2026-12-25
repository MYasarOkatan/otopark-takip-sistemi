/* Sürücü paneli + GPS yakınlık bildirimi (checkProximityAndNotify) */
App.boot({ roles: ['driver'] }).then(async function (user) {
  const esc = App.esc;
  const UI = App.UI;
  document.getElementById('hello').textContent = 'Merhaba, ' + user.name;
  document.getElementById('plate').textContent = user.plate_number || '-';

  const activeBox = document.getElementById('active');
  const historyBox = document.getElementById('history');
  const emptyEl = document.getElementById('empty-count');

  function dd(label, value) {
    return '<div><dt class="text-slate-600">' + label + '</dt><dd class="font-semibold">' + value + '</dd></div>';
  }

  try {
    const d = await App.api('driver.php');
    emptyEl.textContent = d.empty_total;

    if (d.active) {
      const a = d.active;
      activeBox.innerHTML =
        '<dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">'
        + dd('Kat', esc(a.floor_name || '-'))
        + dd('Slot', esc(a.slot_number || '-'))
        + dd('Giriş', App.dt(a.entry_time))
        + dd('Tarife', App.money(a.hourly_rate) + '/sa')
        + '</dl>'
        + '<a href="checkout.html" class="mt-5 ' + UI.btn + ' ' + UI.btnOk + '">Çıkış Yap &amp; Öde</a>';
    } else {
      activeBox.innerHTML =
        '<p class="mt-3 text-sm text-slate-600">Şu anda aktif bir parkınız yok.</p>'
        + '<a href="select_slot.html" class="mt-4 ' + UI.btn + '">Boş Yer Seç</a>';
    }

    if (!d.history.length) {
      historyBox.innerHTML = '<p class="mt-3 text-sm text-slate-600">Henüz geçmiş kayıt yok.</p>';
    } else {
      historyBox.innerHTML =
        '<div class="mt-3 overflow-x-auto"><table class="min-w-full text-left text-sm">'
        + '<thead><tr><th class="' + UI.th + '">Kat / Slot</th><th class="' + UI.th + '">Giriş</th>'
        + '<th class="' + UI.th + '">Çıkış</th><th class="py-2 text-xs font-medium uppercase text-slate-600">Tutar</th></tr></thead>'
        + '<tbody class="divide-y">'
        + d.history.map(function (h) {
            return '<tr><td class="' + UI.td + '">' + esc((h.floor_name || '-') + ' / ' + (h.slot_number || '-')) + '</td>'
              + '<td class="' + UI.td + '">' + App.dt(h.entry_time) + '</td>'
              + '<td class="' + UI.td + '">' + App.dt(h.exit_time) + '</td>'
              + '<td class="py-2 font-semibold">' + App.money(h.total_amount) + '</td></tr>';
          }).join('')
        + '</tbody></table></div>';
    }
  } catch (e) {
    App.notice('error', e.message);
  }

  /* ---------- Yakınlık bildirimi ---------- */
  const btn = document.getElementById('geo-btn');
  const statusBox = document.getElementById('geo-status');
  let watchId = null, lastCall = 0, notified = false;

  function checkProximityAndNotify(pos) {
    const now = Date.now();
    if (now - lastCall < 20000) return; // en fazla 20 sn'de bir sunucuya sor
    lastCall = now;
    const c = pos.coords;
    App.api('proximity.php?lat=' + encodeURIComponent(c.latitude) + '&lng=' + encodeURIComponent(c.longitude))
      .then(function (d) {
        emptyEl.textContent = d.empty_slots;
        statusBox.textContent = 'Mesafe: ' + d.distance_m + ' m. ' + d.message;
        if (d.near && !notified) {
          notified = true;
          if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('Otopark Takip', { body: d.message });
          }
          const link = document.createElement('a');
          link.href = 'select_slot.html';
          link.textContent = ' Yer seç';
          link.className = 'font-semibold text-indigo-600 underline';
          statusBox.appendChild(link);
        } else if (!d.near) {
          notified = false;
        }
      })
      .catch(function (e) { statusBox.textContent = e.message; });
  }

  btn.addEventListener('click', async function () {
    if (watchId !== null) {
      navigator.geolocation.clearWatch(watchId);
      watchId = null;
      btn.textContent = 'Konum Takibini Başlat';
      statusBox.textContent = 'Takip kapalı.';
      return;
    }
    if (!('geolocation' in navigator)) {
      statusBox.textContent = 'Tarayıcınız konumu desteklemiyor.';
      return;
    }
    if ('Notification' in window && Notification.permission === 'default') {
      try { await Notification.requestPermission(); } catch (e) { /* yoksay */ }
    }
    statusBox.textContent = 'Konum alınıyor...';
    watchId = navigator.geolocation.watchPosition(
      checkProximityAndNotify,
      function (err) { statusBox.textContent = 'Konum alınamadı: ' + err.message; },
      { enableHighAccuracy: true, maximumAge: 30000, timeout: 20000 }
    );
    btn.textContent = 'Takibi Durdur';
  });
});
