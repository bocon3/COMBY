<?php
if (!defined('COMBATY_RENDER')) { $page = 'map-view'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- BARANGAY: MAP -->
<div class="view" id="view-map-view"><div style="flex:1;position:relative;min-height:440px"><div id="full-map" style="position:absolute;inset:0;background:#e8e4dc"></div>
<div class="leg"><b>Household status (visited areas)</b><div><i class="pg-map-view-1"></i>Returned</div><div><i class="pg-map-view-2"></i>Under review</div><div><i class="pg-map-view-3"></i>Submitted</div><div><i class="pg-map-view-4"></i>Approved</div><div><i class="pg-map-view-5"></i>Draft</div></div></div></div>
