<?php
// config/app.php

require_once dirname(__DIR__) . '/app/Helpers/Environment.php';

// Load database config if exists to check URL mode preference
$usePublicSubfolder = true;
$dbConfig = [];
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

$trustedProxies = array_values(array_unique(array_merge(
    ['127.0.0.1', '::1'],
    (is_array($dbConfig['trusted_proxies'] ?? null)) ? $dbConfig['trusted_proxies'] : []
)));

$protocol = 'http';
$httpsOn = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
$cfVisitor = (string)($_SERVER['HTTP_CF_VISITOR'] ?? '');
$forwardedHttps = ($forwardedProto === 'https' || strpos($forwardedProto, 'https,') === 0)
    || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
    || ($cfVisitor !== '' && stripos($cfVisitor, '"scheme":"https"') !== false);
// TLS may terminate at a reverse proxy (Cloudflare, nginx). After mod_remoteip,
// REMOTE_ADDR is the client, so forwarded proto is the signal that the user is on HTTPS.
if ($httpsOn || $forwardedHttps) {
    $protocol = 'https';
}

$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
if (!preg_match('/^[A-Za-z0-9.:\\[\\]-]+$/', $host)) {
    $host = 'localhost';
}
$domainHost = $host;
if (strpos($domainHost, ':') !== false && !preg_match('/^\[[0-9a-fA-F:]+\]/', $domainHost)) {
    $domainHost = explode(':', $domainHost, 2)[0];
}
$canonicalHost = trim((string)($dbConfig['canonical_host'] ?? ''));
$allowedHosts = [];
foreach (is_array($dbConfig['allowed_hosts'] ?? null) ? $dbConfig['allowed_hosts'] : [] as $extraHost) {
    $extraHost = strtolower(trim((string)$extraHost));
    if ($extraHost !== '' && preg_match('/^[A-Za-z0-9.-]+$/', $extraHost)) {
        $allowedHosts[] = $extraHost;
    }
}
if ($canonicalHost !== '' && preg_match('/^[A-Za-z0-9.-]+$/', $canonicalHost)) {
    $allowedHosts[] = strtolower($canonicalHost);
    $allowedHosts = array_values(array_unique($allowedHosts));
    if (!in_array(strtolower($domainHost), $allowedHosts, true)) {
        $host = $canonicalHost;
        $domainHost = $canonicalHost;
    }
}

// Detect subfolder dynamically from the current request (empty at site root)
$subfolder = '';
if ((php_sapi_name() !== 'cli' || isset($_SERVER['HTTP_X_TEST_SAPI'])) && isset($_SERVER['SCRIPT_NAME'])) {
    if ($usePublicSubfolder) {
        $dir = dirname($_SERVER['SCRIPT_NAME']);
    } else {
        $dir = dirname(dirname($_SERVER['SCRIPT_NAME']));
    }
    $subfolder = ($dir === '\\' || $dir === '/') ? '' : rtrim(str_replace('\\', '/', $dir), '/');
}

$baseUrl = $protocol . '://' . $host . $subfolder;

$appKeyFile = __DIR__ . '/app_key.php';
$appKey = \App\Helpers\Environment::key();
if ($appKey === null && !empty($dbConfig['requires_env_key'])) {
    throw new RuntimeException('Restore the original APP_KEY before starting RDConnect.');
}
$appKey = $appKey ?? '';
if ($appKey === '' && is_file($appKeyFile)) {
    $loadedKey = require $appKeyFile;
    if (is_string($loadedKey) && strlen($loadedKey) >= 32) {
        $appKey = $loadedKey;
    }
}

return [
    'name' => 'RDConnect',
    'env' => 'production', // development, production
    'url' => $baseUrl,
    'superuser' => 'admin',

    // Encryption and hashing secrets (APP_KEY or legacy key file)
    'app_key' => $appKey,
    'session_lifetime' => 7200, // 2 hours

    // Security and CORS
    'https_required' => false, // Set to true once origin TLS is enabled
    'admin_2fa_enforced' => false, // Set to true to require 2FA for the superadmin account
    'disable_admin_2fa' => false, // Set to true to temporarily bypass 2FA for the admin user
    'domain' => $domainHost,
    'allowed_hosts' => $allowedHosts,
    'trusted_proxies' => $trustedProxies,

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
