<?php
if (!defined('COMBATY_RENDER')) { $page = 'system-logs'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: SYSTEM LOGS -->
<div class="view" id="view-system-logs">
<div class="tb"><input class="in" id="lg-q" placeholder="Search user, action, device or IP..." oninput="renderLogs()"><select class="sel" id="lg-t" onchange="renderLogs()"><option value="">All logs</option><option>Activity</option><option>User</option></select></div>
<div class="box"><div class="tw"><table><thead><tr><th>Date &amp; Time</th><th>Type</th><th>User</th><th>Role</th><th>Device</th><th>IP Address</th><th>Action</th></tr></thead><tbody id="lg-body"></tbody></table></div></div></div>
