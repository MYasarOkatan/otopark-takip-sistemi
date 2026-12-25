/* =========================================================
   Otopark Takip Sistemi - Ortak JavaScript
   API çağrıları, oturum/menü, uyarılar, Tailwind sınıf kısayolları
   ========================================================= */
(function () {
  'use strict';

  const API = '../php/api/';
  let csrf = '';

  const HOME = {
    admin:   'admin_dashboard.html',
    manager: 'manager_dashboard.html',
    driver:  'driver_dashboard.html',
  };

  /* ---------- Tailwind sınıf kısayolları (JS ile üretilen HTML için) ---------- */
  const UI = {
    card:     'rounded-xl bg-white p-5 shadow',
    btn:      'inline-block rounded-lg bg-indigo-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50',
    btnSm:    'rounded-lg px-3 py-1.5 text-sm font-semibold text-white disabled:opacity-50',
    btnOk:    'bg-emerald-700 hover:bg-emerald-700',
    btnBad:   'bg-red-600 hover:bg-red-700',
    btnDark:  'bg-slate-800 hover:bg-slate-700',
    badge:    'rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700',
    input:    'block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-300',
    inputSm:  'rounded border border-slate-300 px-2 py-1 text-sm',
    th:       'py-2 pr-4 text-xs font-medium uppercase text-slate-600',
    td:       'py-2 pr-4',
    // Doluluk çubuğu (yüzde)
    progress: function (p) {
      return '<div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">'
        + '<div class="h-full rounded-full ' + (p > 85 ? 'bg-red-500' : 'bg-indigo-500') + '" style="width:' + p + '%"></div></div>';
    },
  };

  const ALERT = {
    error:   'border-red-300 bg-red-50 text-red-800',
    success: 'border-green-300 bg-green-50 text-green-800',
    warn:    'border-amber-300 bg-amber-50 text-amber-800',
  };

  class ApiError extends Error {
    constructor(message, status, errors) {
      super(message);
      this.status = status;
      this.errors = errors || {};
    }
  }

  /* ---------- API ---------- */
  async function api(path, opts) {
    opts = opts || {};
    const method = opts.method || 'GET';
    const headers = { Accept: 'application/json' };
    let body;
    if (opts.form) {
      body = opts.form;                       // FormData (dosya yükleme)
    } else if (opts.json !== undefined) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(opts.json);
    }
    if (method !== 'GET') headers['X-CSRF-Token'] = csrf;

    let res;
    try {
      res = await fetch(API + path, { method, headers, body, credentials: 'same-origin' });
    } catch (e) {
      throw new ApiError('Sunucuya ulaşılamadı.', 0);
    }
    let data = {};
    try { data = await res.json(); } catch (e) { /* JSON olmayabilir */ }

    if (!res.ok) {
      if (res.status === 401 && !opts.noRedirect) {
        flash('error', data.error || 'Giriş yapmalısınız.');
        location.href = 'login.html';
      }
      throw new ApiError(data.error || 'Beklenmeyen bir hata oluştu.', res.status, data.errors);
    }
    return data;
  }

  /* ---------- Biçimlendirme ---------- */
  function esc(v) {
    return String(v == null ? '' : v)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  const moneyFmt = new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  function money(n) { return moneyFmt.format(Number(n) || 0) + ' ₺'; }
  // "2026-11-07 21:06:00" -> "07.11.2026 21:06"
  function dt(s) {
    if (!s) return '-';
    return s.slice(8, 10) + '.' + s.slice(5, 7) + '.' + s.slice(0, 4) + ' ' + s.slice(11, 16);
  }
  function dtFull(s) { return s ? dt(s) + ':' + s.slice(17, 19) : '-'; }
  function dur(min) { return Math.floor(min / 60) + ' sa ' + (min % 60) + ' dk'; }
  function pct(part, total) { return total ? Math.round(part / total * 100) : 0; }

  /* ---------- Uyarı mesajları ---------- */
  function flash(type, msg) {
    try {
      const list = JSON.parse(sessionStorage.getItem('flash') || '[]');
      list.push({ type: type, msg: msg });
      sessionStorage.setItem('flash', JSON.stringify(list));
    } catch (e) { /* sessionStorage kapalı olabilir */ }
  }
  function notice(type, msg) {
    const box = document.getElementById('flash');
    if (!box) return;
    const el = document.createElement('div');
    el.className = 'mb-4 rounded-lg border px-4 py-3 text-sm font-medium ' + (ALERT[type] || ALERT.error);
    el.setAttribute('role', 'alert');
    el.textContent = msg;
    box.appendChild(el);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
  function renderFlash() {
    let list = [];
    try {
      list = JSON.parse(sessionStorage.getItem('flash') || '[]');
      sessionStorage.removeItem('flash');
    } catch (e) { /* yoksay */ }
    list.forEach(function (f) { notice(f.type, f.msg); });
  }
  function clearNotices() {
    const box = document.getElementById('flash');
    if (box) box.innerHTML = '';
  }

  /* ---------- Form hataları ---------- */
  // Her alan için: <input name="x"> ve yanında <p class="field-error ..." data-for="x"></p>
  function setErrors(form, errors) {
    form.querySelectorAll('.field-error').forEach(function (p) { p.textContent = ''; });
    form.querySelectorAll('.invalid').forEach(function (i) { i.classList.remove('invalid'); });
    let count = 0;
    Object.keys(errors || {}).forEach(function (key) {
      const p = form.querySelector('[data-for="' + key + '"]');
      const input = form.querySelector('[name="' + key + '"]');
      if (p) p.textContent = errors[key];
      if (input) input.classList.add('invalid');
      count++;
    });
    return count;
  }

  /* ---------- Menü ---------- */
  function navLink(href, label, page) {
    const cls = href === page ? 'bg-indigo-600 text-white' : 'text-indigo-700 hover:bg-indigo-50';
    return '<a class="rounded-md px-3 py-2 text-sm font-medium ' + cls + '" href="' + href + '">' + esc(label) + '</a>';
  }

  function renderNav(user) {
    const nav = document.getElementById('navbar');
    if (!nav) return;
    const page = location.pathname.split('/').pop() || 'index.html';
    const navBtn = 'rounded-md bg-accent px-3 py-2 text-sm font-semibold text-slate-900';
    let links = navLink('index.html', 'Ana Sayfa', page) + navLink('otoparklar.html', 'Anlaştığımız Otoparklar', page);
    let right = '';

    if (user) {
      if (user.role === 'driver') {
        links += navLink('driver_dashboard.html', 'Panelim', page)
              +  navLink('select_slot.html', 'Yer Seç', page)
              +  navLink('checkout.html', 'Çıkış & Ödeme', page);
      } else if (user.role === 'manager') {
        links += navLink('manager_dashboard.html', 'Canlı Panel', page)
              +  navLink('manage_slots.html', 'Kat & Slot', page);
      } else {
        links += navLink('admin_dashboard.html', 'Yönetim', page);
      }
      right = '<span class="hidden px-2 text-sm text-slate-700 sm:inline">' + esc(user.name) + '</span>'
            + '<button type="button" class="' + navBtn + '" id="logout-btn">Çıkış</button>';
    } else {
      links += navLink('login.html', 'Giriş Yap', page);
      right = '<a class="' + navBtn + '" href="register.html">Kayıt Ol</a>';
    }

    nav.innerHTML =
      '<div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">'
      + '<a href="index.html"><img src="../img/logo.webp" width="110" height="56" alt="OTS Otopark Takip Sistemi ana sayfa"></a>'
      + '<div class="flex flex-wrap items-center gap-1">' + links + right + '</div>'
      + '</div>';

    const out = document.getElementById('logout-btn');
    if (out) {
      out.addEventListener('click', async function () {
        try { await api('logout.php', { method: 'POST', json: {} }); } catch (e) { /* yoksay */ }
        flash('success', 'Başarıyla çıkış yaptınız.');
        location.href = 'login.html';
      });
    }
  }

  /* ---------- Sayfa başlatma ---------- */
  // opts.roles: bu sayfayı görebilecek roller; opts.guestOnly: giriş yapmış kullanıcıyı yönlendir
  function forever() { return new Promise(function () {}); }

  async function boot(opts) {
    opts = opts || {};
    let s;
    try {
      s = await api('session.php', { noRedirect: true });
    } catch (e) {
      renderNav(null);
      renderFlash();
      notice('error', e.message);
      return forever();
    }
    csrf = s.csrf;
    const user = s.user;

    if (opts.roles) {
      if (!user) {
        flash('error', 'Bu sayfayı görmek için giriş yapmalısınız.');
        location.href = 'login.html';
        return forever();
      }
      if (opts.roles.indexOf(user.role) === -1) {
        flash('error', 'Bu sayfaya erişim yetkiniz yok.');
        location.href = HOME[user.role];
        return forever();
      }
    }
    if (opts.guestOnly && user) {
      location.href = HOME[user.role];
      return forever();
    }

    renderNav(user);
    renderFlash();
    const year = document.getElementById('year');
    if (year) year.textContent = new Date().getFullYear();
    return user;
  }

  // fn'i hemen çalıştırır, sonra her N saniyede bir tekrarlar (sekme gizliyken atlar)
  function every(fn, seconds) {
    fn();
    setInterval(function () { if (!document.hidden) fn(); }, seconds * 1000);
  }

  let leaflet;
  function map(id) {
    leaflet = leaflet || new Promise(function (ok, fail) {
      const css = document.createElement('link');
      css.rel = 'stylesheet'; css.href = '../js/vendor/leaflet.css';
      const js = document.createElement('script');
      js.src = '../js/vendor/leaflet.js'; js.onload = ok; js.onerror = fail;
      document.head.append(css, js);
    });
    return leaflet.then(function () {
      const m = L.map(id).setView([39, 35.2], 5);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(m);
      return m;
    });
  }
  // Haritadan konum seçimi: #latitude ve #longitude alanlarını doldurur
  async function picker(id) {
    const m = await map(id);
    const lat = document.getElementById('latitude'), lng = document.getElementById('longitude');
    let marker;
    function show() {
      if (!lat.value || !lng.value) return;
      const p = [+lat.value, +lng.value];
      if (marker) marker.setLatLng(p);
      else marker = L.circleMarker(p, { radius: 10, color: '#f57c1f', fillOpacity: 0.8 }).addTo(m);
    }
    m.on('click', function (e) { lat.value = e.latlng.lat.toFixed(7); lng.value = e.latlng.lng.toFixed(7); show();
      reverse(lat.value, lng.value).then(function (a) {
        if (a.city) document.getElementById('city').value = a.city;
        if (a.district) document.getElementById('district').value = a.district;
      }).catch(function () {});
    });
    lat.addEventListener('change', show); lng.addEventListener('change', show);
    if (lat.value) { show(); m.setView([+lat.value, +lng.value], 14); }
  }

  const CITIES = 'Adana,Adıyaman,Afyonkarahisar,Ağrı,Aksaray,Amasya,Ankara,Antalya,Ardahan,Artvin,Aydın,Balıkesir,Bartın,Batman,Bayburt,Bilecik,Bingöl,Bitlis,Bolu,Burdur,Bursa,Çanakkale,Çankırı,Çorum,Denizli,Diyarbakır,Düzce,Edirne,Elazığ,Erzincan,Erzurum,Eskişehir,Gaziantep,Giresun,Gümüşhane,Hakkari,Hatay,Iğdır,Isparta,İstanbul,İzmir,Kahramanmaraş,Karabük,Karaman,Kars,Kastamonu,Kayseri,Kırıkkale,Kırklareli,Kırşehir,Kilis,Kocaeli,Konya,Kütahya,Malatya,Manisa,Mardin,Mersin,Muğla,Muş,Nevşehir,Niğde,Ordu,Osmaniye,Rize,Sakarya,Samsun,Siirt,Sinop,Sivas,Şanlıurfa,Şırnak,Tekirdağ,Tokat,Trabzon,Tunceli,Uşak,Van,Yalova,Yozgat,Zonguldak'.split(',');
  function fillCities(sel) { CITIES.forEach(function (c) { sel.add(new Option(c, c)); }); }
  async function reverse(lat, lng) {
    const r = await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=tr&zoom=12&lat=' + lat + '&lon=' + lng);
    const a = (await r.json()).address || {};
    const raw = String(a.province || a.state || a.city || '').replace(/ (İli|ili)$/, '');
    const key = function (v) { return v.toLocaleLowerCase('tr').replace(/â/g, 'a'); };
    return { city: CITIES.find(function (c) { return key(c) === key(raw); }) || '',
             district: a.town || a.county || a.city_district || a.district || a.suburb || '' };
  }

  window.App = {
    fillCities: fillCities, reverse: reverse,
    map: map, picker: picker,
    api: api, boot: boot, flash: flash, notice: notice, clearNotices: clearNotices,
    esc: esc, money: money, dt: dt, dtFull: dtFull, dur: dur, pct: pct,
    setErrors: setErrors, every: every, ApiError: ApiError, UI: UI,
    homeFor: function (role) { return HOME[role]; },
    docUrl: function (id) { return API + 'view_document.php?id=' + encodeURIComponent(id); },
  };
})();
