// D-13: jam bawaan "Hari, tanggal & jam" pada form tes dibandingkan dengan jam laptop (WIB).
const fs = require('fs');
const path = require('path');
const { chromium } = require('@playwright/test');
const BASE = 'http://127.0.0.1:8000';
const DIR = __dirname + '/hasil/logbook';
(async () => {
  const browser = await chromium.launch();
  const page = await (await browser.newContext({ viewport: { width: 1280, height: 800 }, timezoneId: 'Asia/Jakarta' })).newPage();
  await page.goto(BASE + '/login');
  await page.fill('input[name=login]', 'fisio@footscreen.com');
  await page.fill('input[name=password]', 'password123');
  await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
  await page.goto(BASE + '/forms/kecepatan', { waitUntil: 'networkidle' });
  const field = page.locator('input[name=tanggal_tes]');
  const value = await field.inputValue();
  const now = new Date();
  const pad = n => String(n).padStart(2, '0');
  const local = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
  const diffH = Math.round((new Date(local) - new Date(value)) / 36e5);
  await field.scrollIntoViewIfNeeded();
  await field.evaluate(e => { e.style.outline = '3px solid #FF4444'; });
  await page.screenshot({ path: DIR + '/bukti/D-13.png' });
  const fmt = v => v.replace('T', ' pukul ').replace(/^(\d{4})-(\d\d)-(\d\d)/, '$3-$2-$1');
  const ok = Math.abs(diffH) === 0;
  const data = JSON.parse(fs.readFileSync(DIR + '/hasil.json', 'utf8'));
  data.hasil['D-13'] = { ok, note: ok
    ? `Jam bawaan form (${fmt(value)}) sama dengan jam laptop (${fmt(local)} WIB).`
    : `Kolom "Hari, Tanggal & Jam" terisi ${fmt(value)}, padahal jam laptop ${fmt(local)} WIB (selisih ${diffH} jam). Zona waktu aplikasi masih UTC, sehingga tanggal/jam tes yang tersimpan mundur ${diffH} jam.` };
  fs.writeFileSync(DIR + '/hasil.json', JSON.stringify(data, null, 1));
  console.log('D-13', ok ? 'LULUS' : 'GAGAL', data.hasil['D-13'].note);
  await browser.close();
})();
