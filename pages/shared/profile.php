<?php
if (!defined('COMBATY_RENDER')) { $page = 'profile'; require dirname(__DIR__, 2) . '/includes/layout.php'; return; }
?>
<!-- MY PROFILE (all roles) -->
<div class="view" id="view-profile"><div class="grid3">
<div class="box"><div class="bh"><div><h3>Profile details</h3><small>Update your name and contact details</small></div></div><div class="bb">
<div style="display:flex;gap:14px;align-items:center;margin-bottom:16px"><div class="av" id="p-av">?</div><div><div id="p-title" class="disp pg-profile-1">—</div><div class="sub" id="p-sub">—</div></div></div>
<div class="fg">
<div><label class="lab">Full name</label><input class="in" id="pf-name" maxlength="60"></div>
<div><label class="lab">Position / designation</label><input class="in" id="pf-pos" maxlength="60"></div>
<div><label class="lab">Email</label><input class="in" type="email" id="pf-mail" maxlength="80"></div>
<div><label class="lab">Contact number</label><input class="in" type="tel" id="pf-tel" maxlength="15"></div>
<div><label class="lab">Address</label><input class="in" id="pf-addr" maxlength="120"></div></div>
<div class="fg">
<div><label class="lab">Username</label><input class="in ro" id="pf-user" readonly></div>
<div><label class="lab">Role</label><input class="in ro" id="pf-role" readonly></div>
<div><label class="lab">Assigned barangay</label><input class="in ro" id="pf-brgy" readonly></div></div>
<p class="sub pg-profile-2">Username, role and barangay are set by the administrator.</p>
<button class="btn" onclick="saveProfile()">💾 Save profile</button> <button class="btn o" onclick="renderProfile()">Reset</button></div></div>
<div class="box"><div class="bh"><div><h3>Change password</h3><small>Use at least 6 characters</small></div></div><div class="bb">
<div class="grp"><label class="lab">Current password</label><input class="in" type="password" id="pw-cur" autocomplete="current-password"></div>
<div class="grp"><label class="lab">New password</label><input class="in" type="password" id="pw-new" autocomplete="new-password"></div>
<div class="grp"><label class="lab">Confirm new password</label><input class="in" type="password" id="pw-cf" autocomplete="new-password" onkeydown="if(event.key==='Enter')savePassword()"></div>
<button class="btn" onclick="savePassword()">🔒 Update password</button></div></div>
</div></div>
