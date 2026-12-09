<?php
if (!defined('COMBATY_RENDER')) { $page = 'poverty-data'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: POVERTY DATA -->
<div class="view" id="view-poverty-data">
<div class="note">Historical figures for 2019, 2023 and 2025 and the Lunocan/Ticala values are <b>placeholders</b> — replace them with real survey data.</div>
<div class="box"><div class="bh"><div><h3>Historical Trend Records</h3><small>Poor household magnitude and proportion by year</small></div><button class="btn" onclick="tog('rec-f')">➕ Add record</button></div>
<div class="form" id="rec-f"><div class="fg">
<div><label class="lab">Barangay</label><select class="sel" id="rb"></select></div>
<div><label class="lab">Year</label><select class="sel" id="ry"><option>2019</option><option>2021</option><option>2023</option><option selected>2025</option></select></div>
<div><label class="lab">No. of Households</label><input class="in" type="number" min="0" id="rh"></div>
<div><label class="lab">Poor HH Magnitude</label><input class="in" type="number" min="0" id="rm"></div></div>
<button class="btn" onclick="saveRec()">💾 Save</button> <button class="btn o" onclick="tog('rec-f')">Cancel</button></div>
<div class="tb pg-poverty-data-1"><input class="in" id="rec-q" placeholder="Search barangay or year..." oninput="renderPD()"><select class="sel" id="rec-b" onchange="renderPD()"></select><select class="sel" id="rec-y" onchange="renderPD()"><option value="">All years</option><option>2019</option><option>2021</option><option>2023</option><option>2025</option></select><button class="btn o" onclick="clearRecFilter()">Clear</button></div>
<div class="sub pg-poverty-data-2" id="rec-count"></div>
<div class="tw"><table><thead><tr><th>Barangay</th><th>Year</th><th>No. of HH</th><th>Poor HH</th><th>Poor HH %</th><th></th></tr></thead><tbody id="rec-body"></tbody></table></div></div>
<div class="box"><div class="bh"><div><h3>Barangay Indicators</h3><small>Classification: Below 40% Low · 40–69.99% Moderate · 70%+ High</small></div><button class="btn" onclick="tog('bg-f')">➕ Add barangay</button></div>
<div class="form" id="bg-f"><div class="fg">
<div><label class="lab">Name</label><input class="in" id="bn"></div><div><label class="lab">Poverty incidence (%)</label><input class="in" type="number" step="0.01" id="bp"></div>
<div><label class="lab">Households surveyed</label><input class="in" type="number" id="bh"></div><div><label class="lab">Latitude</label><input class="in" type="number" step="0.0001" id="bla"></div><div><label class="lab">Longitude</label><input class="in" type="number" step="0.0001" id="blo"></div></div>
<button class="btn" onclick="saveBgy()">💾 Save</button> <button class="btn o" onclick="tog('bg-f')">Cancel</button></div>
<div class="tw"><table><thead><tr><th>Barangay</th><th>Households</th><th>Level</th><th>Incidence</th><th></th></tr></thead><tbody id="bg-body"></tbody></table></div></div></div>
