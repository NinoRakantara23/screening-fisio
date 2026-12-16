// FASE 2: alur kerja fisio & pelatih + XSS + unggah file berbahaya + IDOR antar-pelatih + logout.
const fs = require('fs');
const { chromium, BASE, OUT, rec, login, status, summary, fillForm } = require('./lib.cjs');

const XSS = `Uji XSS <img src=x onerror=alert('xss')>`;
const FORMULA = `=HYPERLINK("http://contoh.test","klik")`;
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');
const FORMS = ['daya_tahan', 'kecepatan', 'kelincahan', 'kekuatan', 'daya_ledak', 'akurasi', 'reaksi', 'koordinasi', 'kelenturan', 'keseimbangan'];


async function submitAndCheck(page) {
  const before = page.url();
  // form utama = form dengan elemen terbanyak (bukan form logout / reset sandi)
  const idx = await page.evaluate(() => { const fs = [...document.querySelectorAll('form')]; return fs.indexOf(fs.reduce((a, b) => b.elements.length > a.elements.length ? b : a)); });
  const form = page.locator('form').nth(idx);
  const invalid = await form.evaluate(f => [...f.querySelectorAll(':invalid')].map(e => `${e.name}="${e.value}" (${e.validationMessage})`));
  if (invalid.length) return { ok: false, err: 'ditolak browser: ' + invalid.join('; ') };
  await Promise.all([page.waitForNavigation({ timeout: 15000 }).catch(() => null), form.locator('[type=submit]').last().click()]);
  await page.waitForLoadState('networkidle');
  const text = await page.locator('body').innerText();
  // berhasil = muncul pesan sukses (✅ ... berhasil) di luar toast tersembunyi, dan tidak ada kotak error
  const flashOk = await page.evaluate(() => [...document.querySelectorAll('div')].some(d => !d.closest('#toast') && d.offsetParent !== null && /^✅[^\n]*berhasil/i.test(d.innerText.trim())));
  const hasErr = await page.locator('#formErrors').count();
  const ok = flashOk && !hasErr && !/\/(create|edit)$/.test(page.url());
  const err = ok ? '' : (text.match(/(wajib|harus|tidak valid|must|required|invalid|gagal)[^\n]{0,80}/gi) || []).slice(0, 4).join(' | ') || page.url();
  return { ok, err, url: page.url() };
}

async function csrfToken(page) { return page.locator('meta[name=csrf-token]').getAttribute('content'); }

(async () => {
  const browser = await chromium.launch();
  const UP = require('path').join(__dirname, '..', '..', 'public', 'uploads', 'athletes');
  const listUp = () => fs.existsSync(UP) ? fs.readdirSync(UP) : [];
  const uploadsBefore = new Set(listUp());

  // ================= FISIO =================
  const f = await login(browser, 'fisio@footscreen.com', 'password123');
  await f.goto(BASE + '/athletes', { waitUntil: 'networkidle' });

  // 1. tambah atlet (nama berisi XSS, dengan foto)
  await f.getByRole('button', { name: /Tambah Atlet/ }).first().click();
  await f.fill('#fieldName', XSS);
  await f.selectOption('#fieldPosition', { index: 1 });
  await f.fill('#fieldBirthDate', '2004-05-10');
  await f.selectOption('#fieldGender', { index: 1 });
  await f.fill('#fieldHeight', '175'); await f.fill('#fieldWeight', '68');
  await f.fill('#fieldPhone', '081299990002');
  await f.setInputFiles('#fieldPhoto', { name: 'foto.png', mimeType: 'image/png', buffer: PNG });
  await Promise.all([f.waitForNavigation(), f.locator('#submitBtn').click()]);
  rec('Fisio', 'Tambah atlet baru (dengan foto & nomor HP → akun pemain dibuat)', /berhasil/i.test(await f.locator('body').innerText()));
  const row = f.locator('tbody tr', { hasText: 'Uji XSS' }).first();
  const href = await row.locator('a', { hasText: 'Lihat' }).getAttribute('href').catch(() => null);
  const id = href ? href.split('/').pop() : null;
  fs.writeFileSync(OUT + '/atlet-uji.txt', String(id));
  rec('Keamanan', 'XSS: nama atlet berisi kode <img onerror> tampil sebagai teks, tidak dijalankan', !f._errors.some(e => e.startsWith('DIALOG')), f._errors.join(' / '));

  // 2. atlet kedua: nama berupa rumus Excel (uji CSV/formula injection pada export)
  await f.getByRole('button', { name: /Tambah Atlet/ }).first().click();
  await f.fill('#fieldName', FORMULA);
  await f.selectOption('#fieldGender', { index: 1 });
  await Promise.all([f.waitForNavigation(), f.locator('#submitBtn').click()]);

  // 3. unggahan berbahaya
  const token = await csrfToken(f);
  const evil = [
    ['shell.php', 'application/x-php', Buffer.from('<?php echo "RCE"; ?>')],
    ['shell.php.jpg', 'image/jpeg', Buffer.from('<?php echo "RCE"; ?>')],
    ['foto.svg', 'image/svg+xml', Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
    ['besar.png', 'image/png', Buffer.concat([PNG, Buffer.alloc(2.2 * 1024 * 1024)])],
  ];
  const accepted = [];
  for (const [name, mimeType, buffer] of evil) {
    const r = await f.request.post(BASE + '/athletes', {
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
      multipart: { name: 'Uji Unggah ' + name, gender: 'M', photo: { name, mimeType, buffer } },
    });
    if (r.status() !== 422) accepted.push(`${name} -> ${r.status()}`);
  }
  rec('Keamanan', 'Unggah file berbahaya (PHP, PHP menyamar JPG, SVG berisi script, foto > 2 MB) ditolak', accepted.length === 0, accepted.join(', '));

  // 4. edit atlet
  await f.goto(`${BASE}/athletes/${id}/edit`, { waitUntil: 'networkidle' });
  await f.fill('input[name=weight]', '68.5');
  const ed = await submitAndCheck(f);
  rec('Fisio', 'Edit data atlet (berat diubah ke 68,5 kg — desimal)', ed.ok, ed.err);

  // 5. sepuluh form tes
  const failedForms = [];
  for (const t of FORMS) {
    await f.goto(`${BASE}/forms/${t}?atlet_id=${id}`, { waitUntil: 'networkidle' });
    if (await f.locator('select[name=atlet_id]').count()) await f.selectOption('select[name=atlet_id]', String(id));
    await fillForm(f);
    const r = await submitAndCheck(f);
    if (!r.ok) failedForms.push(`${t}: ${r.err}`);
  }
  rec('Fisio', 'Input 10 jenis tes fisik untuk atlet baru', failedForms.length === 0, failedForms.join(' || '));

  // 6. halaman hasil
  for (const url of [`/athletes/${id}`, '/athletes', '/tests', '/report', `/report/athlete/${id}`, '/dashboard']) {
    await f.goto(BASE + url, { waitUntil: 'networkidle' });
  }
  await f.goto(`${BASE}/athletes/${id}`, { waitUntil: 'networkidle' });
  const badge = await f.locator('text=/\\d+ tes tercatat/').first().innerText().catch(() => '');
  const radar = await f.locator('[id^="radar-"] svg').count();
  await f.screenshot({ path: OUT + '/detail-atlet-uji.png', fullPage: true });
  rec('Fisio', 'Detail atlet menampilkan 10 tes & radar', /10 tes/.test(badge) && radar > 0, badge);
  rec('Keamanan', 'XSS: catatan tes & nama atlet tidak dijalankan di halaman Detail, Laporan, Dashboard, Semua Tes', !f._errors.some(e => e.startsWith('DIALOG')), f._errors.filter(e => e.startsWith('DIALOG')).join(' / '));
  const jsErr = f._errors.filter(e => !e.startsWith('DIALOG'));
  rec('Halaman', 'Fisio: tidak ada error JavaScript selama alur kerja', jsErr.length === 0, jsErr.join(' / '));

  // 7. export
  const xl = await f.request.get(BASE + '/report/export/excel');
  fs.writeFileSync(OUT + '/export-fisio' + (/(csv|text)/.test(xl.headers()['content-type']) ? '.csv' : '.xlsx'), await xl.body());
  const pdf = await f.request.get(BASE + '/report/export/pdf?athlete=' + encodeURIComponent(XSS));
  rec('Fisio', 'Export PDF laporan atlet uji', pdf.status() === 200 && (await pdf.body()).slice(0, 4).toString() === '%PDF', 'status ' + pdf.status());

  // 8. reset kata sandi akun pemain
  await f.goto(`${BASE}/athletes/${id}/edit`, { waitUntil: 'networkidle' });
  f._accept = true;
  const resetBtn = f.locator('form[action*="reset-password"] [type=submit]');
  if (await resetBtn.count()) {
    await Promise.all([f.waitForNavigation(), resetBtn.click()]);
    rec('Fisio', 'Reset kata sandi akun pemain', /berhasil|direset|diatur ulang/i.test(await f.locator('body').innerText()));
  } else rec('Fisio', 'Reset kata sandi akun pemain', false, 'tombol tidak ditemukan');

  // ================= PELATIH =================
  const p = await login(browser, 'pelatih@footscreen.com', 'password123');
  const made = {};
  for (const kind of ['mental', 'taktik']) {
    await p.goto(`${BASE}/${kind}/create?atlet_id=${id}`, { waitUntil: 'networkidle' });
    await p.selectOption('select[name=atlet_id]', String(id));
    await fillForm(p);
    const r = await submitAndCheck(p);
    rec('Pelatih', `Buat assessment ${kind}`, r.ok, r.err);
    // cari id assessment terbaru di daftar
    await p.goto(`${BASE}/${kind}`, { waitUntil: 'networkidle' });
    const link = await p.locator(`tr:has-text("Uji XSS") a[href*="/${kind}/"]`).first().getAttribute('href').catch(() => null);
    made[kind] = link ? link.match(new RegExp(`/${kind}/(\\d+)`))[1] : null;
    await p.goto(`${BASE}/${kind}/${made[kind]}`, { waitUntil: 'networkidle' });
    await p.goto(`${BASE}/${kind}/${made[kind]}/edit`, { waitUntil: 'networkidle' });
    await p.locator('textarea[name=penilaian_keseluruhan]').fill('Diubah oleh uji otomatis');
    const e2 = await submitAndCheck(p);
    rec('Pelatih', `Edit assessment ${kind}`, e2.ok, e2.err);
  }
  for (const url of ['/reports', '/dashboard', '/athletes', `/athletes/${id}`]) await p.goto(BASE + url, { waitUntil: 'networkidle' });
  rec('Keamanan', 'XSS: catatan assessment tidak dijalankan di halaman pelatih', !p._errors.some(e => e.startsWith('DIALOG')), p._errors.filter(e => e.startsWith('DIALOG')).join(' / '));
  rec('Halaman', 'Pelatih: tidak ada error JavaScript selama alur kerja', !p._errors.some(e => !e.startsWith('DIALOG')), p._errors.filter(e => !e.startsWith('DIALOG')).join(' / '));
  fs.writeFileSync(OUT + '/assessment-uji.json', JSON.stringify(made));

  // ================= PELATIH 2 (IDOR) =================
  const p2 = await login(browser, 'pelatih2.uji@footscreen.test', 'password123');
  const t2 = await csrfToken(p2);
  const leaks = [];
  for (const kind of ['mental', 'taktik']) {
    const aid = made[kind];
    for (const [m, u, opt] of [
      ['GET', `/${kind}/${aid}`], ['GET', `/${kind}/${aid}/edit`],
      ['PUT', `/${kind}/${aid}`, { form: { _token: t2, _method: 'PUT', atlet_id: id, penilaian_keseluruhan: 'diretas' } }],
      ['DELETE', `/${kind}/${aid}`, { form: { _token: t2, _method: 'DELETE' } }],
    ]) {
      const r = m === 'GET' ? await p2.request.get(BASE + u, { maxRedirects: 0 }) : await p2.request.post(BASE + u, { ...opt, maxRedirects: 0 });
      if (r.status() !== 403) leaks.push(`${m} ${u} -> ${r.status()}`);
    }
    await p2.goto(`${BASE}/${kind}`);
    if (await p2.locator('text=Uji XSS').count()) leaks.push(`daftar ${kind} pelatih2 memuat assessment pelatih1`);
  }
  rec('Keamanan', 'Pelatih lain tidak bisa melihat/mengubah/menghapus assessment milik pelatih pertama', leaks.length === 0, leaks.join(', '));
  const rx = await p2.request.get(BASE + '/reports/export/excel');
  rec('Keamanan', 'Export pelatih lain tidak memuat assessment pelatih pertama', !(await rx.body()).toString('latin1').includes('Uji XSS'));

  // pelatih 1: hapus assessment taktik lewat UI
  await p.goto(`${BASE}/taktik/${made.taktik}`, { waitUntil: 'networkidle' });
  p._accept = true;
  const del = p.locator('form[action*="/taktik/"] [type=submit], button:has-text("Hapus")').first();
  if (await del.count()) {
    await Promise.all([p.waitForNavigation().catch(() => null), del.click()]);
    const still = await status(p, `/taktik/${made.taktik}`);
    rec('Pelatih', 'Hapus assessment taktik', still.code === 404, 'status setelah hapus ' + still.code);
  } else rec('Pelatih', 'Hapus assessment taktik', false, 'tombol hapus tidak ditemukan');

  // ================= HEADER (setelah perbaikan) =================
  const hh = (await f.request.get(BASE + '/login')).headers();
  rec('Keamanan', 'Header keamanan aktif (X-Frame-Options, nosniff, versi PHP disembunyikan)',
    hh['x-frame-options'] === 'SAMEORIGIN' && hh['x-content-type-options'] === 'nosniff' && !hh['x-powered-by'],
    `xfo=${hh['x-frame-options']}, xcto=${hh['x-content-type-options']}, x-powered-by=${hh['x-powered-by'] || '-'}`);

  // ================= LOGOUT =================
  for (const [name, pg, home] of [['fisio', f, '/athletes'], ['pelatih', p, '/mental']]) {
    await pg.goto(BASE + home);
    await Promise.all([pg.waitForNavigation(), pg.locator('a[title=Logout]').click()]);
    const s = await status(pg, home);
    rec('Keamanan', `${name}: setelah logout, halaman tidak bisa dibuka lagi (tombol Back aman)`, s.code === 302 && s.location.endsWith('/login'), 'status ' + s.code);
  }

  const uploadsAfter = listUp().filter(x => !uploadsBefore.has(x));
  fs.writeFileSync(OUT + '/upload-baru.json', JSON.stringify(uploadsAfter));
  rec('Keamanan', 'Tidak ada file .php/.svg yang tersimpan di folder upload', !uploadsAfter.some(x => /\.(php|phtml|svg)/i.test(x)), uploadsAfter.join(', '));

  await browser.close();
  summary();
})().catch(e => { console.log('ERROR SKRIP ' + e.stack); process.exit(1); });
