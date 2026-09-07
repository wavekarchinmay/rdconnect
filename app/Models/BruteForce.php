<?php
// app/Models/BruteForce.php

namespace App\Models;

use App\Helpers\Database;
use PDO;
use Exception;

class BruteForce {
    
    // --- Whitelist Management ---

    public static function addWhitelist(string $ip): bool {
        $db = Database::connect();
        // Check if already whitelisted
        if (self::isWhitelisted($ip)) {
            return true;
        }
        // Remove from blacklist if present
        self::removeBlacklist($ip);
        
        $stmt = $db->prepare("INSERT INTO bruteforce (ip_address, type) VALUES (:ip, 'whitelist')");
        return $stmt->execute(['ip' => $ip]);
    }

    public static function removeWhitelist(string $ip): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM bruteforce WHERE ip_address = :ip AND type = 'whitelist'");
        return $stmt->execute(['ip' => $ip]);
    }

    public static function isWhitelisted(string $ip): bool {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT COUNT(*) FROM bruteforce WHERE ip_address = :ip AND type = 'whitelist'");
        $stmt->execute(['ip' => $ip]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // --- Blacklist Management ---

    public static function addBlacklist(string $ip): bool {
        $db = Database::connect();
        // Check if already blacklisted
        if (self::isBlacklisted($ip)) {
            return true;
        }
        // Remove from whitelist if present
        self::removeWhitelist($ip);

        $stmt = $db->prepare("INSERT INTO bruteforce (ip_address, type) VALUES (:ip, 'blacklist')");
        return $stmt->execute(['ip' => $ip]);
    }

    public static function removeBlacklist(string $ip): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM bruteforce WHERE ip_address = :ip AND type = 'blacklist'");
        return $stmt->execute(['ip' => $ip]);
    }

    public static function isBlacklisted(string $ip): bool {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT COUNT(*) FROM bruteforce WHERE ip_address = :ip AND type = 'blacklist'");
        $stmt->execute(['ip' => $ip]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // --- Failed Login Attempts ---

    public static function recordFailedAttempt(string $ip, string $username): bool {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO bruteforce (ip_address, username, type) VALUES (:ip, :username, 'failed_attempt')");
        return $stmt->execute(['ip' => $ip, 'username' => $username]);
    }

    public static function getFailedAttemptsCount(string $ip, string $username, int $sinceMinutes): int {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM bruteforce 
            WHERE ip_address = :ip
              AND username = :username
              AND type = 'failed_attempt' 
              AND created_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
        ");
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':username', $username);
        $stmt->bindValue(':minutes', $sinceMinutes, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public static function getFailedAttemptsForIp(string $ip, int $sinceMinutes): int {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM bruteforce 
            WHERE ip_address = :ip
              AND type = 'failed_attempt' 
              AND created_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
        ");
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':minutes', $sinceMinutes, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public static function clearAttempts(string $ip, string $username): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM bruteforce WHERE (ip_address = :ip OR username = :username) AND type = 'failed_attempt'");
        return $stmt->execute(['ip' => $ip, 'username' => $username]);
    }

    // --- Lockouts Tracking ---

    public static function recordLockout(string $username, string $ip): bool {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO bruteforce (username, ip_address, type) VALUES (:username, :ip, 'lockout')");
        return $stmt->execute(['username' => $username, 'ip' => $ip]);
    }

    public static function getLockoutCount(string $username, ?string $ip = null): int {
        $db = Database::connect();
        if ($ip !== null && $ip !== '') {
            $stmt = $db->prepare("SELECT COUNT(*) FROM bruteforce WHERE username = :username AND ip_address = :ip AND type = 'lockout'");
            $stmt->execute(['username' => $username, 'ip' => $ip]);
        } else {
            $stmt = $db->prepare("SELECT COUNT(*) FROM bruteforce WHERE username = :username AND type = 'lockout'");
            $stmt->execute(['username' => $username]);
        }
        return (int)$stmt->fetchColumn();
    }

    public static function clearLockouts(string $username): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM bruteforce WHERE username = :username AND type = 'lockout'");
        return $stmt->execute(['username' => $username]);
    }

    // --- Active Lockouts Audit ---

    public static function getActiveLockouts(int $maxAttempts, int $durationMinutes): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT ip_address, username, COUNT(*) as failed_count, MAX(created_at) as last_attempt_at
            FROM bruteforce
            WHERE type = 'failed_attempt'
              AND created_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
            GROUP BY ip_address, username
            HAVING failed_count >= :max_attempts
            ORDER BY last_attempt_at DESC
        ");
        $stmt->bindValue(':minutes', $durationMinutes, PDO::PARAM_INT);
        $stmt->bindValue(':max_attempts', $maxAttempts, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getActiveAttempts(int $durationMinutes): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT ip_address, username, COUNT(*) as failed_count, MAX(created_at) as last_attempt_at
            FROM bruteforce
            WHERE type = 'failed_attempt'
              AND created_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
            GROUP BY ip_address, username
            ORDER BY last_attempt_at DESC
        ");
        $stmt->bindValue(':minutes', $durationMinutes, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --- IP Rules Listing & Pagination ---

    public static function getRulesPaginated(int $offset, int $limit, string $search = ''): array {
        $db = Database::connect();
        if ($search !== '') {
            $stmt = $db->prepare("
                SELECT * FROM bruteforce 
                WHERE type IN ('whitelist', 'blacklist') 
                  AND ip_address LIKE :search 
                ORDER BY created_at DESC 
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':search', '%' . $search . '%');
        } else {
            $stmt = $db->prepare("
                SELECT * FROM bruteforce 
                WHERE type IN ('whitelist', 'blacklist') 
                ORDER BY created_at DESC 
                LIMIT :limit OFFSET :offset
            ");
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getRulesCount(string $search = ''): int {
        $db = Database::connect();
        if ($search !== '') {
            $stmt = $db->prepare("SELECT COUNT(*) FROM bruteforce WHERE type IN ('whitelist', 'blacklist') AND ip_address LIKE :search");
            $stmt->execute(['search' => '%' . $search . '%']);
        } else {
            $stmt = $db->query("SELECT COUNT(*) FROM bruteforce WHERE type IN ('whitelist', 'blacklist')");
        }
        return (int)$stmt->fetchColumn();
    }

    public static function deleteRuleById(int $id): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM bruteforce WHERE id = :id AND type IN ('whitelist', 'blacklist')");
        return $stmt->execute(['id' => $id]);
    }

    public static function clearLockoutByKeys(string $ip, string $username): bool {
        $db = Database::connect();
        $stmt = $db->prepare("
            DELETE FROM bruteforce 
            WHERE (ip_address = :ip OR username = :username) 
              AND type IN ('failed_attempt', 'lockout')
        ");
        return $stmt->execute(['ip' => $ip, 'username' => $username]);
    }
}
