/* Ücret hesaplama ve sanal POS ödemesi (FR-05) */
App.boot({ roles: ['driver'] }).then(async function () {
  const esc = App.esc;
  const content = document.getElementById('content');
  const summary = document.getElementById('summary');
  const total = document.getElementById('total');
  const form = document.getElementById('pay-form');
  const payBtn = document.getElementById('pay-btn');

  function row(label, value) {
    return '<div class="flex justify-between"><dt class="text-slate-600">' + label
      + '</dt><dd class="font-semibold">' + value + '</dd></div>';
  }

  let waiting = false; // kod bekleniyorsa tutar yenilenmez

  async function load() {
    if (waiting) return;
    try {
      const d = await App.api('checkout.php');
      if (!d.session) {
        App.flash('error', 'Ödeme yapılacak aktif bir park kaydınız bulunmuyor.');
        location.href = 'driver_dashboard.html';
        return;
      }
      const s = d.session;
      document.getElementById('email-wrap').classList.toggle('hidden', !!d.email);
      if (d.email) form.email.value = d.email;
      summary.innerHTML =
        row('Kat / Slot', esc(s.floor_name + ' / ' + s.slot_number))
        + row('Giriş', App.dt(s.entry_time))
        + row('Çıkış (şimdi)', App.dt(s.now))
        + row('Süre', App.dur(s.minutes))
        + row('Saatlik tarife', App.money(s.hourly_rate));
      total.textContent = App.money(s.amount);
      payBtn.textContent = 'Onay Kodu Gönder';
      content.classList.remove('hidden');
    } catch (e) {
      App.notice('error', e.message);
    }
  }

  // Kart alanı biçimlendirme
  form.card_number.addEventListener('input', function (e) {
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
  });
  form.expiry.addEventListener('input', function (e) {
    let v = e.target.value.replace(/\D/g, '').slice(0, 4);
    if (v.length > 2) v = v.slice(0, 2) + '/' + v.slice(2);
    e.target.value = v;
  });

  async function send(action) {
    App.clearNotices();
    App.setErrors(form, {});
    payBtn.disabled = true;
    const json = Object.assign({ action: action }, Object.fromEntries(new FormData(form)));
    try {
      const d = await App.api('checkout.php', { method: 'POST', json: json });
      if (action === 'send_code') {
        waiting = true;
        document.getElementById('otp').classList.remove('hidden');
        total.textContent = App.money(d.amount);
        payBtn.textContent = 'Kodu Onayla ve Öde';
        App.notice('success', d.email + ' adresine onay kodu gönderildi.');
        form.code.focus();
      } else {
        App.flash('success', 'Ödeme başarılı! Tutar: ' + App.money(d.amount) + '. İyi yolculuklar!');
        location.href = 'driver_dashboard.html';
        return;
      }
    } catch (e) {
      if (!(e.status === 422 && App.setErrors(form, e.errors))) App.notice('error', e.message);
    }
    payBtn.disabled = false;
  }
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    send(waiting ? 'confirm' : 'send_code');
  });
  document.getElementById('resend').addEventListener('click', function () { send('send_code'); });

  App.every(load, 30);
});
