<?php
if (!defined('COMBATY_RENDER')) { $page = 'ai-analysis'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: PREDICTION (Multiple Linear Regression) - Poor households -->
<div class="view" id="view-ai-analysis">

<div class="note"><b>Model:</b> Multiple Linear Regression (MLR). Predictors: survey year and barangay (indicator variables).</div>
<div id="mlr-warn" class="note" style="display:none"></div>
<div id="up-msg" class="note" style="display:none"></div>

<div class="box"><div class="bh"><div><h3>Prediction</h3><small>Recorded values, MLR trend, and predicted poor household proportion</small></div>
<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
  <input type="file" id="fc-file" accept=".csv" multiple hidden onchange="mlrUpload(this)">
  <button class="btn o" onclick="mlrPick()">⬆ Upload data</button>
  <button class="btn o" onclick="mlrClearUpload()">Clear</button>
  <button class="btn o" onclick="mlrResetScenario()">Reset</button>
</div></div>
<div class="bb">
 <!-- NEW: poor household definition -->
 <div class="note" style="margin-bottom:12px;border-color:#ec4647;background:#ec46471a">
  <b>Poor household = income below ₱10,000</b>
 </div>
 <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin-bottom:4px">
  <select class="sel" id="fc-b" onchange="mlrDraw()" style="max-width:260px"></select>
  <div id="fc-legend" class="sub" style="display:flex;flex-wrap:wrap;gap:14px"></div>
 </div>
 <div id="fc-chart"></div>
 <div id="mlr-scn" class="fg" style="margin-top:12px;grid-template-columns:repeat(auto-fill,minmax(200px,1fr))"></div>
 <div style="margin-top:12px;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
  <button class="btn" onclick="mlrPredict()">Predict</button>
  <div id="mlr-out" style="font-size:15px"><span class="sub">Predicted poor households: —</span></div>
 </div>
 <div id="mlr-tt" style="margin-top:16px;font-weight:600;font-size:15px;display:none">Poor households</div>
 <div id="mlr-tbl" style="margin-top:6px;overflow-x:auto"></div>
 <div id="fc-how" class="note" style="margin-top:12px;line-height:1.6"></div>
</div></div>

</div>

<script>
(function () {
const COL = ['#ec4647','#f47230','#257de0','#6a4ce2','#00b894','#f2a600','#ee7fac','#008a17'];
const MAX_AHEAD = 5;                      // pila ka tuig human sa last survey ang pwede i-predict
const LBL = 'poor households';
const $ = id => document.getElementById(id);
const esc = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
const mean = a => a.reduce((s, v) => s + v, 0) / a.length;
const clamp = v => Math.max(0, Math.min(100, v));
let model = null;

// ── UPLOADED DATA (gikan sa Barangay Reports CSV) ──
const UP_KEY = 'combaty_prediction_upload';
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
  const ib = ix('barangay'), iy = ix('year'), ih = ix('household', 'hh'), ip = ix('poor', 'mag', 'low');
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
  const fresh = {};
  rows.forEach(r => {
    const k = r.barangay + '|' + r.year;
    fresh[k] = fresh[k] || { barangay: r.barangay, year: r.year, hh: 0, mag: 0 };
    fresh[k].hh += r.hh; fresh[k].mag += r.mag;
  });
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

// ── DATA (tinuod gikan sa RECORDS + uploads) ──
function loadRows() {
  const toRow = r => ({ barangay: r.barangay, year: +r.year, hh: +r.hh, y: r.mag / r.hh * 100 });
  const base = (typeof RECORDS !== 'undefined' && RECORDS.length) ? RECORDS.filter(r => r.hh > 0).map(toRow) : [];
  const up = uploaded.filter(r => r.hh > 0).map(toRow);
  const key = r => r.barangay + '|' + r.year, upKeys = new Set(up.map(key));
  return base.filter(r => !upKeys.has(key(r))).concat(up);        // ang upload ang mo-override
}

// ── MLR with barangay indicators: Y = b0 + b1*Year + sum(g_j * Barangay_j) + e
function fitFE(groups) {
  let num = 0, den = 0;
  const m = groups.map(g => ({ x: mean(g.map(r => r.year)), y: mean(g.map(r => r.y)), h: mean(g.map(r => r.hh)) }));
  groups.forEach((g, i) => g.forEach(r => { num += (r.year - m[i].x) * (r.y - m[i].y); den += (r.year - m[i].x) ** 2; }));
  if (!den) return null;
  const slope = num / den;
  const hs = groups.map((g, i) => {
    let a = 0, b = 0;
    g.forEach(r => { a += (r.year - m[i].x) * (r.hh - m[i].h); b += (r.year - m[i].x) ** 2; });
    return b ? a / b : 0;
  });
  return {
    slope,
    at: (i, yr) => m[i].y + slope * (yr - m[i].x),
    hh: (i, yr) => Math.max(1, Math.round(m[i].h + hs[i] * (yr - m[i].x)))
  };
}

// Sample years = tuig sa taliwala sa first ug last survey nga wala'y recorded data para sa maong barangay
function sampleYears(o) {
  const have = new Set(o.group.map(r => r.year)), out = [];
  for (let y = model.base; y <= model.last; y++) if (!have.has(y)) out.push(y);
  return out;
}

function chart(series, x0, x1, single, pred) {
  const vals = [];
  series.forEach(s => { s.group.forEach(r => vals.push(r.y)); vals.push(s.fc(x0), s.fc(x1)); });
  if (pred) vals.push(pred.val);
  const y0 = Math.max(0, Math.floor((Math.min(...vals) - 2) / 10) * 10), y1 = Math.ceil((Math.max(...vals) + 2) / 10) * 10;
  const step = y1 - y0 > 30 ? 10 : 5;
  const X = v => 60 + (v - x0) / (x1 - x0) * 560, Y = v => 190 - (v - y0) / (y1 - y0) * 170;
  let s = '<svg viewBox="0 0 640 220" style="width:100%;height:auto" role="img" aria-label="Poor households trend chart">';
  for (let g = y0; g <= y1; g += step)
    s += `<line x1="60" x2="620" y1="${Y(g)}" y2="${Y(g)}" stroke="#8884"/><text x="52" y="${Y(g)+4}" font-size="11" text-anchor="end" fill="#888">${g}%</text>`;
  const xs = (x1 - x0) > 14 ? 2 : 1;
  for (let v = x0; v <= x1; v++) if ((v - x0) % xs === 0)
    s += `<text x="${X(v)}" y="210" font-size="11" text-anchor="middle" fill="#888">${v}</text>`;
  series.forEach(o => {
    const c = single ? '#257de0' : COL[o.i % COL.length];
    s += `<line x1="${X(x0)}" y1="${Y(o.fc(x0))}" x2="${X(x1)}" y2="${Y(o.fc(x1))}" stroke="${c}" stroke-width="2.5" stroke-linecap="round"/>`;
    o.group.forEach(r => s += `<circle cx="${X(r.year)}" cy="${Y(r.y)}" r="5" fill="${single ? 'currentColor' : c}"><title>${esc(o.name)} ${r.year}: ${r.y.toFixed(1)}%</title></circle>`);
    // sample (hollow) points para sa mga tuig nga wala'y recorded data
    sampleYears(o).forEach(yr => {
      const v = clamp(o.fc(yr));
      s += `<circle cx="${X(yr)}" cy="${Y(v)}" r="5" fill="var(--surface,#fff)" stroke="${single ? 'currentColor' : c}" stroke-width="2.5"><title>${esc(o.name)} ${yr} (sample): ${v.toFixed(1)}%</title></circle>`;
    });
  });
  if (pred && series.some(o => o.name === pred.name)) {
    s += `<circle cx="${X(pred.yr)}" cy="${Y(pred.val)}" r="7" fill="var(--surface,#fff)" stroke="#f47230" stroke-width="3"><title>${esc(pred.name)} ${pred.yr}: ${pred.val.toFixed(1)}%</title></circle>` +
         `<text x="${X(pred.yr)}" y="${Y(pred.val) - 14}" font-size="12" text-anchor="middle" fill="currentColor">${pred.val.toFixed(1)}%</text>`;
  }
  return s + '</svg>';
}

function drawTable(list) {
  const td = 'style="padding:6px 8px;border-bottom:1px solid #8883;text-align:center;white-space:nowrap"';
  const tl = 'style="padding:6px 8px;border-bottom:1px solid #8883;text-align:left;white-space:nowrap"';
  const th = 'style="padding:6px 8px;text-align:center;white-space:nowrap;background:#0f3d1e;color:#fff;font-size:12px;text-transform:uppercase"';
  const thl = th.replace('text-align:center', 'text-align:left');
  const ts = 'style="padding:6px 8px;border-bottom:1px solid #8883;text-align:center;white-space:nowrap;font-style:italic;color:#888"';
  let h = `<table style="border-collapse:collapse;width:100%;font-size:13px"><tr><th ${thl}>Barangay</th>` + model.allYears.map(y => `<th ${th}>${y}</th>`).join('') + '</tr>';
  list.forEach(o => {
    h += `<tr><td ${tl}>${esc(o.name)}</td>` + model.allYears.map(y => {
      const r = o.group.find(x => x.year === y);
      return r ? `<td ${td}>${r.y.toFixed(1)}%</td>` : `<td ${ts}>${clamp(o.fc(y)).toFixed(1)}%</td>`;
    }).join('') + '</tr>';
  });
  $('mlr-tbl').innerHTML = h + '</table>';
  $('mlr-tt').style.display = 'block';
}

window.mlrDraw = function () {
  if (!model) return;
  const sel = $('fc-b'), all = sel.value === 'all';
  const list = all ? model.byB : [model.byB[+sel.value]];
  const x0 = model.base - 1, x1 = Math.max(model.next, model.pred ? model.pred.yr : 0) + 1;
  $('fc-legend').innerHTML = all
    ? model.byB.map(b => `<span><b style="color:${COL[b.i % COL.length]}">■</b> ${esc(b.name)}</span>`).join('') + '<span>○ Sample</span><span>○ Prediction</span>'
    : '<span>● Recorded</span><span>○ Sample</span><span style="color:#257de0">━ MLR trend</span><span style="color:#f47230">○ Prediction</span>';
  $('fc-chart').innerHTML = chart(list, x0, x1, !all, model.pred);
  drawTable(list);
};

function clearAll(msg) {
  model = null;
  $('mlr-warn').style.display = 'block';
  $('mlr-warn').textContent = msg;
  ['fc-how','mlr-scn','fc-chart','fc-legend','mlr-tbl'].forEach(i => $(i).innerHTML = '');
  $('mlr-tt').style.display = 'none';
  $('mlr-out').innerHTML = `<span class="sub">Predicted ${LBL}: —</span>`;
}

window.renderMLR = function () {
  const data = loadRows();
  if (!data.length) return clearAll('No records found.');
  const years = [...new Set(data.map(r => r.year))].sort((a, b) => a - b);
  const names = [...new Set(data.map(r => r.barangay))];
  const groups = names.map(n => data.filter(r => r.barangay === n).sort((a, b) => a.year - b.year));
  const f = years.length > 1 ? fitFE(groups) : null;
  if (!f) return clearAll('Not enough data. At least 2 survey years are required.');
  $('mlr-warn').style.display = 'none';

  const last = years[years.length - 1], next = last + 1;
  const allYears = []; for (let y = years[0]; y <= last; y++) allYears.push(y);
  const byB = names.map((name, i) => {
    const lr = groups[i][groups[i].length - 1];
    return { name, i, group: groups[i], fc: yr => f.at(i, yr), latest: lr.y, latestYear: lr.year };
  });

  const sl = f.slope, n = data.length;
  $('fc-how').innerHTML = `<b>How the prediction works</b><br>` +
    `1. <b>Data used:</b> ${n} records of ${LBL.replace('households', 'household')} percentage (poor households ÷ total households × 100) from ${names.length} barangay(s) across ${years.length} survey year(s): ${years.join(', ')}. Uploaded Barangay Reports are added to this data.<br>` +
    `2. <b>Model:</b> Multiple Linear Regression, Poor % = starting level of the barangay + (yearly trend × survey year). Each barangay gets its own starting level, while all barangays share one yearly trend.<br>` +
    `3. <b>Trend:</b> from the data, the poor household proportion changes by about <b>${sl >= 0 ? '+' : ''}${sl.toFixed(2)} percentage points per year</b>.<br>` +
    `4. <b>Prediction:</b> Predicted % = the barangay's average % + trend × (chosen year − the barangay's average survey year). Results are limited to 0%–100%. The household count = predicted % × projected number of households.<br>` +
    `<i>Note: this is an estimate based only on past survey years. More survey years make it more reliable, and it does not account for sudden events such as disasters or new programs.</i>`;

  const sel = $('fc-b'), chosen = sel.value;
  sel.innerHTML = '<option value="all">All barangays</option>' + names.map((v, i) => `<option value="${i}">${esc(v)}</option>`).join('');
  sel.value = (chosen && sel.querySelector(`option[value="${chosen}"]`)) ? chosen : 'all';
  model = { byB, f, years, allYears, next, last, base: years[0], pred: null };
  window.mlrResetScenario();
};

window.mlrResetScenario = function () {
  if (!model) return;
  $('mlr-scn').innerHTML = `<label>Barangay<select class="sel" id="wi-b">${model.byB.map((b, i) => `<option value="${i}">${esc(b.name)}</option>`).join('')}</select></label>` +
    `<label>Survey year<input type="number" class="sel" id="wi-y" value="${model.next}"></label>`;
  $('mlr-out').innerHTML = `<span class="sub">Predicted ${LBL}: —</span>`;
  model.pred = null;
  window.mlrDraw();
};

window.mlrPredict = function () {
  if (!model) return;
  const b = model.byB[+$('wi-b').value], yr = +$('wi-y').value;
  if (!(yr > model.last && yr <= model.last + MAX_AHEAD)) { $('mlr-out').textContent = `Choose a year from ${model.last + 1} to ${model.last + MAX_AHEAD}.`; return; }
  const val = clamp(b.fc(yr)), hh = model.f.hh(b.i, yr), cnt = Math.round(val / 100 * hh);
  model.pred = { name: b.name, yr, val };
  if ($('fc-b').value !== 'all') $('fc-b').value = $('wi-b').value;
  window.mlrDraw();
  $('mlr-out').innerHTML = `${esc(b.name)}, ${yr}: <b>${val.toFixed(1)}%</b> ${LBL} (≈ <b>${cnt}</b> of ${hh} households) ` +
    `<span class="sub">(latest recorded, ${b.latestYear}: ${b.latest.toFixed(1)}%)</span>`;
};

// auto-render sa pag-abli sa page
window.renderMLR();
})();
</script>