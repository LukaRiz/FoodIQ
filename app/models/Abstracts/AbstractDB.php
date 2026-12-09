<?php

namespace App\Models\Abstracts;

use App\Database\DBInit;
use PDOException;
use Exception;
use PDO;

abstract class AbstractDB {
    protected static ?PDO $dbh = null;

    public static function getConnection(): PDO {
        if (is_null(self::$dbh)) {
            self::$dbh = DBInit::getInstance();
        }

        return self::$dbh;
    }

    protected static function insertAndGetId(string $sql, array $params = []): int {
        try {
            if (!preg_match("/^\s*INSERT\s+/i", $sql)) {
                throw new Exception("insertAndGetId() is intended only for INSERT operations.");
            }

            $stmt = self::getConnection()->prepare($sql);
            $stmt->execute(self::filterParams($sql, $params));
            $lastId = (int) self::getConnection()->lastInsertId();

            self::logAudit(
                self::extractTableName($sql),
                "INSERT",
                $lastId,
                json_encode($params)
            );

            return $lastId;
        } catch (PDOException $e) {
            error_log("Error in insertAndGetId: " . $e->getMessage());
            throw $e;
        }
    }

    protected static function updateOrDelete(string $sql, array $params = []): bool {
        try {
            if (!preg_match("/^\s*(UPDATE|DELETE)\s+/i", $sql, $match)) {
                throw new Exception("updateOrDelete() is intended only for UPDATE or DELETE operations.");
            }

            $stmt = self::getConnection()->prepare($sql);
            $stmt->execute(self::filterParams($sql, $params));
            $rowCount = $stmt->rowCount();

            $operation = strtoupper($match[1]);

            self::logAudit(
                self::extractTableName($sql),
                $operation,
                $params["id"] ?? null,
                json_encode($params)
            );

            return $rowCount > 0;
        } catch (PDOException $e) {
            error_log("Error in updateOrDelete: " . $e->getMessage());
            throw $e;
        }
    }

    protected static function insertWithoutId(string $sql, array $params = []): bool {
        try {
            if (!preg_match("/^\s*INSERT\s+/i", $sql)) {
                throw new Exception("insertWithoutId() is intended only for INSERT operations.");
            }

            $stmt = self::getConnection()->prepare($sql);
            $stmt->execute(self::filterParams($sql, $params));
            $rowCount = $stmt->rowCount();

            self::logAudit(
                self::extractTableName($sql),
                "INSERT",
                null,
                json_encode($params)
            );

            return $rowCount > 0;
        } catch (PDOException $e) {
            error_log("Error in insertWithoutId: " . $e->getMessage());
            throw $e;
        }
    }

    protected static function query(string $sql, array $params = []): array {
        try {
            if (!preg_match("/^\s*SELECT\s+/i", $sql)) {
                throw new Exception("query() is intended only for SELECT operations.");
            }

            $stmt = self::getConnection()->prepare($sql);
            $stmt->execute(self::filterParams($sql, $params));
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error in query: " . $e->getMessage());
            throw $e;
        }
    }

    protected static function filterParams(string $sql, array $params): array {
        $paramsAltered = self::alterKeys($params);

        $sqlPlaceholders = preg_grep("/^:/", preg_split("/[\(\) ,\n\r\t]+/", $sql));
        $cleanedPlaceholders = array_map("trim", $sqlPlaceholders);

        $result = array_intersect_key($paramsAltered, array_flip($cleanedPlaceholders));

        if (count($cleanedPlaceholders) !== count($result)) {
            throw new Exception(
                "Parameter mismatch: required (" . implode(", ", $cleanedPlaceholders) .
                "), provided (" . implode(", ", array_keys($params)) . ")"
            );
        }

        return $result;
    }

    protected static function alterKeys(array $params): array {
        return array_combine(
            array_map(fn($key) => ":$key", array_keys($params)),
            $params
        );
    }

    protected static function logAudit(string $table, string $operation, ?int $recordId, string $changedData): void {
        try {
            $sql = "INSERT INTO audit_log (table_name, operation, record_id, changed_data, executed_by)
                    VALUES (:table_name, :operation, :record_id, :changed_data, :executed_by)";
            $stmt = self::getConnection()->prepare($sql);
            $stmt->execute([
                ":table_name" => $table,
                ":operation" => $operation,
                ":record_id" => $recordId,
                ":changed_data" => $changedData,
                ":executed_by" => $_SESSION["user"] ?? "unknown"
            ]);
        } catch (PDOException $e) {
            error_log("Audit log insert failed: " . $e->getMessage());
        }
    }

    protected static function extractTableName(string $sql): string {
        if (preg_match("/(INSERT INTO|UPDATE|DELETE FROM)\s+`?(\w+)`?/i", $sql, $matches)) {
            return $matches[2];
        }
        return "unknown";
    }
}
