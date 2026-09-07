<?php
if (!isset($baseUrl)) {
    if (!isset($config) || !is_array($config)) {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
    }
    $baseUrl = $config['url'];
}
$assetBase = rtrim((string)$baseUrl, '/');
$cssRoot = dirname(__DIR__, 3) . '/public/';
foreach (\App\Helpers\Theme::stylesheets() as $themeSheet) {
    $abs = $cssRoot . $themeSheet;
    $ver = is_file($abs) ? (string)filemtime($abs) : '1';
    $href = htmlspecialchars($assetBase . '/' . $themeSheet . '?v=' . $ver, ENT_QUOTES, 'UTF-8');
    echo '<link rel="stylesheet" href="' . $href . '">' . "\n";
}
$chromeCss = \App\Helpers\Chrome::css();
if ($chromeCss !== '') {
    echo '<style id="rdc-chrome">' . $chromeCss . '</style>' . "\n";
}
?>
