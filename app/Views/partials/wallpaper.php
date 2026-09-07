<?php
$brand = $brand ?? \App\Helpers\Branding::current();
$surface = $wallpaperSurface ?? 'panel';
$url = $surface === 'login'
    ? (string)($brand['wallpaper_login_url'] ?? '')
    : (string)($brand['wallpaper_panel_url'] ?? '');
if ($url === '') {
    return;
}
$opacity = $surface === 'login'
    ? (int)($brand['wallpaper_login_opacity'] ?? 32)
    : (int)($brand['wallpaper_panel_opacity'] ?? 32);
$blur = $surface === 'login'
    ? (int)($brand['wallpaper_login_blur'] ?? 14)
    : (int)($brand['wallpaper_panel_blur'] ?? 14);
$alpha = max(0, min(100, $opacity)) / 100;
$blurPx = max(0, min(40, $blur));
$safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
?>
<div class="rdc-wallpaper" data-wallpaper-surface="<?php echo htmlspecialchars($surface, ENT_QUOTES, 'UTF-8'); ?>" style="--rdc-scrim-alpha: <?php echo htmlspecialchars((string)$alpha, ENT_QUOTES, 'UTF-8'); ?>; --rdc-wallpaper-blur: <?php echo (int)$blurPx; ?>px;">
    <img class="rdc-wallpaper-img" src="<?php echo $safeUrl; ?>" alt="" decoding="async" draggable="false">
    <div class="rdc-wallpaper-scrim"></div>
</div>
