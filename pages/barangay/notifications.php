<?php
if (!defined('COMBATY_RENDER')) { $page = 'notifications'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- BARANGAY: NOTIFICATIONS -->
<div class="view" id="view-notifications"><div class="box"><div class="bh"><h3>Notifications</h3><button class="btn o" onclick="readAll()">Mark all as read</button></div><div class="bb" id="nt-body"></div></div></div>
