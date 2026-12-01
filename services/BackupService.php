<?php
/**
 * Database backup, download and guarded restore.
 *
 * Backups are plain SQL dumps (schema + data) written to storage/backups,
 * which is outside the web root reachable by PHP execution. Restore is a
 * guarded operation: it requires an explicit confirmation phrase, a CSRF
 * token, and always takes a safety snapshot before applying a dump.
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

use Core\Database;
use RuntimeException;

final class BackupService
{
    private Database $db;
    private string $dir;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->dir = rtrim((string) config('paths.storage'), '/') . '/backups';
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    public function create(?int $userId = null, string $type = 'manual'): array
    {
        $filename = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.sql';
        $path = $this->dir . '/' . $filename;

        $tables = $this->tableNames();
        $fp = fopen($path, 'wb');
        if ($fp === false) {
            throw new RuntimeException('Unable to create the backup file.');
        }

        $rows = 0;
        $header = "-- Nura Portfolio database backup\n-- Generated: " . date('c') . "\n-- App version: " . config('app.version') . "\n\n"
            . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";
        fwrite($fp, $header);

        foreach ($tables as $table) {
            $create = $this->db->first('SHOW CREATE TABLE `' . $table . '`');
            $createSql = $create['Create Table'] ?? ($create['Create View'] ?? null);
            if ($createSql === null) {
                continue;
            }
            fwrite($fp, "-- ---------------------------------------------------------\n-- Table: {$table}\n-- ---------------------------------------------------------\n");
            fwrite($fp, 'DROP TABLE IF EXISTS `' . $table . "`;\n" . $createSql . ";\n\n");

            $offset = 0;
            $batch = 200;
            while (true) {
                $data = $this->db->select('SELECT * FROM `' . $table . '` LIMIT ' . $batch . ' OFFSET ' . $offset);
                if ($data === []) {
                    break;
                }
                foreach ($data as $row) {
                    $values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } elseif (is_int($value) || is_float($value)) {
                            $values[] = (string) $value;
                        } else {
                            $values[] = $this->quote((string) $value);
                        }
                    }
                    fwrite($fp, 'INSERT INTO `' . $table . '` VALUES (' . implode(',', $values) . ");\n");
                    $rows++;
                }
                $offset += $batch;
            }
            fwrite($fp, "\n");
        }

        fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($fp);

        $size = (int) filesize($path);
        $id = $this->db->insert('backups', [
            'filename' => $filename,
            'size_bytes' => $size,
            'tables_count' => count($tables),
            'rows_count' => $rows,
            'type' => $type,
            'status' => 'completed',
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return ['id' => $id, 'filename' => $filename, 'path' => $path, 'rows' => $rows, 'size' => $size, 'tables' => count($tables)];
    }

    public function restore(string $filename, string $confirmation): array
    {
        if (strtoupper(trim($confirmation)) !== 'RESTORE') {
            throw new RuntimeException('Type RESTORE to confirm the database restore.');
        }
        $safe = basename($filename);
        if (!preg_match('/^[A-Za-z0-9\-_\.]+\.sql$/', $safe)) {
            throw new RuntimeException('Invalid backup filename.');
        }
        $path = $this->dir . '/' . $safe;
        if (!is_file($path)) {
            throw new RuntimeException('Backup file not found.');
        }

        // Safety snapshot before restoring
        $safety = $this->create(app()->auth()->id(), 'manual');

        $sql = (string) file_get_contents($path);
        if ($sql === '') {
            throw new RuntimeException('Backup file is empty.');
        }
        $this->db->runScript($sql);
        app()->flushCache();
        app()->settings()->forgetAll();

        return ['safety_backup' => $safety['filename']];
    }

    public function delete(string $filename): bool
    {
        $safe = basename($filename);
        $path = $this->dir . '/' . $safe;
        if (!preg_match('/^[A-Za-z0-9\-_\.]+\.sql$/', $safe) || !is_file($path)) {
            return false;
        }
        @unlink($path);
        $this->db->delete('backups', 'filename = ?', [$safe]);
        return true;
    }

    public function path(string $filename): ?string
    {
        $safe = basename($filename);
        $path = $this->dir . '/' . $safe;
        return is_file($path) ? $path : null;
    }

    public function list(): array
    {
        return $this->db->select('SELECT b.*, u.name AS user_name FROM backups b LEFT JOIN users u ON u.id = b.created_by ORDER BY b.created_at DESC, b.id DESC');
    }

    public function prune(int $keep = 15): void
    {
        $all = glob($this->dir . '/backup-*.sql') ?: [];
        usort($all, static fn ($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($all, $keep) as $old) {
            @unlink($old);
        }
    }

    /** @return array<int, string> */
    private function tableNames(): array
    {
        $rows = $this->db->select('SHOW TABLES');
        return array_map(static fn ($row) => (string) reset($row), $rows);
    }

    private function quote(string $value): string
    {
        return "'" . str_replace(["\\", "'", "\0", "\n", "\r", "\x1a"], ["\\\\", "\\'", "\\0", "\\n", "\\r", "\\Z"], $value) . "'";
    }
}
