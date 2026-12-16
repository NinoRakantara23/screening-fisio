// FASE 3: portal pemain, wajib ganti sandi, eskalasi hak akses, brute force login.
const { chromium, BASE, OUT, rec, login, status, summary } = require('./lib.cjs');
const PHONE = '081299990002';

(async () => {
  const browser = await chromium.launch();

  // ---------- akun pemain baru (login pakai nomor HP, sandi awal = nomor HP) ----------
  const n = await login(browser, PHONE, PHONE);
  rec('Pemain', 'Akun pemain baru bisa login dengan nomor HP', !n.url().includes('/login'), n.url().replace(BASE, ''));
  rec('Keamanan', 'Pemain baru langsung diarahkan ke halaman ganti kata sandi', n.url().endsWith('/kata-sandi'));
  const blocked = await status(n, '/pemain');
  rec('Keamanan', 'Sebelum ganti sandi, portal pemain belum bisa dibuka', blocked.code === 302 && blocked.location.endsWith('/kata-sandi'), `status ${blocked.code} → ${blocked.location.replace(BASE, '')}`);

  const tryPw = async (pw) => {
    await n.goto(BASE + '/kata-sandi', { waitUntil: 'networkidle' });
    await n.fill('input[name=current_password]', PHONE);
    await n.fill('input[name=password]', pw);
    await n.fill('input[name=password_confirmation]', pw);
    const form = n.locator('form:has(input[name=current_password])');
    const invalid = await form.evaluate(f => !f.checkValidity());
    if (invalid) return BASE + '/kata-sandi (ditolak browser)';
    await Promise.all([n.waitForNavigation({ timeout: 15000 }), form.locator('[type=submit]').click()]);
    const err = await n.locator('body').innerText();
    if (n.url().endsWith('/kata-sandi')) console.log(`   sandi "${pw}" ditolak: ` + (err.match(/[^\n]*(harus|minimal|berbeda|tidak boleh|must|different)[^\n]*/i)?.[0] || '?'));
    return n.url();
  };
  const weak = [];
  for (const pw of ['12345678', 'abcdefgh', PHONE, 'abc12']) {
    const url = await tryPw(pw);
    if (!url.includes('/kata-sandi')) weak.push(pw); // "(ditolak browser)" juga berarti ditolak
  }
  rec('Keamanan', 'Kata sandi lemah ditolak (hanya angka, hanya huruf, sama dengan nomor HP, < 8 karakter)', weak.length === 0, 'diterima: ' + weak.join(', '));
  const okUrl = await tryPw('RahasiaBaru123');
  rec('Pemain', 'Ganti kata sandi dengan sandi kuat berhasil, lalu masuk portal', !okUrl.endsWith('/kata-sandi'), okUrl.replace(BASE, ''));

  // data milik sendiri saja
  const pages = ['/pemain', '/pemain/hasil-fisioterapi', '/pemain/assessment-mental', '/pemain/assessment-taktik', '/pemain/profil'];
  const leak = [];
  for (const u of pages) {
    await n.goto(BASE + u, { waitUntil: 'networkidle' });
    const t = await n.locator('main, body').first().innerText();
    for (const other of ['Ahmad Rizki', 'Budi Santoso', 'Fajar Nugroho', 'Jihan Aulia']) if (t.includes(other)) leak.push(`${u} memuat ${other}`);
  }
  rec('Keamanan', 'Pemain hanya melihat datanya sendiri (tidak ada nama atlet lain di portalnya)', leak.length === 0, leak.join(', '));
  await n.goto(BASE + '/pemain/hasil-fisioterapi', { waitUntil: 'networkidle' });
  const own = await n.locator('body').innerText();
  rec('Pemain', 'Hasil fisioterapi pemain baru tampil (10 tes dari fisio)', /Daya Ledak|Lompat|Vertical|Keseimbangan|Yo-?Yo/i.test(own));
  rec('Keamanan', 'XSS: nama/catatan berisi kode tidak dijalankan di portal pemain', !n._errors.some(e => e.startsWith('DIALOG')), n._errors.join(' / '));

  // eskalasi hak akses lewat form profil
  await n.goto(BASE + '/pemain/profil', { waitUntil: 'networkidle' });
  const token = await n.locator('meta[name=csrf-token]').getAttribute('content');
  await n.request.post(BASE + '/pemain/profil', {
    form: { _token: token, _method: 'PUT', phone: PHONE, height: '176', weight: '69', role: 'admin', atlet_id: '1', name: 'Diretas', email: 'hacker@x.test', wajib_ganti_sandi: '0' },
  });
  const after = await status(n, '/dashboard');
  const athletesPage = await status(n, '/athletes/1');
  rec('Keamanan', 'Pemain tidak bisa menjadikan dirinya admin / pindah ke data atlet lain lewat form profil', after.code !== 200 && athletesPage.code !== 200, `dashboard=${after.code}, athletes/1=${athletesPage.code}`);
  await n.goto(BASE + '/pemain/profil', { waitUntil: 'networkidle' });
  rec('Pemain', 'Perubahan profil sah (tinggi/berat) tersimpan', (await n.locator('body').innerText()).includes('176'));
  const pdf = await n.request.get(BASE + '/pemain/laporan-pdf');
  rec('Pemain', 'Download laporan PDF pribadi', pdf.status() === 200 && (await pdf.body()).slice(0, 4).toString() === '%PDF');

  // pemain demo lama
  const d = await login(browser, 'pemain@footscreen.com', 'password123');
  await d.goto(BASE + '/pemain/hasil-fisioterapi', { waitUntil: 'networkidle' });
  const dt = await d.locator('body').innerText();
  rec('Keamanan', 'Pemain demo tidak melihat data atlet uji yang baru dibuat', !dt.includes('Uji XSS'));

  // ---------- brute force ----------
  await new Promise(r => setTimeout(r, 61000)); // kosongkan jatah login menit ini
  const ctx = await browser.newContext();
  const b = await ctx.newPage();
  const codes = [];
  for (let i = 1; i <= 7; i++) {
    await b.goto(BASE + '/login');
    await b.fill('input[name=login]', 'fisio@footscreen.com');
    await b.fill('input[name=password]', 'tebakan-salah-' + i);
    const [resp] = await Promise.all([b.waitForResponse(r => r.url().endsWith('/login') && r.request().method() === 'POST'), b.click('button[type=submit]')]);
    codes.push(resp.status());
  }
  await b.waitForLoadState('networkidle');
  const msg = await b.locator('body').innerText();
  // sejak perbaikan, saat diblokir server mengalihkan kembali ke /login dengan pesan "Terlalu banyak percobaan"
  rec('Keamanan', 'Tebak kata sandi berulang diblokir setelah 5 kali percobaan', /Terlalu banyak percobaan/i.test(msg) && b.url().endsWith('/login'), `status per percobaan: ${codes.join(',')}; pesan: ${(msg.match(/[^\n]*Terlalu banyak[^\n]*/i) || ['-'])[0]}`);
  await b.screenshot({ path: OUT + '/brute-force.png' });
  const right = await ctx.request.post(BASE + '/login', { form: { _token: await b.locator('input[name=_token]').getAttribute('value').catch(() => ''), login: 'fisio@footscreen.com', password: 'password123' }, maxRedirects: 0 });
  const masuk = await ctx.request.get(BASE + '/tests', { maxRedirects: 0 });
  rec('Keamanan', 'Selama diblokir, sandi yang benar pun ditolak (penyerang tidak bisa lolos)',
    right.status() === 302 && right.headers()['location'].endsWith('/login') && masuk.status() === 302,
    `login=${right.status()} ke ${right.headers()['location']}, akses /tests=${masuk.status()}`);
  rec('Halaman', 'Pesan blokir login mudah dipahami pengguna', /terlalu banyak|tunggu|coba lagi|too many/i.test(msg), msg.slice(0, 120).replace(/\s+/g, ' '));

  // pesan login salah tidak membocorkan apakah akun ada
  await new Promise(r => setTimeout(r, 61000));
  const e1 = await (await browser.newContext()).newPage();
  const msgFor = async (pg, l) => { await pg.goto(BASE + '/login'); await pg.fill('input[name=login]', l); await pg.fill('input[name=password]', 'salah-sekali-123'); await Promise.all([pg.waitForNavigation(), pg.click('button[type=submit]')]); return (await pg.locator('body').innerText()).match(/[^\n]*(salah|tidak|gagal|invalid)[^\n]*/i)?.[0] || ''; };
  const m1 = await msgFor(e1, 'fisio@footscreen.com');
  const m2 = await msgFor(e1, 'tidak.ada@footscreen.com');
  rec('Keamanan', 'Pesan login salah sama untuk akun yang ada & tidak ada (tidak membocorkan daftar akun)', m1 === m2, `"${m1}" vs "${m2}"`);

  await browser.close();
  summary();
})().catch(e => { console.log('ERROR SKRIP ' + e.stack); process.exit(1); });
