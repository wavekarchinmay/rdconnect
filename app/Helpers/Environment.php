<?php
namespace App\Helpers;

final class Environment {
    private static $values;

    public static function get(string $name): ?string {
        if (self::$values === null) {
            $path = dirname(__DIR__, 2) . '/.env';
            $values = [];
            if (is_file($path)) {
                $lines = @file($path, FILE_IGNORE_NEW_LINES);
                if ($lines === false) {
                    throw new \RuntimeException('Cannot read .env');
                }
                foreach ($lines as $index => $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#') {
                        continue;
                    }
                    if (!preg_match('/^([A-Z_][A-Z0-9_]*)\s*=\s*(.*)$/D', $line, $parts)
                        || isset($values[$parts[1]])) {
                        throw new \RuntimeException('Invalid or duplicate .env entry on line ' . ($index + 1));
                    }
                    $value = $parts[2];
                    if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
                        if (strlen($value) < 2 || substr($value, -1) !== $value[0]) {
                            throw new \RuntimeException('Unclosed quote in .env on line ' . ($index + 1));
                        }
                        $value = substr($value, 1, -1);
                    }
                    $values[$parts[1]] = $value;
                }
            }
            self::$values = $values;
        }
        $value = getenv($name);
        return $value === false ? (self::$values[$name] ?? null) : $value;
    }

    public static function key(): ?string {
        $key = self::get('APP_KEY');
        if ($key !== null && strlen($key) < 32) {
            throw new \RuntimeException('APP_KEY must be at least 32 characters.');
        }
        return $key;
    }

    public static function database(): array {
        $config = self::credentials(['host'=>'DB_HOST', 'port'=>'DB_PORT', 'dbname'=>'DB_NAME',
            'username'=>'DB_USER', 'password'=>'DB_PASSWORD']);
        if ($config && (!preg_match('/^[a-zA-Z0-9.:-]+$/D', $config['host'])
            || !ctype_digit($config['port']) || (int)$config['port'] < 1 || (int)$config['port'] > 65535
            || strpbrk($config['dbname'], ";\r\n\0") !== false)) {
            throw new \RuntimeException('Check DB_HOST, DB_PORT and DB_NAME.');
        }
        return $config;
    }

    public static function guacamole(): array {
        $config = self::credentials(['api_base_url'=>'GUAC_URL', 'api_username'=>'GUAC_USERNAME', 'api_password'=>'GUAC_PASSWORD']);
        if ($config && GuacamoleProxy::parseApiBaseUrl($config['api_base_url']) === null) {
            throw new \RuntimeException('Invalid GUAC_URL.');
        }
        return $config;
    }

    private static function credentials(array $fields): array {
        $result = [];
        foreach ($fields as $field => $name) {
            $value = self::get($name);
            if ($value !== null) {
                $result[$field] = $value;
            }
        }
        if ($result && (count($fields) !== count($result) || in_array('', $result, true))) {
            throw new \RuntimeException('Set all entries in this .env group: ' . implode(', ', $fields));
        }
        return $result;
    }

    public static function forStorage(array $config, string $group): array {
        $fields = $group === 'database' ? self::database() : self::guacamole();
        // Keep the public endpoint for Apache proxy generation.
        unset($fields['api_base_url']);
        $config = array_diff_key($config, $fields);
        if ($fields) {
            $config['requires_env'] = true;
        }
        return $config;
    }

    public static function load(string $group): array {
        $file = dirname(__DIR__, 2) . '/config/' . $group . '.php';
        $config = is_file($file) ? require $file : [];
        $fields = $group === 'database' ? self::database() : self::guacamole();
        if (!empty($config['requires_env']) && !$fields) {
            throw new \RuntimeException('Missing environment credentials for ' . $group);
        }
        return $fields + $config;
    }
}
