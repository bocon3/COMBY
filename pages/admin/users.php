<?php
if (!defined('COMBATY_RENDER')) { $page = 'users'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- ADMIN: USERS -->
<div class="view" id="view-users">
<div class="box"><div class="bh"><div><h3>System Accounts</h3><small>Create accounts for Brgy Staff and Barangay officials</small></div><button class="btn" onclick="toggleAcc()">➕ Create account</button></div>
<div class="form" id="acc-f"><div class="fg">
<div><label class="lab">Username</label><input class="in" id="au"></div><div><label class="lab">Password</label><input class="in" type="password" id="ap"></div>
<div><label class="lab">Role</label><select class="sel" id="ar"><option>Brgy Staff</option><option>Barangay</option></select></div>
<div><label class="lab">Assigned barangay</label><select class="sel" id="ab"></select></div></div>
<button class="btn" onclick="createAcc()">💾 Save</button> <button class="btn o" onclick="toggleAcc()">Cancel</button></div>
<div class="tw"><table><thead><tr><th>Username</th><th>Role</th><th>Barangay</th><th>Status</th><th>Actions</th></tr></thead><tbody id="us-body"></tbody></table></div></div></div>
