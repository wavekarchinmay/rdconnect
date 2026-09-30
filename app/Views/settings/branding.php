<?php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;
$brand = $brand ?? \App\Helpers\Branding::current();
$themePacks = $themePacks ?? \App\Helpers\Theme::packs();
$currentPack = $currentPack ?? \App\Helpers\Theme::id();
$defaultMode = $defaultMode ?? 'dark';
$chrome = $chrome ?? \App\Helpers\Chrome::get();
$chromeSurfaces = $chromeSurfaces ?? \App\Helpers\Chrome::surfaces();

if (!function_exists('rdcChromeColorField')) {
    function rdcChromeColorField(string $name, string $value, string $label): void {
        $picker = $value !== '' ? $value : '#808080';
        echo '<div class="chrome-field chrome-field-color">';
        echo '<span class="chrome-field-label">' . htmlspecialchars($label) . '</span>';
        echo '<div class="chrome-color">';
        echo '<input type="color" class="chrome-picker" value="' . htmlspecialchars($picker) . '" aria-label="' . htmlspecialchars($label) . '">';
        echo '<input type="text" class="form-control chrome-value" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '" placeholder="theme default" maxlength="7" spellcheck="false" autocomplete="off">';
        echo '<button type="button" class="btn btn-sm btn-outline-secondary chrome-clear" title="Use theme default">&times;</button>';
        echo '</div></div>';
    }
    function rdcChromeRangeField(string $name, string $value, array $spec): void {
        $min = (int)($spec['min'] ?? 0);
        $max = (int)($spec['max'] ?? 100);
        $suffix = (string)($spec['suffix'] ?? '');
        $slider = $value !== '' ? $value : (string)(int)(($min + $max) / 2);
        echo '<div class="chrome-field chrome-field-range">';
        echo '<span class="chrome-field-label">' . htmlspecialchars($spec['label']) . '</span>';
        echo '<input type="range" class="form-range chrome-slider" min="' . $min . '" max="' . $max . '" step="1" value="' . htmlspecialchars($slider) . '">';
        echo '<div class="chrome-range-meta">';
        echo '<input type="text" class="form-control chrome-value" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '" placeholder="default" inputmode="numeric" autocomplete="off">';
        echo '<span class="chrome-suffix">' . htmlspecialchars($suffix) . '</span>';
        echo '<button type="button" class="btn btn-sm btn-outline-secondary chrome-clear" title="Use theme default">&times;</button>';
        echo '</div></div>';
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0">Appearance &amp; site visibility</h5>
            </div>
            <div class="card-body p-4">
                <form action="<?php echo htmlspecialchars($baseUrl); ?>/settings/branding" method="POST" enctype="multipart/form-data" data-no-ajax>
                    <?php echo CSRF::input(); ?>
                    <input type="hidden" name="ui_chrome_json" id="ui_chrome_json" value="">

                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-medium d-block mb-2">Panel theme</label>
                        <p class="text-secondary small mb-3">Classic is the original look. Other packs change chrome (sidebar, type, cards) — not just color. Dark/light still uses the header sun/moon control.</p>
                        <div class="theme-pack-grid">
                            <?php foreach ($themePacks as $packId => $packMeta): ?>
                                <label class="theme-pack-card <?php echo ($currentPack === $packId) ? 'is-selected' : ''; ?>">
                                    <input type="radio" name="ui_pack" value="<?php echo htmlspecialchars($packId); ?>" <?php echo ($currentPack === $packId) ? 'checked' : ''; ?>>
                                    <div class="theme-thumb theme-thumb-<?php echo htmlspecialchars($packId); ?>" aria-hidden="true">
                                        <div class="th-side"></div>
                                        <div class="th-main"><div class="th-bar"></div><div class="th-card"></div></div>
                                    </div>
                                    <div class="theme-pack-meta">
                                        <div class="theme-pack-name"><?php echo htmlspecialchars($packMeta['name']); ?></div>
                                        <div class="theme-pack-sub">Looks like <?php echo htmlspecialchars($packMeta['looks_like']); ?></div>
                                        <span class="theme-pack-engine"><?php echo htmlspecialchars($packMeta['engine_label']); ?></span>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-medium" for="default_color_mode">Default color mode</label>
                        <select class="form-select form-control-custom" id="default_color_mode" name="default_color_mode">
                            <option value="dark" <?php echo (($defaultMode ?? 'dark') === 'dark') ? 'selected' : ''; ?>>Dark</option>
                            <option value="light" <?php echo (($defaultMode ?? 'dark') === 'light') ? 'selected' : ''; ?>>Light</option>
                        </select>
                        <div class="form-text text-secondary">Used on the login page and for users who have not chosen a mode. Each user's light or dark choice takes priority.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-medium d-block mb-2">Chrome customization</label>
                        <p class="text-secondary small mb-3">Empty fields keep the selected theme pack. Switch Dark/Light, then edit a section. Preview applies live on this page; save to keep it.</p>

                        <div class="chrome-editor" data-active-mode="<?php echo htmlspecialchars(\App\Helpers\Theme::mode()); ?>">
                            <div class="chrome-mode-switch" role="tablist">
                                <button type="button" data-chrome-mode="dark" class="<?php echo \App\Helpers\Theme::mode() !== 'light' ? 'is-active' : ''; ?>">Dark</button>
                                <button type="button" data-chrome-mode="light" class="<?php echo \App\Helpers\Theme::mode() === 'light' ? 'is-active' : ''; ?>">Light</button>
                            </div>

                            <details class="chrome-section" open>
                                <summary>
                                    <span>
                                        <span class="chrome-section-title">Accent colors</span>
                                        <span class="chrome-section-help">Primary and secondary carry through active nav, buttons, focus rings, and gradients.</span>
                                    </span>
                                </summary>
                                <div class="chrome-section-body">
                                    <div class="chrome-section-tools">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-chrome-reset="accents">Reset accents</button>
                                    </div>
                                    <?php foreach (['dark', 'light'] as $mode): ?>
                                        <div class="chrome-pane" data-mode="<?php echo $mode; ?>">
                                            <div class="chrome-grid">
                                                <?php
                                                rdcChromeColorField('ui_chrome[' . $mode . '][primary]', (string)($chrome[$mode]['primary'] ?? ''), 'Primary');
                                                rdcChromeColorField('ui_chrome[' . $mode . '][secondary]', (string)($chrome[$mode]['secondary'] ?? ''), 'Secondary');
                                                ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>

                            <?php $chromeOpen = ['sidebar' => true]; ?>
                            <?php foreach ($chromeSurfaces as $surfaceId => $surface): ?>
                                <details class="chrome-section" data-chrome-surface="<?php echo htmlspecialchars($surfaceId); ?>" <?php echo !empty($chromeOpen[$surfaceId]) ? 'open' : ''; ?>>
                                    <summary>
                                        <span>
                                            <span class="chrome-section-title"><?php echo htmlspecialchars($surface['label']); ?></span>
                                            <span class="chrome-section-help"><?php echo htmlspecialchars($surface['help']); ?></span>
                                        </span>
                                    </summary>
                                    <div class="chrome-section-body">
                                        <div class="chrome-section-tools">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-chrome-reset="<?php echo htmlspecialchars($surfaceId); ?>">Reset <?php echo htmlspecialchars($surface['label']); ?></button>
                                        </div>
                                        <?php foreach (['dark', 'light'] as $mode): ?>
                                            <div class="chrome-pane" data-mode="<?php echo $mode; ?>">
                                                <div class="chrome-grid">
                                                    <?php foreach ($surface['fields'] as $fieldId => $fieldSpec): ?>
                                                        <?php
                                                        $fname = 'ui_chrome[' . $mode . '][' . $surfaceId . '][' . $fieldId . ']';
                                                        $fval = (string)($chrome[$mode][$surfaceId][$fieldId] ?? '');
                                                        if (($fieldSpec['type'] ?? '') === 'range') {
                                                            rdcChromeRangeField($fname, $fval, $fieldSpec);
                                                        } else {
                                                            rdcChromeColorField($fname, $fval, $fieldSpec['label']);
                                                        }
                                                        ?>
                                                    <?php endforeach; ?>
                                                    <?php if ($surfaceId === 'login'): ?>
                                                        <div class="chrome-login-preview">
                                                            <div class="chrome-login-preview-card" data-login-preview="<?php echo $mode; ?>">
                                                                <div class="fw-bold mb-1">Sign in</div>
                                                                <div class="small opacity-75">Login card preview for <?php echo $mode; ?> mode</div>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($surfaceId === 'twofactor'): ?>
                                                        <div class="chrome-login-preview">
                                                            <div class="chrome-login-preview-card" data-twofactor-preview="<?php echo $mode; ?>">
                                                                <div class="fw-bold mb-1" data-twofactor-part="heading">2-Step Verification</div>
                                                                <div class="small mb-2" data-twofactor-part="muted">Enter your authentication code</div>
                                                                <div class="small mb-2" data-twofactor-part="text">Please enter the 6-digit code.</div>
                                                                <div class="rounded border px-2 py-1 mb-2" data-twofactor-part="input">000000</div>
                                                                <div class="rounded px-2 py-1 text-center fw-semibold" data-twofactor-part="button">Verify &amp; Login</div>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($surfaceId === 'button' || $surfaceId === 'login_button'): ?>
                                                        <div class="chrome-login-preview">
                                                            <button type="button" class="btn btn-premium" data-button-preview="<?php echo htmlspecialchars($surfaceId); ?>" data-preview-mode="<?php echo $mode; ?>">
                                                                <?php echo $surfaceId === 'login_button' ? 'Sign In' : 'Save'; ?>
                                                            </button>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($surfaceId === 'tab'): ?>
                                                        <div class="chrome-login-preview">
                                                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                                                <button type="button" class="nav-link nav-tab-custom" tabindex="-1">Inactive</button>
                                                                <button type="button" class="nav-link nav-tab-custom active" tabindex="-1">Active</button>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>

                            <button type="button" class="btn btn-outline-secondary btn-sm mt-1" data-chrome-reset="all">Reset all chrome to theme defaults</button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-secondary small fw-medium" for="brand_name">Application name</label>
                        <input type="text" class="form-control form-control-custom" id="brand_name" name="brand_name" maxlength="80" required value="<?php echo htmlspecialchars($brand['name']); ?>">
                        <div class="text-secondary small mt-1">Shown in the sidebar, login screen, page titles, and authenticator labels.</div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-medium">Logo</label>
                            <?php if (!empty($brand['logo_url'])): ?>
                                <div class="mb-2 p-3 rounded-3 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,.2); min-height: 72px;">
                                    <img src="<?php echo htmlspecialchars($brand['logo_url']); ?>" alt="Current logo" style="max-height: 56px; max-width: 100%;">
                                </div>
                            <?php else: ?>
                                <p class="text-secondary small">Using the default text mark.</p>
                            <?php endif; ?>
                            <input type="file" class="form-control form-control-custom" name="logo" accept=".png,.jpg,.jpeg,.webp,.gif,.svg,image/*">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                                <label class="form-check-label text-secondary small" for="remove_logo">Remove custom logo</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-medium">Icon / favicon</label>
                            <?php if (!empty($brand['icon_url'])): ?>
                                <div class="mb-2 p-3 rounded-3 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,.2); min-height: 72px;">
                                    <img src="<?php echo htmlspecialchars($brand['icon_url']); ?>" alt="Current icon" style="max-height: 40px; max-width: 40px;">
                                </div>
                            <?php else: ?>
                                <p class="text-secondary small">Using the default tab icon.</p>
                            <?php endif; ?>
                            <input type="file" class="form-control form-control-custom" name="icon" accept=".png,.jpg,.jpeg,.webp,.gif,.svg,.ico,image/*">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_icon" value="1" id="remove_icon">
                                <label class="form-check-label text-secondary small" for="remove_icon">Remove custom icon</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-medium">Login wallpaper (optional)</label>
                            <?php if (!empty($brand['wallpaper_login_url'])): ?>
                                <div class="mb-2 rounded-3 overflow-hidden position-relative" style="height: 96px; background: #111;">
                                    <img src="<?php echo htmlspecialchars($brand['wallpaper_login_url']); ?>" alt="" data-preview-blur="login" style="width:100%;height:96px;object-fit:cover;object-position:center;filter:blur(<?php echo max(0, ((int)($brand['wallpaper_login_blur'] ?? 14)) / 4); ?>px);">
                                    <div class="wallpaper-preview-scrim" data-preview-scrim="login" style="position:absolute;inset:0;background:rgba(0,0,0,<?php echo ((int)($brand['wallpaper_login_opacity'] ?? 32)) / 100; ?>);"></div>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control form-control-custom" name="wallpaper_login" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_wallpaper_login" value="1" id="remove_wallpaper_login">
                                <label class="form-check-label text-secondary small" for="remove_wallpaper_login">Remove login wallpaper</label>
                            </div>
                            <label class="form-label text-secondary small fw-medium mt-3 mb-1" for="wallpaper_login_opacity">Overlay (live)</label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="range" class="form-range flex-grow-1" min="0" max="100" step="1" id="wallpaper_login_opacity" name="wallpaper_login_opacity" data-scrim-live="login" value="<?php echo (int)($brand['wallpaper_login_opacity'] ?? 32); ?>">
                                <span class="small text-nowrap" id="wallpaper_login_opacity_val"><?php echo (int)($brand['wallpaper_login_opacity'] ?? 32); ?>%</span>
                            </div>
                            <div class="text-secondary small mt-1">0% shows the photo clearly. Higher values dim it so login text stays readable.</div>
                            <label class="form-label text-secondary small fw-medium mt-3 mb-1" for="wallpaper_login_blur">Blur (live)</label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="range" class="form-range flex-grow-1" min="0" max="40" step="1" id="wallpaper_login_blur" name="wallpaper_login_blur" data-blur-live="login" value="<?php echo (int)($brand['wallpaper_login_blur'] ?? 14); ?>">
                                <span class="small text-nowrap" id="wallpaper_login_blur_val"><?php echo (int)($brand['wallpaper_login_blur'] ?? 14); ?>px</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-medium">Admin panel wallpaper (optional)</label>
                            <?php if (!empty($brand['wallpaper_panel_url'])): ?>
                                <div class="mb-2 rounded-3 overflow-hidden position-relative" style="height: 96px; background: #111;">
                                    <img src="<?php echo htmlspecialchars($brand['wallpaper_panel_url']); ?>" alt="" data-preview-blur="panel" style="width:100%;height:96px;object-fit:cover;object-position:center;filter:blur(<?php echo max(0, ((int)($brand['wallpaper_panel_blur'] ?? 14)) / 4); ?>px);">
                                    <div class="wallpaper-preview-scrim" data-preview-scrim="panel" style="position:absolute;inset:0;background:rgba(0,0,0,<?php echo ((int)($brand['wallpaper_panel_opacity'] ?? 32)) / 100; ?>);"></div>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control form-control-custom" name="wallpaper_panel" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_wallpaper_panel" value="1" id="remove_wallpaper_panel">
                                <label class="form-check-label text-secondary small" for="remove_wallpaper_panel">Remove panel wallpaper</label>
                            </div>
                            <label class="form-label text-secondary small fw-medium mt-3 mb-1" for="wallpaper_panel_opacity">Overlay (live)</label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="range" class="form-range flex-grow-1" min="0" max="100" step="1" id="wallpaper_panel_opacity" name="wallpaper_panel_opacity" data-scrim-live="panel" value="<?php echo (int)($brand['wallpaper_panel_opacity'] ?? 32); ?>">
                                <span class="small text-nowrap" id="wallpaper_panel_opacity_val"><?php echo (int)($brand['wallpaper_panel_opacity'] ?? 32); ?>%</span>
                            </div>
                            <div class="text-secondary small mt-1">Drag to preview this page. Save appearance to keep it.</div>
                            <label class="form-label text-secondary small fw-medium mt-3 mb-1" for="wallpaper_panel_blur">Blur (live)</label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="range" class="form-range flex-grow-1" min="0" max="40" step="1" id="wallpaper_panel_blur" name="wallpaper_panel_blur" data-blur-live="panel" value="<?php echo (int)($brand['wallpaper_panel_blur'] ?? 14); ?>">
                                <span class="small text-nowrap" id="wallpaper_panel_blur_val"><?php echo (int)($brand['wallpaper_panel_blur'] ?? 14); ?>px</span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3 p-3 mb-4" style="background: rgba(99, 102, 241, 0.1); border: 1px solid rgba(99, 102, 241, 0.2);">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="crawlers_allowed" name="crawlers_allowed" value="1" <?php echo !empty($brand['crawlers_allowed']) ? 'checked' : ''; ?>>
                            <label class="form-check-label text-light fw-medium" for="crawlers_allowed">Allow search engines and crawlers to index this site</label>
                        </div>
                        <p class="text-secondary small mb-0 mt-2">
                            Leave this off for a private remote-desktop panel. When off, <code>robots.txt</code> disallows all crawlers and pages send <code>noindex</code>.
                            When on, login and the Guacamole proxy stay disallowed.
                        </p>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2 me-1"></i>Save appearance
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll("[data-scrim-live]").forEach(function (input) {
    input.addEventListener("input", function () {
        var value = Math.max(0, Math.min(100, parseInt(input.value, 10) || 0));
        var alpha = value / 100;
        var surface = input.getAttribute("data-scrim-live");
        var label = document.getElementById(input.id + "_val");
        if (label) {
            label.textContent = value + "%";
        }
        document.querySelectorAll(".rdc-wallpaper").forEach(function (el) {
            var match = el.getAttribute("data-wallpaper-surface");
            if (!match || match === surface) {
                el.style.setProperty("--rdc-scrim-alpha", String(alpha));
            }
        });
        document.querySelectorAll("[data-preview-scrim=\"" + surface + "\"]").forEach(function (el) {
            el.style.background = "rgba(0,0,0," + alpha + ")";
        });
    });
});
document.querySelectorAll("[data-blur-live]").forEach(function (input) {
    input.addEventListener("input", function () {
        var value = Math.max(0, Math.min(40, parseInt(input.value, 10) || 0));
        var surface = input.getAttribute("data-blur-live");
        var label = document.getElementById(input.id + "_val");
        if (label) {
            label.textContent = value + "px";
        }
        document.querySelectorAll(".rdc-wallpaper").forEach(function (el) {
            var match = el.getAttribute("data-wallpaper-surface");
            if (!match || match === surface) {
                el.style.setProperty("--rdc-wallpaper-blur", value + "px");
            }
        });
        document.querySelectorAll("[data-preview-blur=\"" + surface + "\"]").forEach(function (el) {
            el.style.filter = "blur(" + (value / 4) + "px)";
        });
    });
});

(function () {
    function parseName(name) {
        var m = String(name || "").match(/^ui_chrome\[(dark|light)\]\[([^\]]+)\](?:\[([^\]]+)\])?$/);
        if (!m) return null;
        return { mode: m[1], key: m[2], field: m[3] || "" };
    }
    function hexRgb(hex) {
        hex = String(hex || "").replace("#", "").trim();
        if (hex.length === 3) hex = hex.charAt(0) + hex.charAt(0) + hex.charAt(1) + hex.charAt(1) + hex.charAt(2) + hex.charAt(2);
        if (!/^[0-9a-fA-F]{6}$/.test(hex)) return null;
        return [parseInt(hex.slice(0, 2), 16), parseInt(hex.slice(2, 4), 16), parseInt(hex.slice(4, 6), 16)];
    }
    function rgba(hex, opacity) {
        var rgb = hexRgb(hex);
        if (!rgb) return null;
        var a = 1;
        if (opacity !== "" && opacity != null && !isNaN(opacity)) {
            a = Math.max(0, Math.min(100, parseInt(opacity, 10))) / 100;
        }
        return "rgba(" + rgb[0] + "," + rgb[1] + "," + rgb[2] + "," + a.toFixed(3) + ")";
    }
    function emptySurfaces() {
        return {
            sidebar: { bg: "", text: "", muted: "", active_bg: "", active_text: "", hover_bg: "", badge_bg: "", border: "", opacity: "", blur: "", shadow: "" },
            topbar: { bg: "", text: "", border: "", opacity: "", blur: "", shadow: "" },
            card: { bg: "", text: "", border: "", opacity: "", blur: "", shadow: "" },
            table: { bg: "", text: "", header_text: "", border: "", opacity: "", blur: "", shadow: "" },
            button: { bg: "", text: "", border: "", hover_bg: "", opacity: "", blur: "", shadow: "" },
            tab: { bg: "", text: "", border: "", hover_bg: "", active_bg: "", active_text: "", opacity: "", blur: "", shadow: "" },
            login: { bg: "", text: "", border: "", opacity: "", blur: "", shadow: "" },
            login_button: { bg: "", text: "", border: "", hover_bg: "", opacity: "", blur: "", shadow: "" },
            twofactor: { page_bg: "", bg: "", text: "", heading: "", muted: "", border: "", input_bg: "", input_text: "", input_border: "", button_bg: "", button_text: "", button_hover_bg: "" }
        };
    }
    function readForm() {
        var data = {
            dark: Object.assign({ primary: "", secondary: "" }, emptySurfaces()),
            light: Object.assign({ primary: "", secondary: "" }, emptySurfaces())
        };
        document.querySelectorAll('input.chrome-value[name^="ui_chrome"]').forEach(function (input) {
            var p = parseName(input.name);
            if (!p) return;
            var v = (input.value || "").trim();
            if (p.field) {
                if (!data[p.mode][p.key]) data[p.mode][p.key] = {};
                data[p.mode][p.key][p.field] = v;
            } else {
                data[p.mode][p.key] = v;
            }
        });
        return data;
    }
    function chromeSel(mode, parts) {
        var roots = [
            'html[data-bs-theme="' + mode + '"]',
            'html[data-ui-pack][data-bs-theme="' + mode + '"]',
            'html[data-ui-pack][data-theme-style][data-bs-theme="' + mode + '"]',
            'html[data-ui-pack]:not([data-ui-pack="classic"])[data-bs-theme="' + mode + '"]',
            'html[data-ui-pack]:not([data-ui-pack="classic"])[data-theme-style][data-bs-theme="' + mode + '"]',
            'html.has-wallpaper[data-ui-pack][data-bs-theme="' + mode + '"]',
            'html.has-wallpaper[data-ui-pack][data-theme-style][data-bs-theme="' + mode + '"]'
        ];
        var out = [];
        (parts || []).forEach(function (part) {
            roots.forEach(function (root) { out.push(root + " " + part); });
        });
        return out.join(", ");
    }
    function fillColor(fields, mode) {
        if (!fields) return null;
        var bg = fields.bg || "";
        var opacity = fields.opacity;
        var blur = fields.blur;
        if (!bg && (opacity === "" || opacity == null) && (blur === "" || blur == null)) return null;
        var color = bg || (mode === "light" ? "#ffffff" : "#0f172a");
        var alpha = "100";
        if (opacity !== "" && opacity != null) alpha = opacity;
        else if (blur !== "" && blur != null) alpha = "70";
        return rgba(color, alpha);
    }
    function surfaceCss(selector, fields, mode, edge, kind) {
        if (!fields) return "";
        var bits = [];
        var fill = fillColor(fields, mode);
        if (fill) {
            bits.push("background: " + fill + " !important");
            bits.push("background-color: " + fill + " !important");
            bits.push("--panel-bg: " + fill + " !important");
            if (kind === "card" || kind === "table") {
                bits.push("--bs-card-bg: " + fill + " !important");
                bits.push("--bs-card-cap-bg: transparent !important");
            }
            if (kind === "list") {
                bits.push("overflow: visible !important");
            }
            if (kind === "tab") {
                bits.push("background-image: none !important");
            }
        }
        if (fields.blur !== "" && fields.blur != null) {
            bits.push("backdrop-filter: blur(" + parseInt(fields.blur, 10) + "px) saturate(180%) !important");
            bits.push("-webkit-backdrop-filter: blur(" + parseInt(fields.blur, 10) + "px) saturate(180%) !important");
        }
        if (fields.shadow !== "" && fields.shadow != null) {
            var n = parseInt(fields.shadow, 10) || 0;
            var alpha = Math.min(0.55, Math.max(0.05, n / 50));
            bits.push("box-shadow: 0 " + Math.max(4, Math.round(n * 0.4)) + "px " + Math.max(8, n) + "px rgba(0,0,0," + alpha.toFixed(3) + ") !important");
        }
        if (fields.border) {
            if (edge === "right") bits.push("border-right-color: " + fields.border + " !important");
            else if (edge === "bottom") bits.push("border-bottom-color: " + fields.border + " !important");
            else bits.push("border-color: " + fields.border + " !important");
        }
        return bits.length ? selector + " { " + bits.join("; ") + "; }" : "";
    }
    function modeCss(mode, row) {
        var out = [];
        if (row.primary) {
            var rgb2 = hexRgb(row.primary);
            out.push('html[data-ui-pack][data-theme-style][data-bs-theme="' + mode + '"] { --accent-indigo: ' + row.primary + "; --chrome-primary: " + row.primary + (rgb2 ? "; --accent-glow-rgb: " + rgb2[0] + ", " + rgb2[1] + ", " + rgb2[2] : "") + "; }");
            out.push(chromeSel(mode, [".btn-primary", ".btn-premium", ".btn-login", ".btn-tfa", ".btn-setup"]) + " { background: linear-gradient(135deg, var(--accent-indigo), var(--accent-purple, var(--accent-indigo))) !important; border-color: var(--accent-indigo) !important; color: #fff !important; }");
            if (rgb2) {
                var c1 = "rgba(" + rgb2[0] + "," + rgb2[1] + "," + rgb2[2] + ",0.78)";
                var sec = hexRgb(row.secondary);
                var c2 = sec
                    ? "rgba(" + sec[0] + "," + sec[1] + "," + sec[2] + ",0.42)"
                    : "rgba(" + rgb2[0] + "," + rgb2[1] + "," + rgb2[2] + ",0.42)";
                out.push(chromeSel(mode, [".rd-pc-connect"]) + " { background: linear-gradient(135deg, " + c1 + ", " + c2 + ") !important; border-color: rgba(255,255,255,0.22) !important; color: #fff !important; -webkit-text-fill-color: #fff !important; backdrop-filter: blur(16px) saturate(180%) !important; -webkit-backdrop-filter: blur(16px) saturate(180%) !important; box-shadow: 0 8px 22px rgba(" + rgb2[0] + "," + rgb2[1] + "," + rgb2[2] + ",0.22) !important; }");
            }
        }
        if (row.secondary) {
            out.push('html[data-ui-pack][data-theme-style][data-bs-theme="' + mode + '"] { --accent-purple: ' + row.secondary + "; --chrome-secondary: " + row.secondary + "; }");
        }
        var sidebar = row.sidebar || {};
        var sb = surfaceCss(chromeSel(mode, ["#sidebar"]), sidebar, mode, "right", "sidebar");
        if (sb) out.push(sb);
        if (sidebar.text) {
            out.push(chromeSel(mode, ["#sidebar"]) + " { color: " + sidebar.text + " !important; }");
            out.push(chromeSel(mode, ["#sidebar .sidebar-brand", "#sidebar .sidebar-brand i", "#sidebar .nav-link-custom", "#sidebar .nav-link-custom i", "#sidebar #sidebar-close-btn"]) + " { color: " + sidebar.text + " !important; -webkit-text-fill-color: " + sidebar.text + " !important; background: none; -webkit-background-clip: unset; background-clip: unset; filter: none; }");
        }
        if (sidebar.muted) out.push(chromeSel(mode, ["#sidebar .text-secondary", "#sidebar .nav-link-custom:not(.active)"]) + " { color: " + sidebar.muted + " !important; -webkit-text-fill-color: " + sidebar.muted + " !important; }");
        if (sidebar.active_bg || sidebar.active_text) {
            var bits = [];
            if (sidebar.active_bg) bits.push("background: " + sidebar.active_bg + " !important");
            var fg = sidebar.active_text || "#ffffff";
            bits.push("color: " + fg + " !important");
            bits.push("-webkit-text-fill-color: " + fg + " !important");
            out.push(chromeSel(mode, ["#sidebar .nav-link-custom.active", "#sidebar .nav-link-custom.active i"]) + " { " + bits.join("; ") + "; }");
        }
        if (sidebar.hover_bg) out.push(chromeSel(mode, ["#sidebar .nav-link-custom:hover"]) + " { background: " + sidebar.hover_bg + " !important; }");
        if (sidebar.badge_bg) out.push(chromeSel(mode, ["#sidebar .user-profile-badge"]) + " { background: " + sidebar.badge_bg + " !important; }");
        var top = row.topbar || {};
        var tb = surfaceCss(chromeSel(mode, [".top-navbar"]), top, mode, "bottom", "bar");
        if (tb) out.push(tb);
        if (top.text) out.push(chromeSel(mode, [".top-navbar", ".top-navbar h4", ".top-navbar #sidebar-toggle-btn"]) + " { color: " + top.text + " !important; -webkit-text-fill-color: " + top.text + " !important; }");
        var card = row.card || {};
        var cb = surfaceCss(chromeSel(mode, [".glass-card", ".card.glass-card", ".rd-pc-card", ".rd-pc-card .rd-pc-body", ".form-section-card", ".user-permission-card", ".wizard-group-card"]), card, mode, "all", "card");
        if (cb) out.push(cb);
        if (card.text) out.push(chromeSel(mode, [".glass-card", ".glass-card .card-title", ".glass-card .text-white", ".glass-card h5", ".glass-card h6", ".glass-card .form-label", ".rd-pc-name", ".rd-pc-host", ".form-section-card", ".user-permission-card", ".wizard-group-card"]) + " { color: " + card.text + " !important; -webkit-text-fill-color: " + card.text + " !important; }");
        var table = row.table || {};
        var tbl = surfaceCss(chromeSel(mode, [".data-list > .data-row", ".glass-card .data-row"]), table, mode, "all", "list");
        if (tbl) out.push(tbl);
        if (table.text) out.push(chromeSel(mode, [".data-row", ".data-cell", ".data-row .text-white"]) + " { color: " + table.text + " !important; -webkit-text-fill-color: " + table.text + " !important; }");
        if (table.header_text) out.push(chromeSel(mode, [".data-cell::before"]) + " { color: " + table.header_text + " !important; -webkit-text-fill-color: " + table.header_text + " !important; }");
        if (table.border) out.push(chromeSel(mode, [".data-list > .data-row", ".data-cell-actions"]) + " { border-color: " + table.border + " !important; }");
        var buttonCss = buttonSurfaceCss(mode, row.button || {}, [".btn-premium", ".btn-primary", ".btn-info", ".rd-pc-connect"], [".btn-outline-light", ".btn-outline-secondary", ".btn-outline-info", ".btn-outline-warning", ".btn-outline-danger", ".btn-outline-success", ".btn-outline-primary"]);
        if (buttonCss) out.push(buttonCss);
        var tabCss = tabSurfaceCss(mode, row.tab || {});
        if (tabCss) out.push(tabCss);
        var login = row.login || {};
        var lb = surfaceCss(chromeSel(mode, ["body.login-pack .login-card", "body.login-pack .tfa-card", "body.login-pack .setup-card"]), login, mode, "all", "card");
        if (lb) out.push(lb);
        if (login.text) out.push(chromeSel(mode, ["body.login-pack .login-card", "body.login-pack .tfa-card", "body.login-pack .tfa-card .text-light", "body.login-pack .tfa-card .text-white", "body.login-pack .tfa-card .secret-box", "body.login-pack .setup-card", "body.login-pack .brand-logo", "body.login-pack .form-label", "body.login-pack .page-lead"]) + " { color: " + login.text + " !important; -webkit-text-fill-color: " + login.text + " !important; }");
        var loginBtnCss = buttonSurfaceCss(mode, row.login_button || {}, ["body.login-pack .btn-login", "body.login-pack .btn-tfa", "body.login-pack .btn-setup"], []);
        if (loginBtnCss) out.push(loginBtnCss);
        var tf = row.twofactor || {};
        var tfCard = "body.login-pack.tfa-auth-screen .tfa-card";
        if (tf.page_bg) out.push(chromeSel(mode, ["body.login-pack.tfa-auth-screen"]) + " { background: " + tf.page_bg + " !important; background-color: " + tf.page_bg + " !important; }");
        var tfBlock = surfaceCss(chromeSel(mode, [tfCard]), tf, mode, "all", "card");
        if (tfBlock) out.push(tfBlock);
        if (tf.text) out.push(chromeSel(mode, [tfCard, tfCard + " .text-light", tfCard + " .text-white", tfCard + " .secret-box"]) + " { color: " + tf.text + " !important; -webkit-text-fill-color: " + tf.text + " !important; }");
        if (tf.heading) out.push(chromeSel(mode, [tfCard + " .brand-logo", tfCard + " .brand-logo i"]) + " { color: " + tf.heading + " !important; -webkit-text-fill-color: " + tf.heading + " !important; }");
        if (tf.muted) out.push(chromeSel(mode, [tfCard + " .page-lead", tfCard + " .form-label", tfCard + " a.text-secondary"]) + " { color: " + tf.muted + " !important; -webkit-text-fill-color: " + tf.muted + " !important; }");
        var tfInput = chromeSel(mode, [tfCard + " #code", tfCard + " #code:focus"]);
        if (tf.input_bg) out.push(tfInput + " { background: " + tf.input_bg + " !important; background-color: " + tf.input_bg + " !important; }");
        if (tf.input_text) out.push(tfInput + " { color: " + tf.input_text + " !important; -webkit-text-fill-color: " + tf.input_text + " !important; }");
        if (tf.input_border) out.push(tfInput + " { border-color: " + tf.input_border + " !important; }");
        var tfButton = chromeSel(mode, [tfCard + " .btn-tfa"]);
        if (tf.button_bg) out.push(tfButton + " { background: " + tf.button_bg + " !important; background-color: " + tf.button_bg + " !important; }");
        if (tf.button_text) out.push(tfButton + " { color: " + tf.button_text + " !important; -webkit-text-fill-color: " + tf.button_text + " !important; }");
        if (tf.button_hover_bg) out.push(chromeSel(mode, [tfCard + " .btn-tfa:hover", tfCard + " .btn-tfa:focus"]) + " { background: " + tf.button_hover_bg + " !important; background-color: " + tf.button_hover_bg + " !important; }");
        return out.join("\n");
    }
    function buttonSurfaceCss(mode, fields, parts, outlineParts) {
        if (!fields || !parts || !parts.length) return "";
        var out = [];
        var block = surfaceCss(chromeSel(mode, parts), fields, mode, "all", "button");
        if (block) out.push(block);
        if (fields.text) out.push(chromeSel(mode, parts) + " { color: " + fields.text + " !important; -webkit-text-fill-color: " + fields.text + " !important; }");
        if (fields.hover_bg) {
            var hoverParts = [];
            parts.forEach(function (part) {
                hoverParts.push(part + ":hover");
                hoverParts.push(part + ":focus");
            });
            var hoverFill = rgba(fields.hover_bg, fields.opacity !== "" && fields.opacity != null ? fields.opacity : "100");
            if (hoverFill) out.push(chromeSel(mode, hoverParts) + " { background: " + hoverFill + " !important; background-color: " + hoverFill + " !important; }");
        }
        if (outlineParts && outlineParts.length) {
            if (fields.text) out.push(chromeSel(mode, outlineParts) + " { color: " + fields.text + " !important; -webkit-text-fill-color: " + fields.text + " !important; }");
            if (fields.border) out.push(chromeSel(mode, outlineParts) + " { border-color: " + fields.border + " !important; }");
        }
        return out.join("\n");
    }
    function tabSurfaceCss(mode, fields) {
        if (!fields) return "";
        var out = [];
        var inactive = [".nav-tab-custom", ".chrome-mode-switch button"];
        var active = [".nav-tab-custom.active", ".nav-tab-custom.active i", ".chrome-mode-switch button.is-active"];
        var hover = [".nav-tab-custom:hover:not(.active)", ".chrome-mode-switch button:hover:not(.is-active)"];
        var bg = fields.bg || "";
        var inactiveBlock = surfaceCss(chromeSel(mode, inactive), {
            bg: bg,
            opacity: bg ? fields.opacity : "",
            blur: "",
            shadow: "",
            border: fields.border || ""
        }, mode, "all", "tab");
        if (inactiveBlock) out.push(inactiveBlock);
        if (fields.text) out.push(chromeSel(mode, inactive) + " { color: " + fields.text + " !important; -webkit-text-fill-color: " + fields.text + " !important; }");
        if (fields.hover_bg) {
            var hoverFill = rgba(fields.hover_bg, fields.opacity !== "" && fields.opacity != null ? fields.opacity : "100");
            if (hoverFill) out.push(chromeSel(mode, hover) + " { background: " + hoverFill + " !important; background-color: " + hoverFill + " !important; background-image: none !important; }");
        }
        var paintActive = !!(fields.active_bg || bg || (fields.opacity !== "" && fields.opacity != null) || (fields.blur !== "" && fields.blur != null) || (fields.shadow !== "" && fields.shadow != null) || fields.active_text);
        if (paintActive) {
            var activeBlock = surfaceCss(chromeSel(mode, active), {
                bg: fields.active_bg || bg,
                opacity: fields.opacity,
                blur: fields.blur,
                shadow: fields.shadow,
                border: fields.border || ""
            }, mode, "all", "tab");
            if (activeBlock) out.push(activeBlock);
            if (fields.active_text) out.push(chromeSel(mode, active) + " { color: " + fields.active_text + " !important; -webkit-text-fill-color: " + fields.active_text + " !important; }");
        }
        return out.join("\n");
    }
    function applyLive() {
        var data = readForm();
        var css = modeCss("dark", data.dark) + "\n" + modeCss("light", data.light);
        var tag = document.getElementById("rdc-chrome-live");
        if (!tag) {
            tag = document.createElement("style");
            tag.id = "rdc-chrome-live";
            document.head.appendChild(tag);
        }
        tag.textContent = css;
        var saved = document.getElementById("rdc-chrome");
        if (saved) saved.disabled = true;
        document.querySelectorAll("[data-login-preview]").forEach(function (el) {
            var mode = el.getAttribute("data-login-preview");
            var f = (data[mode] && data[mode].login) ? data[mode].login : {};
            el.style.background = f.bg ? (rgba(f.bg, f.opacity !== "" ? f.opacity : "100") || "") : "";
            el.style.color = f.text || "";
            el.style.borderColor = f.border || "";
            if (f.blur !== "") {
                el.style.backdropFilter = "blur(" + f.blur + "px)";
                el.style.webkitBackdropFilter = "blur(" + f.blur + "px)";
            } else {
                el.style.backdropFilter = "";
                el.style.webkitBackdropFilter = "";
            }
            if (f.shadow !== "") {
                var n = parseInt(f.shadow, 10) || 0;
                var a = Math.min(0.55, Math.max(0.05, n / 50));
                el.style.boxShadow = "0 " + Math.max(4, Math.round(n * 0.4)) + "px " + Math.max(8, n) + "px rgba(0,0,0," + a.toFixed(3) + ")";
            } else {
                el.style.boxShadow = "";
            }
        });
        document.querySelectorAll("[data-twofactor-preview]").forEach(function (el) {
            var mode = el.getAttribute("data-twofactor-preview");
            var f = (data[mode] && data[mode].twofactor) ? data[mode].twofactor : {};
            var login = (data[mode] && data[mode].login) ? data[mode].login : {};
            var button = (data[mode] && data[mode].login_button) ? data[mode].login_button : {};
            if (el.parentElement) el.parentElement.style.background = f.page_bg || (mode === "light" ? "#f5f5f5" : "#191919");
            el.style.background = f.bg || login.bg || (mode === "light" ? "#ffffff" : "#292929");
            el.style.color = f.text || login.text || (mode === "light" ? "#252525" : "#f5f5f5");
            el.style.borderColor = f.border || login.border || (mode === "light" ? "#dedede" : "#454545");
            var heading = el.querySelector('[data-twofactor-part="heading"]');
            var muted = el.querySelector('[data-twofactor-part="muted"]');
            var text = el.querySelector('[data-twofactor-part="text"]');
            var input = el.querySelector('[data-twofactor-part="input"]');
            var verify = el.querySelector('[data-twofactor-part="button"]');
            if (heading) heading.style.color = f.heading || (mode === "light" ? "#b33300" : "#f5f5f5");
            if (muted) muted.style.color = f.muted || (mode === "light" ? "#606060" : "#cbd5e1");
            if (text) text.style.color = f.text || login.text || (mode === "light" ? "#252525" : "#f5f5f5");
            if (input) {
                input.style.background = f.input_bg || (mode === "light" ? "#ffffff" : "#303030");
                input.style.color = f.input_text || (mode === "light" ? "#252525" : "#f5f5f5");
                input.style.borderColor = f.input_border || (mode === "light" ? "#c8c8c8" : "#555555");
            }
            if (verify) {
                verify.style.background = f.button_bg || button.bg || "#d83b01";
                verify.style.color = f.button_text || button.text || "#ffffff";
                verify.onmouseenter = function () { if (f.button_hover_bg) verify.style.background = f.button_hover_bg; };
                verify.onmouseleave = function () { verify.style.background = f.button_bg || button.bg || "#d83b01"; };
            }
        });
        document.querySelectorAll("[data-button-preview]").forEach(function (el) {
            var mode = el.getAttribute("data-preview-mode");
            var key = el.getAttribute("data-button-preview");
            var f = (data[mode] && data[mode][key]) ? data[mode][key] : {};
            el.style.background = (f.bg || f.opacity !== "" || f.blur !== "") ? (rgba(f.bg || (mode === "light" ? "#ffffff" : "#0f172a"), f.opacity !== "" ? f.opacity : (f.blur !== "" ? "70" : "100")) || "") : "";
            el.style.color = f.text || "";
            el.style.webkitTextFillColor = f.text || "";
            el.style.borderColor = f.border || "";
            if (f.blur !== "") {
                el.style.backdropFilter = "blur(" + f.blur + "px) saturate(180%)";
                el.style.webkitBackdropFilter = "blur(" + f.blur + "px) saturate(180%)";
            } else {
                el.style.backdropFilter = "";
                el.style.webkitBackdropFilter = "";
            }
            if (f.shadow !== "") {
                var bn = parseInt(f.shadow, 10) || 0;
                var ba = Math.min(0.55, Math.max(0.05, bn / 50));
                el.style.boxShadow = "0 " + Math.max(4, Math.round(bn * 0.4)) + "px " + Math.max(8, bn) + "px rgba(0,0,0," + ba.toFixed(3) + ")";
            } else {
                el.style.boxShadow = "";
            }
        });
    }
    function clearField(field) {
        var val = field.querySelector(".chrome-value");
        if (val) val.value = "";
        var picker = field.querySelector(".chrome-picker");
        if (picker) picker.value = "#808080";
    }
    document.querySelectorAll(".chrome-picker").forEach(function (picker) {
        picker.addEventListener("input", function () {
            var val = picker.closest(".chrome-field").querySelector(".chrome-value");
            if (val) val.value = picker.value;
            applyLive();
        });
    });
    document.querySelectorAll(".chrome-color .chrome-value").forEach(function (input) {
        input.addEventListener("input", function () {
            var v = input.value.trim();
            if (v && v.charAt(0) !== "#") v = "#" + v;
            if (/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(v)) {
                var full = v.length === 4 ? "#" + v.charAt(1) + v.charAt(1) + v.charAt(2) + v.charAt(2) + v.charAt(3) + v.charAt(3) : v;
                var picker = input.closest(".chrome-field").querySelector(".chrome-picker");
                if (picker) picker.value = full;
            }
            applyLive();
        });
    });
    document.querySelectorAll(".chrome-slider").forEach(function (slider) {
        slider.addEventListener("input", function () {
            var val = slider.closest(".chrome-field").querySelector(".chrome-value");
            if (val) val.value = slider.value;
            applyLive();
        });
    });
    document.querySelectorAll(".chrome-range .chrome-value").forEach(function (input) {
        input.addEventListener("input", function () {
            var slider = input.closest(".chrome-field").querySelector(".chrome-slider");
            if (slider && input.value !== "" && !isNaN(input.value)) slider.value = input.value;
            applyLive();
        });
    });
    document.querySelectorAll(".chrome-clear").forEach(function (btn) {
        btn.addEventListener("click", function () {
            clearField(btn.closest(".chrome-field"));
            applyLive();
        });
    });
    document.querySelectorAll("[data-chrome-reset]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var target = btn.getAttribute("data-chrome-reset");
            document.querySelectorAll('input.chrome-value[name^="ui_chrome"]').forEach(function (input) {
                var p = parseName(input.name);
                if (!p) return;
                var match = target === "all" || (target === "accents" && !p.field && (p.key === "primary" || p.key === "secondary")) || p.key === target;
                if (match) clearField(input.closest(".chrome-field"));
            });
            applyLive();
        });
    });
    var editor = document.querySelector(".chrome-editor");
    document.querySelectorAll("[data-chrome-mode]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var mode = btn.getAttribute("data-chrome-mode");
            if (editor) {
                editor.setAttribute("data-active-mode", mode);
            }
            document.querySelectorAll("[data-chrome-mode]").forEach(function (other) {
                other.classList.toggle("is-active", other.getAttribute("data-chrome-mode") === mode);
            });
        });
    });
    var form = document.querySelector("form[action*='settings/branding']");
    if (form) {
        form.addEventListener("submit", function () {
            var json = document.getElementById("ui_chrome_json");
            if (json) {
                json.value = JSON.stringify(readForm());
            }
        });
    }
    applyLive();
})();
</script>
<?php require dirname(__DIR__) . '/footer.php'; ?>
