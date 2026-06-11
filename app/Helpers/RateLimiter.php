<?php
// app/helpers/RateLimiter.php

namespace App\Helpers;

class RateLimiter {
    private $storagePath;

    public function __construct() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $this->storagePath = $config['paths']['storage'] . '/rate_limits';
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }
        $this->gc();
    }

    /**
     * Clean up expired rate limiter files to prevent disk leakages.
     */
    private function gc() {
        // Run with a 5% probability per instance to reduce disk read/write overhead
        if (mt_rand(1, 100) > 5) {
            return;
        }

        $now = time();
        $files = glob($this->storagePath . '/*.json');
        if ($files) {
            foreach ($files as $file) {
                if (file_exists($file)) {
                    $content = file_get_contents($file);
                    if ($content) {
                        $data = json_decode($content, true);
                        if (!$data || !isset($data['expires_at']) || $now > $data['expires_at']) {
                            @unlink($file);
                        }
                    } else {
                        @unlink($file);
                    }
                }
            }
        }
    }

    private function getFilePath(string $key): string {
        $safeKey = md5($key);
        return $this->storagePath . '/' . $safeKey . '.json';
    }

    public function tooManyAttempts(string $key, int $maxAttempts, int $decayMinutes): bool {
        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return false;
        }

        $data = json_decode(file_get_contents($file), true);
        if (!$data) {
            return false;
        }

        // Check if lock has expired
        if (time() > $data['expires_at']) {
            $this->clear($key);
            return false;
        }

        return $data['attempts'] >= $maxAttempts;
    }

    public function increment(string $key, int $decayMinutes): int {
        $file = $this->getFilePath($key);
        $now = time();
        $decaySeconds = $decayMinutes * 60;

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && $now <= $data['expires_at']) {
                $data['attempts']++;
                file_put_contents($file, json_encode($data));
                return $data['attempts'];
            }
        }

        // Initialize or re-initialize if expired
        $data = [
            'attempts' => 1,
            'expires_at' => $now + $decaySeconds
        ];
        file_put_contents($file, json_encode($data));
        return 1;
    }

    public function retriesLeft(string $key, int $maxAttempts): int {
        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return $maxAttempts;
        }

        $data = json_decode(file_get_contents($file), true);
        if (!$data || time() > $data['expires_at']) {
            return $maxAttempts;
        }

        $left = $maxAttempts - $data['attempts'];
        return $left < 0 ? 0 : $left;
    }

    public function getExpirationTime(string $key): int {
        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return 0;
        }

        $data = json_decode(file_get_contents($file), true);
        if (!$data) {
            return 0;
        }

        return max(0, $data['expires_at'] - time());
    }

    public function clear(string $key) {
        $file = $this->getFilePath($key);
        if (file_exists($file)) {
            unlink($file);
        }
    }
}
