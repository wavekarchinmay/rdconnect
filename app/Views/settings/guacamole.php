<?php
// app/Views/settings/guacamole.php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;

$apiBaseUrl = $guacConfig['api_base_url'] ?? 'http://127.0.0.1:8080/guacamole';
$useProxy = !empty($guacConfig['use_proxy']);
$rdp = $guacConfig['defaults']['rdp'] ?? [];
$vnc = $guacConfig['defaults']['vnc'] ?? [];
$ssh = $guacConfig['defaults']['ssh'] ?? [];

// Helper checks for booleans in Guacamole format ('true' / 'false')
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
?>

<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        
        <!-- Wizard Steps Indicator -->
        <div class="wizard-progress mb-4">
            <div class="wizard-step active" id="step-1-indicator">
                <div class="step-num">1</div>
                <div class="step-label d-none d-sm-block">API & Proxy</div>
            </div>
            <div class="wizard-line" id="line-1"></div>
            <div class="wizard-step" id="step-2-indicator">
                <div class="step-num">2</div>
                <div class="step-label d-none d-sm-block">RDP Defaults</div>
            </div>
            <div class="wizard-line" id="line-2"></div>
            <div class="wizard-step" id="step-3-indicator">
                <div class="step-num">3</div>
                <div class="step-label d-none d-sm-block">VNC & SSH</div>
            </div>
        </div>

        <!-- Glass card containing wizard form -->
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3 d-flex align-items-center justify-content-between">
                <h5 class="card-title fw-bold mb-0 text-white">
                    <i class="bi bi-display-fill text-indigo me-2" style="color: #6366f1;"></i>Guacamole Integration & Performance Wizard
                </h5>
                <span class="badge bg-indigo bg-opacity-10 text-indigo border border-indigo border-opacity-10 px-3 py-2 fw-semibold">
                    Superadmin Controls Only
                </span>
            </div>
            
            <div class="card-body p-4">
                <form action="<?php echo $baseUrl; ?>/settings/guacamole/save" method="POST" id="guacamoleWizardForm">
                    <!-- CSRF Protection -->
                    <?php echo CSRF::input(); ?>

                    <!-- STEP 1: API & Proxy Settings -->
                    <div class="wizard-pane" id="step-1-pane">
                        <div class="mb-4">
                            <h6 class="text-white fw-bold mb-2"><i class="bi bi-link-45deg me-2 text-indigo"></i>Apache Guacamole Connection Settings</h6>
                            <p class="text-secondary small">Define your Guacamole API endpoint URL and configure proxy rewriting. The panel interacts with this endpoint to automatically provision connection profiles and sessions.</p>
                        </div>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-12">
                                <label for="api_base_url" class="form-label text-secondary small fw-medium">Guacamole API Base URL</label>
                                <input type="url" class="form-control form-control-custom" id="api_base_url" name="api_base_url" value="<?php echo htmlspecialchars($apiBaseUrl); ?>" placeholder="e.g. http://192.168.2.111:8080/guacamole" required>
                                <div class="text-secondary small mt-1" style="font-size: 0.75rem;">
                                    The root URL where the Apache Guacamole container or service is reachable. It must include the <code>/guacamole</code> path context.
                                </div>
                            </div>
                            
                            <div class="col-md-12 mt-4">
                                <div class="form-check form-switch form-section-card p-3 ms-0">
                                    <input class="form-check-input ms-0 me-3" type="checkbox" role="switch" id="use_proxy" name="use_proxy" value="1" <?php echo $useProxy ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-white small fw-medium" for="use_proxy">
                                        <i class="bi bi-shuffle text-info me-1"></i>Enable Native WebSocket Tunnel Proxying
                                    </label>
                                    <div class="text-secondary small ms-4 mt-1" style="font-size: 0.725rem;">
                                        When enabled, HTTP and WebSocket requests will be rewritten/proxied through the Apache server locally to avoid CORS or port-forwarding issues. Recommended for production deployment.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: RDP Default Settings -->
                    <div class="wizard-pane" id="step-2-pane" style="display: none;">
                        <div class="mb-4">
                            <h6 class="text-white fw-bold mb-2"><i class="bi bi-window-desktop me-2 text-indigo"></i>RDP default Connection Profile Properties</h6>
                            <p class="text-secondary small">These properties are automatically applied when establishing Remote Desktop Protocol (RDP) sessions, unless overridden on individual connection profiles.</p>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Default Port -->
                            <div class="col-md-4">
                                <label for="rdp_port" class="form-label text-secondary small fw-medium">Default RDP Port</label>
                                <input type="number" class="form-control form-control-custom" id="rdp_port" name="rdp_port" value="<?php echo htmlspecialchars($rdp['port'] ?? 3389); ?>" required min="1" max="65535">
                            </div>

                            <!-- Color Depth -->
                            <div class="col-md-4">
                                <label for="rdp_color_depth" class="form-label text-secondary small fw-medium">Default Color Depth</label>
                                <select class="form-select form-control-custom" id="rdp_color_depth" name="rdp_color_depth">
                                    <?php $depth = (int)($rdp['color-depth'] ?? 16); ?>
                                    <option value="8" <?php echo $depth === 8 ? 'selected' : ''; ?>>8-Bit (Lowest Bandwidth)</option>
                                    <option value="16" <?php echo $depth === 16 ? 'selected' : ''; ?>>16-Bit (Balanced/Recommended)</option>
                                    <option value="24" <?php echo $depth === 24 ? 'selected' : ''; ?>>24-Bit (True Color)</option>
                                    <option value="32" <?php echo $depth === 32 ? 'selected' : ''; ?>>32-Bit (High Quality)</option>
                                </select>
                            </div>

                            <!-- Resize Method -->
                            <div class="col-md-4">
                                <label for="rdp_resize_method" class="form-label text-secondary small fw-medium">Browser Resize Behavior</label>
                                <select class="form-select form-control-custom" id="rdp_resize_method" name="rdp_resize_method">
                                    <?php $resMethod = $rdp['resize-method'] ?? 'reconnect'; ?>
                                    <option value="reconnect" <?php echo $resMethod === 'reconnect' ? 'selected' : ''; ?>>Reconnect Session</option>
                                    <option value="display-update" <?php echo $resMethod === 'display-update' ? 'selected' : ''; ?>>Display Update (RDP 8.1+)</option>
                                    <option value="" <?php echo $resMethod === '' ? 'selected' : ''; ?>>Ignore / Scale Screen</option>
                                </select>
                            </div>

                            <!-- SSL/TLS settings & Compression -->
                            <div class="col-md-6 mt-3">
                                <div class="form-check form-switch form-section-card p-3 ms-0 h-100">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="rdp_ignore_cert" name="rdp_ignore_cert" value="1" <?php echo $rdpIgnoreCert ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-white small fw-medium" for="rdp_ignore_cert">
                                        <i class="bi bi-patch-check-fill text-warning me-1"></i>Ignore SSL/TLS Certificates
                                    </label>
                                    <div class="text-secondary small ms-4 mt-1" style="font-size: 0.725rem;">
                                        Ignore remote server certificate warnings. Essential for servers running self-signed certificates.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mt-3">
                                <div class="form-check form-switch form-section-card p-3 ms-0 h-100">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="rdp_force_lossless" name="rdp_force_lossless" value="1" <?php echo $rdpForceLossless ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-white small fw-medium" for="rdp_force_lossless">
                                        <i class="bi bi-image-alt text-primary me-1"></i>Force Lossless Compression
                                    </label>
                                    <div class="text-secondary small ms-4 mt-1" style="font-size: 0.725rem;">
                                        Forces pixel-perfect rendering. Turn OFF to allow JPEG/WebP compression which speeds up slow networks.
                                    </div>
                                </div>
                            </div>

                            <!-- Performance Toggles (Aesthetic Visual Controls) -->
                            <div class="col-md-12 mt-4">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-speedometer2 text-danger me-2"></i>Speed & Performance Optimization (Visual Toggles)</div>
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
                                    <div class="text-secondary small mt-2" style="font-size: 0.7rem; line-height: 1.35;">
                                        Disabling these properties reduces network overhead by blocking visual transitions, making sessions feel significantly more responsive over low-strength or high-latency internet connections.
                                    </div>
                                </div>
                            </div>

                            <!-- Folder/Drive Redirection -->
                            <div class="col-md-12 mt-4">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-folder-symlink text-success me-2"></i>Virtual Storage & Drive Redirection Defaults</div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="rdp_enable_drive" name="rdp_enable_drive" value="1" <?php echo $rdpEnableDrive ? 'checked' : ''; ?>>
                                        <label class="form-check-label text-white small fw-medium" for="rdp_enable_drive">Enable Virtual File Transfer Drive</label>
                                        <div class="text-secondary small mt-1" style="font-size: 0.725rem;">
                                            Redirects a virtual drive to the remote desktop, enabling users to upload/download files by dragging-and-dropping them directly into the session iframe.
                                        </div>
                                    </div>

                                    <div id="drive_settings_block" style="<?php echo $rdpEnableDrive ? '' : 'display:none;'; ?>">
                                        <div class="row g-3">
                                            <div class="col-md-8">
                                                <label for="rdp_drive_path" class="form-label text-secondary small fw-medium">Drive Storage Directory Path (on Server)</label>
                                                <input type="text" class="form-control form-control-custom" id="rdp_drive_path" name="rdp_drive_path" value="<?php echo htmlspecialchars($rdp['drive-path'] ?? '/tmp'); ?>">
                                                <div class="text-secondary small mt-1" style="font-size: 0.7rem;">
                                                    Absolute directory on the machine running <code>guacd</code> where files will temporarily reside.
                                                </div>
                                            </div>
                                            <div class="col-md-4 d-flex align-items-center mt-md-4">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="rdp_create_drive_path" name="rdp_create_drive_path" value="1" <?php echo $rdpCreateDrivePath ? 'checked' : ''; ?>>
                                                    <label class="form-check-label text-secondary small fw-medium" for="rdp_create_drive_path">Create Drive Path if Missing</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Advanced Caching Toggles -->
                            <div class="col-md-12 mt-4">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-cpu text-info me-2"></i>Advanced Client-Side Caching (Bandwidth Savings)</div>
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
                                    <div class="text-secondary small mt-2" style="font-size: 0.7rem;">
                                        Generally caching should remain <strong>enabled</strong> (leave unchecked) to prevent unnecessary re-transmitting of recurring desktop graphical elements over the network.
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- STEP 3: VNC & SSH Defaults -->
                    <div class="wizard-pane" id="step-3-pane" style="display: none;">
                        <div class="mb-4">
                            <h6 class="text-white fw-bold mb-2"><i class="bi bi-terminal me-2 text-indigo"></i>VNC & SSH Defaults Properties</h6>
                            <p class="text-secondary small">These properties are applied by default to VNC screen-share profiles and SSH command terminals.</p>
                        </div>

                        <div class="row g-3 mb-4">
                            
                            <!-- VNC Segment -->
                            <div class="col-md-12">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-badge-hd text-primary me-2"></i>VNC screen sharing Defaults</div>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="vnc_port" class="form-label text-secondary small fw-medium">Default VNC Port</label>
                                            <input type="number" class="form-control form-control-custom" id="vnc_port" name="vnc_port" value="<?php echo htmlspecialchars($vnc['port'] ?? 5900); ?>" required min="1" max="65535">
                                        </div>

                                        <div class="col-md-4">
                                            <label for="vnc_color_depth" class="form-label text-secondary small fw-medium">Default VNC Color Depth</label>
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

                            <!-- SSH Segment -->
                            <div class="col-md-12 mt-4">
                                <div class="p-3 form-section-card">
                                    <div class="fw-semibold text-white small mb-3"><i class="bi bi-terminal-fill text-warning me-2"></i>SSH Terminal console Defaults</div>
                                    
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="ssh_port" class="form-label text-secondary small fw-medium">Default SSH Port</label>
                                            <input type="number" class="form-control form-control-custom" id="ssh_port" name="ssh_port" value="<?php echo htmlspecialchars($ssh['port'] ?? 22); ?>" required min="1" max="65535">
                                        </div>

                                        <div class="col-md-4">
                                            <label for="ssh_color_scheme" class="form-label text-secondary small fw-medium">Terminal Color Scheme</label>
                                            <select class="form-select form-control-custom" id="ssh_color_scheme" name="ssh_color_scheme">
                                                <?php $scheme = $ssh['color-scheme'] ?? 'black-on-white'; ?>
                                                <option value="black-on-white" <?php echo $scheme === 'black-on-white' ? 'selected' : ''; ?>>Black text on White background</option>
                                                <option value="white-on-black" <?php echo $scheme === 'white-on-black' ? 'selected' : ''; ?>>White text on Black background</option>
                                                <option value="gray-on-black" <?php echo $scheme === 'gray-on-black' ? 'selected' : ''; ?>>Gray text on Black background</option>
                                                <option value="green-on-black" <?php echo $scheme === 'green-on-black' ? 'selected' : ''; ?>>Green text on Black background</option>
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="ssh_backspace" class="form-label text-secondary small fw-medium">Backspace Key Mapping</label>
                                            <select class="form-select form-control-custom" id="ssh_backspace" name="ssh_backspace">
                                                <?php $bs = (int)($ssh['backspace'] ?? 127); ?>
                                                <option value="127" <?php echo $bs === 127 ? 'selected' : ''; ?>>Delete (ASCII 127) - Typical Default</option>
                                                <option value="8" <?php echo $bs === 8 ? 'selected' : ''; ?>>Backspace (ASCII 8)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-5">
                                            <label for="ssh_font_name" class="form-label text-secondary small fw-medium">Terminal Font Family</label>
                                            <input type="text" class="form-control form-control-custom" id="ssh_font_name" name="ssh_font_name" value="<?php echo htmlspecialchars($ssh['font-name'] ?? 'monospace'); ?>" placeholder="e.g. Courier New, monospace">
                                        </div>

                                        <div class="col-md-3">
                                            <label for="ssh_font_size" class="form-label text-secondary small fw-medium">Terminal Font Size (px)</label>
                                            <input type="number" class="form-control form-control-custom" id="ssh_font_size" name="ssh_font_size" value="<?php echo htmlspecialchars($ssh['font-size'] ?? 12); ?>" min="6" max="72">
                                        </div>

                                        <div class="col-md-4">
                                            <label for="ssh_terminal_type" class="form-label text-secondary small fw-medium">Terminal Type ($TERM)</label>
                                            <input type="text" class="form-control form-control-custom" id="ssh_terminal_type" name="ssh_terminal_type" value="<?php echo htmlspecialchars($ssh['terminal-type'] ?? 'xterm'); ?>" placeholder="e.g. xterm">
                                        </div>
                                    </div>

                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Button Controls -->
                    <div class="d-flex justify-content-between border-top border-opacity-10 pt-3 mt-4">
                        <button type="button" class="btn btn-outline-secondary" id="prevBtn" style="display: none;">
                            <i class="bi bi-arrow-left me-1"></i>Previous Step
                        </button>
                        <div class="ms-auto">
                            <button type="button" class="btn btn-premium" id="nextBtn">
                                Next Step<i class="bi bi-arrow-right ms-1"></i>
                            </button>
                            <button type="submit" class="btn btn-success text-white" id="submitBtn" style="display: none; background: rgba(16, 185, 129, 0.25) !important; color:#34d399 !important; border:1px solid rgba(16, 185, 129, 0.45) !important;">
                                <i class="bi bi-check-circle-fill me-1"></i>Save Configuration
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentStep = 1;
    const totalSteps = 3;

    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const submitBtn = document.getElementById('submitBtn');
    const rdpEnableDrive = document.getElementById('rdp_enable_drive');
    const driveSettingsBlock = document.getElementById('drive_settings_block');

    // Drive settings visibility toggle
    if (rdpEnableDrive && driveSettingsBlock) {
        rdpEnableDrive.addEventListener('change', function() {
            if (this.checked) {
                driveSettingsBlock.style.display = 'block';
            } else {
                driveSettingsBlock.style.display = 'none';
            }
        });
    }

    // Wizard navigation function
    function showStep(step) {
        // Validation check for current step before proceeding forward
        if (step > currentStep) {
            const currentPane = document.getElementById('step-' + currentStep + '-pane');
            const requiredFields = currentPane.querySelectorAll('[required]');
            let isValid = true;
            requiredFields.forEach(field => {
                if (!field.checkValidity()) {
                    field.reportValidity();
                    isValid = false;
                }
            });
            if (!isValid) return;
        }

        for (let i = 1; i <= totalSteps; i++) {
            const pane = document.getElementById('step-' + i + '-pane');
            const indicator = document.getElementById('step-' + i + '-indicator');
            const line = document.getElementById('line-' + i);

            if (i === step) {
                pane.style.display = 'block';
                indicator.classList.add('active');
                indicator.classList.remove('completed');
            } else if (i < step) {
                pane.style.display = 'none';
                indicator.classList.remove('active');
                indicator.classList.add('completed');
            } else {
                pane.style.display = 'none';
                indicator.classList.remove('active');
                indicator.classList.remove('completed');
            }

            if (line) {
                if (i < step) {
                    line.classList.add('completed');
                    line.classList.remove('active');
                } else if (i === step) {
                    line.classList.add('active');
                    line.classList.remove('completed');
                } else {
                    line.classList.remove('active');
                    line.classList.remove('completed');
                }
            }
        }

        // Handle buttons state
        if (step === 1) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'inline-block';
            submitBtn.style.display = 'none';
        } else if (step === totalSteps) {
            prevBtn.style.display = 'inline-block';
            nextBtn.style.display = 'none';
            submitBtn.style.display = 'inline-block';
        } else {
            prevBtn.style.display = 'inline-block';
            nextBtn.style.display = 'inline-block';
            submitBtn.style.display = 'none';
        }

        currentStep = step;
        
        // Scroll wizard indicators into view on mobile
        document.querySelector('.wizard-progress').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    prevBtn.addEventListener('click', function() {
        if (currentStep > 1) {
            showStep(currentStep - 1);
        }
    });

    nextBtn.addEventListener('click', function() {
        if (currentStep < totalSteps) {
            showStep(currentStep + 1);
        }
    });

    showStep(1);
});
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
