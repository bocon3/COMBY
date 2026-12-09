<?php
if (!defined('COMBATY_RENDER')) { $page = 'geotag'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- STAFF: GEOTAG (live location) -->
<div class="view" id="view-geotag">
<div class="note"><b>Live location:</b> tap <b>Start live location</b> to see your position update on the map in real time. Select a household, stand at its location, tap <b>Tag at my location</b>, then <b>Save geotag</b>. You can also tap the map to place a pin manually. Location access requires HTTPS and your permission.</div>
<div class="gsplit"><div class="box"><div class="bh"><h3>Households</h3></div><div class="bb" id="g-list" style="max-height:400px;overflow:auto"></div>
<div class="bb pg-geotag-1"><div id="live-st" class="sub pg-geotag-2">⚪ Live location is off.</div><div id="g-info" class="sub pg-geotag-3">No household selected.</div>
<button class="btn live" id="live-btn" onclick="toggleLive()">📡 Start live location</button><button class="btn" onclick="tagHere()">🎯 Tag at my location</button><button class="btn" onclick="saveGeo()">📍 Save geotag</button></div></div>
<div class="box"><div id="geo-map" class="map" style="height:460px"></div></div></div></div>
