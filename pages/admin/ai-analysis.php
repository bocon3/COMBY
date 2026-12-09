<?php
if (!defined('COMBATY_RENDER')) { $page = 'ai-analysis'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: AI ANALYSIS (Multiple Linear Regression) -->
<div class="view" id="view-ai-analysis">

<div class="note"><b>Model:</b> Multiple Linear Regression (MLR). Predictors: survey year and barangay (indicator variables).</div>
<div id="mlr-warn" class="note" style="display:none"></div>

<div class="box"><div class="bh"><div><h3>Forecasting &amp; Prediction</h3><small>Recorded values and projected poor household proportion</small></div>
<select class="sel pg-ai-analysis-1" id="fc-b" onchange="renderMLR()"></select></div>
<div class="bb">
 <div id="fc-legend" class="sub" style="display:flex;flex-wrap:wrap;gap:14px;margin-bottom:4px"></div>
 <div id="fc-chart"></div>
 <p id="fc-note" class="sub" style="margin-top:8px;line-height:1.5"></p>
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
const WANT = ['year', 'size', 'unemp'];
const NAMES = { year:'Survey year', size:'Average household size', unemp:'Unemployed heads (%)' };
const COL = ['#ec4647','#f47230','#257de0','#6a4ce2','#00b894','#f2a600','#ee7fac','#008a17'];
const $ = id => document.getElementById(id);
const esc = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');

// ── DATA ──
// Totoong RECORDS + household survey. Sample data lang kung walang records.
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
  const hs = HOUSEHOLDS.filter(h => h.barangay === name);
  if (!hs.length) return { size: NaN, unemp: NaN };
  const size = hs.reduce((s, h) => s + (Number(h.members) || 0), 0) / hs.length;
  const un = hs.filter(h => h.survey && h.survey.q12
    ? ['Unemployed', 'Unable to work'].includes(h.survey.q12)
    : /no regular|unemploy/i.test(h.occupation || '')).length / hs.length * 100;
  return { size, unemp: un };
}
function loadRows() {
  if (typeof RECORDS !== 'undefined' && RECORDS.length) {
    const prof = {};
    return { src: 'records', rows: RECORDS.filter(r => r.hh > 0).map(r => {
      const p = prof[r.barangay] = prof[r.barangay] || barangayProfile(r.barangay);
      return { barangay:r.barangay, year:+r.year, y:r.mag / r.hh * 100, ...p };
    }) };
  }
  return { src: 'sample', rows: sample() };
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
  for (let v = x0; v <= x1; v++) if ((v - x0) % 2 === 0)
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
  ['fc-chart','fc-legend','fc-note','all-body','mlr-scn'].forEach(i => $(i).innerHTML = '');
  $('fc-table').style.display = 'none';
  $('mlr-out').innerHTML = '<span class="sub">Predicted poor households: —</span>';
}

window.renderMLR = function () {
  const { rows: data, src } = loadRows();
  const years = [...new Set(data.map(r => +r.year))].sort((a, b) => a - b);
  const names = [...new Set(data.map(r => r.barangay))];
  const groups = names.map(n => data.filter(r => r.barangay === n).sort((a, b) => a.year - b.year));
  const f = years.length > 1 ? fitFE(groups) : null;
  if (!f) return clearAll('Kulang ang data. Kailangan ng hindi bababa sa 2 survey years.');

  $('mlr-warn').style.display = src === 'sample' ? 'block' : 'none';
  $('mlr-warn').textContent = 'SAMPLE DATA ang ipinapakita. Hindi ito totoong resulta ng survey.';

  const base = years[0], last = years[years.length - 1], next = last + (last - years[years.length - 2]);
  const byB = names.map((name, i) => ({ name, group: groups[i], fc: yr => f.at(i, yr), next: f.at(i, next), latest: +groups[i][groups[i].length - 1].y }));

  const sel = $('fc-b'), chosen = sel.value;
  sel.innerHTML = '<option value="all">All barangays</option>' + names.map(v => `<option value="${esc(v)}">${esc(v)}</option>`).join('');
  sel.value = names.includes(chosen) ? chosen : 'all';
  const all = sel.value === 'all', x0 = base - 1, x1 = next + 1;
  const clip = v => Math.max(0, Math.min(100, v));

  if (all) {
    $('fc-legend').innerHTML = byB.map((b, i) => `<span><b style="color:${COL[i % COL.length]}">■</b> ${esc(b.name)}</span>`).join('') + `<span>○ ${next} forecast</span>`;
    $('fc-chart').innerHTML = chart(byB, x0, x1, next, false);
    $('fc-note').textContent = `Lahat ng ${byB.length} barangay na may data, ranked ayon sa ${next} forecast.`;
    $('fc-th').textContent = next + ' forecast';
    $('all-body').innerHTML = [...byB].sort((a, b) => b.next - a.next).map((b, i) =>
      `<tr><td>${i + 1}</td><td>${esc(b.name)}</td><td>${b.latest.toFixed(1)}%</td><td><b>${clip(b.next).toFixed(1)}%</b></td><td><span class="pill ${LK[classify(clip(b.next))]}">${classify(clip(b.next))}</span></td></tr>`).join('');
  } else {
    const b = byB.find(o => o.name === sel.value);
    $('fc-legend').innerHTML = `<span>● Recorded</span><span style="color:#257de0">━ MLR trend</span><span style="color:#f47230">○ ${next} forecast</span>`;
    $('fc-chart').innerHTML = chart([b], x0, x1, next, true);
    $('fc-note').textContent = `${b.name}: tinatayang ${clip(b.next).toFixed(1)}% sa ${next}.`;
  }
  $('fc-table').style.display = all ? '' : 'none';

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
  if (!(yr > model.last && yr <= model.next + 4)) return void ($('mlr-out').textContent = `Pumili ng taon mula ${model.last + 1} hanggang ${model.next + 4}.`);
  $('mlr-out').innerHTML = `${esc(b.name)}, ${yr}: <b>${Math.max(0, Math.min(100, b.fc(yr))).toFixed(1)}%</b> poor households`;
};
})();
</script>