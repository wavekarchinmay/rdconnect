<?php
// app/Views/settings/guacamole.php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;

$apiBaseUrl = $guacConfig['api_base_url'] ?? 'http://127.0.0.1:8080/guacamole';
$useProxy = !empty($guacConfig['use_proxy']);
$rdp = $guacConfig['defaults']['rdp'] ?? [];
$vnc = $guacConfig['defaults']['vnc'] ?? [];
$ssh = $guacConfig['defaults']['ssh'] ?? [];

$rdpIgnoreCert = (isset($rdp['ignore-cert']) ? $rdp['ignore-cert'] === 'true' : true);
$rdpEnableWallpaper = (isset($rdp['enable-wallpaper']) ? $rdp['enable-wallpaper'] === 'true' : false);
$rdpEnableTheming = (isset($rdp['enable-theming']) ? $rdp['enable-theming'] === 'true' : true);
$rdpEnableFontSmoothing = (isset($rdp['enable-font-smoothing']) ? $rdp['enable-font-smoothing'] === 'true' : true);
$rdpEnableFullWindowDrag = (isset($rdp['enable-full-window-drag']) ? $rdp['enable-full-window-drag'] === 'true' : true);
$rdpEnableDesktopComposition = (isset($rdp['enable-desktop-composition']) ? $rdp['enable-desktop-composition'] === 'true' : true);
$rdpEnableMenuAnimations = (isset($rdp['enable-menu-animations']) ? $rdp['enable-menu-animations'] === 'true' : true);
$rdpEnableDrive = (isset($rdp['enable-drive']) ? $rdp['enable-drive'] === 'true' : true);
$rdpCreateDrivePath = (isset($rdp['create-drive-path']) ? $rdp['create-drive-path'] === 'true' : true);
$rdpForceLossless = (isset($rdp['force-lossless']) ? $rdp['force-lossless'] === 'true' : false);
$rdpDisableBitmapCaching = (isset($rdp['disable-bitmap-caching']) ? $rdp['disable-bitmap-caching'] === 'true' : false);
$rdpDisableOffscreenCaching = (isset($rdp['disable-offscreen-caching']) ? $rdp['disable-offscreen-caching'] === 'true' : false);
$rdpDisableGlyphCaching = (isset($rdp['disable-glyph-caching']) ? $rdp['disable-glyph-caching'] === 'true' : false);

$vncReadOnly = (isset($vnc['read-only']) ? $vnc['read-only'] === 'true' : false);
$rdpSecurity = $rdp['security'] ?? 'any';
$scheme = \App\Helpers\GuacamoleProxy::normalizeColorScheme($ssh['color-scheme'] ?? 'gray-black');
?>

<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title fw-bold mb-0 text-white">
                    <i class="bi bi-display-fill me-2" style="color: #6366f1;"></i>Guacamole Settings
                </h5>
                <span class="badge bg-indigo bg-opacity-10 text-indigo border border-indigo border-opacity-10 px-3 py-2 fw-semibold">
                    Superadmin Controls Only
                </span>
            </div>
            <div class="card-body p-4">
                <form action="<?php echo $baseUrl; ?>/settings/guacamole/save" method="POST" id="guacamoleSettingsForm">
                    <?php echo CSRF::input(); ?>

                    <div class="mb-4">
                        <h6 class="text-white fw-bold mb-2"><i class="bi bi-link-45deg me-2 text-indigo"></i>Apache Guacamole Connection</h6>
                        <p class="text-secondary small">API endpoint used to provision connections and sessions. Changes are written to config and the Apache proxy rules.</p>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="api_base_url" class="form-label text-secondary small fw-medium">Guacamole API Base URL</label>
                                <input type="url" class="form-control form-control-custom" id="api_base_url" name="api_base_url" <?php if (\App\Helpers\Environment::guacamole()) echo 'readonly title="Managed through GUAC_URL"'; ?> value="<?php echo htmlspecialchars($apiBaseUrl); ?>" placeholder="e.g. http://127.0.0.1:8080/guacamole" required>
                                <div class="text-secondary small mt-1" style="font-size: 0.75rem;">
                                    Must include the <code>/guacamole</code> path context.
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-check form-switch form-section-card p-3 ms-0">
                                    <input class="form-check-input ms-0 me-3" type="checkbox" role="switch" id="use_proxy" name="use_proxy" value="1" <?php echo $useProxy ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-white small fw-medium" for="use_proxy">
                                        <i class="bi bi-shuffle text-info me-1"></i>Enable Native WebSocket Tunnel Proxying
                                    </label>
                                    <div class="text-secondary small ms-4 mt-1" style="font-size: 0.725rem;">
                                        Proxy HTTP and WebSocket traffic through Apache to avoid CORS or extra port forwarding. Recommended for production.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="text-white fw-bold mb-2"><i class="bi bi-window-desktop me-2 text-indigo"></i>RDP Defaults</h6>
                        <p class="text-secondary small">Applied to RDP sessions unless a connection overrides them.</p>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label for="rdp_port" class="form-label text-secondary small fw-medium">Default RDP Port</label>
                                <input type="number" class="form-control form-control-custom" id="rdp_port" name="rdp_port" value="<?php echo htmlspecialchars($rdp['port'] ?? 3389); ?>" required min="1" max="65535">
                            </div>
                            <div class="col-md-3">
                                <label for="rdp_color_depth" class="form-label text-secondary small fw-medium">Color Depth</label>
                                <select class="form-select form-control-custom" id="rdp_color_depth" name="rdp_color_depth">
                                    <?php $depth = (int)($rdp['color-depth'] ?? 16); ?>
                                    <option value="8" <?php echo $depth === 8 ? 'selected' : ''; ?>>8-Bit (Lowest Bandwidth)</option>
                                    <option value="16" <?php echo $depth === 16 ? 'selected' : ''; ?>>16-Bit (Balanced)</option>
                                    <option value="24" <?php echo $depth === 24 ? 'selected' : ''; ?>>24-Bit (True Color)</option>
                                    <option value="32" <?php echo $depth === 32 ? 'selected' : ''; ?>>32-Bit (High Quality)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="rdp_resize_method" class="form-label text-secondary small fw-medium">Browser Resize Behavior</label>
                                <select class="form-select form-control-custom" id="rdp_resize_method" name="rdp_resize_method">
                                    <?php $resMethod = $rdp['resize-method'] ?? 'reconnect'; ?>
                                    <option value="reconnect" <?php echo $resMethod === 'reconnect' ? 'selected' : ''; ?>>Reconnect Session</option>
                                    <option value="display-update" <?php echo $resMethod === 'display-update' ? 'selected' : ''; ?>>Display Update (RDP 8.1+)</option>
                                    <option value="" <?php echo $resMethod === '' ? 'selected' : ''; ?>>Ignore / Scale Screen</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="rdp_security" class="form-label text-secondary small fw-medium">RDP Security Mode</label>
                                <select class="form-select form-control-custom" id="rdp_security" name="rdp_security">
                                    <option value="any" <?php echo $rdpSecurity === 'any' ? 'selected' : ''; ?>>Any (negotiate)</option>
                                    <option value="nla" <?php echo $rdpSecurity === 'nla' ? 'selected' : ''; ?>>NLA</option>
                                    <option value="nla-ext" <?php echo $rdpSecurity === 'nla-ext' ? 'selected' : ''; ?>>NLA Extended</option>
                                    <option value="tls" <?php echo $rdpSecurity === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                    <option value="vmconnect" <?php echo $rdpSecurity === 'vmconnect' ? 'selected' : ''; ?>>Hyper-V / VMConnect</option>
                                    <option value="rdp" <?php echo $rdpSecurity === 'rdp' ? 'selected' : ''; ?>>RDP (legacy)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch form-section-card p-3 ms-0 h-100">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="rdp_ignore_cert" name="rdp_ignore_cert" value="1" <?php echo $rdpIgnoreCert ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-white small fw-medium" for="rdp_ignore_cert">
                                        <i class="bi bi-patch-check-fill text-warning me-1"></i>Ignore SSL/TLS Certificates
                                    </label>
                                    <div class="text-secondary small ms-4 mt-1" style="font-size: 0.725rem;">Required for servers with self-signed certificates. If RDP still fails, set RDP Security Mode to Any (negotiate) — NLA alone often rejects those certs. Save applies these defaults to existing connections in Guacamole.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch form-section-card p-3 ms-0 h-100">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="rdp_force_lossless" name="rdp_force_lossless" value="1" <?php echo $rdpForceLossless ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-white small fw-medium" for="rdp_force_lossless">
                                        <i class="bi bi-image-alt text-primary me-1"></i>Force Lossless Compression
                                    </label>
                                    <div class="text-secondary small ms-4 mt-1" style="font-size: 0.725rem;">Pixel-perfect rendering. Turn off to allow JPEG/WebP on slow networks.</div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-speedometer2 text-danger me-2"></i>Visual Performance</div>
                                    <div class="row g-2">
                                        <div class="col-sm-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_enable_wallpaper" name="rdp_enable_wallpaper" value="1" <?php echo $rdpEnableWallpaper ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_enable_wallpaper">Enable Wallpaper</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_enable_theming" name="rdp_enable_theming" value="1" <?php echo $rdpEnableTheming ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_enable_theming">Enable Window Theming</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_enable_font_smoothing" name="rdp_enable_font_smoothing" value="1" <?php echo $rdpEnableFontSmoothing ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_enable_font_smoothing">Enable Smooth Fonts</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_enable_full_window_drag" name="rdp_enable_full_window_drag" value="1" <?php echo $rdpEnableFullWindowDrag ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_enable_full_window_drag">Enable Full Window Drag</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_enable_desktop_composition" name="rdp_enable_desktop_composition" value="1" <?php echo $rdpEnableDesktopComposition ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_enable_desktop_composition">Enable Aero Composition</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_enable_menu_animations" name="rdp_enable_menu_animations" value="1" <?php echo $rdpEnableMenuAnimations ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_enable_menu_animations">Enable Menu Animations</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-secondary small mt-2" style="font-size: 0.7rem;">Disabling these reduces network overhead on slow or high-latency links.</div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-folder-symlink text-success me-2"></i>Virtual Drive Redirection</div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="rdp_enable_drive" name="rdp_enable_drive" value="1" <?php echo $rdpEnableDrive ? 'checked' : ''; ?>>
                                        <label class="form-check-label text-white small fw-medium" for="rdp_enable_drive">Enable Virtual File Transfer Drive</label>
                                        <div class="text-secondary small mt-1" style="font-size: 0.725rem;">Guacamole RDP drive, available from the Ctrl+Alt+Shift menu in the session.</div>
                                    </div>
                                    <div id="drive_settings_block" style="<?php echo $rdpEnableDrive ? '' : 'display:none;'; ?>">
                                        <div class="row g-3">
                                            <div class="col-md-8">
                                                <label for="rdp_drive_path" class="form-label text-secondary small fw-medium">Drive Storage Directory (on guacd host)</label>
                                                <input type="text" class="form-control form-control-custom" id="rdp_drive_path" name="rdp_drive_path" value="<?php echo htmlspecialchars($rdp['drive-path'] ?? '/var/lib/guacamole/drives'); ?>" placeholder="/var/lib/guacamole/drives">
                                                <div class="text-secondary small mt-1" style="font-size: 0.7rem;">Must be a subdirectory of /var/lib/guacamole/drives on the guacd host. /tmp and other system paths are blocked.</div>
                                            </div>
                                            <div class="col-md-4 d-flex align-items-center mt-md-4">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="rdp_create_drive_path" name="rdp_create_drive_path" value="1" <?php echo $rdpCreateDrivePath ? 'checked' : ''; ?>>
                                                    <label class="form-check-label text-secondary small fw-medium" for="rdp_create_drive_path">Create path if missing</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-cpu text-info me-2"></i>Client-Side Caching</div>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_disable_bitmap_caching" name="rdp_disable_bitmap_caching" value="1" <?php echo $rdpDisableBitmapCaching ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_disable_bitmap_caching">Disable Bitmap Caching</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_disable_offscreen_caching" name="rdp_disable_offscreen_caching" value="1" <?php echo $rdpDisableOffscreenCaching ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_disable_offscreen_caching">Disable Offscreen Caching</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="rdp_disable_glyph_caching" name="rdp_disable_glyph_caching" value="1" <?php echo $rdpDisableGlyphCaching ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-secondary small" for="rdp_disable_glyph_caching">Disable Glyph Caching</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-secondary small mt-2" style="font-size: 0.7rem;">Leave unchecked so Guacamole can reuse recurring desktop graphics.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="text-white fw-bold mb-2"><i class="bi bi-badge-hd me-2 text-indigo"></i>VNC Defaults</h6>
                        <p class="text-secondary small">Applied to VNC screen-share profiles.</p>
                        <div class="p-3 form-section-card">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="vnc_port" class="form-label text-secondary small fw-medium">Default VNC Port</label>
                                    <input type="number" class="form-control form-control-custom" id="vnc_port" name="vnc_port" value="<?php echo htmlspecialchars($vnc['port'] ?? 5900); ?>" required min="1" max="65535">
                                </div>
                                <div class="col-md-4">
                                    <label for="vnc_color_depth" class="form-label text-secondary small fw-medium">Color Depth</label>
                                    <select class="form-select form-control-custom" id="vnc_color_depth" name="vnc_color_depth">
                                        <?php $vncDepth = (int)($vnc['color-depth'] ?? 16); ?>
                                        <option value="8" <?php echo $vncDepth === 8 ? 'selected' : ''; ?>>8-Bit (Low bandwidth)</option>
                                        <option value="16" <?php echo $vncDepth === 16 ? 'selected' : ''; ?>>16-Bit (Standard)</option>
                                        <option value="24" <?php echo $vncDepth === 24 ? 'selected' : ''; ?>>24-Bit (True Color)</option>
                                        <option value="32" <?php echo $vncDepth === 32 ? 'selected' : ''; ?>>32-Bit (High Quality)</option>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-center mt-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="vnc_read_only" name="vnc_read_only" value="1" <?php echo $vncReadOnly ? 'checked' : ''; ?>>
                                        <label class="form-check-label text-secondary small fw-medium" for="vnc_read_only">Default to Read-Only Mode</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <h6 class="text-white fw-bold mb-2"><i class="bi bi-terminal-fill me-2 text-indigo"></i>SSH Defaults</h6>
                        <p class="text-secondary small">Applied to SSH terminal sessions.</p>
                        <div class="p-3 form-section-card">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="ssh_port" class="form-label text-secondary small fw-medium">Default SSH Port</label>
                                    <input type="number" class="form-control form-control-custom" id="ssh_port" name="ssh_port" value="<?php echo htmlspecialchars($ssh['port'] ?? 22); ?>" required min="1" max="65535">
                                </div>
                                <div class="col-md-4">
                                    <label for="ssh_color_scheme" class="form-label text-secondary small fw-medium">Terminal Color Scheme</label>
                                    <select class="form-select form-control-custom" id="ssh_color_scheme" name="ssh_color_scheme">
                                        <option value="black-white" <?php echo $scheme === 'black-white' ? 'selected' : ''; ?>>Black text on white background</option>
                                        <option value="white-black" <?php echo $scheme === 'white-black' ? 'selected' : ''; ?>>White text on black background</option>
                                        <option value="gray-black" <?php echo $scheme === 'gray-black' ? 'selected' : ''; ?>>Gray text on black background</option>
                                        <option value="green-black" <?php echo $scheme === 'green-black' ? 'selected' : ''; ?>>Green text on black background</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="ssh_backspace" class="form-label text-secondary small fw-medium">Backspace Key Mapping</label>
                                    <select class="form-select form-control-custom" id="ssh_backspace" name="ssh_backspace">
                                        <?php $bs = (int)($ssh['backspace'] ?? 127); ?>
                                        <option value="127" <?php echo $bs === 127 ? 'selected' : ''; ?>>Delete (ASCII 127)</option>
                                        <option value="8" <?php echo $bs === 8 ? 'selected' : ''; ?>>Backspace (ASCII 8)</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label for="ssh_font_name" class="form-label text-secondary small fw-medium">Terminal Font Family</label>
                                    <input type="text" class="form-control form-control-custom" id="ssh_font_name" name="ssh_font_name" value="<?php echo htmlspecialchars($ssh['font-name'] ?? 'monospace'); ?>" placeholder="e.g. Courier New, monospace">
                                </div>
                                <div class="col-md-3">
                                    <label for="ssh_font_size" class="form-label text-secondary small fw-medium">Font Size (px)</label>
                                    <input type="number" class="form-control form-control-custom" id="ssh_font_size" name="ssh_font_size" value="<?php echo htmlspecialchars($ssh['font-size'] ?? 12); ?>" min="6" max="72">
                                </div>
                                <div class="col-md-4">
                                    <label for="ssh_terminal_type" class="form-label text-secondary small fw-medium">Terminal Type ($TERM)</label>
                                    <input type="text" class="form-control form-control-custom" id="ssh_terminal_type" name="ssh_terminal_type" value="<?php echo htmlspecialchars($ssh['terminal-type'] ?? 'xterm'); ?>" placeholder="e.g. xterm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4 pt-3 border-top border-opacity-10">
                        <a href="<?php echo $baseUrl; ?>/dashboard" class="btn btn-outline-light border-opacity-10">Cancel</a>
                        <button type="submit" class="btn btn-premium"><i class="bi bi-check-lg me-1"></i>Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const rdpEnableDrive = document.getElementById('rdp_enable_drive');
    const driveSettingsBlock = document.getElementById('drive_settings_block');
    if (rdpEnableDrive && driveSettingsBlock) {
        rdpEnableDrive.addEventListener('change', function() {
            driveSettingsBlock.style.display = this.checked ? 'block' : 'none';
        });
    }
});
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
