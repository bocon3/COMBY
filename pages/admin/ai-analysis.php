<?php
if (!defined('COMBATY_RENDER')) { $page = 'ai-analysis'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: AI ANALYSIS (Multiple Linear Regression) -->
<div class="view" id="view-ai-analysis">

<div class="note"><b>Model:</b> Multiple Linear Regression (MLR). Predictors: survey year and barangay (indicator variables).</div>
<div id="mlr-warn" class="note" style="display:none"></div>
<div id="up-msg" class="note" style="display:none"></div>

<div class="box"><div class="bh"><div><h3>Forecasting &amp; Prediction</h3><small>Recorded values and projected poor household proportion</small></div>
<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
  <input type="file" id="fc-file" accept=".csv" multiple hidden onchange="mlrUpload(this)">
  <button class="btn o" onclick="mlrPick()">⬆ Upload data</button>
  <button class="btn o" onclick="mlrClearUpload()">Clear</button>
  <select class="sel pg-ai-analysis-1" id="fc-b" onchange="renderMLR()"></select>
</div></div>
<div class="bb">
 <div id="fc-legend" class="sub" style="display:flex;flex-wrap:wrap;gap:14px;margin-bottom:4px"></div>
 <div id="fc-chart"></div>
 <p id="fc-note" class="sub" style="margin-top:8px;line-height:1.5"></p>
 <div id="fc-how" class="note" style="margin-top:12px;line-height:1.6"></div>
</div>
<div class="tw" id="fc-table" style="display:none"><table><thead><tr><th>#</th><th>Barangay</th><th>Recorded (latest)</th><th id="fc-th">Forecast</th><th>Level</th></tr></thead><tbody id="all-body"></tbody></table></div></div>

<div class="box"><div class="bh"><div><h3>What-if Scenario</h3><small>Choose a barangay and year</small></div>
<button class="btn o" onclick="mlrResetScenario()">Reset</button></div>
<div class="bb">
 <div id="mlr-scn" class="fg" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr))"></div>
 <div style="margin-top:12px;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
  <button class="btn" onclick="mlrPredict()">Predict</button>
  <div id="mlr-out" style="font-size:15px"><span class="sub">Predicted poor households: —</span></div>
 </div>
</div></div>

</div>

<script>
(function () {
const COL = ['#ec4647','#f47230','#257de0','#6a4ce2','#00b894','#f2a600','#ee7fac','#008a17'];
const $ = id => document.getElementById(id);
const esc = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');

// ── UPLOADED DATA (gikan sa Barangay Reports CSV) ──
const UP_KEY = 'combaty_ai_upload';
let uploaded = [];
try { uploaded = JSON.parse(localStorage.getItem(UP_KEY) || '[]'); } catch (e) {}

function parseCSV(text) {
  const cells = l => {
    const o = [];
    l.replace(/(?:^|,)("(?:[^"]|"")*"|[^,]*)/g, (_, c) => { o.push(c.replace(/^"|"$/g, '').replace(/""/g, '"').trim()); return ''; });
    return o;
  };
  const lines = text.replace(/^\uFEFF/, '').split(/\r?\n/).filter(l => l.trim());
  if (lines.length < 2) return [];
  const h = cells(lines[0]).map(x => x.toLowerCase());
  const ix = (...k) => h.findIndex(x => k.some(s => x.includes(s)));
  const ib = ix('barangay'), iy = ix('year'), ih = ix('household', 'hh'), ip = ix('poor', 'mag');
  if ([ib, iy, ih, ip].includes(-1)) return [];
  return lines.slice(1).map(cells)
    .map(c => ({ barangay: c[ib], year: +c[iy], hh: +c[ih], mag: +c[ip] }))
    .filter(r => r.barangay && r.year && r.hh > 0 && r.mag >= 0);
}

window.mlrPick = function () { $('fc-file').click(); };

window.mlrUpload = async function (inp) {
  const msg = $('up-msg');
  const files = [...inp.files];
  let rows = [];
  for (const f of files) rows = rows.concat(parseCSV(await f.text()));
  inp.value = '';
  msg.style.display = 'block';
  if (!rows.length) {
    msg.textContent = 'No valid rows found. Make sure the file was downloaded from Barangay Reports (Barangay, Year, Households, Poor).';
    return;
  }
  // Isum ang parehas nga barangay+year gikan sa bag-ong mga file
  const fresh = {};
  rows.forEach(r => {
    const k = r.barangay + '|' + r.year;
    fresh[k] = fresh[k] || { barangay: r.barangay, year: r.year, hh: 0, mag: 0 };
    fresh[k].hh += r.hh; fresh[k].mag += r.mag;
  });
  // Ilisi ang daan nga upload nga parehas ug barangay+year
  uploaded = uploaded.filter(r => !fresh[r.barangay + '|' + r.year]).concat(Object.values(fresh));
  try { localStorage.setItem(UP_KEY, JSON.stringify(uploaded)); } catch (e) {}
  msg.textContent = `Uploaded ${rows.length} row(s) from ${files.length} file(s).`;
  window.renderMLR();
};

window.mlrClearUpload = function () {
  uploaded = [];
  try { localStorage.removeItem(UP_KEY); } catch (e) {}
  $('up-msg').style.display = 'none';
  window.renderMLR();
};

// ── DATA ──
// Totoong RECORDS + uploaded reports + household survey. Sample data lang kung walay records.
function sample() {
  const out = [];
  ['Sample A','Sample B','Sample C','Sample D'].forEach((b, i) => [2019,2021,2023,2025].forEach((year, t) => {
    const n = (i * 7 + t * 5) % 6;
    const size = 4.5 + i * .2 + ((i + t) % 3) * .15, unemp = 15 + i * 2 + n;
    const y = 40 + size * 5 + unemp * .6 + t * .7 + ((i * 11 + t * 13) % 5 - 2) * .6;
    out.push({ barangay:b, year, size, unemp, y });
  }));
  return out;
}
function barangayProfile(name) {
  const hs = (typeof HOUSEHOLDS !== 'undefined' ? HOUSEHOLDS : []).filter(h => h.barangay === name);
  if (!hs.length) return { size: NaN, unemp: NaN };
  const size = hs.reduce((s, h) => s + (Number(h.members) || 0), 0) / hs.length;
  const un = hs.filter(h => h.survey && h.survey.q12
    ? ['Unemployed', 'Unable to work'].includes(h.survey.q12)
    : /no regular|unemploy/i.test(h.occupation || '')).length / hs.length * 100;
  return { size, unemp: un };
}
function loadRows() {
  const prof = {}, P = n => prof[n] = prof[n] || barangayProfile(n);
  const toRow = r => ({ barangay: r.barangay, year: +r.year, y: r.mag / r.hh * 100, ...P(r.barangay) });
  const base = (typeof RECORDS !== 'undefined' && RECORDS.length) ? RECORDS.filter(r => r.hh > 0).map(toRow) : [];
  const up = uploaded.filter(r => r.hh > 0).map(toRow);
  const key = r => r.barangay + '|' + r.year, upKeys = new Set(up.map(key));
  const rows = base.filter(r => !upKeys.has(key(r))).concat(up);   // ang upload ang mo-override
  return rows.length ? { src: 'records', rows } : { src: 'sample', rows: sample() };
}

// ── MLR with barangay indicators: Y = b0 + b1*Year + sum(g_j * Barangay_j) + e
// Closed-form OLS: common year coefficient, own intercept per barangay
function fitFE(groups) {
  let num = 0, den = 0;
  const mean = a => a.reduce((s, v) => s + v, 0) / a.length;
  const m = groups.map(g => ({ x: mean(g.map(r => +r.year)), y: mean(g.map(r => +r.y)) }));
  groups.forEach((g, i) => g.forEach(r => { num += (r.year - m[i].x) * (r.y - m[i].y); den += (r.year - m[i].x) ** 2; }));
  if (!den) return null;
  const slope = num / den;
  return { slope, at: (i, yr) => m[i].y + slope * (yr - m[i].x) };
}

// ── Chart: recorded + MLR trend + forecast (isa o maraming barangay) ──
function chart(series, x0, x1, next, single) {
  const vals = [];
  series.forEach(s => { s.group.forEach(r => vals.push(Number(r.y))); vals.push(s.fc(x0), s.fc(x1), s.fc(next)); });
  const y0 = Math.max(0, Math.floor((Math.min(...vals) - 2) / 10) * 10), y1 = Math.ceil((Math.max(...vals) + 2) / 10) * 10;
  const step = y1 - y0 > 30 ? 10 : 5;
  const X = v => 60 + (v - x0) / (x1 - x0) * 560, Y = v => 190 - (v - y0) / (y1 - y0) * 170;
  let s = '<svg viewBox="0 0 640 220" style="width:100%;height:auto" role="img" aria-label="Poverty forecast chart">';
  for (let g = y0; g <= y1; g += step)
    s += `<line x1="60" x2="620" y1="${Y(g)}" y2="${Y(g)}" stroke="#8884"/><text x="52" y="${Y(g)+4}" font-size="11" text-anchor="end" fill="#888">${g}%</text>`;
  const xs = (x1 - x0) > 14 ? 2 : 1;
  for (let v = x0; v <= x1; v++) if ((v - x0) % xs === 0)
    s += `<text x="${X(v)}" y="210" font-size="11" text-anchor="middle" fill="#888">${v}</text>`;
  series.forEach((o, i) => {
    const c = single ? '#257de0' : COL[i % COL.length];
    s += `<line x1="${X(x0)}" y1="${Y(o.fc(x0))}" x2="${X(x1)}" y2="${Y(o.fc(x1))}" stroke="${c}" stroke-width="2.5" stroke-linecap="round"/>`;
    o.group.forEach(r => s += `<circle cx="${X(+r.year)}" cy="${Y(Number(r.y))}" r="5" fill="${single ? 'currentColor' : c}"><title>${esc(o.name)} ${+r.year}: ${Number(r.y).toFixed(1)}%</title></circle>`);
    s += `<circle cx="${X(next)}" cy="${Y(o.fc(next))}" r="7" fill="var(--surface,#fff)" stroke="${single ? '#f47230' : c}" stroke-width="3"><title>${esc(o.name)} ${next}: ${o.fc(next).toFixed(1)}%</title></circle>`;
    if (single) s += `<text x="${X(next)}" y="${Y(o.fc(next)) - 14}" font-size="12" text-anchor="middle" fill="currentColor">${o.fc(next).toFixed(1)}%</text>`;
  });
  return s + '</svg>';
}

let model = null;

function clearAll(msg) {
  model = null;
  $('mlr-warn').style.display = 'block';
  $('mlr-warn').textContent = msg;
  ['fc-chart','fc-legend','fc-note','fc-how','all-body','mlr-scn'].forEach(i => $(i).innerHTML = '');
  $('fc-table').style.display = 'none';
  $('mlr-out').innerHTML = '<span class="sub">Predicted poor households: —</span>';
}

window.renderMLR = function () {
  const { rows: data, src } = loadRows();
  const years = [...new Set(data.map(r => +r.year))].sort((a, b) => a - b);
  const names = [...new Set(data.map(r => r.barangay))];
  const groups = names.map(n => data.filter(r => r.barangay === n).sort((a, b) => a.year - b.year));
  const f = years.length > 1 ? fitFE(groups) : null;
  if (!f) return clearAll('Not enough data. At least 2 survey years are required.');

  $('mlr-warn').style.display = src === 'sample' ? 'block' : 'none';
  $('mlr-warn').textContent = 'SAMPLE DATA is being shown. These are not real survey results.';

  // Forecast kay sunod nga tuig (+1) gikan sa katapusang tuig sa data
  const base = years[0], last = years[years.length - 1], next = last + 1;
  const byB = names.map((name, i) => ({ name, group: groups[i], fc: yr => f.at(i, yr), next: f.at(i, next), latest: +groups[i][groups[i].length - 1].y }));

  const sel = $('fc-b'), chosen = sel.value;
  sel.innerHTML = '<option value="all">All barangays</option>' + names.map(v => `<option value="${esc(v)}">${esc(v)}</option>`).join('');
  sel.value = names.includes(chosen) ? chosen : 'all';
  const all = sel.value === 'all', x0 = base - 1, x1 = next + 1;
  const clip = v => Math.max(0, Math.min(100, v));

  if (all) {
    $('fc-legend').innerHTML = byB.map((b, i) => `<span><b style="color:${COL[i % COL.length]}">■</b> ${esc(b.name)}</span>`).join('') + `<span>○ ${next} forecast</span>`;
    $('fc-chart').innerHTML = chart(byB, x0, x1, next, false);
    $('fc-note').textContent = `All ${byB.length} barangays with data, ranked by their ${next} forecast.`;
    $('fc-th').textContent = next + ' forecast';
    $('all-body').innerHTML = [...byB].sort((a, b) => b.next - a.next).map((b, i) =>
      `<tr><td>${i + 1}</td><td>${esc(b.name)}</td><td>${b.latest.toFixed(1)}%</td><td><b>${clip(b.next).toFixed(1)}%</b></td><td><span class="pill ${LK[classify(clip(b.next))]}">${classify(clip(b.next))}</span></td></tr>`).join('');
  } else {
    const b = byB.find(o => o.name === sel.value);
    $('fc-legend').innerHTML = `<span>● Recorded</span><span style="color:#257de0">━ MLR trend</span><span style="color:#f47230">○ ${next} forecast</span>`;
    $('fc-chart').innerHTML = chart([b], x0, x1, next, true);
    $('fc-note').textContent = `${b.name}: estimated ${clip(b.next).toFixed(1)}% poor households in ${next}.`;
  }
  $('fc-table').style.display = all ? '' : 'none';

  const sl = f.slope, n = data.length;
  $('fc-how').innerHTML = `<b>How the prediction works</b><br>` +
    `1. <b>Data used:</b> ${n} records of poor household percentage (poor households ÷ total households × 100) from ${names.length} barangay(s) across ${years.length} survey year(s): ${years.join(', ')}. Uploaded Barangay Reports are added to this data.<br>` +
    `2. <b>Model:</b> Multiple Linear Regression, Poor % = starting level of the barangay + (yearly trend × survey year). Each barangay gets its own starting level, so a high-poverty barangay stays higher than a low-poverty one, while all barangays share one yearly trend.<br>` +
    `3. <b>Trend:</b> from the data, the poor household proportion changes by about <b>${sl >= 0 ? '+' : ''}${sl.toFixed(2)} percentage points per year</b>.<br>` +
    `4. <b>Forecast:</b> the line is extended to the next survey year (${next}). Predicted % = the barangay's average % + trend × (${next} − the barangay's average survey year). Results are limited to 0%–100%.<br>` +
    `5. <b>Reading the chart:</b> dots are recorded values, the line is the model trend, and the hollow circle is the forecast.<br>` +
    `<i>Note: this is an estimate based only on past survey years. More survey years make it more reliable, and it does not account for sudden events such as disasters or new programs.</i>`;

  model = { byB, next, last };
  window.mlrResetScenario();
};

window.mlrResetScenario = function () {
  if (!model) return;
  $('mlr-scn').innerHTML = `<label>Barangay<select class="sel" id="wi-b">${model.byB.map((b, i) => `<option value="${i}">${esc(b.name)}</option>`).join('')}</select></label>` +
    `<label>Survey year<input type="number" class="sel" id="wi-y" value="${model.next}"></label>`;
  $('mlr-out').innerHTML = '<span class="sub">Predicted poor households: —</span>';
};

window.mlrPredict = function () {
  if (!model) return;
  const b = model.byB[+$('wi-b').value], yr = +$('wi-y').value;
  if (!(yr > model.last && yr <= model.next + 4)) return void ($('mlr-out').textContent = `Choose a year from ${model.last + 1} to ${model.next + 4}.`);
  $('mlr-out').innerHTML = `${esc(b.name)}, ${yr}: <b>${Math.max(0, Math.min(100, b.fc(yr))).toFixed(1)}%</b> poor households`;
};
})();
</script>