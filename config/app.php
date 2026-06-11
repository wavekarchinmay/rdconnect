<?php
// config/app.php

// Automatically detect protocol (HTTP vs HTTPS) and host dynamically
$protocol = 'http';
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) {
    $protocol = 'https';
}

$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

// Load database config if exists to check URL mode preference
$usePublicSubfolder = true;
$dbConfigFile = __DIR__ . '/database.php';
if (file_exists($dbConfigFile)) {
    $dbConfig = require $dbConfigFile;
    if (isset($dbConfig['use_public_subfolder'])) {
        $usePublicSubfolder = (bool) $dbConfig['use_public_subfolder'];
    }
} else {
    // If database.php doesn't exist yet (during setup), auto-detect based on /public/ in SCRIPT_NAME
    if ((php_sapi_name() !== 'cli' || isset($_SERVER['HTTP_X_TEST_SAPI'])) && isset($_SERVER['SCRIPT_NAME'])) {
        $normalizedScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
        $usePublicSubfolder = (strpos($normalizedScript, '/public/') !== false);
    }
}

// Detect subfolder dynamically or fallback to /rdclient in CLI mode
$subfolder = '/rdclient';
if ((php_sapi_name() !== 'cli' || isset($_SERVER['HTTP_X_TEST_SAPI'])) && isset($_SERVER['SCRIPT_NAME'])) {
    if ($usePublicSubfolder) {
        $dir = dirname($_SERVER['SCRIPT_NAME']);
    } else {
        $dir = dirname(dirname($_SERVER['SCRIPT_NAME']));
    }
    $subfolder = ($dir === '\\' || $dir === '/') ? '' : rtrim(str_replace('\\', '/', $dir), '/');
}

$baseUrl = $protocol . '://' . $host . $subfolder;

return [
    'name' => 'RDConnect',
    'env' => 'development', // development, production
    'url' => $baseUrl,
    'superuser' => 'admin',

    // Encryption and hashing secrets
    'app_key' => '32_char_random_secret_key_for_encrypting_passwords_12345',
    'session_lifetime' => 7200, // 2 hours

    // Security and CORS
    'https_required' => false, // Set to true in production
    'admin_2fa_enforced' => false,
    'disable_admin_2fa' => false, // Set to true to temporarily bypass 2FA for the admin user
    'domain' => 'rdconnect.com', // Display domain name for Google Authenticator QR Code if accessing via localhost/IP

    // Rate Limiting settings
    'rate_limit' => [
        'max_attempts' => 5,
        'decay_minutes' => 15,
    ],

    // Storage paths
    'paths' => [
        'storage' => dirname(__DIR__) . '/storage',
        'logs' => dirname(__DIR__) . '/storage/logs',
    ]
];
