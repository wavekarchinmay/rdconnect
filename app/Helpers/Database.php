<?php
// app/helpers/Database.php

namespace App\Helpers;

use PDO;
use Exception;

class Database {
    private static $pdo = null;

    public static function connect(): PDO {
        if (self::$pdo === null) {
            $config = require dirname(__DIR__, 2) . '/config/database.php';
            
            $dsn = sprintf(
                "mysql:host=%s;port=%s;dbname=%s;charset=%s",
                $config['host'],
                $config['port'],
                $config['dbname'],
                $config['charset']
            );

            try {
                self::$pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
                self::ensureRuntimeColumns(self::$pdo);
            } catch (Exception $e) {
                // Log detailed exception securely to server error logs
                error_log("Database Connection Failure: " . $e->getMessage());
                // Throw generic user-friendly exception to prevent credential leakage
                throw new Exception("Database connection failed. Please contact your system administrator.");
            }
        }
        return self::$pdo;
    }

    public static function generateUniqueId(string $table, string $column, int $length = 8): string {
        $db = self::connect();
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charLength = strlen($characters);
        do {
            $randomString = '';
            for ($i = 0; $i < $length; $i++) {
                $randomString .= $characters[random_int(0, $charLength - 1)];
            }
            // Check uniqueness in the database table
            if (!\App\Helpers\Security::safeIdent($table) || !\App\Helpers\Security::safeIdent($column)) {
                throw new Exception('Invalid identifier for unique ID generation.');
            }
            $stmt = $db->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = :val");
            $stmt->execute(['val' => $randomString]);
            $count = (int)$stmt->fetchColumn();
        } while ($count > 0);

        return $randomString;
    }

    private static function ensureRuntimeColumns(PDO $pdo): void {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'must_change_password'");
            if (!$stmt->fetch()) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `must_change_password` TINYINT(1) NOT NULL DEFAULT 0");
            }
        } catch (Exception $e) {
            error_log('Failed to ensure must_change_password column: ' . $e->getMessage());
        }
    }
}

