<?php
if (!defined('COMBATY_RENDER')) { $page = 'dashboard'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: DASHBOARD -->
<div class="view" id="view-dashboard">
<div class="stats">
<div class="sc high"><small>High Poverty Barangays</small><b id="s-high">0</b><span>70% and above</span></div>
<div class="sc mod"><small>Moderate</small><b id="s-mod">0</b><span>40% – 69.99%</span></div>
<div class="sc vlow"><small>Low</small><b id="s-low">0</b><span>Below 40%</span></div>
</div>
<div class="grid2">
<div class="box"><div class="bh"><div><h3>Barangay Poverty Map</h3><small>Classification by poverty incidence · overall average <b id="avg">0%</b></small></div></div><div id="dash-map" class="map"></div></div>
<div class="box"><div class="bh"><h3>Top Barangays by Poverty Incidence</h3></div><div class="bb tw"><table><thead><tr><th>#</th><th>Barangay</th><th>Level</th><th>Poverty %</th></tr></thead><tbody id="top-body"></tbody></table></div></div>
</div></div>
