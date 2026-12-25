/* Ana sayfa: misafirler için otopark / kat listesi */
App.boot().then(async function (user) {
  const UI = App.UI;
  const hero = document.getElementById('hero-actions');
  hero.innerHTML = user
    ? '<a class="rounded-lg bg-white px-5 py-2.5 font-semibold text-indigo-700" href="' + App.homeFor(user.role) + '">Panelime Git</a>'
    : '<a class="rounded-lg bg-white px-5 py-2.5 font-semibold text-indigo-700" href="register.html">Kayıt Ol</a>'
      + '<a class="rounded-lg border border-white/60 px-5 py-2.5 font-semibold text-white hover:bg-white/10" href="login.html">Giriş Yap</a>';

  const box = document.getElementById('floors');
  try {
    const data = await App.api('public_floors.php');
    if (!data.floors.length) {
      box.innerHTML = '<p class="rounded-lg bg-white p-6 text-slate-600 shadow sm:col-span-2 lg:col-span-3">Henüz tanımlı otopark bulunmuyor.</p>';
      return;
    }
    box.innerHTML = data.floors.map(function (f) {
      const p = App.pct(f.total - f.empty_count, f.total);
      return '<div class="' + UI.card + '">'
        + '<div class="flex items-start justify-between">'
        +   '<div><h3 class="font-semibold">' + App.esc(f.floor_name) + '</h3>'
        +   '<p class="text-xs text-slate-600">' + App.esc(f.manager_name) + '</p></div>'
        +   '<span class="' + UI.badge + '">' + App.money(f.hourly_rate) + '/saat</span>'
        + '</div>'
        + '<p class="mt-4 text-sm"><span class="text-2xl font-bold text-green-700">' + f.empty_count + '</span> / ' + f.total + ' boş</p>'
        + UI.progress(p)
        + '<p class="mt-1 text-xs text-slate-600">Doluluk %' + p + '</p>'
        + '</div>';
    }).join('');
  } catch (e) {
    box.innerHTML = '<p class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 sm:col-span-2 lg:col-span-3">' + App.esc(e.message) + '</p>';
  }
});
