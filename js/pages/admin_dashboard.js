/* Süper admin paneli: işletmeci onayı, kullanıcı yönetimi, loglar */
App.boot({ roles: ['admin'] }).then(function () {
  const esc = App.esc;
  const UI = App.UI;
  const pendingBox = document.getElementById('pending');
  const pendingCount = document.getElementById('pending-count');
  const usersBox = document.getElementById('users');
  const logsBody = document.getElementById('logs');
  const roleLabel = { driver: 'Sürücü', manager: 'İşletmeci' };

  async function load() {
    let d;
    try {
      d = await App.api('admin.php');
    } catch (e) {
      App.notice('error', e.message);
      return;
    }

    pendingCount.textContent = d.pending.length;
    pendingBox.innerHTML = d.pending.length
      ? '<ul class="mt-3 divide-y">' + d.pending.map(function (p) {
          const doc = p.has_document
            ? ' <a href="' + App.docUrl(p.id) + '" target="_blank" rel="noopener" class="ml-2 inline-flex items-center rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">📎 '
              + esc(p.document_name || 'Belgeyi görüntüle') + '</a>'
            : ' <span class="ml-2 text-xs font-medium text-amber-600">Belge yüklenmemiş</span>';
          return '<li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">'
            + '<div><span class="font-semibold">' + esc(p.name) + '</span> · ' + esc(p.email)
            +   ' <span class="text-xs text-slate-600">' + App.dt(p.created_at) + '</span>' + doc + '</div>'
            + '<div class="flex gap-2">'
            +   '<button data-act="approve" data-id="' + p.id + '" class="' + UI.btnSm + ' ' + UI.btnOk + '">Onayla</button>'
            +   '<button data-act="reject" data-id="' + p.id + '" class="' + UI.btnSm + ' ' + UI.btnBad + '">Reddet</button>'
            + '</div></li>';
        }).join('') + '</ul>'
      : '<p class="mt-3 text-sm text-slate-600">Bekleyen başvuru yok.</p>';

    usersBox.innerHTML = d.users.length
      ? d.users.map(function (u) {
          return '<div class="user-row flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm">'
            + '<span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium">' + esc(roleLabel[u.role] || u.role) + '</span>'
            + '<input name="name" value="' + esc(u.name) + '" class="w-40 ' + UI.inputSm + '">'
            + '<input name="email" type="email" value="' + esc(u.email) + '" class="w-52 ' + UI.inputSm + '">'
            + (u.plate_number ? '<span class="text-xs text-slate-600">' + esc(u.plate_number) + '</span>' : '')
            + (u.is_approved ? '' : '<span class="text-xs font-medium text-amber-600">Onay bekliyor</span>')
            + (u.has_document ? '<a href="' + App.docUrl(u.id) + '" target="_blank" rel="noopener" class="text-xs font-medium text-indigo-600 hover:underline">📎 Belge</a>' : '')
            + '<button data-act="update" data-id="' + u.id + '" class="rounded px-3 py-1 font-semibold text-white ' + UI.btnDark + '">Güncelle</button>'
            + '<button data-act="delete" data-id="' + u.id + '" class="rounded px-3 py-1 font-semibold text-white ' + UI.btnBad + '">Sil</button>'
            + '</div>';
        }).join('')
      : '<p class="text-sm text-slate-600">Kayıtlı kullanıcı yok.</p>';

    logsBody.innerHTML = d.logs.map(function (l) {
      return '<tr><td class="whitespace-nowrap py-1.5 pr-3">' + App.dtFull(l.created_at) + '</td>'
        + '<td class="py-1.5 pr-3">' + esc(l.email || '-') + '</td>'
        + '<td class="py-1.5 pr-3 font-medium">' + esc(l.action) + '</td>'
        + '<td class="py-1.5 pr-3">' + esc(l.details || '') + '</td>'
        + '<td class="py-1.5">' + esc(l.ip_address || '') + '</td></tr>';
    }).join('');
  }

  document.querySelector('main').addEventListener('click', async function (ev) {
    const b = ev.target.closest('[data-act]');
    if (!b) return;
    const act = b.dataset.act;
    const id = Number(b.dataset.id);

    if (act === 'reject' && !confirm('Başvuru reddedilip hesap silinsin mi?')) return;
    if (act === 'delete' && !confirm('Bu hesap kalıcı olarak silinsin mi?')) return;

    const payload = { action: act === 'reject' ? 'delete' : act, user_id: id };
    if (act === 'update') {
      const row = b.closest('.user-row');
      payload.name = row.querySelector('[name="name"]').value;
      payload.email = row.querySelector('[name="email"]').value;
    }

    App.clearNotices();
    try {
      const r = await App.api('admin.php', { method: 'POST', json: payload });
      App.notice('success', r.message);
    } catch (e) {
      App.notice('error', e.message);
    }
    load();
  });

  load();
});
