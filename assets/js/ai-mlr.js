/* ComBaTy — AI Analysis: Multiple Linear Regression
   Y = b0 + b1*X1 + b2*X2 + ... + bn*Xn + e   (OLS, normal equations)
   Y = poor-household proportion (%) per barangay per survey year
   X = napiling predictors (year, household size, % unemployed, ...)       */
(function () {
  'use strict';

  /* ---------- 1. PREDICTORS (i-edit ayon sa columns ng database mo) ---------- */
  const PREDICTORS = [
    { key: 'year',              label: 'Survey year',              pct: false },
    { key: 'hh_size',           label: 'Avg. household size',      pct: false },
    { key: 'unemployed_pct',    label: '% unemployed',             pct: true  },
    { key: 'no_electricity_pct',label: '% no electricity',         pct: true  },
    { key: 'no_toilet_pct',     label: '% no sanitary toilet',     pct: true  }
  ];
  const DEFAULT_ON = ['year', 'hh_size', 'unemployed_pct'];
  const STEP = 2; // biennial surveys

  /* ---------- 2. DATASET ----------
     Kailangan: array ng { barangay, year, poor, <predictor keys...> }
     - poor = poor household proportion (%) ng barangay sa taong iyon
     Palitan ang URL sa ibaba ng endpoint mo na nagbabalik ng ganitong rows. */
  async function loadDataset() {
    if (Array.isArray(window.AI_ROWS)) return window.AI_ROWS;
    const r = await fetch('api/ai-dataset.php', { credentials: 'same-origin' });
    const rows = await r.json();
    window.AI_ROWS = rows;
    return rows;
  }

  /* ---------- 3. MATRIX HELPERS ---------- */
  const T = A => A[0].map((_, j) => A.map(r => r[j]));
  const mul = (A, B) => A.map(r => B[0].map((_, j) => r.reduce((s, v, k) => s + v * B[k][j], 0)));

  function inverse(M) {
    const n = M.length;
    const A = M.map((r, i) => r.concat(Array.from({ length: n }, (_, j) => (i === j ? 1 : 0))));
    for (let c = 0; c < n; c++) {
      let p = c;
      for (let r = c + 1; r < n; r++) if (Math.abs(A[r][c]) > Math.abs(A[p][c])) p = r;
      if (Math.abs(A[p][c]) < 1e-12) return null; // singular (collinear predictors)
      [A[c], A[p]] = [A[p], A[c]];
      const d = A[c][c];
      for (let j = 0; j < 2 * n; j++) A[c][j] /= d;
      for (let r = 0; r < n; r++) {
        if (r === c) continue;
        const f = A[r][c];
        if (f) for (let j = 0; j < 2 * n; j++) A[r][j] -= f * A[c][j];
      }
    }
    return A.map(r => r.slice(n));
  }

  /* ---------- 4. FIT MLR ---------- */
  // rows: [[x1,x2,...],...], y: [..]  → { beta[], se[], t[], r2, adjR2, rmse, n, k, df }
  function fitMLR(rows, y) {
    const n = rows.length, k = rows[0].length;
    if (n <= k + 1) return { error: 'Kulang ang data: kailangan ng higit sa ' + (k + 1) + ' observations (mayroon: ' + n + ').' };
    const X = rows.map(r => [1].concat(r));
    const Xt = T(X);
    const inv = inverse(mul(Xt, X));
    if (!inv) return { error: 'Collinear ang mga predictor (magkapareho ang galaw). Mag-alis ng isa.' };
    const beta = mul(mul(inv, Xt), y.map(v => [v])).map(r => r[0]);
    const yhat = X.map(r => r.reduce((s, v, j) => s + v * beta[j], 0));
    const mean = y.reduce((a, b) => a + b, 0) / n;
    const sse = y.reduce((s, v, i) => s + (v - yhat[i]) ** 2, 0);
    const sst = y.reduce((s, v) => s + (v - mean) ** 2, 0);
    const df = n - k - 1;
    const mse = sse / df;
    const se = inv.map((r, i) => Math.sqrt(Math.max(mse * r[i], 0)));
    const r2 = sst ? 1 - sse / sst : 0;
    return {
      beta, se, t: beta.map((b, i) => (se[i] ? b / se[i] : 0)),
      r2, adjR2: 1 - (1 - r2) * (n - 1) / df,
      rmse: Math.sqrt(sse / n), n, k, df
    };
  }

  const predict = (m, xs) => m.beta[0] + xs.reduce((s, v, j) => s + v * m.beta[j + 1], 0);

  // simple linear trend (para i-project ang bawat predictor sa susunod na taon)
  function trend(xs, ys) {
    const n = xs.length;
    if (n < 2) return () => ys[n - 1];
    const mx = xs.reduce((a, b) => a + b, 0) / n, my = ys.reduce((a, b) => a + b, 0) / n;
    let num = 0, den = 0;
    xs.forEach((x, i) => { num += (x - mx) * (ys[i] - my); den += (x - mx) ** 2; });
    const b = den ? num / den : 0;
    return x => my + b * (x - mx);
  }

  const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
  const f1 = v => (isFinite(v) ? v.toFixed(2) : '–');

  /* ---------- 5. STATE ---------- */
  let ROWS = [], MODEL = null, SEL = [], FC = {}, LAST = 0, NEXT = 0;

  function selectedKeys() {
    const boxes = document.querySelectorAll('#mlr-pred input:checked');
    return boxes.length ? [...boxes].map(b => b.value) : DEFAULT_ON.slice();
  }

  function compute() {
    SEL = selectedKeys();
    const clean = ROWS.filter(r => isFinite(r.poor) && SEL.every(k => isFinite(r[k])));
    MODEL = fitMLR(clean.map(r => SEL.map(k => +r[k])), clean.map(r => +r.poor));
    FC = {};
    const years = [...new Set(ROWS.map(r => +r.year))].sort((a, b) => a - b);
    LAST = years[years.length - 1];
    NEXT = LAST + STEP;
    if (MODEL.error) return;
    const brgys = [...new Set(ROWS.map(r => r.barangay))];
    brgys.forEach(b => {
      const mine = ROWS.filter(r => r.barangay === b).sort((p, q) => p.year - q.year);
      const xs = SEL.map(k => {
        if (k === 'year') return NEXT;
        const pts = mine.filter(r => isFinite(r[k]));
        const v = trend(pts.map(r => +r.year), pts.map(r => +r[k]))(NEXT);
        return PREDICTORS.find(p => p.key === k).pct ? clamp(v, 0, 100) : Math.max(0, v);
      });
      const last = mine[mine.length - 1];
      FC[b] = { xs, next: clamp(predict(MODEL, xs), 0, 100), last: last ? +last.poor : NaN, hist: mine };
    });
  }

  /* ---------- 6. SVG LINE CHART ---------- */
  function chart(el, series) {
    const W = 720, H = 300, m = { l: 44, r: 16, t: 14, b: 30 };
    const all = series.flatMap(s => s.pts);
    if (!all.length) { el.innerHTML = '<p class="sub">Walang data.</p>'; return; }
    const x0 = Math.min(...all.map(p => p.x)), x1 = Math.max(...all.map(p => p.x));
    const y1 = Math.max(10, Math.ceil(Math.max(...all.map(p => p.y)) / 10) * 10);
    const X = x => m.l + ((x - x0) / (x1 - x0 || 1)) * (W - m.l - m.r);
    const Y = y => H - m.b - (y / y1) * (H - m.t - m.b);
    const col = ['#0f766e', '#2563eb', '#d97706', '#9333ea', '#dc2626', '#0891b2', '#65a30d'];
    let g = '';
    for (let i = 0; i <= 4; i++) {
      const v = (y1 / 4) * i;
      g += `<line x1="${m.l}" x2="${W - m.r}" y1="${Y(v)}" y2="${Y(v)}" stroke="currentColor" opacity=".12"/>` +
           `<text x="${m.l - 6}" y="${Y(v) + 4}" font-size="11" text-anchor="end" fill="currentColor" opacity=".7">${v.toFixed(0)}%</text>`;
    }
    [...new Set(all.map(p => p.x))].sort((a, b) => a - b).forEach(x => {
      g += `<text x="${X(x)}" y="${H - 8}" font-size="11" text-anchor="middle" fill="currentColor" opacity=".7">${x}</text>`;
    });
    series.forEach((s, i) => {
      const c = s.color || col[i % col.length];
      const rec = s.pts.filter(p => !p.fc), fc = s.pts.filter(p => p.fc);
      const path = a => a.map((p, j) => (j ? 'L' : 'M') + X(p.x) + ' ' + Y(p.y)).join(' ');
      if (rec.length > 1) g += `<path d="${path(rec)}" fill="none" stroke="${c}" stroke-width="2"/>`;
      if (fc.length && rec.length) g += `<path d="${path([rec[rec.length - 1]].concat(fc))}" fill="none" stroke="${c}" stroke-width="2" stroke-dasharray="5 4"/>`;
      s.pts.forEach(p => {
        g += `<circle cx="${X(p.x)}" cy="${Y(p.y)}" r="${p.fc ? 4 : 3}" fill="${p.fc ? '#fff' : c}" stroke="${c}" stroke-width="2"><title>${s.name} ${p.x}: ${f1(p.y)}%${p.fc ? ' (forecast)' : ''}</title></circle>`;
      });
    });
    const legend = series.length > 1
      ? '<div style="display:flex;flex-wrap:wrap;gap:12px;font-size:12px;margin-top:6px">' +
        series.map((s, i) => `<span><b style="color:${s.color || col[i % col.length]}">●</b> ${s.name}</span>`).join('') + '</div>' : '';
    el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" style="width:100%;height:auto;color:inherit">${g}</svg>${legend}`;
  }

  /* ---------- 7. RENDER ---------- */
  function renderPredictors() {
    const box = document.getElementById('mlr-pred');
    if (!box || box.dataset.ready) return;
    box.dataset.ready = 1;
    box.innerHTML = PREDICTORS.map(p =>
      `<label style="display:inline-flex;gap:6px;align-items:center;margin:0 14px 6px 0;font-size:13px">` +
      `<input type="checkbox" value="${p.key}" ${DEFAULT_ON.includes(p.key) ? 'checked' : ''} onchange="renderAI()"> ${p.label}</label>`).join('');
  }

  function renderModel() {
    const el = document.getElementById('mlr-summary');
    if (!el) return;
    if (MODEL.error) { el.innerHTML = `<p class="sub" style="color:#b91c1c">${MODEL.error}</p>`; return; }
    const names = ['Intercept (β₀)'].concat(SEL.map((k, i) => `${PREDICTORS.find(p => p.key === k).label} (β${i + 1})`));
    const eq = 'Y = ' + f1(MODEL.beta[0]) + SEL.map((k, i) =>
      ` ${MODEL.beta[i + 1] < 0 ? '−' : '+'} ${f1(Math.abs(MODEL.beta[i + 1]))}·${k}`).join('') + ' + ε';
    el.innerHTML =
      `<p class="sub" style="margin:0 0 8px"><code>${eq}</code></p>` +
      `<p class="sub" style="margin:0 0 8px">n = ${MODEL.n} · R² = ${MODEL.r2.toFixed(3)} · Adj. R² = ${MODEL.adjR2.toFixed(3)} · RMSE = ${f1(MODEL.rmse)} pts · df = ${MODEL.df}</p>` +
      `<div class="tw"><table><thead><tr><th>Term</th><th>Coefficient</th><th>Std. error</th><th>t-stat</th><th>Significant (|t|&gt;2)</th></tr></thead><tbody>` +
      names.map((n, i) => `<tr><td>${n}</td><td>${MODEL.beta[i].toFixed(4)}</td><td>${MODEL.se[i].toFixed(4)}</td><td>${MODEL.t[i].toFixed(2)}</td><td>${Math.abs(MODEL.t[i]) > 2 ? 'Oo' : 'Hindi'}</td></tr>`).join('') +
      `</tbody></table></div>`;
  }

  function renderOverall() {
    const years = [...new Set(ROWS.map(r => +r.year))].sort((a, b) => a - b);
    const pts = years.map(y => {
      const v = ROWS.filter(r => +r.year === y && isFinite(r.poor)).map(r => +r.poor);
      return { x: y, y: v.reduce((a, b) => a + b, 0) / (v.length || 1) };
    });
    const note = document.getElementById('all-note');
    if (MODEL.error) { chart(document.getElementById('all-chart'), [{ name: 'Municipality', pts }]); note.textContent = MODEL.error; return; }
    const vals = Object.values(FC).map(f => f.next);
    const nextAvg = vals.reduce((a, b) => a + b, 0) / vals.length;
    pts.push({ x: NEXT, y: nextAvg, fc: true });
    chart(document.getElementById('all-chart'), [{ name: 'Municipality (average)', pts }]);
    const last = pts[pts.length - 2];
    note.textContent = `Forecast para sa ${NEXT}: ${f1(nextAvg)}% (mula ${f1(last.y)}% noong ${last.x}). Multiple linear regression gamit ang ${SEL.length} predictor; Adj. R² = ${MODEL.adjR2.toFixed(3)}.`;
  }

  function renderAll() {
    const h = document.getElementById('all-h'), body = document.getElementById('all-body');
    h.innerHTML = `<th>#</th><th>Barangay</th><th>Last recorded (${LAST})</th><th>Forecast (${NEXT})</th><th>Change</th>`;
    const list = Object.entries(FC).sort((a, b) => b[1].next - a[1].next);
    body.innerHTML = MODEL.error ? '' : list.map(([b, f], i) => {
      const d = f.next - f.last;
      return `<tr><td>${i + 1}</td><td>${b}</td><td>${f1(f.last)}%</td><td><b>${f1(f.next)}%</b></td>` +
             `<td style="color:${d > 0 ? '#b91c1c' : '#15803d'}">${d > 0 ? '▲' : '▼'} ${f1(Math.abs(d))}</td></tr>`;
    }).join('');
    chart(document.getElementById('multi-chart'), MODEL.error ? [] : list.map(([b, f]) => ({
      name: b,
      pts: f.hist.map(r => ({ x: +r.year, y: +r.poor })).concat([{ x: NEXT, y: f.next, fc: true }])
    })));
  }

  function renderOne() {
    const sel = document.getElementById('fc-b');
    if (!sel.options.length) sel.innerHTML = [...new Set(ROWS.map(r => r.barangay))].map(b => `<option>${b}</option>`).join('');
    const f = FC[sel.value], note = document.getElementById('fc-note');
    if (MODEL.error || !f) { document.getElementById('fc-chart').innerHTML = ''; note.textContent = MODEL.error || ''; return; }
    chart(document.getElementById('fc-chart'), [{
      name: sel.value,
      pts: f.hist.map(r => ({ x: +r.year, y: +r.poor })).concat([{ x: NEXT, y: f.next, fc: true }])
    }]);
    note.textContent = `${sel.value}: forecast ${f1(f.next)}% sa ${NEXT} (huling naitala: ${f1(f.last)}%). Ginamit na projected inputs: ` +
      SEL.map((k, i) => `${k} = ${f1(f.xs[i])}`).join(', ') + '.';
  }

  window.renderAI = async function () {
    try {
      renderPredictors();
      if (!ROWS.length) ROWS = await loadDataset();
      compute();
      renderModel(); renderOverall(); renderAll(); renderOne();
    } catch (e) {
      console.error(e);
      const n = document.getElementById('all-note');
      if (n) n.textContent = 'Hindi ma-load ang datos para sa AI Analysis.';
    }
  };
})();