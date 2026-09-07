<?php
if (!isset($baseUrl)) {
    if (!isset($config) || !is_array($config)) {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
    }
    $baseUrl = $config['url'];
}
$assetBase = htmlspecialchars(rtrim((string)$baseUrl, '/'), ENT_QUOTES, 'UTF-8');
$brand = \App\Helpers\Branding::current();
if (empty($brand['crawlers_allowed'])): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<?php if (!empty($brand['icon_url'])): ?>
<link rel="icon" href="<?php echo htmlspecialchars($brand['icon_url']); ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?php echo $assetBase; ?>/assets/css/fonts.css">
<link rel="stylesheet" href="<?php echo $assetBase; ?>/assets/css/bootstrap.min.css">
<link rel="stylesheet" href="<?php echo $assetBase; ?>/assets/css/bootstrap-icons.css">
<link rel="stylesheet" href="<?php echo $assetBase; ?>/assets/css/notify.css">
<link rel="stylesheet" href="<?php echo $assetBase; ?>/assets/css/wallpaper.css">
