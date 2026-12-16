// FASE 4: brute force login + pesan error login (enumerasi akun).
const { chromium, BASE, OUT, rec, summary } = require('./lib.cjs');
(async () => {
  await new Promise(r => setTimeout(r, 61000)); // kosongkan jatah login dari fase sebelumnya
  const browser = await chromium.launch();
  const ctx = await browser.newContext();
  const b = await ctx.newPage();
  await b.goto(BASE + '/login');
  const token = await b.locator('input[name=_token]').getAttribute('value');
  const post = (login, password) => ctx.request.post(BASE + '/login', { form: { _token: token, login, password }, maxRedirects: 0 });

  // pesan login salah: akun ada vs tidak ada (2 percobaan)
  const msg = async (login) => { await post(login, 'salah-sekali-123'); await b.goto(BASE + '/login'); return (await b.locator('body').innerText()).match(/[^\n]*(salah|tidak|gagal|invalid)[^\n]*/i)?.[0] || ''; };
  const m1 = await msg('fisio@footscreen.com');
  const m2 = await msg('tidak.ada@footscreen.com');
  rec('Keamanan', 'Pesan login salah sama untuk akun yang ada & tidak ada (tidak membocorkan daftar akun)', m1 === m2 && m1 !== '', `"${m1}" | "${m2}"`);

  // lanjut tebak: total 7 percobaan
  // diblokir = 429 (lama) atau dialihkan kembali ke /login dengan pesan blokir (baru)
  const blockedResp = async (r) => r.status() === 429 || (r.status() === 302 && /\/login$/.test(r.headers()['location'] || '') && /Terlalu banyak/.test(await (await b.goto(BASE + '/login')).text()));
  const blk = [];
  for (let i = 3; i <= 7; i++) { const r = await post('fisio@footscreen.com', 'tebakan-' + i); blk.push(i > 5 ? await blockedResp(r) : r.status()); }
  rec('Keamanan', 'Tebak kata sandi berulang diblokir setelah 5 percobaan dalam 1 menit', blk.slice(-2).every(x => x === true), 'percobaan ke-3..7: ' + blk.join(','));
  const right = await post('fisio@footscreen.com', 'password123');
  const dash = await ctx.request.get(BASE + '/tests', { maxRedirects: 0 });
  rec('Keamanan', 'Selama diblokir, sandi yang benar pun ditolak (penyerang tidak bisa lolos)', dash.status() === 302, `login=${right.status()}, akses /tests=${dash.status()}`);

  // tampilan bagi pengguna saat diblokir
  await b.goto(BASE + '/login');
  await b.fill('input[name=login]', 'fisio@footscreen.com');
  await b.fill('input[name=password]', 'password123');
  await Promise.all([b.waitForLoadState('load'), b.click('button[type=submit]')]);
  await b.waitForTimeout(800);
  const text = (await b.locator('body').innerText()).replace(/\s+/g, ' ');
  await b.screenshot({ path: OUT + '/brute-force.png' });
  rec('Halaman', 'Saat diblokir, pengguna melihat pesan yang jelas (bukan halaman error mentah)', /terlalu banyak|tunggu|coba lagi/i.test(text), text.slice(0, 150));

  await browser.close();
  summary();
})().catch(e => { console.log('ERROR SKRIP ' + e.stack); process.exit(1); });
