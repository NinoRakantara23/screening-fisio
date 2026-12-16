// FASE 1: jelajah semua halaman per peran (laptop + HP), matriks hak akses, akses tanpa login,
// CSRF, header keamanan, file sensitif.
const { chromium, BASE, OUT, rec, login, status, summary } = require('./lib.cjs');

const FORMS = ['daya_tahan', 'kecepatan', 'kelincahan', 'kekuatan', 'daya_ledak', 'akurasi', 'reaksi', 'koordinasi', 'kelenturan', 'keseimbangan'];
// [url, peran yang boleh] — admin selalu boleh (kecuali halaman pemain)
const PAGES = [
  ['/dashboard', ['fisio', 'pelatih']],
  ['/athletes', ['fisio', 'pelatih']],
  ['/athletes/1', ['fisio', 'pelatih']],
  ['/athletes/1/edit', ['fisio']],
  ['/tests', ['fisio']],
  ...FORMS.map(f => ['/forms/' + f, ['fisio']]),
  ['/report', ['fisio']],
  ['/report/athlete/1', ['fisio']],
  ['/report/export/pdf', ['fisio'], 'file'],
  ['/report/export/pdf?athlete=Ahmad%20Rizki', ['fisio'], 'file'],
  ['/report/export/excel', ['fisio'], 'file'],
  ['/mental', ['pelatih']],
  ['/mental/create', ['pelatih']],
  ['/mental/1', ['pelatih']],
  ['/mental/1/edit', ['pelatih']],
  ['/taktik', ['pelatih']],
  ['/taktik/create', ['pelatih']],
  ['/taktik/1', ['pelatih']],
  ['/taktik/1/edit', ['pelatih']],
  ['/reports', ['pelatih']],
  ['/reports/export/pdf', ['pelatih'], 'file'],
  ['/reports/export/excel', ['pelatih'], 'file'],
  ['/pemain', ['pemain']],
  ['/pemain/hasil-fisioterapi', ['pemain']],
  ['/pemain/assessment-mental', ['pemain']],
  ['/pemain/assessment-taktik', ['pemain']],
  ['/pemain/profil', ['pemain']],
  ['/pemain/laporan-pdf', ['pemain'], 'file'],
  ['/kata-sandi', ['fisio', 'pelatih', 'pemain']],
];
const ROLES = { fisio: 'fisio@footscreen.com', pelatih: 'pelatih@footscreen.com', admin: 'admin@footscreen.com', pemain: 'pemain@footscreen.com' };

(async () => {
  const browser = await chromium.launch();

  // ---- Tanpa login ----
  const anon = await (await browser.newContext()).newPage();
  let leaks = [];
  for (const [url] of PAGES) {
    const s = await status(anon, url);
    if (!(s.code === 302 && s.location.endsWith('/login'))) leaks.push(`${url} -> ${s.code}`);
  }
  rec('Keamanan', `Semua ${PAGES.length} halaman terlindungi tanpa login (dialihkan ke /login)`, leaks.length === 0, leaks.join(', '));

  // file sensitif lewat web
  const exposed = [];
  for (const p of ['/.env', '/../.env', '/storage/logs/laravel.log', '/composer.json', '/.git/config', '/vendor/autoload.php', '/database/database.sqlite', '/uploads/athletes/', '/build/']) {
    const r = await anon.request.get(BASE + p, { maxRedirects: 0 });
    const body = await r.text();
    if (r.status() === 200 && /APP_KEY|DB_PASSWORD|\[core\]|require|"require"|Index of|<\?php/i.test(body)) exposed.push(`${p} (${r.status()})`);
  }
  rec('Keamanan', 'File rahasia (.env, log, .git, composer.json, folder upload) tidak bisa diakses dari browser', exposed.length === 0, exposed.join(', '));

  // header & cookie
  const lr = await anon.request.get(BASE + '/login');
  const h = lr.headers();
  const cookies = await anon.context().cookies();
  const sess = cookies.find(c => /session/.test(c.name));
  rec('Keamanan', 'Cookie sesi HttpOnly + SameSite', !!sess && sess.httpOnly && sess.sameSite !== 'None', sess ? `httpOnly=${sess.httpOnly}, sameSite=${sess.sameSite}, secure=${sess.secure}` : 'cookie sesi tidak ditemukan');
  rec('Keamanan', 'Header anti-clickjacking (X-Frame-Options / CSP frame-ancestors)', !!(h['x-frame-options'] || /frame-ancestors/.test(h['content-security-policy'] || '')), `x-frame-options=${h['x-frame-options'] || '-'}`);
  rec('Keamanan', 'Header X-Content-Type-Options: nosniff', h['x-content-type-options'] === 'nosniff', h['x-content-type-options'] || '-');
  rec('Keamanan', 'Header server tidak membocorkan versi PHP', !h['x-powered-by'], h['x-powered-by'] || '-');

  // CSRF tanpa token
  const csrf = await anon.request.post(BASE + '/login', { form: { login: 'fisio@footscreen.com', password: 'password123' }, maxRedirects: 0 });
  rec('Keamanan', 'Login tanpa token CSRF ditolak (419)', csrf.status() === 419, 'status ' + csrf.status());

  // ---- Per peran ----
  for (const [role, email] of Object.entries(ROLES)) {
    const page = await login(browser, email, 'password123');
    rec('Login', `Login sebagai ${role}`, !page.url().includes('/login'), 'mendarat di ' + page.url().replace(BASE, ''));

    const denied = [], broken = [], overflow = [], jsErr = [];
    for (const [url, roles, kind] of PAGES) {
      const allowed = role === 'admin' ? !url.startsWith('/pemain') && url !== '/kata-sandi' || url === '/kata-sandi' : roles.includes(role);
      const s = await status(page, url);
      if (!allowed) {
        if (s.code === 200) denied.push(`${url} TERBUKA (200)`);
        continue;
      }
      if (kind === 'file') {
        const ok = s.code === 200 && /pdf|spreadsheet|excel|csv|octet/.test(s.type);
        if (!ok) broken.push(`${url} -> ${s.code} ${s.type}`);
        continue;
      }
      if (s.code !== 200) { broken.push(`${url} -> ${s.code}`); continue; }
      page._errors = [];
      await page.setViewportSize({ width: 1366, height: 900 });
      await page.goto(BASE + url, { waitUntil: 'networkidle' });
      const bad = await page.evaluate(() => [...document.images].filter(i => i.complete && i.naturalWidth === 0 && i.src).map(i => i.src));
      if (bad.length) broken.push(`${url} gambar rusak: ${bad.join(' ')}`);
      await page.setViewportSize({ width: 390, height: 844 });
      await page.waitForTimeout(150);
      const ov = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
      if (ov > 2) overflow.push(`${url} (+${ov}px)`);
      if (page._errors.length) jsErr.push(`${url}: ${page._errors.join(' / ')}`);
    }
    rec('Halaman', `${role}: semua halaman yang diizinkan terbuka normal (status 200, file PDF/Excel terunduh)`, broken.length === 0, broken.join('; '));
    rec('Halaman', `${role}: tidak ada error JavaScript di browser`, jsErr.length === 0, jsErr.join('; '));
    rec('Tampilan', `${role}: tidak ada halaman yang melebar ke samping di layar HP (390px)`, overflow.length === 0, overflow.join(', '));
    if (role !== 'admin') rec('Keamanan', `${role}: halaman peran lain tertutup (403/dialihkan)`, denied.length === 0, denied.join(', '));
    else rec('Keamanan', 'admin: tidak bisa membuka portal pemain', denied.length === 0, denied.join(', '));

    if (role === 'pelatih') {
      // data atlet via JSON untuk pelatih
      const j = await status(page, '/athletes/1', { headers: { Accept: 'application/json' }, body: true });
      let keys = [];
      try { keys = Object.keys(JSON.parse(j.body)); } catch {}
      rec('Keamanan', 'Data atlet via JSON tidak memuat data sensitif (password/token)', !/password|remember_token/.test(j.body), 'kolom: ' + keys.join(','));
      // CSRF untuk pengguna yang sudah login
      const csv = (await (await page.request.get(BASE + '/reports/export/excel')).body()).toString('utf8').split('\n');
      const row = (csv[2] || '').split(',');
      rec('Pelatih', 'Export CSV pelatih berisi nilai aspek (bukan kolom kosong)', /Kepercayaan Diri/.test(csv[1]) && row.slice(2, 8).every(v => /^[1-5]$/.test(v)), 'baris pertama: ' + (csv[2] || '').slice(0, 80));
      const c2 = await page.request.post(BASE + '/mental', { form: { atlet_id: 1 }, maxRedirects: 0 });
      rec('Keamanan', 'Kirim form tanpa token CSRF saat sudah login ditolak (419)', c2.status() === 419, 'status ' + c2.status());
    }
    if (role === 'fisio') {
      const nf = await status(page, '/athletes/99999');
      rec('Halaman', 'Atlet yang tidak ada menampilkan 404, bukan error server', nf.code === 404, 'status ' + nf.code);
      const nf2 = await status(page, '/report/athlete/abc');
      rec('Halaman', 'URL laporan dengan ID tidak valid tidak menimbulkan error server', nf2.code < 500, 'status ' + nf2.code);
      for (const q of ["'", "1' OR '1'='1", '<script>']) {
        const s1 = await status(page, '/report/export/pdf?athlete=' + encodeURIComponent(q));
        const s2 = await status(page, '/athletes?search=' + encodeURIComponent(q));
        if (s1.code >= 500 || s2.code >= 500) rec('Keamanan', `Input aneh ${q} di parameter URL`, false, `pdf=${s1.code} athletes=${s2.code}`);
      }
      rec('Keamanan', 'Parameter URL berisi karakter SQL/HTML tidak menimbulkan error', true);
    }

    // logout
    await page.setViewportSize({ width: 1366, height: 900 });
    await page.goto(BASE + (role === 'pemain' ? '/pemain' : '/athletes'));
    const lo = page.locator('a[title=Logout], form[action$="/logout"] [type=submit]').first();
    if (await lo.count()) { await Promise.all([page.waitForNavigation(), lo.click()]); }
    const after = await status(page, role === 'pemain' ? '/pemain' : '/athletes');
    rec('Keamanan', `${role}: setelah logout, halaman tidak bisa dibuka lagi`, after.code === 302 && after.location.endsWith('/login'), `status ${after.code}`);
    await page.context().close();
  }
  await browser.close();
  summary();
})().catch(e => { console.log('ERROR SKRIP ' + e.stack); process.exit(1); });
