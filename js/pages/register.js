/* Kayıt sayfası (FR-01) */
App.boot({ guestOnly: true }).then(function () {
  App.fillCities(document.getElementById('city'));
  const locWrap = document.getElementById('loc-wrap');
  let picker;
  const form = document.getElementById('register-form');
  const btn = form.querySelector('button[type="submit"]');
  const role = document.getElementById('role');
  const plateWrap = document.getElementById('plate-wrap');
  const docWrap = document.getElementById('doc-wrap');
  const plate = document.getElementById('plate');

  function toggle() {
    plateWrap.classList.toggle('hidden', role.value !== 'driver');
    docWrap.classList.toggle('hidden', role.value !== 'manager');
    locWrap.classList.toggle('hidden', role.value !== 'manager');
    if (role.value === 'manager' && !picker) picker = App.picker('map');
  }
  role.addEventListener('change', toggle);
  toggle();

  plate.addEventListener('input', function () {
    plate.value = plate.value.toUpperCase().replace(/\s+/g, '');
  });

  form.addEventListener('submit', async function (ev) {
    ev.preventDefault();
    App.clearNotices();
    App.setErrors(form, {});
    btn.disabled = true;
    try {
      const data = await App.api('register.php', { method: 'POST', form: new FormData(form) });
      App.flash('success', data.message);
      location.href = 'login.html';
    } catch (e) {
      if (e.status === 422 && App.setErrors(form, e.errors)) {
        // alan altı uyarılar gösterildi
      } else {
        App.notice('error', e.message);
      }
      btn.disabled = false;
    }
  });
});
