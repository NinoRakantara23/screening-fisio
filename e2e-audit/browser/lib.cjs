const path = require('path');
const { chromium } = require('@playwright/test');
const BASE = 'http://127.0.0.1:8000';
const OUT = __dirname + '/hasil';
require('fs').mkdirSync(OUT, { recursive: true });

const results = [];
function rec(area, name, ok, detail = '') {
  results.push({ area, name, ok, detail });
  console.log(`${ok ? 'LULUS' : 'GAGAL'} | ${area} | ${name}${detail ? ' | ' + detail : ''}`);
}

async function login(browser, login, password, viewport = { width: 1366, height: 900 }) {
  const ctx = await browser.newContext({ viewport, acceptDownloads: true });
  const page = await ctx.newPage();
  page._errors = [];
  page.on('pageerror', e => page._errors.push('JS: ' + e.message));
  page.on('console', m => { if (m.type() === 'error') page._errors.push('console: ' + m.text()); });
  page.on('dialog', d => {
    if (page._accept) { page._accept = false; d.accept().catch(() => {}); return; }
    page._errors.push('DIALOG: ' + d.message()); d.dismiss().catch(() => {});
  });
  await page.goto(BASE + '/login');
  await page.fill('input[name=login]', login);
  await page.fill('input[name=password]', password);
  await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
  return page;
}

// status tanpa mengikuti redirect, memakai cookie sesi halaman
async function status(page, url, opts = {}) {
  const r = await page.request.get(BASE + url, { maxRedirects: 0, ...opts });
  return { code: r.status(), location: r.headers()['location'] || '', type: r.headers()['content-type'] || '', body: opts.body ? await r.text() : '' };
}

function summary() {
  const fail = results.filter(r => !r.ok);
  console.log(`\nRINGKASAN: ${results.length - fail.length}/${results.length} lulus`);
  require('fs').writeFileSync(OUT + '/hasil-' + path.basename(require.main.filename, '.cjs') + '.json', JSON.stringify(results, null, 1));
}

// Isi semua kolom kosong di form utama (form dengan elemen terbanyak) dengan nilai wajar.
async function fillForm(page) {
  await page.evaluate(() => {
    const form = [...document.querySelectorAll('form')].sort((a, b) => b.elements.length - a.elements.length)[0];
    const fire = el => ['input', 'change', 'blur'].forEach(t => el.dispatchEvent(new Event(t, { bubbles: true })));
    const vitals = { vital_td: '120/80', vital_suhu: '36.5', vital_nadi: '72', vital_respirasi: '16' };
    const radios = {};
    for (const el of form.elements) {
      if (el.readOnly || el.disabled || el.type === 'hidden' || el.name === 'atlet_id' || !el.name) continue;
      if (el.type === 'radio') { (radios[el.name] ||= []).push(el); continue; }
      if (el.type === 'checkbox' || el.type === 'file' || el.type === 'tel') continue;
      if (el.value !== '' && el.tagName !== 'SELECT') continue;
      if (el.tagName === 'SELECT') {
        if (el.value === '') { const o = [...el.options].find(o => o.value); if (o) el.value = o.value; }
      } else if (el.type === 'number') {
        const min = el.min !== '' ? +el.min : 1, max = el.max !== '' ? +el.max : 10;
        el.value = String(Math.round((min + (max - min) * 0.6) * 10) / 10);
      } else if (el.type === 'datetime-local') el.value = new Date().toISOString().slice(0, 16);
      else if (el.type === 'date') el.value = new Date().toISOString().slice(0, 10);
      else if (el.tagName === 'TEXTAREA') el.value = `Catatan uji <script>alert('xss-catatan')</script>`;
      else el.value = vitals[el.name] || 'uji';
      fire(el);
    }
    for (const group of Object.values(radios)) { const r = group[Math.floor(group.length / 2)]; r.checked = true; fire(r); }
  });
}

module.exports = { chromium, BASE, OUT, rec, login, status, summary, results, fillForm };
