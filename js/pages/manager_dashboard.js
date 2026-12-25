/* İşletmeci canlı doluluk paneli + tarife güncelleme */
App.boot({ roles: ['manager'] }).then(function () {
  const esc = App.esc;
  const UI = App.UI;
  const stats = document.getElementById('stats');
  const floorsBox = document.getElementById('floors');
  const activeBox = document.getElementById('active');

  function stat(label, value, sub) {
    return '<div class="' + UI.card + '"><p class="text-sm text-slate-600">' + label + '</p>'
      + '<p class="mt-1 text-3xl font-bold">' + value + '</p>'
      + (sub ? '<p class="text-xs text-slate-600">' + sub + '</p>' : '') + '</div>';
  }

  async function load() {
    let d;
    try {
      d = await App.api('manager_dashboard.php');
    } catch (e) {
      App.notice('error', e.message);
      return;
    }

    const accrued = d.active.reduce(function (t, a) { return t + a.amount; }, 0);
    stats.innerHTML =
      stat('Genel Doluluk', '%' + App.pct(d.total_full, d.total_slots), d.total_full + ' / ' + d.total_slots + ' slot dolu')
      + stat('İçerideki Araç', d.active.length)
      + stat('Bugün Tahsil Edilen', App.money(d.today_revenue))
      + stat('İçeride Biriken', App.money(accrued), 'henüz ödenmedi')
      + stat('Bugünkü Toplam', App.money(d.today_revenue + accrued), 'tahsil edilen + biriken')
      + stat('Genel Toplam Kazanç', App.money(d.all_revenue + accrued), 'tüm ödemeler + biriken');
    document.getElementById('updated').textContent = 'Son güncelleme: ' + new Date().toLocaleTimeString('tr-TR');

    // Kullanıcı tarife yazarken kutuyu yeniden çizip girdisini silme
    if (!floorsBox.contains(document.activeElement)) {
      if (!d.floors.length) {
        floorsBox.innerHTML = '<p class="text-sm text-slate-600">Henüz kat eklemediniz. '
          + '<a href="manage_slots.html" class="font-semibold text-indigo-600 underline">Kat ekleyin</a>.</p>';
      } else {
        floorsBox.innerHTML = d.floors.map(function (f) {
          const p = App.pct(f.full_count, f.total);
          return '<div class="rounded-lg border border-slate-200 p-4">'
            + '<div class="flex flex-wrap items-center justify-between gap-3">'
            +   '<div><h3 class="font-semibold">' + esc(f.floor_name) + '</h3>'
            +   '<p class="text-xs text-slate-600">' + f.full_count + ' dolu / ' + f.total + ' toplam · %' + p + '</p></div>'
            +   '<form class="rate-form flex items-center gap-2" data-id="' + f.id + '">'
            +     '<label class="text-xs text-slate-600" for="rate' + f.id + '">Saatlik ₺</label>'
            +     '<input id="rate' + f.id + '" name="hourly_rate" type="number" step="0.01" min="0.01" max="10000"'
            +       ' value="' + f.hourly_rate.toFixed(2) + '" class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">'
            +     '<button type="submit" class="' + UI.btnSm + ' ' + UI.btnDark + '">Kaydet</button>'
            +   '</form>'
            + '</div>'
            + UI.progress(p)
            + '</div>';
        }).join('');
      }
    }

    if (!d.active.length) {
      activeBox.innerHTML = '<p class="mt-3 text-sm text-slate-600">İçeride araç yok.</p>';
    } else {
      activeBox.innerHTML =
        '<div class="mt-3 overflow-x-auto"><table class="min-w-full text-left text-sm">'
        + '<thead><tr><th class="' + UI.th + '">Plaka</th><th class="' + UI.th + '">Kat / Slot</th>'
        + '<th class="' + UI.th + '">Giriş</th><th class="' + UI.th + '">Süre</th>'
        + '<th class="py-2 text-xs font-medium uppercase text-slate-600">Anlık Tutar</th></tr></thead>'
        + '<tbody class="divide-y">'
        + d.active.map(function (a) {
            return '<tr><td class="' + UI.td + ' font-semibold">' + esc(a.plate_number) + '</td>'
              + '<td class="' + UI.td + '">' + esc(a.floor_name + ' / ' + a.slot_number) + '</td>'
              + '<td class="' + UI.td + '">' + App.dt(a.entry_time) + '</td>'
              + '<td class="' + UI.td + '">' + App.dur(a.minutes) + '</td>'
              + '<td class="py-2">' + App.money(a.amount) + '</td></tr>';
          }).join('')
        + '</tbody></table></div>';
    }
  }

  floorsBox.addEventListener('submit', async function (ev) {
    const f = ev.target.closest('.rate-form');
    if (!f) return;
    ev.preventDefault();
    App.clearNotices();
    try {
      const r = await App.api('manager_rate.php', {
        method: 'POST',
        json: { floor_id: Number(f.dataset.id), hourly_rate: f.hourly_rate.value },
      });
      App.notice('success', r.message);
      document.activeElement.blur();
      load();
    } catch (e) {
      App.notice('error', e.message);
    }
  });

  const sel = document.getElementById('interval');
  let timer;
  function start() {
    clearInterval(timer);
    timer = setInterval(function () { if (!document.hidden) load(); }, sel.value * 1000);
  }
  try { sel.value = localStorage.getItem('interval') || '30'; } catch (e) { /* yoksay */ }
  sel.addEventListener('change', function () {
    try { localStorage.setItem('interval', sel.value); } catch (e) { /* yoksay */ }
    load();
    start();
  });
  load();
  start();
});
