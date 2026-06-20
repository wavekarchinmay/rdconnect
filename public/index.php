<?php
// public/index.php

// Polyfills for PHP 7.0 compatibility
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return (string)$needle !== '' && strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle) {
        return (string)$needle !== '' && strpos($haystack, $needle) !== false;
    }
}

// Global Exception and Error Handlers
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && isset($error['type']) && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        handleGlobalError(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
    }
});

set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler('handleGlobalError');

function handleGlobalError($exception) {
    static $handling = false;
    if ($handling) {
        return;
    }
    $handling = true;

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);

    $isDev = true;
    $baseUrl = 'http://localhost/rdclient';
    try {
        $appFile = dirname(__DIR__) . '/config/app.php';
        if (file_exists($appFile)) {
            $config = require $appFile;
            $isDev = isset($config['env']) && $config['env'] === 'development';
            $baseUrl = $config['url'] ?? $baseUrl;
        }
    } catch (\Exception $e) {
        // Fallback to default options
    }

    $class = get_class($exception);
    $message = $exception->getMessage();
    $file = $exception->getFile();
    $line = $exception->getLine();
    $trace = $exception->getTraceAsString();

    require dirname(__DIR__) . '/app/Views/error.php';
    exit;
}

// 1. Class Autoloader
spl_autoload_register(function ($class) {
    // Namespace prefix
    $prefix = 'App\\';
    
    // Base directory for the namespace prefix
    $base_dir = dirname(__DIR__) . '/app/';
    
    // Does the class use the namespace prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return; // No, move to next registered autoloader
    }
    
    // Get the relative class name
    $relative_class = substr($class, $len);
    
    // Replace the namespace prefix with the base directory, replace namespace
    // separators with directory separators in the relative class name, append
    // with .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
    }
});

// 2. Start Session & CSRF protection
use App\Helpers\Session;
use App\Helpers\CSRF;

Session::start();

// 3. Robust Path Resolver
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptPath = $_SERVER['SCRIPT_NAME']; // e.g. /rdclient/public/index.php
$scriptDir = dirname($scriptPath);     // e.g. /rdclient/public
$rootDir = dirname($scriptDir);       // e.g. /rdclient

if (str_starts_with($requestUri, $scriptPath)) {
    $path = substr($requestUri, strlen($scriptPath));
} elseif (str_starts_with($requestUri, $scriptDir)) {
    $path = substr($requestUri, strlen($scriptDir));
} elseif (str_starts_with($requestUri, $rootDir)) {
    $path = substr($requestUri, strlen($rootDir));
} else {
    $path = $requestUri;
}

$path = '/' . trim($path ?: ($_GET['route'] ?? ''), '/');
$method = $_SERVER['REQUEST_METHOD'];

// Check setup wizard status
$dbConfigExists = file_exists(dirname(__DIR__) . '/config/database.php');

if (!$dbConfigExists) {
    if ($path !== '/setup' && $path !== '/setup/save') {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        $subfolder = ($rootDir === '\\' || $rootDir === '/') ? '' : rtrim(str_replace('\\', '/', $rootDir), '/');
        
        header('Location: ' . $protocol . '://' . $host . $subfolder . '/setup');
        exit;
    }
} else {
    if ($path === '/setup' || $path === '/setup/save') {
        http_response_code(403);
        echo "403 Forbidden - Setup already completed.";
        exit;
    }
}

CSRF::verifyRequest();

// Route list
$routes = [
    'GET' => [
        '/' => 'App\Controllers\DashboardController@index',
        '/dashboard' => 'App\Controllers\DashboardController@index',
        '/remote-devices' => 'App\Controllers\DashboardController@remoteDevices',
        '/login' => 'App\Controllers\AuthController@showLogin',
        '/logout' => 'App\Controllers\AuthController@logout',
        '/setup' => 'App\Controllers\SetupController@show',
        '/auth/status' => 'App\Controllers\AuthController@status',
        
        '/connections' => 'App\Controllers\ConnectionController@index',
        '/connections/add' => 'App\Controllers\ConnectionController@create',
        '/connections/edit' => 'App\Controllers\ConnectionController@edit',
        '/connections/edit/{id}' => 'App\Controllers\ConnectionController@edit',
        '/connections/toggle/{id}' => 'App\Controllers\ConnectionController@toggle',
        '/connections/delete' => 'App\Controllers\ConnectionController@destroy',
        '/connections/delete/{id}' => 'App\Controllers\ConnectionController@destroy',
        '/connections/sync' => 'App\Controllers\ConnectionController@syncFromGuacamole',
        '/connections/sync-one/{id}' => 'App\Controllers\ConnectionController@syncOne',
        '/connections/status/{id}' => 'App\Controllers\ConnectionController@status',
        '/connections/groups' => 'App\Controllers\ConnectionController@groups',
        '/connections/groups/delete/{id}' => 'App\Controllers\ConnectionController@destroyGroup',
        '/connections/launch' => 'App\Controllers\ConnectionController@launch',
        '/connections/launch/{id}' => 'App\Controllers\ConnectionController@launch',
        '/viewer' => 'App\Controllers\ConnectionController@viewer',
        
        '/users' => 'App\Controllers\UserController@index',
        '/users/twofactor' => 'App\Controllers\UserController@twoFactorWizard',
        '/users/add' => 'App\Controllers\UserController@create',
        '/users/edit' => 'App\Controllers\UserController@edit',
        '/users/edit/{id}' => 'App\Controllers\UserController@edit',
        '/users/delete' => 'App\Controllers\UserController@destroy',
        '/users/delete/{id}' => 'App\Controllers\UserController@destroy',
        
        '/logs/activity' => 'App\Controllers\DashboardController@activityLogs',
        '/logs/session' => 'App\Controllers\DashboardController@sessionLogs',
        '/logs/export' => 'App\Controllers\DashboardController@exportLogsWizard',
        '/profile/sessions' => 'App\Controllers\DashboardController@activeLoginSessions',
        '/profile/twofactor' => 'App\Controllers\AuthController@showProfileTwoFactor',
        '/login/twofactor' => 'App\Controllers\AuthController@showTwoFactor',
        '/settings/security' => 'App\Controllers\DashboardController@showSecuritySettings',
        '/settings/guacamole' => 'App\Controllers\DashboardController@showGuacamoleSettings',
    ],
    'POST' => [
        '/login' => 'App\Controllers\AuthController@login',
        '/login/twofactor' => 'App\Controllers\AuthController@verifyTwoFactor',
        '/profile/twofactor/setup' => 'App\Controllers\AuthController@setupProfileTwoFactor',
        '/profile/twofactor/disable' => 'App\Controllers\AuthController@disableProfileTwoFactor',
        '/profile/twofactor/reset' => 'App\Controllers\AuthController@resetProfileTwoFactor',
        '/users/twofactor/toggle' => 'App\Controllers\UserController@toggleGlobal2FA',
        '/users/twofactor/reset/{id}' => 'App\Controllers\UserController@reset2FA',
        '/setup/save' => 'App\Controllers\SetupController@save',
        '/connections/add' => 'App\Controllers\ConnectionController@store',
        '/connections/edit' => 'App\Controllers\ConnectionController@update',
        '/connections/edit/{id}' => 'App\Controllers\ConnectionController@update',
        '/connections/groups/add' => 'App\Controllers\ConnectionController@storeGroup',
        '/connections/groups/edit' => 'App\Controllers\ConnectionController@updateGroup',
        '/users/add' => 'App\Controllers\UserController@store',
        '/users/edit' => 'App\Controllers\UserController@update',
        '/users/edit/{id}' => 'App\Controllers\UserController@update',
        '/theme/toggle' => 'App\Controllers\DashboardController@toggleTheme',
        '/theme/style' => 'App\Controllers\DashboardController@setThemeStyle',
        '/profile/sessions/terminate' => 'App\Controllers\DashboardController@terminateLoginSession',
        '/logs/session/disconnect' => 'App\Controllers\DashboardController@disconnectSession',
        '/logs/session/disconnect-all' => 'App\Controllers\DashboardController@disconnectAllSessions',
        '/logs/export/download' => 'App\Controllers\DashboardController@exportLogsDownload',
        '/settings/security/save' => 'App\Controllers\DashboardController@saveSecuritySettings',
        '/settings/security/ip/add' => 'App\Controllers\DashboardController@addIpRule',
        '/settings/security/ip/delete' => 'App\Controllers\DashboardController@deleteIpRule',
        '/settings/security/lockout/clear' => 'App\Controllers\DashboardController@clearLockout',
        '/settings/guacamole/save' => 'App\Controllers\DashboardController@saveGuacamoleSettings',
    ]
];

// Fallback checking query parameter "route" if URI matching fails
if (!isset($routes[$method][$path]) && isset($_GET['route'])) {
    $path = '/' . trim($_GET['route'], '/');
}

// Router dispatch
foreach ($routes[$method] as $routePattern => $handler) {
    // Generate regex pattern replacing {param} with alphanumeric/dash/underscore captures
    $pattern = '@^' . preg_replace('/\{[a-zA-Z0-9_]+\}/', '([a-zA-Z0-9_-]+)', $routePattern) . '$@';
    if (preg_match($pattern, $path, $matches)) {
        array_shift($matches); // remove full pattern match
        
        // Match parameters
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $routePattern, $paramNames);
        if (!empty($paramNames[1])) {
            foreach ($paramNames[1] as $idx => $name) {
                if (isset($matches[$idx])) {
                    $_GET[$name] = $matches[$idx];
                }
            }
        }
        
        list($controllerClass, $action) = explode('@', $handler);
        if (class_exists($controllerClass)) {
            $controller = new $controllerClass();
            if (method_exists($controller, $action)) {
                $controller->$action();
                exit;
            }
        }
    }
}

// 404 Handler
$debugInfo = [
    'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
    'script_name' => $_SERVER['SCRIPT_NAME'] ?? null,
    'path' => $path ?? null,
    'method' => $_SERVER['REQUEST_METHOD'] ?? null,
    'route_param' => $_GET['route'] ?? null,
];
@file_put_contents(dirname(__DIR__) . '/storage/logs/404_debug.log', json_encode($debugInfo, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);

http_response_code(404);
$pageTitle = "404 Not Found";
require dirname(__DIR__) . '/app/Views/404.php';
