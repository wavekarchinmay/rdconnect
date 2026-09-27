<?php

namespace App\Helpers;

class AtomicFile {
    public static function write(string $path, string $contents, int $mode): bool {
        $temporary = @tempnam(dirname($path), '.rdc-');
        if ($temporary === false) {
            return false;
        }

        try {
            $written = @file_put_contents($temporary, $contents, LOCK_EX);
            if ($written !== strlen($contents) || !@chmod($temporary, $mode)) {
                return false;
            }
            if (!@rename($temporary, $path)) {
                return false;
            }
            if (substr($path, -4) === '.php' && function_exists('opcache_invalidate')) {
                @opcache_invalidate($path, true);
            }
            return true;
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
