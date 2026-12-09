<?php
if (!defined('COMBATY_RENDER')) { $page = 'brgy-reports'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- BARANGAY: REPORTS -->
<div class="view" id="view-brgy-reports">
<div class="tb"><select class="sel" id="br-f" onchange="renderBR()"><option value="">All submissions</option><option>Submitted</option><option>Under Review</option><option>Approved</option><option>Returned</option></select>
<button class="btn" onclick="genReport()">📄 Generate report</button></div>
<div class="box"><div class="bh"><div><h3>Trends</h3><small id="brt-sub">Poverty trend and survey submission trend</small></div></div><div class="bb" id="br-trend"></div></div>
<div class="box"><div class="bh"><div><h3>Submitted Forms</h3><small>Take action on forms submitted by Brgy Staff</small></div></div><div class="tw"><table><thead><tr><th>Household</th><th>Submitted by</th><th>Poverty status</th><th>Status</th><th>Remarks</th><th>Action</th></tr></thead><tbody id="br-body"></tbody></table></div></div>
<div id="rep-out"></div></div>
