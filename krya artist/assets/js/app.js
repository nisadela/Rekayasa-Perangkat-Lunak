document.addEventListener('DOMContentLoaded', () => {
  const $ = (s, c = document) => c.querySelector(s), $$ = (s, c = document) => [...c.querySelectorAll(s)];

  // Counter karakter (bio, deskripsi)
  $$('[data-counter]').forEach(el => {
    const out = $(el.dataset.counter), max = el.getAttribute('maxlength');
    const up = () => out.textContent = el.value.length + ' / ' + max;
    el.addEventListener('input', up); up();
  });

  // Preview gambar upload
  $$('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const f = inp.files[0]; if (!f) return;
    if (f.size > (inp.dataset.max || 5) * 1048576) { alert('Ukuran file maksimal ' + (inp.dataset.max || 5) + 'MB'); inp.value = ''; return; }
    const box = $(inp.dataset.preview), r = new FileReader();
    r.onload = ev => box.innerHTML = '<img alt="Pratinjau" src="' + ev.target.result + '">';
    r.readAsDataURL(f);
    const del = $('input[name=hapus_gambar]'); if (del) del.value = 0;
  }));
  $$('[data-pick]').forEach(b => b.addEventListener('click', () => $(b.dataset.pick).click()));
  $$('[data-remove-img]').forEach(b => b.addEventListener('click', () => {
    const box = $(b.dataset.removeImg); box.innerHTML = '<span style="display:grid;place-items:center;height:100%;color:#8a86b0;font-size:12px">Belum ada gambar</span>';
    const f = $(b.dataset.input); if (f) f.value = '';
    const del = $('input[name=hapus_gambar]'); if (del) del.value = 1;
  }));

  // Tampilkan / sembunyikan kata sandi
  $$('.pw button').forEach(b => b.addEventListener('click', () => {
    const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password';
  }));

  // Tab peran (login / register)
  $$('.seg button').forEach(b => b.addEventListener('click', () => {
    $$('.seg button').forEach(x => x.classList.remove('on')); b.classList.add('on');
    const h = $('input[name=role]'); if (h) h.value = b.dataset.role;
  }));
  $$('.gbtn').forEach(b => b.addEventListener('click', () => toast('Login Google belum tersedia pada versi demo.')));

  // Validasi kecocokan kata sandi
  const reg = $('#formRegister');
  if (reg) reg.addEventListener('submit', e => {
    if (reg.password.value !== reg.password2.value) { e.preventDefault(); toast('Konfirmasi kata sandi tidak sama.'); }
    else if (!reg.setuju.checked) { e.preventDefault(); toast('Setujui Syarat & Ketentuan terlebih dahulu.'); }
  });

  // Pesanan Masuk: filter tab, pencarian, layanan
  const rows = $$('tbody tr[data-status]');
  if (rows.length) {
    let tab = 'Semua';
    const q = $('#cari'), sv = $('#layanan'), empty = $('#kosong');
    const apply = () => {
      const kw = (q.value || '').toLowerCase(); let n = 0;
      rows.forEach(r => {
        const st = $('select', r).value;
        const ok = (tab === 'Semua' || st === tab) && (!sv.value || r.dataset.layanan === sv.value) && (!kw || r.dataset.cari.includes(kw));
        r.classList.toggle('hide', !ok); if (ok) n++;
      });
      if (empty) empty.style.display = n ? 'none' : 'block';
    };
    $$('.tab').forEach(t => t.addEventListener('click', () => { $$('.tab').forEach(x => x.classList.remove('on')); t.classList.add('on'); tab = t.dataset.tab; apply(); }));
    [q, sv].forEach(x => x.addEventListener('input', apply));
    const paint = s => { s.className = 'st ' + (s.value === 'Sedang Dikerjakan' ? 'SD' : s.value); };
    $$('select.st').forEach(s => { paint(s); s.addEventListener('change', () => { paint(s); apply(); }); });
    $$('[data-set]').forEach(b => b.addEventListener('click', () => {
      const s = $('select', b.closest('tr')); s.value = b.dataset.set; paint(s); toast('Status diubah. Klik "Update Progres" untuk menyimpan.');
    }));
    $('#batal') && $('#batal').addEventListener('click', () => location.reload());
    $$('.refbtn').forEach(b => b.addEventListener('click', () => {
      $('#refTitle').textContent = 'Referensi gambar — ' + b.dataset.nama;
      $('#refText').textContent = b.dataset.n + ' gambar referensi dilampirkan oleh pemesan.';
      $('#modalRef').classList.add('open');
    }));
  }
  $$('[data-close]').forEach(b => b.addEventListener('click', () => b.closest('.modal').classList.remove('open')));
  $$('.modal').forEach(m => m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); }));

  // Pencarian Jasa Saya
  const cj = $('#cariJasa');
  if (cj) cj.addEventListener('input', () => $$('.jc').forEach(c => c.style.display = c.dataset.nama.includes(cj.value.toLowerCase()) ? '' : 'none'));

  // Format harga ribuan
  const h = $('#harga');
  if (h) { const f = () => h.value = h.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.'); h.addEventListener('input', f); f(); }

  function toast(msg) {
    const t = document.createElement('div'); t.className = 'toast'; t.textContent = msg; document.body.appendChild(t);
    setTimeout(() => t.remove(), 2600);
  }
});
