<?php
// app/Models/UserTwoFactor.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class UserTwoFactor {
    /**
     * Find 2FA record by user UID.
     *
     * @param string $userUid
     * @return array|null
     */
    public static function findByUserUid(string $userUid) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT user_uid, secret, enforced, created_at FROM user_twofactor WHERE user_uid = :user_uid LIMIT 1");
        $stmt->execute(['user_uid' => $userUid]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Check if 2FA is enforced for user.
     *
     * @param string $userUid
     * @return bool
     */
    public static function isEnforced(string $userUid) {
        $record = self::findByUserUid($userUid);
        return $record ? (bool)$record['enforced'] : false;
    }

    /**
     * Set enforced status for user.
     *
     * @param string $userUid
     * @param int $enforced
     */
    public static function setEnforced(string $userUid, int $enforced) {
        $db = Database::connect();
        $record = self::findByUserUid($userUid);
        if ($record) {
            $stmt = $db->prepare("UPDATE user_twofactor SET enforced = :enforced WHERE user_uid = :user_uid");
            $stmt->execute(['enforced' => $enforced, 'user_uid' => $userUid]);
        } else {
            $stmt = $db->prepare("INSERT INTO user_twofactor (user_uid, secret, enforced) VALUES (:user_uid, '', :enforced)");
            $stmt->execute(['user_uid' => $userUid, 'enforced' => $enforced]);
        }
    }

    /**
     * Set the 2FA secret for user.
     *
     * @param string $userUid
     * @param string $secret
     */
    public static function setSecret(string $userUid, string $secret) {
        $db = Database::connect();
        $record = self::findByUserUid($userUid);
        if ($record) {
            $stmt = $db->prepare("UPDATE user_twofactor SET secret = :secret WHERE user_uid = :user_uid");
            $stmt->execute(['secret' => $secret, 'user_uid' => $userUid]);
        } else {
            $stmt = $db->prepare("INSERT INTO user_twofactor (user_uid, secret, enforced) VALUES (:user_uid, :secret, 0)");
            $stmt->execute(['user_uid' => $userUid, 'secret' => $secret]);
        }
    }

    /**
     * Clear (delete) 2FA settings for user.
     *
     * @param string $userUid
     */
    public static function clearSecret(string $userUid) {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM user_twofactor WHERE user_uid = :user_uid");
        $stmt->execute(['user_uid' => $userUid]);
    }

    /**
     * Reset 2FA secret (set to empty string) to force re-setup while preserving enforcement status.
     *
     * @param string $userUid
     */
    public static function resetSecret(string $userUid) {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE user_twofactor SET secret = '' WHERE user_uid = :user_uid");
        $stmt->execute(['user_uid' => $userUid]);
    }
}
