<?php
if (!defined('COMBATY_RENDER')) { $page = 'ai-reports'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: AI REPORTS -->
<div class="view" id="view-ai-reports">
<div class="pg-ai-reports-1"><button class="btn" onclick="window.print()">🖨 Print report</button></div>
<div class="box"><div class="bh"><div><h3>Regression Summary</h3><small>Per-barangay model results</small></div></div><div class="tw"><table><thead><tr><th>Barangay</th><th>Survey years</th><th>Latest %</th><th>Trend (pp/yr)</th><th>R²</th><th>Direction</th><th>Next forecast</th><th>Predicted level</th></tr></thead><tbody id="ar1"></tbody></table></div></div>
<div class="box"><div class="bh"><div><h3>Forecast Table</h3><small>Projected poor household proportion for the next three surveys</small></div></div><div class="tw"><table><thead><tr id="ar2h"></tr></thead><tbody id="ar2"></tbody></table></div></div>
<div class="box"><div class="bh"><div><h3>Historical Records Used</h3></div></div><div class="tw"><table><thead><tr><th>Barangay</th><th>Year</th><th>No. of HH</th><th>Poor HH</th><th>Poor HH %</th></tr></thead><tbody id="ar3"></tbody></table></div></div></div>
