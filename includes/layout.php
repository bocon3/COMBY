<?php
require_once __DIR__ . '/../config/session.php';
$routes = require __DIR__ . '/../config/routes.php';
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$base = rtrim(preg_replace('~/(?:pages/[^/]+/[^/]+|index)\.php$~', '', $script), '/').'/';
$roleViews = ['Administrator'=>['dashboard','system-logs','ai-analysis','ai-reports','brgy-submissions','poverty-data','users','profile'], 'Brgy Staff'=>['forms','geotag','profile'], 'Barangay'=>['brgy-dashboard','brgy-reports','map-view','notifications','profile']];
if ($page !== 'login' && !in_array($page, $roleViews[$_SESSION['role'] ?? ''] ?? [], true)) {
    header('Location: '.$base.'index.php'); exit;
}
header('Cache-Control: no-store');
define('COMBATY_RENDER', true);
function asset($s) { global $base; return htmlspecialchars($base.$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>ComBaTy — Community-Based Poverty Mapping | Manolo Fortich, Bukidnon</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Spectral:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= asset('assets/css/common.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/leaflet-original.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/pages/login.css') ?>">
<?php foreach ($routes as $name => $path): ?>
<link rel="stylesheet" href="<?= asset('assets/css/pages/'.$name.'.css') ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= asset('assets/css/pages/survey.css') ?>">
</head><body>
<?php require __DIR__.'/login.php'; ?>
<?php require __DIR__.'/sidebar.php'; ?>
<?php foreach ($routes as $path) require __DIR__.'/../'.$path; ?>
<?php require __DIR__.'/footer.php'; ?>
<script>
window.COMBATY = <?= json_encode(['base'=>$base,'page'=>$page,'routes'=>$routes], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
</script>
<script src="<?= asset('assets/js/app.js') ?>"></script>
<script src="<?= asset('assets/js/serve.js') ?>"></script>
<script src="<?= asset('assets/js/database.js') ?>"></script>
<!-- NEW: remove the "Forecasting and prediction" subtitle of AI Analysis -->
<script>NAV['ai-analysis'][2]='';</script>
</body></html>