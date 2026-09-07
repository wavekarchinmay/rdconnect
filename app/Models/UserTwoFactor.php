<?php
// app/Models/UserTwoFactor.php

namespace App\Models;

use App\Helpers\Crypto;
use App\Helpers\AppKey;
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
        $record = $stmt->fetch() ?: null;
        if ($record && $record['secret'] !== '') {
            $record['secret'] = self::revealSecret($userUid, $record['secret']);
        }
        return $record;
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
     * Whether this user must complete 2FA on login (per-user flag, global switch, or existing secret).
     */
    public static function isRequiredForUser(array $user, array $config): bool {
        $uid = (string)($user['uid'] ?? '');
        $username = (string)($user['username'] ?? '');
        $superuser = $config['superuser'] ?? 'admin';

        $twoFactor = $uid !== '' ? self::findByUserUid($uid) : null;
        $hasSecret = $twoFactor && !empty($twoFactor['secret']);
        if ($hasSecret) {
            return true;
        }

        if ($username === $superuser) {
            return !empty($config['admin_2fa_enforced']);
        }

        if ($twoFactor && !empty($twoFactor['enforced'])) {
            return true;
        }

        $global2FA = \App\Models\Setting::get('twofactor_global', '0') === '1';
        return $global2FA;
    }

    /**
     * Set enforced status for user.
     *
     * @param string $userUid
     * @param int $enforced
     */
    public static function setEnforced(string $userUid, int $enforced) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT user_uid FROM user_twofactor WHERE user_uid = :user_uid LIMIT 1");
        $stmt->execute(['user_uid' => $userUid]);
        if ($stmt->fetch()) {
            $upd = $db->prepare("UPDATE user_twofactor SET enforced = :enforced WHERE user_uid = :user_uid");
            $upd->execute(['enforced' => $enforced, 'user_uid' => $userUid]);
        } else {
            $ins = $db->prepare("INSERT INTO user_twofactor (user_uid, secret, enforced) VALUES (:user_uid, '', :enforced)");
            $ins->execute(['user_uid' => $userUid, 'enforced' => $enforced]);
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
        $stored = $secret === '' ? '' : Crypto::encrypt($secret);
        $stmt = $db->prepare("SELECT user_uid FROM user_twofactor WHERE user_uid = :user_uid LIMIT 1");
        $stmt->execute(['user_uid' => $userUid]);
        if ($stmt->fetch()) {
            $upd = $db->prepare("UPDATE user_twofactor SET secret = :secret WHERE user_uid = :user_uid");
            $upd->execute(['secret' => $stored, 'user_uid' => $userUid]);
        } else {
            $ins = $db->prepare("INSERT INTO user_twofactor (user_uid, secret, enforced) VALUES (:user_uid, :secret, 0)");
            $ins->execute(['user_uid' => $userUid, 'secret' => $stored]);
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

    public static function reencryptAll(string $oldKey, string $newKey): void {
        $db = Database::connect();
        $stmt = $db->query("SELECT user_uid, secret FROM user_twofactor WHERE secret IS NOT NULL AND secret != ''");
        $update = $db->prepare("UPDATE user_twofactor SET secret = :secret WHERE user_uid = :uid");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stored = $row['secret'];
            $plain = '';
            if (preg_match('/^[A-Z2-7]+=*$/i', $stored)) {
                $plain = $stored;
            } else {
                $plain = Crypto::decrypt($stored, $oldKey);
                if ($plain === '') {
                    $plain = Crypto::decryptLegacy($stored, $oldKey);
                }
            }
            if ($plain !== '') {
                $update->execute([
                    'secret' => Crypto::encrypt($plain, $newKey),
                    'uid' => $row['user_uid'],
                ]);
            }
        }
    }

    private static function revealSecret(string $userUid, string $stored): string {
        if (preg_match('/^[A-Z2-7]+=*$/i', $stored) && !Crypto::looksEncrypted($stored)) {
            try {
                $db = Database::connect();
                $upd = $db->prepare("UPDATE user_twofactor SET secret = :secret WHERE user_uid = :uid");
                $upd->execute(['secret' => Crypto::encrypt($stored), 'uid' => $userUid]);
            } catch (\Exception $e) {
                error_log('Failed to encrypt legacy 2FA secret: ' . $e->getMessage());
            }
            return $stored;
        }

        $plain = Crypto::decrypt($stored);
        if ($plain !== '') {
            return $plain;
        }
        return Crypto::decryptLegacy($stored, AppKey::get());
    }
}
