<?php

namespace App\Database\Repositories;

use App\Models\Abstracts\AbstractDB;
use DateTimeImmutable;
use Exception;
use Google\Service\StorageBatchOperations\ErrorLogEntry;

class PasswordResetDB extends AbstractDB {
    public static function insertToken(int $userId, string $tokenHash, DateTimeImmutable $expiresAt, ?string $ip, ?string $ua): int {
        $sql = "INSERT INTO password_reset (user_id, token_hash, expires_at, ip, ua)
                VALUES (:user, :token_hash, :expires_at, :ip, :ua)";

        try {
            return parent::insertAndGetId($sql, [
                "user" => $userId,
                "token_hash" => $tokenHash,
                "expires_at" => $expiresAt->format("Y-m-d H:i:s"),
                "ip" => $ip,
                "ua" => mb_substr((string)$ua, 0, 255),
            ]);
        } catch (Exception $e) {
            error_log("Error in insertToken: " . $e->getMessage());
            return 0;
        }
    }

    public static function deleteActiveTokensForUser(int $userId): void {
        $sql = "DELETE FROM password_reset WHERE user_id = :user AND used_at IS NULL";

        try {
            parent::updateOrDelete($sql, ["user" => $userId]);
        } catch (Exception $e) {
            error_log("Error in deleteActionTokenForUser: " . $e->getMessage());
        }
    }

    public static function findActiveByHash(string $tokenHash): ?array {
        $sql = "SELECT id, user_id, token_hash, expires_at, used_at FROM password_reset
                WHERE token_hash = :token_hash AND used_at IS NULL
                AND expires_at > NOW() LIMIT 1";

        try {
            $res = parent::query($sql, ["token_hash" => $tokenHash]);
            return !empty($res) ? $res[0] : null;
        } catch (Exception $e) {
            error_log("Error in findActiveByHash: " . $e->getMessage());
            return null;
        }
    }

    public static function markUsedById(int $id): int {
        $sql = "UPDATE password_reset SET used_at = NOW()
                WHERE id = :id AND used_at IS NULL";

        try {
            return parent::updateOrDelete($sql, ["id" => $id]);
        } catch (Exception $e) {
            error_log("Error in markUsedById: " . $e->getMessage());
            return 0;
        }
    }

    public static function hasRecentRequest(int $userId, int $cooldownMinutes): bool {
        $sql = "SELECT 1 FROM password_reset WHERE user = :user
                AND created_at >= (NOW() - INTERVAL :mins MINUTE) LIMIT 1";

        try {
            $res = parent::query($sql, ["user" => $userId, "mins" => $cooldownMinutes]);
            return !empty($res);
        } catch (Exception $e) {
            error_log("Error in hasRecentRequest: " . $e->getMessage());
            return true;
        }
    }
}
