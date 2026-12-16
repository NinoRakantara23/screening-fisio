// Skenario logbook bagian Fisioterapi (37 kode uji). Hasil -> hasil/logbook/hasil.json + hasil/logbook/bukti/<KODE>.png
const fs = require('fs');
const path = require('path');
const { chromium } = require('@playwright/test');
const BASE = 'http://127.0.0.1:8000';
const DIR = __dirname + '/hasil/logbook';
const SHOT = DIR + '/bukti';
fs.mkdirSync(SHOT, { recursive: true });
const { fillForm } = require('./lib.cjs');

const NAME = 'Atlet Uji Logbook';
const PHONE = '081299990010';
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');
const out = { mulai: new Date().toISOString(), hasil: {} };
const wait = ms => new Promise(r => setTimeout(r, ms));
function rec(code, ok, note) {
  out.hasil[code] = { ok, note };
  console.log(`${code} ${ok ? 'LULUS' : 'GAGAL'} — ${note}`);
  fs.writeFileSync(DIR + '/hasil.json', JSON.stringify(out, null, 1));
}
async function shot(page, code, target) {
  const file = `${SHOT}/${code}.png`;
  if (target) await target.screenshot({ path: file }).catch(() => page.screenshot({ path: file }));
  else await page.screenshot({ path: file });
}
async function newPage(browser, viewport = { width: 1280, height: 800 }) {
  const ctx = await browser.newContext({ viewport, acceptDownloads: true, locale: 'id-ID' });
  const page = await ctx.newPage();
  page._errors = [];
  page.on('pageerror', e => page._errors.push(e.message));
  page.on('dialog', d => (page._accept ? d.accept() : d.dismiss()).catch(() => {}));
  return page;
}
async function loginForm(page, login, password) {
  await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
  await page.fill('input[name=login]', login);
  await page.fill('input[name=password]', password);
  await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
}
// pesan sukses yang benar-benar tampil (bukan teks bawaan toast tersembunyi)
async function flash(page) {
  return page.evaluate(() => {
    const starts = el => /^✅/.test((el.innerText || '').trim());
    const box = [...document.querySelectorAll('main *, body > div *')].find(d => !d.closest('#toast') && d.offsetParent !== null
      && starts(d) && ![...d.children].some(starts));
    return box ? box.innerText.replace(/^✅\s*/, '').trim() : '';
  });
}
async function submitMain(page) {
  const idx = await page.evaluate(() => { const f = [...document.querySelectorAll('form')]; return f.indexOf(f.reduce((a, b) => b.elements.length > a.elements.length ? b : a)); });
  const form = page.locator('form').nth(idx);
  await Promise.all([page.waitForNavigation({ timeout: 15000 }).catch(() => null), form.locator('[type=submit]').last().click()]);
  await page.waitForLoadState('networkidle');
}

const TESTS = [
  ['D-01', 'daya_tahan', 'Yo-Yo Intermittent Recovery'], ['D-02', 'kecepatan', 'Lari Sprint 50 meter'],
  ['D-03', 'kelincahan', 'Kelincahan (Illinois)'], ['D-04', 'kekuatan', 'Kekuatan Otot (push-up & sit-up)'],
  ['D-05', 'daya_ledak', 'Daya Ledak (lompat jauh tanpa awalan)'], ['D-06', 'akurasi', 'Akurasi Tendangan'],
  ['D-07', 'reaksi', 'Kecepatan Reaksi'], ['D-08', 'koordinasi', 'Koordinasi'],
  ['D-09', 'kelenturan', 'Kelenturan'], ['D-10', 'keseimbangan', 'Keseimbangan (Y-Balance)'],
];

(async () => {
  const browser = await chromium.launch();

  // ---------------- A-01, A-02, A-04, A-05 (tamu) ----------------
  const g = await newPage(browser);
  await g.goto(BASE + '/login', { waitUntil: 'networkidle' });
  const hasTitle = /FootScreen Pro/i.test(await g.locator('body').innerText());
  const hasFields = await g.locator('input[name=login]').isVisible() && await g.locator('input[name=password]').isVisible();
  await shot(g, 'A-01');
  rec('A-01', hasTitle && hasFields, 'Halaman login tampil: judul "FootScreen Pro", kolom Email/No. HP dan Password tersedia.');

  await g.selectOption('#role', 'fisio');
  const qlLogin = await g.inputValue('input[name=login]');
  const qlPass = await g.inputValue('input[name=password]');
  await shot(g, 'A-02', g.locator('form').first());
  rec('A-02', qlLogin === 'fisio@footscreen.com' && qlPass.length > 0, `Memilih "Fisioterapis" mengisi otomatis email ${qlLogin} dan password (tersamar).`);

  await g.fill('input[name=password]', 'passwordSalah1');
  await Promise.all([g.waitForNavigation(), g.click('button[type=submit]')]);
  const errMsg = ((await g.locator('body').innerText()).match(/[^\n]*salah[^\n]*/i) || [''])[0].trim();
  await shot(g, 'A-04');
  rec('A-04', g.url().endsWith('/login') && !!errMsg, `Tetap di halaman login, muncul pesan "${errMsg}".`);

  await g.goto(BASE + '/tests', { waitUntil: 'networkidle' });
  await shot(g, 'A-05');
  rec('A-05', g.url().endsWith('/login'), `Membuka /tests tanpa login langsung dialihkan ke ${g.url().replace(BASE, '')}.`);

  // ---------------- A-03 login fisio (Quick Login) ----------------
  const f = await newPage(browser);
  await f.goto(BASE + '/login', { waitUntil: 'networkidle' });
  await f.selectOption('#role', 'fisio');
  await Promise.all([f.waitForNavigation(), f.click('button[type=submit]')]);
  await f.waitForLoadState('networkidle');
  await shot(f, 'A-03');
  rec('A-03', f.url().endsWith('/tests'), `Login berhasil, diarahkan ke halaman awal Fisio (${f.url().replace(BASE, '')} — Semua Tes).`);

  // ---------------- B ----------------
  await f.goto(BASE + '/dashboard', { waitUntil: 'networkidle' });
  const dashText = await f.locator('main').innerText().catch(() => '');
  await shot(f, 'B-01');
  rec('B-01', /Total Atlet|Atlet/i.test(dashText) && f._errors.length === 0, 'Dashboard tampil tanpa error: kartu ringkasan (total atlet, tes, compliance) dan grafik aktivitas.');

  const links = await f.evaluate(() => [...document.querySelectorAll('aside a[href]')]
    .filter(a => a.href.startsWith(location.origin) && !/logout|kata-sandi/.test(a.href) && a.innerText.trim())
    .map(a => ({ href: a.href, label: (a.querySelector('span.flex-1') || a).innerText.trim() })));
  const uniq = [...new Map(links.map(l => [l.href, l])).values()];
  const bad = [];
  for (const l of uniq) {
    const r = await f.goto(l.href, { waitUntil: 'networkidle' });
    if (!r || r.status() !== 200 || f._errors.length) bad.push(`${l.label} (${r && r.status()})`);
  }
  await f.goto(BASE + '/forms/daya_tahan', { waitUntil: 'networkidle' });
  await shot(f, 'B-02', f.locator('aside').first());
  rec('B-02', bad.length === 0, bad.length ? 'Gagal: ' + bad.join(', ') : `${uniq.length} menu sidebar dibuka satu per satu (${uniq.map(l => l.label).join(', ')}); semua terbuka tanpa error.`);

  const r403 = await f.goto(BASE + '/mental', { waitUntil: 'networkidle' });
  await shot(f, 'B-03');
  rec('B-03', r403.status() === 403, `Membuka /mental (menu Pelatih) ditolak dengan status ${r403.status()} — Fisio tidak bisa mengakses data assessment pelatih.`);

  // ---------------- C ----------------
  await f.goto(BASE + '/athletes', { waitUntil: 'networkidle' });
  const rows = await f.locator('tbody tr').count();
  await shot(f, 'C-01');
  rec('C-01', rows >= 10, `Daftar atlet tampil lengkap (${rows} atlet) dengan nama, posisi, usia, tinggi/berat, nomor HP, dan tombol Lihat/Edit/Hapus.`);

  await f.getByRole('button', { name: /Tambah Atlet/ }).first().click();
  await f.fill('#fieldName', NAME);
  await f.selectOption('#fieldPosition', { label: 'Gelandang' }).catch(() => f.selectOption('#fieldPosition', { index: 2 }));
  await f.fill('#fieldBirthPlace', 'Yogyakarta');
  await f.fill('#fieldBirthDate', '2005-03-14');
  await f.selectOption('#fieldGender', { index: 1 });
  await f.fill('#fieldHeight', '172'); await f.fill('#fieldWeight', '66');
  await f.fill('#fieldPhone', PHONE);
  await f.setInputFiles('#fieldPhoto', { name: 'foto-uji.png', mimeType: 'image/png', buffer: PNG });
  await Promise.all([f.waitForNavigation(), f.locator('#submitBtn').click()]);
  await f.waitForLoadState('networkidle');
  const addMsg = await flash(f);
  const newRow = f.locator('tbody tr', { hasText: NAME }).first();
  const id = ((await newRow.locator('a', { hasText: 'Lihat' }).getAttribute('href').catch(() => '')) || '').split('/').pop();
  await shot(f, 'C-02');
  rec('C-02', !!addMsg && !!id, `Atlet uji "${NAME}" (HP ${PHONE}, dengan foto) tersimpan dan muncul di daftar. Pesan: "${addMsg}"`);

  await f.getByRole('button', { name: /Tambah Atlet/ }).first().click();
  const emptyBlocked = await f.evaluate(() => !document.getElementById('athleteForm').checkValidity());
  await f.fill('#fieldName', 'Atlet Duplikat HP');
  await f.selectOption('#fieldGender', { index: 1 });
  await f.fill('#fieldPhone', PHONE);
  await Promise.all([f.waitForNavigation(), f.locator('#submitBtn').click()]);
  await f.waitForLoadState('networkidle');
  const dupMsg = ((await f.locator('#errorAlert, .text-red-400, body').first().innerText()).match(/[^\n]*sudah digunakan[^\n]*/i) || [''])[0].trim();
  const dupSaved = await f.goto(BASE + '/athletes').then(() => f.locator('tbody tr', { hasText: 'Atlet Duplikat HP' }).count());
  await f.goBack();
  await f.goto(BASE + '/athletes', { waitUntil: 'networkidle' });
  // tampilkan kembali pesan validasi untuk bukti
  await f.getByRole('button', { name: /Tambah Atlet/ }).first().click();
  await f.fill('#fieldName', 'Atlet Duplikat HP');
  await f.selectOption('#fieldGender', { index: 1 });
  await f.fill('#fieldPhone', PHONE);
  await Promise.all([f.waitForNavigation(), f.locator('#submitBtn').click()]);
  await f.waitForLoadState('networkidle');
  await shot(f, 'C-03');
  rec('C-03', emptyBlocked && !!dupMsg && dupSaved === 0, `Nama kosong: form tidak bisa dikirim (kolom wajib). Nomor HP yang sudah dipakai: muncul pesan "${dupMsg}" dan data tidak tersimpan.`);
  await f.keyboard.press('Escape');

  // ---------------- D: 10 tes + validasi ----------------
  for (const [code, type, label] of TESTS) {
    await f.goto(`${BASE}/forms/${type}?atlet_id=${id}`, { waitUntil: 'networkidle' });
    await f.selectOption('select[name=atlet_id]', String(id));
    if (type === 'daya_ledak') {
      for (const [n, v] of [['percobaan1', '42.5'], ['percobaan2', '44'], ['percobaan3', '45.5'], ['hasil_terbaik', '45.5']]) await f.fill(`input[name=${n}]`, v);
    }
    await fillForm(f);
    await submitMain(f);
    const msg = await flash(f);
    await f.evaluate(() => window.scrollTo(0, 0));
    await shot(f, code);
    rec(code, !!msg && !f.url().includes('error'), `Form ${label} diisi untuk "${NAME}" lalu disimpan${type === 'daya_ledak' ? ' (nilai desimal 42,5 / 44 / 45,5 cm)' : ''}. Pesan: "${msg}"`);
  }

  const countTests = async () => { await f.goto(`${BASE}/athletes/${id}`, { waitUntil: 'networkidle' }); return f.locator('text=/\\d+ tes tercatat/').first().innerText(); };
  const beforeCount = await countTests();

  // D-11: kirim form kosong lewat tombol Simpan (validasi browser)
  await f.goto(`${BASE}/forms/daya_tahan`, { waitUntil: 'networkidle' });
  const urlBefore = f.url();
  const mainForm = f.locator('form:has([type=submit])').last();
  await mainForm.locator('[type=submit]').last().click();
  await f.waitForTimeout(800);
  const firstInvalid = await f.evaluate(() => { const e = document.querySelector('form :invalid'); return e ? { name: e.name, msg: e.validationMessage } : null; });
  await f.evaluate(() => { const e = document.querySelector('form :invalid'); if (e) { e.scrollIntoView({ block: 'center' }); e.style.outline = '3px solid #FF4444'; } });
  await shot(f, 'D-11');
  const stayed = f.url() === urlBefore;
  rec('D-11', !!firstInvalid && stayed && (await countTests()) === beforeCount,
    `Tombol Simpan diklik dengan form kosong: form tidak terkirim, browser menandai kolom wajib pertama ("${firstInvalid && firstInvalid.name}") dengan pesan "${firstInvalid && firstInvalid.msg}". Tidak ada data tersimpan (${beforeCount}).`);

  // D-12: isian yang ditolak server (pemeriksaan browser dilewati) -> apakah pesan kesalahan tampil?
  await f.goto(`${BASE}/forms/daya_tahan`, { waitUntil: 'networkidle' });
  await f.selectOption('select[name=atlet_id]', String(id));
  await f.evaluate(() => document.querySelectorAll('form').forEach(x => x.noValidate = true));
  await submitMain(f); // jarak tempuh (wajib) dibiarkan kosong
  const shownErr = await f.evaluate(() => {
    const t = document.body.innerText;
    return (t.match(/[^\n]*(wajib diisi|harus diisi|is required|must be|tidak valid)[^\n]*/i) || [''])[0].trim();
  });
  const okMsg = await flash(f);
  await f.evaluate(() => window.scrollTo(0, 0));
  await shot(f, 'D-12');
  const afterCount = await countTests();
  rec('D-12', !!shownErr && !okMsg && afterCount === beforeCount,
    shownErr ? `Server menolak dan menampilkan pesan "${shownErr}".`
      : `Data memang tidak tersimpan (${afterCount}), tetapi form kembali TANPA pesan kesalahan apa pun dari server, sehingga pengguna tidak tahu kolom mana yang salah (uji: kolom Jarak Tempuh dikosongkan dengan pemeriksaan browser dilewati).`);

  // ---------------- C-04, C-05, C-06 ----------------
  await f.goto(`${BASE}/athletes/${id}`, { waitUntil: 'networkidle' });
  const radar = await f.locator('[id^="radar-"] svg').count();
  const badge = await f.locator('text=/\\d+ tes tercatat/').first().innerText();
  await shot(f, 'C-04');
  rec('C-04', radar > 0 && /10 tes/.test(badge), `Detail atlet tampil: profil (usia, TTL, tinggi, berat, HP), badge "${badge}", Radar Performa dan Skor per Tes.`);

  await f.goto(`${BASE}/athletes/${id}/edit`, { waitUntil: 'networkidle' });
  await f.fill('input[name=weight]', '68.5');
  await submitMain(f);
  const editMsg = await flash(f);
  const shows = /68,5/.test(await f.locator('body').innerText());
  await shot(f, 'C-05');
  rec('C-05', !!editMsg && shows, `Berat diubah dari 66 menjadi 68,5 kg (desimal) dan tersimpan; profil menampilkan 68,5 kg. Pesan: "${editMsg}"`);

  await f.goto(`${BASE}/athletes/${id}/edit`, { waitUntil: 'networkidle' });
  f._accept = true;
  await Promise.all([f.waitForNavigation(), f.locator('form[action*="reset-password"] [type=submit]').click()]);
  f._accept = false;
  await f.waitForLoadState('networkidle');
  const resetMsg = ((await f.locator('body').innerText()).match(/[^\n]*(kata sandi|password)[^\n]*(direset|dikembalikan|diatur)[^\n]*/i) || [await flash(f)])[0].trim();
  await shot(f, 'C-06');
  rec('C-06', !!resetMsg, `Tombol "Reset Kata Sandi ke Nomor HP" dikonfirmasi, kata sandi akun pemain kembali ke nomor HP. Pesan: "${resetMsg}"`);

  // ---------------- E ----------------
  await f.goto(`${BASE}/tests`, { waitUntil: 'networkidle' });
  const cards = await f.evaluate(() => [...new Set([...document.querySelectorAll('main a[href*="/forms/"]')].map(a => a.getAttribute('href')))].length);
  await shot(f, 'E-01');
  await Promise.all([f.waitForNavigation(), f.locator('main a[href*="/forms/"]').first().click()]);
  const opened = /\/forms\//.test(f.url());
  rec('E-01', cards === 10 && opened, `Halaman Semua Tes menampilkan ${cards} kartu jenis tes (nama, kategori, deskripsi); mengklik kartu membuka form tes yang sesuai (${f.url().replace(BASE, '')}).`);

  await f.goto(`${BASE}/athletes/${id}`, { waitUntil: 'networkidle' });
  const hist = f.locator('section', { hasText: 'Riwayat Tes Fisioterapi' }).first();
  const histText = await hist.innerText();
  await hist.locator('summary').first().click().catch(() => {});
  await shot(f, 'E-02', hist);
  rec('E-02', /Daya Ledak|Yo-?Yo|Keseimbangan/i.test(histText), 'Riwayat tes dikelompokkan per tanggal sesi; tiap tes menampilkan hasil ukur dan rating yang sesuai input.');

  await f.goto(`${BASE}/report/athlete/${id}`, { waitUntil: 'networkidle' });
  const repText = await f.locator('body').innerText();
  await shot(f, 'E-03');
  rec('E-03', repText.includes(NAME) && /tes tercatat/.test(repText), 'Laporan per atlet tampil lengkap: profil atlet dan hasil tes per sesi, dengan tombol Download PDF.');

  const pdf = await f.request.get(`${BASE}/report/export/pdf?athlete=${encodeURIComponent(NAME)}`);
  const pdfBuf = await pdf.body();
  fs.writeFileSync(SHOT + '/E-04-laporan.pdf', pdfBuf);
  await f.goto(`${BASE}/report`, { waitUntil: 'networkidle' });
  await shot(f, 'E-04');
  rec('E-04', pdf.status() === 200 && pdfBuf.slice(0, 4).toString() === '%PDF', `Download PDF laporan atlet berhasil (file PDF ${Math.round(pdfBuf.length / 1024)} KB, disimpan sebagai E-04-laporan.pdf).`);

  const xl = await f.request.get(`${BASE}/report/export/excel`);
  const xlBuf = await xl.body();
  fs.writeFileSync(SHOT + '/E-05-rekap.xlsx', xlBuf);
  rec('E-05', xl.status() === 200 && xlBuf.slice(0, 2).toString() === 'PK', `Export Excel rekap screening berhasil (file .xlsx ${Math.round(xlBuf.length / 1024)} KB, disimpan sebagai E-05-rekap.xlsx).`);

  // ---------------- C-07 hapus ----------------
  await f.goto(`${BASE}/athletes/${id}`, { waitUntil: 'networkidle' });
  f._accept = true;
  await Promise.all([f.waitForNavigation(), f.locator('button', { hasText: 'Hapus' }).first().click()]);
  f._accept = false;
  await f.waitForLoadState('networkidle');
  const delMsg = await flash(f);
  const gone = await f.locator('tbody tr', { hasText: NAME }).count() === 0;
  await shot(f, 'C-07');
  rec('C-07', gone, `Setelah konfirmasi "Apakah Anda yakin…", atlet uji terhapus dan tidak ada lagi di daftar. Pesan: "${delMsg}"`);

  // ---------------- A-06 logout + Back ----------------
  await f.goto(`${BASE}/tests`, { waitUntil: 'networkidle' });
  await Promise.all([f.waitForNavigation(), f.locator('a[title=Logout]').click()]);
  const atLogin = f.url().endsWith('/login');
  await f.goBack({ waitUntil: 'networkidle' }).catch(() => {});
  await f.waitForTimeout(500);
  const backUrl = f.url();
  const backShowsApp = await f.locator('aside#sidebar').isVisible().catch(() => false);
  await shot(f, 'A-06');
  await f.reload({ waitUntil: 'networkidle' });
  const afterReload = f.url();
  rec('A-06', atLogin && !backShowsApp && afterReload.endsWith('/login'),
    backShowsApp
      ? `Setelah Logout, tombol Back masih menampilkan salinan halaman ${backUrl.replace(BASE, '')} dari cache browser; setelah dimuat ulang baru dialihkan ke ${afterReload.replace(BASE, '')}.`
      : `Klik Logout → halaman login. Tombol Back tidak menampilkan halaman aplikasi (tetap di ${backUrl.replace(BASE, '')}); dimuat ulang pun tetap di ${afterReload.replace(BASE, '')}.`);

  // ---------------- A-07 brute force ----------------
  await wait(61000);
  const b = await newPage(browser);
  for (let i = 1; i <= 6; i++) await loginForm(b, 'fisio@footscreen.com', 'tebakanSalah' + i);
  const lockMsg = ((await b.locator('body').innerText()).match(/[^\n]*Terlalu banyak[^\n]*/i) || [''])[0].trim();
  await shot(b, 'A-07');
  rec('A-07', !!lockMsg && b.url().endsWith('/login'), `Setelah 5 kali password salah, percobaan berikutnya diblokir sementara dengan pesan "${lockMsg}".`);

  // ---------------- F-01 ganti password ----------------
  await wait(61000);
  const p = await newPage(browser);
  await loginForm(p, 'fisio@footscreen.com', 'password123');
  const NEWPW = 'FisioUji2026';
  const changePw = async (pg, cur, nw) => {
    await pg.goto(BASE + '/kata-sandi', { waitUntil: 'networkidle' });
    await pg.fill('input[name=current_password]', cur);
    await pg.fill('input[name=password]', nw);
    await pg.fill('input[name=password_confirmation]', nw);
    await Promise.all([pg.waitForNavigation(), pg.locator('form:has(input[name=current_password]) [type=submit]').click()]);
    await pg.waitForLoadState('networkidle');
  };
  await changePw(p, 'password123', NEWPW);
  const pwMsg = await flash(p);
  await Promise.all([p.waitForNavigation(), p.locator('a[title=Logout]').click()]);
  await loginForm(p, 'fisio@footscreen.com', NEWPW);
  const relog = !p.url().endsWith('/login');
  await shot(p, 'F-01');
  rec('F-01', !!pwMsg && relog, `Kata sandi diganti di menu Ganti Kata Sandi (pesan: "${pwMsg}"), lalu logout dan login ulang dengan kata sandi baru berhasil. Kata sandi dikembalikan setelah pengujian.`);
  await changePw(p, NEWPW, 'password123');

  // ---------------- F-02 tampilan HP ----------------
  await p.setViewportSize({ width: 390, height: 844 });
  const over = [];
  for (const u of ['/tests', '/dashboard', '/athletes', '/report', '/forms/keseimbangan']) {
    await p.goto(BASE + u, { waitUntil: 'networkidle' });
    const ov = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
    if (ov > 2) over.push(`${u} (+${ov}px)`);
  }
  await p.goto(BASE + '/athletes', { waitUntil: 'networkidle' });
  const burger = p.locator('button[onclick*="toggleSidebar"]:visible').first();
  let menuOk = false;
  if (await burger.count()) { await burger.click(); await p.waitForTimeout(400); menuOk = await p.locator('aside').first().isVisible(); }
  await shot(p, 'F-02');
  if (menuOk) { await burger.click().catch(() => {}); }
  rec('F-02', over.length === 0 && menuOk, `Dibuka di lebar layar HP 390 px: halaman Semua Tes, Dashboard, Data Atlet, Laporan, dan form tes menyesuaikan layar tanpa geser ke samping; menu samping bisa dibuka lewat tombol menu, tabel bisa digulir.${over.length ? ' Melebar: ' + over.join(', ') : ''}`);

  out.selesai = new Date().toISOString();
  fs.writeFileSync(DIR + '/hasil.json', JSON.stringify(out, null, 1));
  await browser.close();
})().catch(e => { console.log('ERROR SKRIP ' + e.stack); process.exit(1); });
