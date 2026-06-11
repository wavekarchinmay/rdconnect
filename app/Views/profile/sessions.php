<?php
// app/views/profile/sessions.php
use App\Helpers\Session;
use App\Helpers\CSRF;

require dirname(__DIR__) . '/header.php';

// Helper function to parse user agent
if (!function_exists('parseUserAgent')) {
    function parseUserAgent(string $userAgent): array {
        if (empty($userAgent)) {
            return [
                'browser' => 'Unknown Browser',
                'os' => 'Unknown OS',
                'icon' => 'bi-laptop'
            ];
        }
        
        $os = 'Unknown OS';
        $browser = 'Unknown Browser';
        $icon = 'bi-laptop';
        
        // Detect OS
        if (preg_match('/windows|win32/i', $userAgent)) {
            $os = 'Windows';
            $icon = 'bi-windows';
        } elseif (preg_match('/macintosh|mac os x/i', $userAgent)) {
            $os = 'macOS';
            $icon = 'bi-apple';
        } elseif (preg_match('/linux/i', $userAgent)) {
            $os = 'Linux';
            $icon = 'bi-cpu-fill';
        } elseif (preg_match('/android/i', $userAgent)) {
            $os = 'Android';
            $icon = 'bi-android2';
        } elseif (preg_match('/iphone|ipad|ipod/i', $userAgent)) {
            $os = 'iOS';
            $icon = 'bi-phone';
        }
        
        // Detect Browser
        if (preg_match('/chrome|crios/i', $userAgent) && !preg_match('/edge|edg/i', $userAgent) && !preg_match('/opr/i', $userAgent)) {
            $browser = 'Google Chrome';
        } elseif (preg_match('/firefox|fxios/i', $userAgent)) {
            $browser = 'Mozilla Firefox';
        } elseif (preg_match('/safari/i', $userAgent) && !preg_match('/chrome|crios/i', $userAgent)) {
            $browser = 'Apple Safari';
        } elseif (preg_match('/edge|edg/i', $userAgent)) {
            $browser = 'Microsoft Edge';
        } elseif (preg_match('/opr/i', $userAgent) || preg_match('/opera/i', $userAgent)) {
            $browser = 'Opera';
        }
        
        // Refine mobile icon if phone detected
        if (preg_match('/mobile/i', $userAgent) && $icon === 'bi-laptop') {
            $icon = 'bi-phone';
        }
        
        return [
            'browser' => $browser,
            'os' => $os,
            'icon' => $icon
        ];
    }
}

// Helper function for relative time
if (!function_exists('getRelativeTime')) {
    function getRelativeTime($timestamp): string {
        if (!is_numeric($timestamp)) {
            $timestamp = strtotime($timestamp);
        }
        $diff = time() - $timestamp;
        if ($diff < 5) {
            return 'Just now';
        }
        if ($diff < 60) {
            return $diff . ' seconds ago';
        }
        $diff = round($diff / 60);
        if ($diff < 60) {
            return $diff . ' minute' . ($diff > 1 ? 's' : '') . ' ago';
        }
        $diff = round($diff / 60);
        if ($diff < 24) {
            return $diff . ' hour' . ($diff > 1 ? 's' : '') . ' ago';
        }
        $diff = round($diff / 24);
        return $diff . ' day' . ($diff > 1 ? 's' : '') . ' ago';
    }
}

// Determine if there are other sessions
$hasOtherSessions = false;
foreach ($sessions as $session) {
    if ($session['session_id'] !== $currentSessionId) {
        $hasOtherSessions = true;
        break;
    }
}
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        <p class="text-secondary mb-0 small">Manage your active login sessions across different devices and browsers. You can terminate individual sessions or log out from all other devices.</p>
    </div>
    <?php if ($hasOtherSessions): ?>
        <form action="<?php echo $baseUrl; ?>/profile/sessions/terminate" method="POST" onsubmit="return confirm('Are you sure you want to log out all other active sessions? All other browsers and devices will need to log in again.');">
            <?php echo CSRF::input(); ?>
            <input type="hidden" name="action" value="others">
            <button type="submit" class="btn btn-outline-danger d-flex align-items-center gap-2">
                <i class="bi bi-x-circle-fill"></i>Terminate All Other Sessions
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="card glass-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Device & Browser</th>
                        <th>IP Address</th>
                        <th>Last Activity</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session): 
                        $uaInfo = parseUserAgent($session['user_agent']);
                        $isCurrent = ($session['session_id'] === $currentSessionId);
                    ?>
                        <tr class="<?php echo $isCurrent ? 'table-active-row' : ''; ?>">
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="session-device-icon <?php echo $isCurrent ? 'current' : ''; ?> me-3">
                                        <i class="bi <?php echo htmlspecialchars($uaInfo['icon']); ?>"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-white d-flex align-items-center gap-2">
                                            <?php echo htmlspecialchars($uaInfo['browser']); ?>
                                            <?php if ($isCurrent): ?>
                                                <span class="badge bg-success bg-opacity-15 text-success border border-success border-opacity-10 py-1 px-2 rounded-2 small" style="font-size: 0.7rem;">
                                                    This Device
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-secondary small"><?php echo htmlspecialchars($uaInfo['os']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-secondary font-monospace"><?php echo htmlspecialchars($session['ip_address']); ?></td>
                            <td>
                                <div class="text-white" title="<?php echo htmlspecialchars($session['last_activity']); ?>">
                                    <?php echo getRelativeTime($session['last_activity']); ?>
                                </div>
                                <div class="text-secondary small font-monospace" style="font-size: 0.75rem;">
                                    <?php echo date('Y-m-d H:i:s', strtotime($session['last_activity'])); ?>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <form action="<?php echo $baseUrl; ?>/profile/sessions/terminate" method="POST" onsubmit="return confirm('Are you sure you want to terminate this login session? <?php echo $isCurrent ? 'You will be logged out of this device immediately.' : 'The device will be logged out immediately.'; ?>');">
                                    <?php echo CSRF::input(); ?>
                                    <input type="hidden" name="session_id" value="<?php echo htmlspecialchars($session['session_id']); ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $isCurrent ? 'btn-outline-danger' : 'btn-outline-warning'; ?>" title="<?php echo $isCurrent ? 'Log Out' : 'Revoke Session'; ?>">
                                        <i class="bi <?php echo $isCurrent ? 'bi-box-arrow-right' : 'bi-x-lg'; ?>"></i>
                                        <span class="d-none d-md-inline ms-1"><?php echo $isCurrent ? 'Log Out' : 'Revoke'; ?></span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* Custom style for the current session row to highlight it */
.table-active-row {
    background-color: rgba(99, 102, 241, 0.05) !important;
}
[data-bs-theme="light"] .table-active-row {
    background-color: rgba(99, 102, 241, 0.03) !important;
}
</style>

<?php require dirname(__DIR__) . '/footer.php'; ?>
