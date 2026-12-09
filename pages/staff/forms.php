<?php
if (!defined('COMBATY_RENDER')) { $page = 'forms'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- STAFF: FORMS (the survey pop-up form is created by serve.js) -->
<div class="view" id="view-forms">
<div class="tb"><input class="in" id="f-q" placeholder="Search household head or ID..." oninput="renderForms()">
<button class="btn" onclick="openHH()">➕ Add household</button><button class="btn o" onclick="submitDrafts()">📤 Submit to Barangay</button></div>
<div class="box">
<div class="tw"><table><thead><tr><th>Household</th><th>Members</th><th>Poverty status</th><th>Form status</th><th>Geotag</th><th>Actions</th></tr></thead><tbody id="f-body"></tbody></table></div></div></div>
