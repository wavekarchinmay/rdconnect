<?php
// test-api.php
// Diagnostic verification script for RDConnect. Can be run via CLI (php test-api.php) or web browser.

// Polyfills for PHP 7.0 compatibility
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle)
    {
        return (string) $needle !== '' && strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle)
    {
        return (string) $needle !== '' && strpos($haystack, $needle) !== false;
    }
}

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>System Diagnostics</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body class='bg-dark text-light p-5'><div class='container'>";
echo "<h2 class='mb-4 text-primary'>RDConnect Diagnostics & Integration Verification</h2>";

// 1. Setup inline autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0)
        return;
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use App\Helpers\Database;
use App\Models\User;
use App\Services\RDConnectService;
use App\Services\RDConnectPanelManager;

function testStep($name, $callback)
{
    echo "<div class='card bg-secondary bg-opacity-10 border border-secondary border-opacity-20 mb-3'>";
    echo "<div class='card-body d-flex justify-content-between align-items-center'>";
    echo "<div><h5 class='mb-1 fw-bold text-white'>$name</h5>";

    try {
        $result = $callback();
        echo "<p class='text-secondary mb-0 small'>$result</p></div>";
        echo "<span class='badge bg-success p-2'><i class='bi bi-check-circle-fill me-1'></i>PASSED</span>";
    } catch (\Exception $e) {
        echo "<p class='text-danger mb-0 small'>Error: " . htmlspecialchars($e->getMessage()) . "</p></div>";
        echo "<span class='badge bg-danger p-2'><i class='bi bi-exclamation-triangle-fill me-1'></i>FAILED</span>";
    }
    echo "</div></div>";
}

// Step 1: Database Connection
testStep("MySQL Connection Test", function () {
    $db = Database::connect();
    $version = $db->query("SELECT version()")->fetchColumn();
    return "Successfully connected to MySQL database. Server Version: $version";
});

// Step 2: Database Table Verification
testStep("Schema Tables Verification", function () {
    $db = Database::connect();
    $requiredTables = ['users', 'remote_connections', 'connection_groups', 'user_permissions', 'session_logs', 'activity_logs'];
    $existingTables = [];

    $stmt = $db->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $existingTables[] = $row[0];
    }

    $missing = array_diff($requiredTables, $existingTables);
    if (!empty($missing)) {
        throw new \Exception("Missing database tables: " . implode(', ', $missing) . ". Please run database/schema.sql first.");
    }

    return "All " . count($requiredTables) . " tables exist in the database.";
});

// Step 3: User Auth Model Tests
testStep("User Model Hashing & Verification Test", function () {
    // Check if test user exists
    $testUser = User::findByUsername('admin');
    if (!$testUser) {
        throw new \Exception("Default admin user not found in 'users' table.");
    }

    $hashVerified = password_verify('admin123', $testUser['password_hash']);
    if (!$hashVerified) {
        throw new \Exception("Password verification failed for default admin hash.");
    }

    return "User: {$testUser['username']} (Role: {$testUser['role']}) verified successfully.";
});

// Step 4: Standalone Class Verification
testStep("Standalone SDK Manager Class Load", function () {
    $manager = new RDConnectPanelManager();
    return "RDConnectPanelManager initialized and loaded successfully.";
});

// Step 5: RDConnect REST API Client Test
testStep("RDConnect API Client (Docker Connection)", function () {
    $service = new RDConnectService();
    try {
        $token = $service->loginAdmin();
        return "RDConnect Server REST API is online! Successfully authenticated. Admin Token: " . substr($token, 0, 10) . "...";
    } catch (\Exception $e) {
        throw new \Exception("Unable to contact RDConnect REST API. Is Guacamole running on Docker/WSL? (Error: " . $e->getMessage() . "). Please verify config/rdconnect.php and run setup-guacamole.sh.");
    }
});

echo "<div class='mt-4'><a href='index.php' class='btn btn-indigo px-4 text-white' style='background:#6366f1;'>Launch Panel Homepage</a></div>";
echo "</div></body></html>";
