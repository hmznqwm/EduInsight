<?php
// ============================================================
// PostgreSQL Compatibility Wrapper for SIAKAD / EduInsight
// Allows existing MySQL-style PDO queries to run cleanly on
// Supabase PostgreSQL without breaking local MySQL (Laragon).
// ============================================================

class PgCompatPDO extends PDO
{
    public static function translateSql(string $sql): string
    {
        $trimmed = trim($sql);

        // 1. SHOW COLUMNS FROM `tbl` LIKE 'col'
        if (preg_match('/^SHOW\s+COLUMNS\s+FROM\s+[`"]?([a-zA-Z0-9_]+)[`"]?\s+LIKE\s+\'([^\']+)\'/i', $trimmed, $m)) {
            $tbl = strtolower($m[1]);
            $col = str_replace("'", "''", $m[2]);
            return "SELECT column_name AS \"Field\" FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = '$tbl' AND column_name = '$col'";
        }
        // 2. SHOW COLUMNS FROM `tbl`
        if (preg_match('/^SHOW\s+COLUMNS\s+FROM\s+[`"]?([a-zA-Z0-9_]+)[`"]?/i', $trimmed, $m)) {
            $tbl = strtolower($m[1]);
            return "SELECT column_name AS \"Field\" FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = '$tbl' ORDER BY ordinal_position";
        }
        // 3. SHOW TABLES LIKE 'tbl' / SHOW TABLES
        if (preg_match('/^SHOW\s+TABLES\s+LIKE\s+\'([^\']+)\'/i', $trimmed, $m)) {
            $tbl = strtolower(str_replace("'", "''", $m[1]));
            return "SELECT table_name FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = '$tbl'";
        }
        if (preg_match('/^SHOW\s+TABLES$/i', $trimmed)) {
            return "SELECT table_name FROM information_schema.tables WHERE table_schema = current_schema()";
        }

        // 4. Replace backticks with double quotes (safe for SQL identifiers here)
        $out = str_replace('`', '"', $sql);

        // 5. CREATE TABLE IF NOT EXISTS translations
        if (stripos($out, 'CREATE TABLE') !== false) {
            $out = preg_replace('/\bINT(?:EGER)?\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'SERIAL PRIMARY KEY', $out);
            $out = preg_replace('/\bBIGINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'BIGSERIAL PRIMARY KEY', $out);
            $out = preg_replace('/\bTINYINT\s*\(\s*1\s*\)/i', 'SMALLINT', $out);
            $out = preg_replace('/\bTINYINT\b/i', 'SMALLINT', $out);
            $out = preg_replace('/\bLONGTEXT\b|\bMEDIUMTEXT\b/i', 'TEXT', $out);
            $out = preg_replace('/\bDATETIME\b/i', 'TIMESTAMP', $out);
            $out = preg_replace('/\s+ON\s+UPDATE\s+CURRENT_TIMESTAMP(?:\(\))?/i', '', $out);
            $out = preg_replace('/\)\s*ENGINE\s*=[^;]*/i', ')', $out);
        }

        // 6. DATE_FORMAT(col, '%Y-%m-%d') / '%Y-%m'
        $out = preg_replace_callback(
            '/DATE_FORMAT\s*\(\s*([^,]+?)\s*,\s*\'([^\']+)\'\s*\)/i',
            static function ($m) {
                $expr = trim($m[1]);
                $fmt = $m[2];
                $pgFmt = str_replace(
                    ['%Y', '%m', '%d', '%H', '%i', '%s'],
                    ['YYYY', 'MM', 'DD', 'HH24', 'MI', 'SS'],
                    $fmt
                );
                return "TO_CHAR(($expr)::timestamp, '$pgFmt')";
            },
            $out
        );

        // 7. IFNULL(a, b) -> COALESCE(a, b)
        $out = preg_replace('/\bIFNULL\s*\(/i', 'COALESCE(', $out);

        // 8. INSERT IGNORE INTO ... -> INSERT INTO ... ON CONFLICT DO NOTHING
        if (preg_match('/^\s*INSERT\s+IGNORE\s+INTO\b/i', $out)) {
            $out = preg_replace('/^\s*INSERT\s+IGNORE\s+INTO\b/i', 'INSERT INTO', $out);
            if (stripos($out, 'ON CONFLICT') === false) {
                $out = rtrim($out, " \t\n\r;") . ' ON CONFLICT DO NOTHING';
            }
        }

        // 9. ON DUPLICATE KEY UPDATE -> ON CONFLICT (...) DO UPDATE SET ...
        if (stripos($out, 'ON DUPLICATE KEY UPDATE') !== false) {
            $conflictCol = '';
            if (preg_match('/INSERT\s+INTO\s+"?([a-zA-Z0-9_]+)"?/i', $out, $tm)) {
                $tbl = strtolower($tm[1]);
                if ($tbl === 'konfigurasi') $conflictCol = '("key_name")';
                elseif ($tbl === 'hari_libur') $conflictCol = '("tanggal")';
                elseif ($tbl === 'users') $conflictCol = '("username")';
                elseif ($tbl === 'siswa') $conflictCol = '("nisn")';
                elseif ($tbl === 'profil_guru') $conflictCol = '("nip")';
                elseif ($tbl === 'kelas_master') $conflictCol = '("nama_kelas")';
                elseif ($tbl === 'mapel_master') $conflictCol = '("nama_mapel")';
                elseif ($tbl === 'rate_limit') $conflictCol = '("key")';
            }
            $out = preg_replace_callback(
                '/\bON\s+DUPLICATE\s+KEY\s+UPDATE\b(.+)$/is',
                static function ($m) use ($conflictCol) {
                    $setPart = preg_replace('/VALUES\s*\(\s*"?([a-zA-Z0-9_]+)"?\s*\)/i', 'EXCLUDED."$1"', trim($m[1]));
                    return $conflictCol !== ''
                        ? "ON CONFLICT $conflictCol DO UPDATE SET $setPart"
                        : "ON CONFLICT DO NOTHING";
                },
                $out
            );
        }

        // 10. RAND() -> RANDOM()
        $out = preg_replace('/\bRAND\s*\(\s*\)/i', 'RANDOM()', $out);

        return $out;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(self::translateSql($query), $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $translated = self::translateSql($query);
        if ($fetchMode === null) {
            return parent::query($translated);
        }
        return parent::query($translated, $fetchMode, ...$fetchModeArgs);
    }

    public function exec(string $statement): int|false
    {
        return parent::exec(self::translateSql($statement));
    }

    public function lastInsertId(?string $name = null): string|false
    {
        try {
            return parent::lastInsertId($name);
        } catch (PDOException $e) {
            return '0';
        }
    }
}
