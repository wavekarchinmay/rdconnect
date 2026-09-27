<?php
use App\Helpers\Session;
use App\Helpers\CSRF;

Session::start();
$notifyFlash = null;
foreach (['error', 'warning', 'success'] as $flashKey) {
    $flashMsg = Session::flash($flashKey);
    if ($flashMsg) {
        $notifyFlash = ['status' => $flashKey, 'message' => $flashMsg];
        break;
    }
}
if (!isset($baseUrl)) {
    if (!isset($config) || !is_array($config)) {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
    }
    $baseUrl = $config['url'];
}
$assetBase = htmlspecialchars(rtrim((string)$baseUrl, '/'), ENT_QUOTES, 'UTF-8');
?>
<div id="rdc-toasts" class="rdc-toast-stack" aria-live="polite" aria-atomic="true"></div>
<script>
window.RDC = window.RDC || {};
window.RDC.baseUrl = <?php echo json_encode(rtrim((string)$baseUrl, '/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.RDC.csrf = <?php echo json_encode(CSRF::generate(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.RDC.flash = <?php echo json_encode($notifyFlash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
</script>
<script src="<?php echo $assetBase; ?>/assets/js/app.js"></script>
