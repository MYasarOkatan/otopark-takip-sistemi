/* Giriş sayfası (FR-02) */
App.boot({ guestOnly: true }).then(function () {
  const form = document.getElementById('login-form');
  const btn = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', async function (ev) {
    ev.preventDefault();
    App.clearNotices();
    App.setErrors(form, {});
    btn.disabled = true;
    try {
      const data = await App.api('login.php', {
        method: 'POST',
        json: { email: form.email.value, password: form.password.value },
      });
      location.href = data.redirect;
    } catch (e) {
      if (e.status === 422 && App.setErrors(form, e.errors)) {
        // alan altı kırmızı uyarılar gösterildi
      } else {
        App.notice('error', e.message);
      }
      btn.disabled = false;
    }
  });
});

App.boot({ guestOnly: true }).then(function () {
  const form = document.getElementById('guest-form');
  form.addEventListener('submit', async function (ev) {
    ev.preventDefault();
    App.clearNotices();
    App.setErrors(form, {});
    try {
      await App.api('guest.php', { method: 'POST', json: Object.fromEntries(new FormData(form)) });
      location.href = 'driver_dashboard.html';
    } catch (e) {
      if (!App.setErrors(form, e.errors)) App.notice('error', e.message);
    }
  });
});
