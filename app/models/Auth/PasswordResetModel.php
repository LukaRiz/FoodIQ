<?php

namespace App\Models\Auth;

use App\Database\Repositories\PasswordResetDB;
use DateTimeImmutable;
use RuntimeException;

class PasswordResetModel {
    private const EXPIRY_MINUTES   = 60;
    private const COOLDOWN_MINUTES = 10;

    public static function createTokenForUser(int $userId): string {
        if (PasswordResetDB::hasRecentRequest($userId, self::COOLDOWN_MINUTES)) {
            throw new RuntimeException("Too many password reset requests");
        }

        PasswordResetDB::deleteActiveTokensForUser($userId);

        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash("sha256", $rawToken);

        date_default_timezone_set("Europe/Ljubljana");
        $expiresAt = (new DateTimeImmutable())->modify("+" . self::EXPIRY_MINUTES . " minutes");

        $ip = $_SERVER["REMOTE_ADDR"] ?? null;
        $ua = $_SERVER["HTTP_USER_AGENT"] ?? null;

        PasswordResetDB::insertToken($userId, $tokenHash, $expiresAt, $ip, $ua);

        return $rawToken;
    }

    public static function isTokenPreviewValid(string $rawToken): bool {
        if (!self::looksLikeHex($rawToken)) {
            return false;
        }

        $tokenHash = hash("sha256", $rawToken);
        $row = PasswordResetDB::findActiveByHash($tokenHash);
        return $row !== null;
    }

    public static function consumeValidToken(string $rawToken): ?int {
        if (!self::looksLikeHex($rawToken)) {
            return null;
        }

        $tokenHash = hash("sha256", $rawToken);
        $row = PasswordResetDB::findActiveByHash($tokenHash);
        if (!$row) {
            return null;
        }

        $updated = PasswordResetDB::markUsedById((int)$row["id"]);
        if ($updated <= 0) {
            return null;
        }

        return (int)$row["user"];
    }

    private static function looksLikeHex(string $str): bool {
        return (bool) preg_match("/^[a-f0-9]{64}$/i", $str);
    }
}
