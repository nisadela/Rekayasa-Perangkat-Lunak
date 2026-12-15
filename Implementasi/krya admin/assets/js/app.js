(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var CSRF = document.body.dataset.csrf || '';
  var I = function (n) { return (window.ICONS && window.ICONS[n]) || ''; };
  var esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
  var pad = function (n) { n = String(n); while (n.length < 3) n = '0' + n; return n; };

  function api(url, data) {
    var body = data instanceof FormData ? data : new URLSearchParams(data || {});
    return fetch(url, { method: 'POST', headers: { 'X-CSRF': CSRF }, body: body, credentials: 'same-origin' })
      .then(function (r) {
        return r.json().then(function (j) { if (r.status === 401 && j.redirect) location.href = j.redirect; return j; });
      })
      .catch(function () { return { ok: false, msg: 'Tidak dapat terhubung ke server.' }; });
  }
  function getJSON(url) {
    return fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .catch(function () { return { ok: false, msg: 'Tidak dapat terhubung ke server.' }; });
  }
  function toast(msg, type) {
    var t = document.createElement('div');
    t.className = 'toast' + (type === 'err' ? ' err2' : '');
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3600);
  }

  /* ---------- modal bertumpuk ---------- */
  var stack = [];
  function modal(html, o) {
    o = o || {};
    var ov = document.createElement('div');
    ov.className = 'overlay';
    ov.innerHTML = '<div class="modal ' + (o.cls || '') + '" role="dialog" aria-modal="true">' + html + '</div>';
    document.body.appendChild(ov);
    requestAnimationFrame(function () { ov.classList.add('show'); });
    var m = {
      el: ov, box: ov.firstChild, onclose: [],
      close: function () {
        if (!ov.parentNode) return;
        ov.remove();
        var i = stack.indexOf(m); if (i > -1) stack.splice(i, 1);
        m.onclose.forEach(function (f) { f(); });
      }
    };
    ov.addEventListener('mousedown', function (e) { if (e.target === ov && !o.persist) m.close(); });
    ov.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) m.close(); });
    stack.push(m);
    return m;
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && stack.length) stack[stack.length - 1].close(); });

  /* ---------- dropdown (notifikasi & profil) ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-dd]');
    $$('.dd-menu.open').forEach(function (m) { if (!b || m.id !== b.dataset.dd) m.classList.remove('open'); });
    if (b) { var m = document.getElementById(b.dataset.dd); if (m) m.classList.toggle('open'); }
    var dp = $('.dr-pop.open');
    if (dp && !e.target.closest('.daterange')) dp.classList.remove('open');
  });
  var readAll = $('#btnReadAll');
  if (readAll) readAll.addEventListener('click', function (e) {
    e.stopPropagation();
    api('api/notif_read.php', {}).then(function (j) {
      if (j.ok) { $$('.reddot').forEach(function (d) { d.remove(); }); toast('Semua notifikasi ditandai dibaca.'); }
    });
  });

  /* ---------- tampil/sembunyi password ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.eye'); if (!b) return;
    var inp = b.parentElement.querySelector('input'); if (!inp) return;
    inp.type = inp.type === 'password' ? 'text' : 'password';
    b.innerHTML = I(inp.type === 'password' ? 'eye' : 'eye-off');
  });

  /* ---------- modal keluar ---------- */
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.js-logout')) return;
    var d = document.body.dataset;
    modal('<div class="m-ico ico-red">' + I('log-out') + '</div><h3>Keluar dari Akun?</h3>' +
      '<p>Kamu yakin ingin keluar dari akun <b>' + esc(d.adminName) + '</b>? Sesi aktif akan diakhiri dan kamu perlu masuk kembali.</p>' +
      '<div class="m-info"><span>Akun aktif</span><b>' + esc(d.adminEmail) + '</b></div>' +
      '<form method="post" action="logout.php" class="m-actions"><input type="hidden" name="csrf" value="' + esc(CSRF) + '">' +
      '<button type="button" class="btn btn-ghost" data-close>Batal</button><button class="btn btn-danger">Ya, Keluar</button></form>');
  });

  /* ---------- modal batalkan perubahan ---------- */
  function cancelModal(onYes) {
    var m = modal('<div class="m-ico ico-warn">' + I('triangle-alert') + '</div><h3>Batalkan Perubahan?</h3>' +
      '<p>Perubahan yang belum disimpan pada halaman ini akan hilang.</p>' +
      '<div class="m-actions"><button type="button" class="btn btn-ghost" data-close>Lanjut Edit</button><button type="button" class="btn btn-danger" id="yesCancel">Ya, Batalkan</button></div>');
    $('#yesCancel', m.box).addEventListener('click', function () { m.close(); onYes(); });
    return m;
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cancel-href]'); if (!b) return;
    e.preventDefault();
    cancelModal(function () { location.href = b.dataset.cancelHref; });
  });

  function okModal(o) {
    var m = modal('<div class="m-ico ' + o.ico + '">' + I(o.icon) + '</div><h3>' + o.title + '</h3><p>' + o.text + '</p>' +
      (o.time ? '<span class="m-time">' + esc(o.time) + '</span>' : '') +
      (o.actions || '<div class="m-actions"><button type="button" class="btn ' + (o.btn || 'btn-primary') + '" data-close>Selesai</button></div>'), { persist: !!o.persist });
    if (o.onclose) m.onclose.push(o.onclose);
    return m;
  }

  /* ---------- rentang tanggal ---------- */
  $$('.daterange').forEach(function (dr) {
    var btn = $('.dr-btn', dr), pop = $('.dr-pop', dr), a = $('input[name=dari]', dr), b = $('input[name=sampai]', dr), t = $('.dr-text', dr);
    function f(v) { var p = v.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }
    btn.addEventListener('click', function (e) { e.stopPropagation(); pop.classList.toggle('open'); });
    [a, b].forEach(function (x) { x.addEventListener('change', function () { if (a.value && b.value) t.textContent = f(a.value) + ' - ' + f(b.value); }); });
  });
  $$('form.auto select').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  /* ---------- detail pembayaran ---------- */
  function openPay(id, ro) {
    getJSON('api/payment_detail.php?id=' + id + (ro ? '&ro=1' : '')).then(function (j) {
      if (!j.ok) { toast(j.msg || 'Gagal memuat detail.', 'err'); return; }
      var m = modal(j.html, { cls: 'pay-m' }), changed = false, timer = null;
      function bind() {
        clearInterval(timer);
        var st = $('.pay', m.box).dataset.status;
        if (st === 'menunggu' && !ro) {
          timer = setInterval(function () {
            getJSON('api/payment_detail.php?id=' + id + '&poll=1').then(function (jj) {
              if (jj.ok && jj.status !== 'menunggu') {
                changed = true; m.box.innerHTML = jj.html; bind();
                toast('Status pembayaran diperbarui: ' + jj.label);
              }
            });
          }, 8000);
        }
      }
      bind();
      m.box.addEventListener('click', function (e) {
        var b = e.target.closest('[data-qris]'); if (!b) return;
        b.disabled = true;
        api('api/qris_resend.php', { id: b.dataset.qris }).then(function (r) {
          if (r.ok) { changed = true; m.box.innerHTML = r.html; bind(); toast(r.msg); }
          else { b.disabled = false; toast(r.msg || 'Gagal mengirim QRIS.', 'err'); }
        });
      });
      m.onclose.push(function () { clearInterval(timer); if (changed) location.reload(); });
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.js-pay'); if (b) openPay(b.dataset.id, b.dataset.ro === '1');
  });

  /* ---------- Data Pengguna ---------- */
  function userModal(u, mode) {
    var edit = mode === 'edit';
    var blokir = edit && u.status === 'Diblokir';
    var m = modal('<div class="m-head"><span class="m-ico ico-pur">' + I(edit ? 'user-cog' : 'plus') + '</span><div><h3>' +
      (edit ? 'Edit Pengguna <em class="etag">#USR-' + pad(u.id) + '</em>' : 'Tambah Pengguna') + '</h3><p>' +
      (edit ? 'Perbarui informasi akun, role, dan status pengguna.' : 'Isi data untuk membuat akun pengguna baru.') + '</p></div>' +
      '<button type="button" class="x" data-close aria-label="Tutup">' + I('x') + '</button></div>' +
      '<form id="fUser" novalidate>' +
      '<label class="l">Nama Pengguna</label><input class="inp" name="nama" value="' + esc(edit ? u.nama : '') + '" placeholder="Nama lengkap">' +
      '<label class="l">Email</label><input class="inp" name="email" type="email" value="' + esc(edit ? u.email : '') + '" placeholder="nama@email.com">' +
      '<div class="two"><div><label class="l">Role</label><select class="inp" name="role"><option' + (edit && u.role === 'Customer' || !edit ? ' selected' : '') + '>Customer</option><option' + (edit && u.role === 'Artist' ? ' selected' : '') + '>Artist</option></select></div>' +
      '<div><label class="l">Status Akun</label><select class="inp" name="status"><option' + (edit && u.status === 'Aktif' || !edit ? ' selected' : '') + '>Aktif</option><option' + (edit && (u.status === 'Tidak Aktif' || u.status === 'Diblokir') ? ' selected' : '') + '>Tidak Aktif</option></select></div></div>' +
      (edit ? '<div class="block"><span class="b-ic">' + I('ban') + '</span><div><b>Blokir Akun Pengguna</b><small>Nonaktifkan akses masuk dan transaksi akun ini</small></div><label class="sw"><input type="checkbox" name="blokir" value="1"' + (blokir ? ' checked' : '') + '><i></i></label></div>' : '') +
      '<div class="err" hidden></div>' +
      '<div class="m-actions"><button type="button" class="btn btn-ghost" id="uCancel">Batal</button><button class="btn btn-primary" type="submit">' + (edit ? 'Simpan Perubahan' : 'Tambah Pengguna') + '</button></div></form>', { cls: 'left wide', persist: true });
    var form = $('#fUser', m.box), err = $('.err', m.box);
    var snap = function () { return new URLSearchParams(new FormData(form)).toString(); };
    var init = snap();
    var cb = form.elements.blokir;
    if (cb) cb.addEventListener('change', function () { if (cb.checked) form.elements.status.value = 'Tidak Aktif'; });
    $('#uCancel', m.box).addEventListener('click', function () {
      if (snap() === init) m.close(); else cancelModal(function () { m.close(); });
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form); if (edit) fd.set('id', u.id);
      var btn = $('button[type=submit]', form); btn.disabled = true;
      api(edit ? 'api/pengguna_save.php' : 'api/pengguna_add.php', fd).then(function (j) {
        btn.disabled = false;
        if (!j.ok) { err.hidden = false; err.textContent = j.msg; return; }
        m.close();
        if (edit) {
          okModal({ ico: 'ico-ok', icon: 'circle-check', title: 'Perubahan Berhasil Disimpan!', persist: true,
            text: 'Informasi akun pengguna<br><b>' + esc(j.nama) + ' (#USR-' + pad(u.id) + ')</b><br>telah berhasil diperbarui di sistem.',
            onclose: function () { location.reload(); } });
        } else {
          okModal({ ico: 'ico-ok', icon: 'circle-check', title: 'Pengguna Berhasil Ditambahkan!', persist: true,
            text: 'Akun <b>' + esc(j.nama) + ' (#USR-' + pad(j.id) + ')</b><br>telah berhasil dibuat di sistem.',
            onclose: function () { location.href = 'pengguna.php?q=' + encodeURIComponent(j.email); } });
        }
      });
    });
  }
  document.addEventListener('click', function (e) {
    var b;
    if ((b = e.target.closest('.js-edit'))) userModal(JSON.parse(b.closest('tr').dataset.u), 'edit');
    else if (e.target.closest('.js-add-user')) userModal({}, 'add');
    else if ((b = e.target.closest('.js-del'))) {
      var u = JSON.parse(b.closest('tr').dataset.u);
      var m = modal('<button type="button" class="x" data-close aria-label="Tutup">' + I('x') + '</button><div class="m-ico ico-red">' + I('trash-2') + '</div><h3>Hapus Pengguna?</h3>' +
        '<div class="m-box"><div><span>Nama Pengguna</span><b>' + esc(u.nama) + '</b></div><div><span>Email</span><b>' + esc(u.email) + '</b></div></div>' +
        '<p>Data pengguna ini akan dihapus secara permanen dari sistem.<br><b>Apakah Anda yakin ingin menghapus pengguna ini?</b></p>' +
        '<div class="m-actions"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="button" class="btn btn-danger" id="yesDel">Ya, Hapus</button></div>');
      $('#yesDel', m.box).addEventListener('click', function () {
        this.disabled = true;
        api('api/pengguna_delete.php', { id: u.id }).then(function (j) {
          m.close();
          if (!j.ok) { toast(j.msg || 'Gagal menghapus.', 'err'); return; }
          okModal({ ico: 'ico-red', icon: 'trash-2', title: 'Penghapusan Akun Berhasil!', btn: 'btn-danger', persist: true,
            text: 'Akun dengan nama pengguna<br><b>' + esc(u.nama) + '</b><br>telah berhasil dihapus dari sistem.',
            onclose: function () { location.reload(); } });
        });
      });
    }
  });

  /* ---------- Login: Google (mode simulasi) ---------- */
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.js-google')) return;
    var m = modal('<button type="button" class="x" data-close aria-label="Tutup">' + I('x') + '</button><h3>Lanjutkan dengan Google</h3>' +
      '<p>Mode simulasi: masukkan email Google milik admin yang sudah terdaftar di database KRYA.</p>' +
      '<form method="post" action="login.php"><input type="hidden" name="csrf" value="' + esc(CSRF) + '"><input type="hidden" name="aksi" value="google">' +
      '<label class="l">Email Google</label><input class="inp" name="email" type="email" placeholder="admin@krya.com" required>' +
      '<div class="m-actions"><button type="button" class="btn btn-ghost" data-close>Batal</button><button class="btn btn-primary">Lanjutkan</button></div></form>');
    $('input[name=email]', m.box).focus();
  });

  /* ---------- Grafik Dashboard ---------- */
  function drawChart(el, labels, vals) {
    var W = 600, H = 250, L = 38, R = 14, T = 12, B = 30, pw = W - L - R, ph = H - T - B;
    var mx = Math.max.apply(null, vals.concat([1])), steps = [1, 2, 5, 10, 20, 25, 50, 100, 200, 500], step = 1;
    for (var i = 0; i < steps.length; i++) { if (Math.ceil(mx / steps[i]) <= 3) { step = steps[i]; break; } step = steps[i]; }
    var top = Math.ceil(mx / step) * step || step;
    var n = vals.length, X = function (k) { return L + (n === 1 ? pw / 2 : pw * k / (n - 1)); }, Y = function (v) { return T + ph - ph * v / top; };
    var pts = vals.map(function (v, k) { return [X(k), Y(v)]; });
    var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Grafik transaksi"><defs><linearGradient id="gA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5a3fe8" stop-opacity=".28"/><stop offset="1" stop-color="#5a3fe8" stop-opacity="0"/></linearGradient></defs>';
    for (var g = 0; g <= top; g += step) {
      s += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(g) + '" y2="' + Y(g) + '" stroke="#e7e8f6" stroke-dasharray="3 4"/><text x="' + (L - 8) + '" y="' + (Y(g) + 4) + '" text-anchor="end" font-size="11" fill="#7b809c">' + g + '</text>';
    }
    var d = '';
    pts.forEach(function (p, k) {
      if (k === 0) { d += 'M' + p[0] + ' ' + p[1]; return; }
      var p0 = pts[k - 2] || pts[k - 1], p1 = pts[k - 1], p3 = pts[k + 1] || p;
      var c1x = p1[0] + (p[0] - p0[0]) / 6, c1y = p1[1] + (p[1] - p0[1]) / 6, c2x = p[0] - (p3[0] - p1[0]) / 6, c2y = p[1] - (p3[1] - p1[1]) / 6;
      var clamp = function (y) { return Math.max(T, Math.min(T + ph, y)); };
      d += ' C' + c1x + ' ' + clamp(c1y) + ',' + c2x + ' ' + clamp(c2y) + ',' + p[0] + ' ' + p[1];
    });
    s += '<path d="' + d + ' L' + pts[n - 1][0] + ' ' + (T + ph) + ' L' + pts[0][0] + ' ' + (T + ph) + ' Z" fill="url(#gA)"/><path d="' + d + '" fill="none" stroke="#5a3fe8" stroke-width="2.4" stroke-linecap="round"/>';
    var best = vals.indexOf(Math.max.apply(null, vals)), every = n > 14 ? 3 : 1;
    pts.forEach(function (p, k) {
      s += '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="4" fill="#5a3fe8"><title>' + esc(labels[k]) + ': ' + vals[k] + ' transaksi</title></circle>';
      if (k % every === 0) s += '<text x="' + p[0] + '" y="' + (H - 8) + '" text-anchor="middle" font-size="11" ' + (k === best ? 'font-weight="700" fill="#1b1b3b"' : 'fill="#7b809c"') + '>' + esc(labels[k]) + '</text>';
    });
    el.innerHTML = s + '</svg>';
  }
  var chartEl = $('#chart');
  if (chartEl) {
    var init0 = JSON.parse(chartEl.dataset.init);
    drawChart(chartEl, init0.labels, init0.values);
    var rs = $('#chartRange');
    if (rs) rs.addEventListener('change', function () {
      getJSON('api/chart.php?range=' + rs.value).then(function (j) { if (j.ok) drawChart(chartEl, j.labels, j.values); });
    });
  }

  /* ---------- Pengaturan Akun ---------- */
  var fSet = $('#fSet');
  if (fSet) {
    var snap0 = new URLSearchParams(new FormData(fSet)).toString(), file = $('#avFile'), av = $('#avBig');
    $('#avBtn').addEventListener('click', function () { file.click(); });
    file.addEventListener('change', function () {
      var f = file.files[0]; if (!f) return;
      var rd = new FileReader();
      rd.onload = function () { av.innerHTML = '<img src="' + rd.result + '" alt="">'; };
      rd.readAsDataURL(f);
    });
    $('#setCancel').addEventListener('click', function () { cancelModal(function () { location.href = 'profil.php'; }); });
    fSet.addEventListener('submit', function (e) {
      e.preventDefault();
      var err = $('.err', fSet), btn = $('button[type=submit]', fSet); btn.disabled = true;
      var fd = new FormData(fSet); if (!fSet.elements.notif.checked) fd.delete('notif');
      api('api/pengaturan_save.php', fd).then(function (j) {
        btn.disabled = false;
        if (!j.ok) { err.hidden = false; err.textContent = j.msg; return; }
        err.hidden = true;
        okModal({ ico: 'ico-ok', icon: 'circle-check', title: 'Pengaturan Disimpan', persist: true,
          text: 'Perubahan informasi akun dan preferensi notifikasi telah berhasil disimpan.', time: j.waktu,
          actions: '<div class="m-actions"><button type="button" class="btn btn-ghost" data-close>Tutup</button><a class="btn btn-primary" href="profil.php">Ke Profil Saya</a></div>',
          onclose: function () { location.reload(); } });
      });
    });
  }

  /* ---------- Ubah Password ---------- */
  var fPw = $('#fPw');
  if (fPw) {
    $('#pwCancel').addEventListener('click', function () { cancelModal(function () { location.href = 'profil.php'; }); });
    fPw.addEventListener('submit', function (e) {
      e.preventDefault();
      var err = $('.err', fPw), btn = $('button[type=submit]', fPw); btn.disabled = true;
      api('api/password_change.php', new FormData(fPw)).then(function (j) {
        btn.disabled = false;
        if (!j.ok) { err.hidden = false; err.textContent = j.msg; return; }
        err.hidden = true;
        okModal({ ico: 'ico-ok', icon: 'circle-check', title: 'Password Berhasil Diubah', persist: true,
          text: 'Kata sandi akun <b>' + esc(document.body.dataset.adminName) + '</b> telah diperbarui. Gunakan password baru saat login berikutnya.', time: j.waktu,
          actions: '<div class="m-actions"><button type="button" class="btn btn-ghost" data-close>Tutup</button><a class="btn btn-primary" href="profil.php">Ke Profil Saya</a></div>',
          onclose: function () { location.reload(); } });
      });
    });
  }
})();
