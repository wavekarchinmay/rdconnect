<?php
// app/Views/logs/export.php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0">System Log Export Wizard</h5>
            </div>
            <div class="card-body p-4">
                <p class="text-secondary small mb-4">Select the logs, export format, and date range. If date range is left empty, all historical records will be exported.</p>
                
                <form action="<?php echo $baseUrl; ?>/logs/export/download" method="POST" data-no-ajax>
                    <!-- CSRF Protection -->
                    <?php echo CSRF::input(); ?>

                    <div class="row g-3">
                        <!-- Log Type Selection -->
                        <div class="col-12">
                            <label for="log_type" class="form-label text-secondary small fw-medium">Log Type to Export</label>
                            <select class="form-select form-control-custom" id="log_type" name="log_type" required>
                                <option value="" disabled selected>-- Select Log Type --</option>
                                <?php if ($hasActivityAccess): ?>
                                    <option value="login">Login Logs (Logins & Logouts)</option>
                                <?php endif; ?>
                                <?php if ($hasSessionsAccess): ?>
                                    <option value="session">Session Logs (Remote Connections History)</option>
                                <?php endif; ?>
                                <?php if ($hasActivityAccess): ?>
                                    <option value="activity">Activity Logs (Full Audit Trail)</option>
                                <?php endif; ?>
                                <option value="bruteforce">Brute Force & IP Security Logs</option>
                                <?php if ($hasActivityAccess && $hasSessionsAccess): ?>
                                    <option value="all">All Logs (Separate files compiled in a ZIP)</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <!-- Export Format -->
                        <div class="col-12">
                            <label for="format" class="form-label text-secondary small fw-medium">Export Format</label>
                            <select class="form-select form-control-custom" id="format" name="format" required>
                                <option value="csv" selected>CSV (Comma-Separated Values)</option>
                                <option value="pdf">PDF (Portable Document Format)</option>
                            </select>
                        </div>

                        <!-- Start Date -->
                        <div class="col-md-6">
                            <label for="start_date" class="form-label text-secondary small fw-medium">Start Date (Optional)</label>
                            <input type="date" class="form-control form-control-custom" id="start_date" name="start_date">
                        </div>

                        <!-- End Date -->
                        <div class="col-md-6">
                            <label for="end_date" class="form-label text-secondary small fw-medium">End Date (Optional)</label>
                            <input type="date" class="form-control form-control-custom" id="end_date" name="end_date">
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4 pt-3 border-top border-opacity-10">
                        <a href="<?php echo $baseUrl; ?>/dashboard" class="btn btn-outline-light border-opacity-10">Cancel</a>
                        <button type="submit" class="btn btn-premium"><i class="bi bi-download me-1"></i>Generate & Download</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/footer.php'; ?>
