<?php

namespace App\Services\Import;

use RuntimeException;

/**
 * Minimal reader for mysqldump / phpMyAdmin style .sql files.
 * It never executes SQL: it only extracts the rows of INSERT statements.
 *
 * @return array<string, array<int, array<string, mixed>>>  table => rows
 */
class SqlDumpReader
{
    public function read(string $path): array
    {
        $sql = @file_get_contents($path);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('The uploaded file is empty or unreadable.');
        }

        $columns = $this->readSchemas($sql);
        $tables = [];

        $re = '/INSERT\s+(?:IGNORE\s+)?INTO\s+[`"]?([\w]+)[`"]?\s*(?:\(([^)]*)\)\s*)?VALUES\s*/i';
        $pos = 0;
        $len = strlen($sql);

        while ($pos < $len && preg_match($re, $sql, $m, PREG_OFFSET_CAPTURE, $pos)) {
            $table = $m[1][0];
            $cols = isset($m[2][0]) && $m[2][0] !== ''
                ? array_map(fn ($c) => trim($c, " `\"\n\r\t"), explode(',', $m[2][0]))
                : ($columns[$table] ?? []);

            $pos = $m[0][1] + strlen($m[0][0]);
            $pos = $this->readTuples($sql, $pos, $cols, $tables[$table]);
        }

        return $tables;
    }

    /** @return array<string, string[]> */
    private function readSchemas(string $sql): array
    {
        $out = [];
        preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"]?(\w+)[`"]?\s*\((.*?)\)\s*(?:ENGINE|DEFAULT|COMMENT|AUTO_INCREMENT|;)/is', $sql, $all, PREG_SET_ORDER);

        foreach ($all as $m) {
            foreach (preg_split('/\R/', $m[2]) as $line) {
                if (preg_match('/^\s*`(\w+)`/', $line, $c)) {
                    $out[$m[1]][] = $c[1];
                }
            }
        }

        return $out;
    }

    private function readTuples(string $sql, int $pos, array $cols, ?array &$rows): int
    {
        $rows ??= [];
        $len = strlen($sql);

        while ($pos < $len) {
            // skip whitespace and commas between tuples
            while ($pos < $len && ($sql[$pos] === ',' || ctype_space($sql[$pos]))) {
                $pos++;
            }
            if ($pos >= $len || $sql[$pos] === ';') {
                return $pos + 1;
            }
            if ($sql[$pos] !== '(') {
                return $pos;
            }
            $pos++;

            $values = [];
            while ($pos < $len) {
                while ($pos < $len && ctype_space($sql[$pos])) {
                    $pos++;
                }
                $values[] = $this->readValue($sql, $pos);
                while ($pos < $len && ctype_space($sql[$pos])) {
                    $pos++;
                }
                if ($sql[$pos] === ',') {
                    $pos++;
                    continue;
                }
                if ($sql[$pos] === ')') {
                    $pos++;
                    break;
                }
                throw new RuntimeException('Unexpected character in INSERT statement near byte '.$pos.'.');
            }

            $rows[] = $cols && count($cols) === count($values) ? array_combine($cols, $values) : $values;
        }

        return $pos;
    }

    private function readValue(string $sql, int &$pos): mixed
    {
        if ($sql[$pos] === "'") {
            $pos++;
            $buf = '';
            $map = ['n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", 'Z' => "\x1a", 'b' => "\x08"];

            while (true) {
                $next = strcspn($sql, "'\\", $pos);
                $buf .= substr($sql, $pos, $next);
                $pos += $next;
                $ch = $sql[$pos] ?? null;

                if ($ch === null) {
                    throw new RuntimeException('Unterminated string in the SQL dump.');
                }
                if ($ch === '\\') {
                    $esc = $sql[$pos + 1] ?? '';
                    $buf .= $map[$esc] ?? $esc;
                    $pos += 2;
                    continue;
                }
                // quote: doubled quote => literal quote
                if (($sql[$pos + 1] ?? '') === "'") {
                    $buf .= "'";
                    $pos += 2;
                    continue;
                }
                $pos++;

                return $buf;
            }
        }

        $start = $pos;
        $pos += strcspn($sql, ",)", $pos);
        $token = trim(substr($sql, $start, $pos - $start));

        return strcasecmp($token, 'NULL') === 0 ? null : $token;
    }
}
