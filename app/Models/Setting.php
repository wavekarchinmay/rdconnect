<?php
// app/Models/Setting.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class Setting {
    /**
     * Get a setting by key.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT value FROM settings WHERE `key` = :key LIMIT 1");
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : $default;
    }

    /**
     * Set a setting value.
     *
     * @param string $key
     * @param string $value
     */
    public static function set(string $key, string $value) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO settings (`key`, `value`) VALUES (:key, :value) ON DUPLICATE KEY UPDATE `value` = :value_update");
        $stmt->execute(['key' => $key, 'value' => $value, 'value_update' => $value]);
    }

    public static function delete(string $key): void {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM settings WHERE `key` = :key");
        $stmt->execute(['key' => $key]);
    }
}
