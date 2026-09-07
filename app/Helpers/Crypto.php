<?php
// app/Helpers/Crypto.php

namespace App\Helpers;

class Crypto {
    private static function keyMaterial(?string $appKey = null): string {
        if ($appKey === null) {
            $appKey = AppKey::get();
        }
        return hash('sha256', $appKey);
    }

    public static function encrypt(string $plaintext, ?string $appKey = null): string {
        $key = self::keyMaterial($appKey);
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($encrypted === false || $tag === '') {
            return '';
        }
        return base64_encode('gcm:' . $iv . $tag . $encrypted);
    }

    public static function decrypt(?string $encryptedString, ?string $appKey = null): string {
        if ($encryptedString === null || $encryptedString === '') {
            return '';
        }
        $key = self::keyMaterial($appKey);
        $data = base64_decode($encryptedString, true);
        if ($data === false) {
            return '';
        }

        if (strpos($data, 'gcm:') === 0) {
            $bin = substr($data, 4);
            if (strlen($bin) < 29) {
                return '';
            }
            $iv = substr($bin, 0, 12);
            $tag = substr($bin, 12, 16);
            $ciphertext = substr($bin, 28);
            $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
            return $plain === false ? '' : $plain;
        }

        if (strpos($data, '::') === false) {
            return '';
        }
        list($encrypted_data, $iv) = explode('::', $data, 2);
        if ($encrypted_data === '' || $iv === '') {
            return '';
        }
        $plain = openssl_decrypt($encrypted_data, 'aes-256-cbc', $key, 0, $iv);
        return $plain === false ? '' : $plain;
    }

    public static function decryptLegacy(?string $encryptedString, string $appKey): string {
        return self::decrypt($encryptedString, $appKey);
    }

    public static function looksEncrypted(?string $value): bool {
        if ($value === null || $value === '') {
            return false;
        }
        $data = base64_decode($value, true);
        if ($data === false) {
            return false;
        }
        return strpos($data, 'gcm:') === 0 || strpos($data, '::') !== false;
    }
}
