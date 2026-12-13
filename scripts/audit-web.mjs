import { mkdir, writeFile, readFile, access } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';

// Only public, unauthenticated pages are submitted to the W3C HTML Checker.
const root = fileURLToPath(new URL('../', import.meta.url));
const base = new URL(process.argv[2] || 'http://127.0.0.1:8000');
const roomId = process.argv[3] || '1';
if (!['http:', 'https:'].includes(base.protocol) || base.username || base.password || base.search || base.hash || !/^\d+$/.test(roomId)) {
  throw new Error('Usage: node scripts/audit-web.mjs https://domain.example 1');
}
const prefix = base.href.replace(/\/+$/, '') + '/';
const out = resolve(root, 'test-results', 'web-audit-' + new Date().toISOString().replace(/[:.]/g, '-'));
await mkdir(out, { recursive: true });
const lighthouse = resolve(root, '.audit-tools/node_modules/lighthouse/cli/index.js');
let hasLighthouse = true;
try { await access(lighthouse); } catch { hasLighthouse = false; }
const targets = [['trang-chu', ''], ['chi-tiet-phong', `phong/${roomId}`], ['dang-nhap', 'dang-nhap']];
const results = [];
function runNode(args) {
  return new Promise((res, rej) => {
    const p = spawn(process.execPath, args, { stdio: 'inherit', windowsHide: true });
    const timer = setTimeout(() => { p.kill(); rej(new Error('Lighthouse timed out')); }, 180000);
    p.on('error', e => { clearTimeout(timer); rej(e); });
    p.on('exit', code => { clearTimeout(timer); code === 0 ? res() : rej(new Error(`Lighthouse exit ${code}`)); });
  });
}
for (const [name, path] of targets) {
  const url = new URL(path, prefix).href;
  const result = { page: name, url, http_status: null, w3c_errors: null, accessibility: null, status: 'NOT_RUN', issues: [] };
  results.push(result);
  console.log(`\n=== ${name}: ${url} ===`);
  let html;
  try {
    const response = await fetch(url, { redirect: 'error', signal: AbortSignal.timeout(20000), headers: { Accept: 'text/html' } });
    result.http_status = response.status;
    if (response.status !== 200 || !response.headers.get('content-type')?.includes('text/html')) throw new Error(`Expected HTML HTTP 200, got ${response.status}`);
    html = await response.text();
    await writeFile(resolve(out, `${name}.html`), html);
  } catch (err) { result.issues.push('Page unavailable: ' + err.message); console.log(result.issues.at(-1)); continue; }
  try {
    const response = await fetch('https://validator.w3.org/nu/?out=json', {
      method: 'POST', headers: { 'Content-Type': 'text/html; charset=utf-8', 'User-Agent': 'LTW06-course-audit/1.0', Accept: 'application/json' },
      body: html, signal: AbortSignal.timeout(60000)
    });
    if (!response.ok) throw new Error(`W3C HTTP ${response.status}`);
    const data = await response.json();
    if (!Array.isArray(data.messages)) throw new Error('Invalid W3C response');
    if (data.messages.some(m => m.type === 'non-document-error')) throw new Error('Validator could not complete validation');
    await writeFile(resolve(out, `${name}-w3c.json`), JSON.stringify(data, null, 2));
    result.w3c_errors = data.messages.filter(m => m.type === 'error').length;
    console.log(`W3C errors: ${result.w3c_errors}`);
  } catch (err) { result.issues.push('W3C not verified: ' + err.message); }
  if (!hasLighthouse) result.issues.push('Lighthouse not installed. Run npm install --prefix .audit-tools --no-save --package-lock=false lighthouse@12');
  else try {
    const reportPath = resolve(out, `${name}-lighthouse.json`);
    await runNode([lighthouse, url, '--only-categories=accessibility', '--output=json', `--output-path=${reportPath}`, '--chrome-flags=--headless', '--quiet']);
    const report = JSON.parse(await readFile(reportPath, 'utf8'));
    if (report.runtimeError || report.requestedUrl !== url || (report.finalDisplayedUrl || report.finalUrl) !== url || typeof report.categories?.accessibility?.score !== 'number') throw new Error('Audit did not finish on requested page');
    result.accessibility = Math.round(report.categories.accessibility.score * 100);
    console.log(`Lighthouse Accessibility: ${result.accessibility}`);
  } catch (err) { result.issues.push('Lighthouse not verified: ' + err.message); }
  if (result.w3c_errors !== null && result.accessibility !== null) result.status = result.w3c_errors === 0 && result.accessibility >= 90 ? 'PASS' : 'FAIL';
  console.log(result.status, result.issues.join('; '));
}
const summary = { recorded_at: new Date().toISOString(), criteria: 'W3C 0 errors; Lighthouse Accessibility >= 90 on each page. Check horizontal overflow separately at 360 px.', results };
await writeFile(resolve(out, 'summary.json'), JSON.stringify(summary, null, 2));
console.table(results.map(({ page, http_status, w3c_errors, accessibility, status }) => ({ page, http_status, w3c_errors, accessibility, status })));
console.log('Reports: ' + out);
process.exitCode = results.every(r => r.status === 'PASS') ? 0 : 1;
