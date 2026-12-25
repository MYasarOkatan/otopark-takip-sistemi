/* Kat ve slot yönetimi (FR-04) */
App.boot({ roles: ['manager'] }).then(function () {
  const esc = App.esc;
  const UI = App.UI;
  const floorForm = document.getElementById('floor-form');
  const slotForm = document.getElementById('slot-form');
  const select = document.getElementById('floor_id');
  const list = document.getElementById('floor-list');

  async function load() {
    let d;
    try {
      d = await App.api('manage_slots.php');
    } catch (e) {
      App.notice('error', e.message);
      return;
    }

    // Slot formundaki kat listesi (seçimi koru)
    const keep = select.value;
    select.innerHTML = '<option value="">Kat seçin</option>'
      + d.floors.map(function (f) { return '<option value="' + f.id + '">' + esc(f.floor_name) + '</option>'; }).join('');
    select.value = keep;

    list.innerHTML = d.floors.map(function (f) {
      return '<div class="' + UI.card + '">'
        + '<div class="flex flex-wrap items-center justify-between gap-2">'
        +   '<h3 class="font-semibold">' + esc(f.floor_name)
        +   ' <span class="ml-2 text-sm font-normal text-slate-600">' + f.slots.length + ' slot · ' + App.money(f.hourly_rate) + '/sa</span></h3>'
        +   '<button type="button" data-act="delete_floor" data-id="' + f.id + '" class="text-sm font-medium text-red-600 hover:underline">Katı Sil</button>'
        + '</div>'
        + '<div class="mt-3 flex flex-wrap gap-2">'
        + (f.slots.length ? f.slots.map(function (s) {
            const full = s.status === 'full';
            return '<span class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-sm '
              + (full ? 'border-red-300 bg-red-50 text-red-700' : 'border-emerald-300 bg-emerald-50 text-emerald-700') + '">'
              + '<span class="font-semibold">' + esc(s.slot_number) + '</span>'
              + '<span class="text-xs">' + (full ? 'DOLU' : 'BOŞ') + '</span>'
              + (full ? '' : '<button type="button" title="Slotu sil" data-act="delete_slot" data-id="' + s.id + '" class="ml-1 text-xs text-slate-600 hover:text-red-600">✕</button>')
              + '</span>';
          }).join('') : '<p class="text-sm text-slate-600">Bu katta henüz slot yok.</p>')
        + '</div></div>';
    }).join('');
  }

  async function submit(form, payload) {
    App.clearNotices();
    App.setErrors(form, {});
    try {
      const r = await App.api('manage_slots.php', { method: 'POST', json: payload });
      App.notice('success', r.message);
      return true;
    } catch (e) {
      if (e.status === 422 && App.setErrors(form, e.errors)) return false;
      App.notice('error', e.message);
      return false;
    }
  }

  floorForm.addEventListener('submit', async function (ev) {
    ev.preventDefault();
    const ok = await submit(floorForm, {
      action: 'add_floor',
      floor_name: floorForm.floor_name.value,
      hourly_rate: floorForm.hourly_rate.value,
    });
    if (ok) { floorForm.floor_name.value = ''; load(); }
  });

  slotForm.addEventListener('submit', async function (ev) {
    ev.preventDefault();
    const ok = await submit(slotForm, {
      action: 'add_slot',
      floor_id: slotForm.floor_id.value,
      slot_number: slotForm.slot_number.value,
    });
    if (ok) { slotForm.slot_number.value = ''; slotForm.slot_number.focus(); load(); }
  });

  list.addEventListener('click', async function (ev) {
    const b = ev.target.closest('[data-act]');
    if (!b) return;
    const act = b.dataset.act;
    const msg = act === 'delete_floor' ? 'Bu katı ve tüm slotlarını silmek istiyor musunuz?' : 'Slot silinsin mi?';
    if (!confirm(msg)) return;

    const payload = { action: act };
    if (act === 'delete_floor') payload.floor_id = Number(b.dataset.id);
    else payload.slot_id = Number(b.dataset.id);

    App.clearNotices();
    try {
      const r = await App.api('manage_slots.php', { method: 'POST', json: payload });
      App.notice('success', r.message);
    } catch (e) {
      App.notice('error', e.message);
    }
    load();
  });

  load();
});

/* Otopark konumu */
App.boot({ roles: ['manager'] }).then(async function () {
  const form = document.getElementById('loc-form');
  const d = await App.api('manage_slots.php');
  App.fillCities(form.elements.city);
  ['parking_name', 'city', 'district', 'latitude', 'longitude'].forEach(function (k) { form.elements[k].value = d.location[k] || ''; });
  App.picker('map');
  form.addEventListener('submit', async function (ev) {
    ev.preventDefault();
    const body = Object.assign({ action: 'set_location' }, Object.fromEntries(new FormData(form)));
    try { App.notice('success', (await App.api('manage_slots.php', { method: 'POST', json: body })).message); }
    catch (e) { App.notice('error', e.message); }
  });
});
