<?php
if (!defined('COMBATY_RENDER')) { $page = 'brgy-submissions'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<div class="view" id="view-brgy-submissions"><div class="stats pg-brgy-submissions-1" id="trk-stats"></div><div class="box"><div class="bh"><div><h3>Barangay Submission Tracker</h3><small>Every tracked barangay and its latest report, so no barangay is missed</small></div></div><div class="tw"><table><thead><tr><th>Barangay</th><th>Forms on file</th><th>Reports sent</th><th>Latest report</th><th>Status</th></tr></thead><tbody id="trk-body"></tbody></table></div></div><div class="box"><div class="bh"><div><h3>Reports from Barangays</h3><small>Action taken reports submitted by Barangay officials</small></div></div><div class="tb pg-brgy-submissions-2"><input class="in" id="sb-q" placeholder="Search report, barangay or submitter..." oninput="renderSubs()"><select class="sel" id="sb-b" onchange="renderSubs()"></select><select class="sel" id="sb-s" onchange="renderSubs()"><option value="">All statuses</option><option>Submitted</option><option>Received</option></select><button class="btn o" onclick="$('sb-q').value='';$('sb-b').value='';$('sb-s').value='';renderSubs()">Clear</button></div><div class="sub pg-brgy-submissions-3" id="sb-count"></div><div class="tw"><table><thead><tr><th>Report</th><th>Barangay</th><th>Submitted by</th><th>Forms</th><th>Status</th><th>Actions</th></tr></thead><tbody id="sub-body"></tbody></table></div></div></div>

<script>
/* ── DOWNLOAD BUTTON SA KADA REPORT ──
   Gidugang sa Actions column tupad sa mata. Ang CSV format kay
   Barangay,Year,Households,Poor  -> direkta i-upload sa AI Analysis. */
(function () {
  // Posibleng ngalan sa variable sa reports sa imong JS (i-dugang kung lahi)
  const DATA_NAMES = ['SUBMISSIONS', 'SUBS', 'REPORTS', 'BRGY_REPORTS', 'BARANGAY_REPORTS'];

  function globalVar(name) {
    try { return (0, eval)('typeof ' + name + ' !== "undefined" ? ' + name + ' : null'); } catch (e) { return null; }
  }
  function findReport(id) {
    for (const n of DATA_NAMES) {
      const arr = globalVar(n);
      if (Array.isArray(arr)) {
        const r = arr.find(x => x && (x.id === id || x.code === id || x.report === id || x.no === id));
        if (r) return r;
      }
    }
    return null;
  }
  function isPoor(f) {
    const v = f && (f.poverty ?? f.povertyStatus ?? f.poverty_status ?? f.classification ?? f.status_poverty ?? f.level);
    return typeof v === 'string' && /poor/i.test(v) && !/non|not/i.test(v);
  }

  window.dlReport = function (id, barangay, year, hhFromRow) {
    const r = findReport(id);
    let hh = hhFromRow, poor = null;
    if (r && Array.isArray(r.forms)) {
      hh = r.forms.length;
      const withInfo = r.forms.some(f => f && typeof f === 'object');
      if (withInfo) poor = r.forms.filter(isPoor).length;
    }
    if (poor === null) {
      const a = prompt(`Report ${id} - ${barangay} (${year})\n\nThis report has ${hh} household form(s).\nHow many of them are POOR households?\n\nEnter a number from 0 to ${hh}:`, '');
      if (a === null) return;
      poor = parseInt(a, 10);
      if (!(poor >= 0 && poor <= hh)) { alert(`Invalid number. Please enter a whole number from 0 to ${hh}.`); return; }
    }
    const csv = 'Barangay,Year,Households,Poor\n' + `"${String(barangay).replace(/"/g, '""')}",${year},${hh},${poor}\n`;
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = `${id}_${barangay}_${year}.csv`.replace(/\s+/g, '_');
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  };

  function addButtons() {
    document.querySelectorAll('#sub-body tr').forEach(tr => {
      if (tr.dataset.dl || tr.cells.length < 6) return;
      // innerText keeps line breaks, so "RP-010" and the date are not glued together
      const txt = el => (el.innerText || el.textContent || '').trim();
      const idCell = txt(tr.cells[0]);
      const id = (idCell.match(/RP-\d+/i) || [])[0];
      if (!id) return;
      tr.dataset.dl = '1';
      const year = +((idCell.match(/(\d{4})-\d{2}-\d{2}/) || [])[1]) || new Date().getFullYear();
      const brgy = txt(tr.cells[1]);
      const hh = parseInt((txt(tr.cells[3]).split(/\r?\n/)[0].match(/\d+/) || [0])[0], 10) || 0;
      const b = document.createElement('button');
      b.className = 'btn o';
      b.title = 'Download';
      b.textContent = '⬇';
      b.style.marginLeft = '6px';
      b.addEventListener('click', () => window.dlReport(id, brgy, year, hh));
      tr.cells[tr.cells.length - 1].appendChild(b);
    });
  }

  const tb = document.getElementById('sub-body');
  new MutationObserver(addButtons).observe(tb, { childList: true });
  addButtons();
})();
</script>