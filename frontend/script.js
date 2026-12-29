const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
const BLN = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
const LOK = ['GU Lt.7','Kantin','Parkir','Perpustakaan','Masjid','Lab Komputer','Lainnya'];
const PRG = ['Aktif','Cocok / Ditemukan','Dikembalikan','Ditutup'];
const JUD = {beranda:'Beranda Overview',cari:'Pencarian & Filter',buat:'Buat Laporan Baru',detail:'Detail Laporan Barang',klaim:'Form Ajukan Klaim',notif:'Notifikasi',rekap:'Rekapitulasi Laporan & Layanan',admklaim:'Verifikasi Klaim Admin',kat:'Kelola Kategori',login:'Login Administrator'};
const tgl = d => { const [y, m, t] = d.split('-'); return `${+t} ${BLN[m - 1]} ${y}`; };
const getSeen = () => { try { return +localStorage.getItem('seen') || 0; } catch { return 0; } };
const setSeen = n => { try { localStorage.setItem('seen', n); } catch {} };

let S = {laporan:[], kategori:[], klaim:[], admin:false};
let view = 'beranda', prev = 'beranda', cur = null, chip = 'Semua', jenis = 'Hilang', per = '', ks = 0;

async function api(a, body) {
  const r = await fetch('api.php?a=' + a, body ? {method:'POST', body} : {}).catch(() => null);
  const j = r ? await r.json().catch(() => null) : null;
  return {ok: !!r && r.ok, j};
}
const fd = o => { const f = new FormData(); for (const k in o) f.append(k, o[k]); return f; };
const pesan = r => (r.j && r.j.errors ? r.j.errors : ['Tidak bisa terhubung ke server.']).join(' ');
async function aksi(a, o) { const r = await api(a, fd(o)); if (r.ok) await load(); else alert(pesan(r)); return r; }

async function load() {
  const r = await api('data');
  if (!r.j || !Array.isArray(r.j.laporan)) {
    $('#l-ber').innerHTML = `<p class="m">Gagal memuat data. ${esc(r.j && r.j.errors ? r.j.errors.join(' ') : 'Pastikan Apache & MySQL aktif, lalu buka lewat http://localhost/frontend/ (bukan file:///).')}</p>`;
    return;
  }
  S = r.j; draw();
}

function go(v) {
  if (['admklaim', 'kat'].includes(v) && !S.admin) v = 'beranda';
  if (v != view) prev = view;
  view = v;
  $$('section').forEach(s => s.classList.toggle('on', s.id == 'v-' + v));
  $$('nav a').forEach(a => a.classList.toggle('act', a.dataset.go == v));
  $('#jud').textContent = JUD[v];
  $('#kembali').style.display = ['beranda', 'cari', 'rekap'].includes(v) ? 'none' : '';
  draw(); scrollTo(0, 0);
}

function notif() {
  const n = [];
  S.laporan.forEach(b => b.riwayat.forEach(r => n.push({
    id: +r.id,
    judul: r.judul == 'Dilaporkan' ? 'Laporan Baru Terkirim' : 'Status berubah: ' + r.judul,
    sub: `${b.nama} • ${tgl(r.tanggal)}`,
    tag: r.judul == 'Dilaporkan' ? 'BARU' : 'STATUS'
  })));
  return n.sort((a, b) => b.id - a.id).slice(0, 10);
}

function draw() {
  document.body.classList.toggle('isadm', S.admin);
  $('#btnadm').textContent = S.admin ? '🔓 Keluar (' + (S.admin_nama || 'Admin') + ')' : '🔒 Login Admin';
  const nb = notif().filter(n => n.id > getSeen()).length;
  $('#bn').textContent = nb; $('#bn').hidden = !nb;
  $('#bk').textContent = S.klaim.length; $('#bk').hidden = !S.klaim.length;
  ({beranda:rBeranda, cari:rCari, buat:rBuat, detail:rDetail, notif:rNotif, rekap:rRekap, admklaim:rAdm, kat:rKat, klaim:() => {}, login:() => {}})[view]();
}

const badge = b => ['Dikembalikan', 'Ditutup'].includes(b.progres)
  ? `<span class="bd o">${b.progres.toUpperCase()}</span>`
  : `<span class="bd ${b.status == 'Hilang' ? 'r' : 'g'}">${b.status.toUpperCase()}</span>`;
const kartu = b => `<article class="card" data-id="${b.id}"><div class="row"><h3>${esc(b.nama)}</h3>${badge(b)}</div>
  <p class="m">📍 ${esc(b.lokasi)} &nbsp; 📁 ${esc(b.kategori)}</p><p>${esc(b.deskripsi)}</p>
  <div class="row ft"><span>🗓 ${tgl(b.tanggal)}</span><b>${esc(b.progres)}</b></div></article>`;
const stat = ([i, c, v, t]) => `<div class="stat"><span class="ic ${c}">${i}</span><div><b class="${c}">${v}</b><small>${t}</small></div></div>`;

function daftar(sel, q, st, kat, lim, prg) {
  q = (q || '').toLowerCase();
  let r = S.laporan.filter(b => (st == 'Semua' || b.status == st) && (!kat || b.kategori == kat) && (!prg || b.progres == prg) &&
    (b.nama + b.lokasi + b.deskripsi + b.kategori + b.status + b.progres).toLowerCase().includes(q));
  if (lim) r = r.slice(0, lim);
  $(sel).innerHTML = r.map(kartu).join('') || '<p class="m">Belum ada laporan yang cocok.</p>';
}

function rBeranda() {
  const n = f => S.laporan.filter(f).length;
  $('#st').innerHTML = [
    ['⚠️', 'r', n(b => b.status == 'Hilang' && b.progres == 'Aktif'), 'Barang Hilang (Aktif)'],
    ['💡', 'g', n(b => b.status == 'Ditemukan' && b.progres == 'Aktif'), 'Barang Ditemukan (Aktif)'],
    ['🤝', 'b', n(b => b.progres == 'Dikembalikan'), 'Berhasil Dikembalikan']].map(stat).join('');
  daftar('#l-ber', $('#q1').value, chip, '', 6);
}
function rCari() {
  const v = $('#fk').value;
  $('#fk').innerHTML = '<option value="">Semua kategori</option>' + S.kategori.map(k => `<option ${k.nama == v ? 'selected' : ''}>${esc(k.nama)}</option>`).join('');
  daftar('#l-cari', $('#q2').value, $('#fjenis').value, $('#fk').value, 0, $('#fprg').value);
}
function rBuat() {
  const o = a => a.map(x => `<option>${esc(x)}</option>`).join('');
  if ($('#fkat').options.length != S.kategori.length + 1) $('#fkat').innerHTML = '<option value="">Pilih kategori</option>' + o(S.kategori.map(k => k.nama));
  if (!$('#flok').options.length) $('#flok').innerHTML = '<option value="">Pilih lokasi</option>' + o(LOK);
  $('#ftgl').max = $('#ftgl').value = $('#ftgl').value || new Date().toLocaleDateString('sv');
  $$('.tg').forEach(t => t.classList.toggle('on', t.dataset.id == jenis));
  $$('.tg').forEach(t => { t.classList.toggle('r', t.dataset.id == 'Hilang'); t.classList.toggle('h', t.dataset.id == 'Ditemukan'); });
}

function rDetail() {
  const b = S.laporan.find(x => x.id == cur);
  if (!b) { go('beranda'); return; }
  const bisa = b.status == 'Ditemukan' && ['Aktif', 'Cocok / Ditemukan'].includes(b.progres);
  const adm = `<div class="admbox"><h2>Aksi Admin</h2><label>Ubah Status<select id="ps">${PRG.map(p => `<option ${p == b.progres ? 'selected' : ''}>${p}</option>`).join('')}</select></label>
    <button class="btn" data-act="simpan" data-id="${b.id}">Simpan Status</button>
    <button class="btn s d" data-act="hapus" data-id="${b.id}">Hapus Laporan</button></div>`;
  $('#v-detail').innerHTML = `<div class="two"><div class="box"><div class="row"><h2>${esc(b.nama)}</h2>${badge(b)}</div>
    ${b.foto ? `<img class="foto" src="${esc(b.foto)}" alt="Foto ${esc(b.nama)}">` : ''}
    <h3>Ciri-Ciri Barang</h3><p>${esc(b.deskripsi)}</p>
    <h3>Riwayat Status</h3><div class="tl">${b.riwayat.map(r => `<div><b>${esc(r.judul)}</b><small>${tgl(r.tanggal)}</small></div>`).join('')}</div></div>
    <div><div class="box"><h2>Informasi Laporan</h2>
    ${[['Kategori', b.kategori], ['Lokasi', b.lokasi], ['Tanggal', tgl(b.tanggal)], ['Kontak Pelapor', b.kontak]].map(([k, v]) => `<small>${k}:</small><b class="inf">${esc(v)}</b>`).join('')}
    ${bisa ? '<button class="btn full" data-act="klaim">Ajukan Klaim Barang</button>' : ''}</div>${S.admin ? adm : ''}</div></div>`;
}

function rNotif() {
  const seen = getSeen();
  $('#v-notif').innerHTML = `<div class="narrow" style="max-width:1050px"><div class="row" style="margin-bottom:18px"><h2>Pemberitahuan Terbaru</h2><button class="ghost" data-act="dibaca">Tandai Dibaca</button></div>
    ${notif().map(n => `<div class="nt ${n.id > seen ? '' : 'old'}"><div><h3>${esc(n.judul)}</h3><small>${esc(n.sub)}</small></div><span class="tag">${n.tag}</span></div>`).join('') || '<p class="m">Belum ada notifikasi.</p>'}</div>`;
}

function rRekap() {
  const bl = [...new Set(S.laporan.map(b => b.tanggal.slice(0, 7)))].sort().reverse();
  if (!bl.includes(per)) per = bl[0] || new Date().toISOString().slice(0, 7);
  const L = S.laporan.filter(b => b.tanggal.startsWith(per));
  const off = new Date(per + '-01T00:00').getDay();
  const w = Array.from({length: 6}, () => [0, 0]);
  L.forEach(b => w[Math.ceil((+b.tanggal.slice(8) + off) / 7) - 1][b.status == 'Hilang' ? 0 : 1]++);
  const mx = Math.max(1, ...w.flat());
  $('#v-rekap').innerHTML = `<label class="per" style="display:block;margin-bottom:20px">Periode Waktu: <select id="per">${(bl.length ? bl : [per]).map(p => `<option ${p == per ? 'selected' : ''}>${p}</option>`).join('')}</select></label>
    <div class="stats">${[['⚠️', 'r', L.filter(b => b.status == 'Hilang').length, 'Barang Hilang Ditambahkan'], ['💡', 'g', L.filter(b => b.status == 'Ditemukan').length, 'Barang Ditemukan Ditambahkan'], ['🤝', 'b', L.filter(b => b.progres == 'Dikembalikan').length, 'Selesai Dikembalikan']].map(stat).join('')}</div>
    <div class="box"><h3 style="margin-top:0">Statistik Mingguan (Merah: Hilang | Hijau: Ditemukan)</h3><div class="chart">
    ${w.map((x, i) => `<div class="wk"><div class="bars"><i class="r" style="height:${x[0] / mx * 100}%"></i><i class="g" style="height:${x[1] / mx * 100}%"></i></div><small>Minggu ${i + 1}</small></div>`).join('')}</div><div></div></div>`;
  $('#per').onchange = e => { per = e.target.value; rRekap(); };
}

function rAdm() {
  const k = S.klaim;
  if (!k.length) { $('#v-admklaim').innerHTML = '<div class="box"><h3 style="margin:0">Tidak ada klaim yang menunggu verifikasi.</h3></div>'; return; }
  ks = Math.min(ks, k.length - 1);
  const c = k[ks];
  $('#v-admklaim').innerHTML = `<div class="two a"><div class="box"><h2>Daftar Klaim (${k.length})</h2>
    ${k.map((x, i) => `<div class="item ${i == ks ? 'sel' : ''}" data-act="kpilih" data-id="${i}"><b>${esc(x.barang)}</b><br><small>Oleh: ${esc(x.nama)}</small></div>`).join('')}</div>
    <div class="box"><h2>Verifikasi Klaim</h2><div class="pair"><div class="sub"><b>Ciri Asli</b><p>${esc(c.ciri)}</p></div><div class="sub"><b>Bukti Pengklaim</b><p>${esc(c.bukti)}</p></div></div>
    <small>NIM/NIP: ${esc(c.nim)} · Kontak: ${esc(c.kontak)}</small>
    <label class="ck"><input type="checkbox" class="vk"> KTM/KTP Sesuai</label><label class="ck"><input type="checkbox" class="vk"> Bukti Kepemilikan Valid</label>
    <div class="row2"><button class="btn" id="sj" data-act="setuju" data-id="${c.id}" disabled>Setujui &amp; Kembalikan</button><button class="btn tolak" data-act="tolak" data-id="${c.id}">Tolak</button></div></div></div>`;
  $$('.vk').forEach(x => x.onchange = () => $('#sj').disabled = !$$('.vk').every(y => y.checked));
}

function rKat() {
  const q = $('#qk').value.toLowerCase();
  $('#l-kat').innerHTML = S.kategori.filter(k => k.nama.toLowerCase().includes(q)).map(k =>
    `<div class="item row"><b>${esc(k.nama)}</b><span><button class="btn s" data-act="kubah" data-id="${k.id}">Ubah</button> <button class="btn s d" data-act="khapus" data-id="${k.id}">Hapus</button></span></div>`).join('') || '<p class="m">Kategori tidak ditemukan.</p>';
}

document.addEventListener('click', async e => {
  const g = e.target.closest('[data-go]');
  if (g) { go(g.dataset.go); return; }
  const a = e.target.closest('[data-act]');
  if (!a) { const c = e.target.closest('.card'); if (c) { cur = +c.dataset.id; go('detail'); } return; }
  const act = a.dataset.act, id = a.dataset.id;
  if (act == 'chip') { chip = id; $$('.chip').forEach(c => c.classList.toggle('on', c.dataset.id == id)); rBeranda(); }
  else if (act == 'jenis') { jenis = id; rBuat(); }
  else if (act == 'klaim') { $('#kl-nama').textContent = S.laporan.find(b => b.id == cur).nama; $('#err2').textContent = ''; go('klaim'); }
  else if (act == 'simpan') aksi('status', {id, progres: $('#ps').value});
  else if (act == 'hapus') { if (confirm('Hapus laporan ini beserta klaimnya?')) { await aksi('hapus', {id}); go('beranda'); } }
  else if (act == 'dibaca') { setSeen(Math.max(0, ...notif().map(n => n.id))); draw(); }
  else if (act == 'kpilih') { ks = +id; rAdm(); }
  else if (act == 'setuju' || act == 'tolak') aksi('verifikasi', {id, aksi: act});
  else if (act == 'ktambah') { const n = prompt('Nama kategori baru:'); if (n) aksi('kat_tambah', {nama: n}); }
  else if (act == 'kubah') { const n = prompt('Nama kategori:', S.kategori.find(k => k.id == id).nama); if (n) aksi('kat_ubah', {id, nama: n}); }
  else if (act == 'khapus') { if (confirm('Hapus kategori ini?')) aksi('kat_hapus', {id}); }
});

$('#q1').oninput = rBeranda;
$('#q2').oninput = $('#fk').onchange = $('#fjenis').onchange = $('#fprg').onchange = rCari;
$('#qk').oninput = rKat;
$('#kembali').onclick = () => go(prev == view || prev == 'buat' ? 'beranda' : prev);

$('#fb').onsubmit = async e => {
  e.preventDefault();
  const f = new FormData(e.target); f.append('status', jenis);
  const r = await api('tambah', f);
  if (!r.ok) { $('#err').textContent = pesan(r); return; }
  e.target.reset(); $('#err').textContent = ''; $('#ftgl').value = '';
  await load(); cur = r.j.id; go('detail');
};
$('#fk2').onsubmit = async e => {
  e.preventDefault();
  const f = new FormData(e.target); f.append('barang_id', cur);
  const r = await api('klaim', f);
  if (!r.ok) { $('#err2').textContent = pesan(r); return; }
  e.target.reset(); alert('Klaim terkirim. Admin akan memverifikasi bukti kamu.');
  await load(); go('detail');
};
$('#btnadm').onclick = async () => {
  if (S.admin) { await api('logout', new FormData()); await load(); go('beranda'); }
  else { $('#err3').textContent = ''; go('login'); }
};
$('#fl').onsubmit = async e => {
  e.preventDefault();
  const r = await api('login', new FormData(e.target));
  if (!r.ok) { $('#err3').textContent = pesan(r); return; }
  e.target.reset(); await load(); go('admklaim');
};

go('beranda');
load();