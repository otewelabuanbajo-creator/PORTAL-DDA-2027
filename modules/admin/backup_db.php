<?php
/**
 * Backup Database PostgreSQL (.sql) secara langsung dari Panel Administrator
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

init_secure_session();
require_admin(false);

$pdo = db();

$pgIdent = static function (string $name): string {
    return '"' . str_replace('"', '""', $name) . '"';
};

$allTables = $pdo->query(
    "SELECT tablename
     FROM pg_tables
     WHERE schemaname = 'public'
     ORDER BY tablename ASC"
)->fetchAll(PDO::FETCH_COLUMN);

$preferredOrder = [
    'users',
    'instansi',
    'website_settings',
    'data_uploads',
    'surat_pengantar',
    'activity_logs',
];

$tables = [];
foreach ($preferredOrder as $t) {
    if (in_array($t, $allTables, true)) {
        $tables[] = $t;
    }
}
foreach ($allTables as $t) {
    if (!in_array($t, $tables, true)) {
        $tables[] = $t;
    }
}

$dump = "-- =============================================================================\n";
$dump .= "-- BACKUP DATABASE POSTGRESQL - PORTAL DDA 2027 - KOTA DEPOK\n";
$dump .= "-- Generated at: " . date('Y-m-d H:i:s') . " WIB\n";
$dump .= "-- =============================================================================\n\n";
$dump .= "BEGIN;\n\n";

$dump .= "CREATE OR REPLACE FUNCTION set_updated_at()\n";
$dump .= "RETURNS TRIGGER AS \$\$\n";
$dump .= "BEGIN\n";
$dump .= "    NEW.updated_at = CURRENT_TIMESTAMP;\n";
$dump .= "    RETURN NEW;\n";
$dump .= "END;\n";
$dump .= "\$\$ LANGUAGE plpgsql;\n\n";

foreach (array_reverse($tables) as $table) {
    $dump .= 'DROP TABLE IF EXISTS ' . $pgIdent($table) . " CASCADE;\n";
}
$dump .= "\n";

$colStmt = $pdo->prepare(
    "SELECT a.attname AS column_name,
            pg_catalog.format_type(a.atttypid, a.atttypmod) AS data_type,
            a.attnotnull AS not_null,
            pg_get_expr(d.adbin, d.adrelid) AS default_expr
     FROM pg_attribute a
     JOIN pg_class c ON c.oid = a.attrelid
     JOIN pg_namespace n ON n.oid = c.relnamespace
     LEFT JOIN pg_attrdef d ON d.adrelid = a.attrelid AND d.adnum = a.attnum
     WHERE n.nspname = 'public'
       AND c.relname = :tbl
       AND a.attnum > 0
       AND NOT a.attisdropped
     ORDER BY a.attnum ASC"
);

$conStmt = $pdo->prepare(
    "SELECT c.conname,
            pg_get_constraintdef(c.oid, true) AS definition
     FROM pg_constraint c
     JOIN pg_class t ON t.oid = c.conrelid
     JOIN pg_namespace n ON n.oid = t.relnamespace
     WHERE n.nspname = 'public'
       AND t.relname = :tbl
     ORDER BY CASE c.contype
                  WHEN 'p' THEN 1
                  WHEN 'u' THEN 2
                  WHEN 'c' THEN 3
                  WHEN 'f' THEN 4
                  ELSE 5
              END,
              c.conname ASC"
);

$idxStmt = $pdo->prepare(
    "SELECT indexdef
     FROM pg_indexes
     WHERE schemaname = 'public'
       AND tablename = :tbl
       AND indexname NOT IN (
           SELECT c.conname
           FROM pg_constraint c
           JOIN pg_class t ON t.oid = c.conrelid
           JOIN pg_namespace n ON n.oid = t.relnamespace
           WHERE n.nspname = 'public' AND t.relname = :tbl_con
       )
     ORDER BY indexname ASC"
);

$trgStmt = $pdo->prepare(
    "SELECT pg_get_triggerdef(tr.oid, true) AS trigger_def
     FROM pg_trigger tr
     JOIN pg_class c ON c.oid = tr.tgrelid
     JOIN pg_namespace n ON n.oid = c.relnamespace
     WHERE n.nspname = 'public'
       AND c.relname = :tbl
       AND NOT tr.tgisinternal
     ORDER BY tr.tgname ASC"
);

$seqStmt = $pdo->prepare('SELECT pg_get_serial_sequence(:tbl, :col)');

foreach ($tables as $table) {
    $qTable = $pgIdent($table);
    $dump .= "-- -----------------------------------------------------------------------------\n";
    $dump .= "-- Struktur & Data Tabel: {$table}\n";
    $dump .= "-- -----------------------------------------------------------------------------\n";

    $colStmt->execute([':tbl' => $table]);
    $columns = $colStmt->fetchAll();

    $conStmt->execute([':tbl' => $table]);
    $constraints = $conStmt->fetchAll();

    $defs = [];
    foreach ($columns as $col) {
        $colName = $pgIdent((string) $col['column_name']);
        $dataType = (string) $col['data_type'];
        $notNull = (bool) $col['not_null'];
        $defaultExpr = $col['default_expr'];

        if ($defaultExpr !== null && preg_match('/^nextval\(/i', (string) $defaultExpr)) {
            $serialType = match (strtolower($dataType)) {
                'bigint'   => 'BIGSERIAL',
                'smallint' => 'SMALLSERIAL',
                default    => 'SERIAL',
            };
            $line = "    {$colName} {$serialType}";
            if ($notNull) {
                $line .= ' NOT NULL';
            }
        } else {
            $line = "    {$colName} {$dataType}";
            if ($notNull) {
                $line .= ' NOT NULL';
            }
            if ($defaultExpr !== null && $defaultExpr !== '') {
                $line .= ' DEFAULT ' . $defaultExpr;
            }
        }
        $defs[] = $line;
    }

    foreach ($constraints as $con) {
        $defs[] = '    CONSTRAINT ' . $pgIdent((string) $con['conname']) . ' ' . $con['definition'];
    }

    $dump .= "CREATE TABLE {$qTable} (\n" . implode(",\n", $defs) . "\n);\n\n";

    $idxStmt->execute([':tbl' => $table, ':tbl_con' => $table]);
    $indexes = $idxStmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($indexes as $indexDef) {
        $dump .= $indexDef . ";\n";
    }
    if (!empty($indexes)) {
        $dump .= "\n";
    }

    $trgStmt->execute([':tbl' => $table]);
    $triggers = $trgStmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($triggers as $triggerDef) {
        $dump .= $triggerDef . ";\n";
    }
    if (!empty($triggers)) {
        $dump .= "\n";
    }

    $rows = $pdo->query("SELECT * FROM {$qTable}")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rows)) {
        $cols = array_map($pgIdent, array_keys($rows[0]));
        $colList = implode(', ', $cols);
        foreach ($rows as $row) {
            $vals = [];
            foreach ($row as $v) {
                if ($v === null) {
                    $vals[] = 'NULL';
                } elseif (is_bool($v)) {
                    $vals[] = $v ? 'TRUE' : 'FALSE';
                } elseif (is_int($v) || is_float($v)) {
                    $vals[] = (string) $v;
                } else {
                    $vals[] = $pdo->quote((string) $v);
                }
            }
            $dump .= "INSERT INTO {$qTable} ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
        }
        $dump .= "\n";
    }

    foreach ($columns as $col) {
        $colName = (string) $col['column_name'];
        $seqStmt->execute([':tbl' => 'public.' . $table, ':col' => $colName]);
        $seqName = $seqStmt->fetchColumn();
        if ($seqName) {
            $qCol = $pgIdent($colName);
            $seqLiteral = $pdo->quote((string) $seqName);
            $dump .= "SELECT setval({$seqLiteral}, COALESCE((SELECT MAX({$qCol}) FROM {$qTable}), 1), (SELECT COUNT(*) > 0 FROM {$qTable}));\n\n";
        }
    }
}

$dump .= "COMMIT;\n";

log_activity('backup_database', 'database', null, 'Unduh backup SQL PostgreSQL database portal_dda_2027');

$filename = 'backup_portal_dda_2027_pg_' . date('Ymd_His') . '.sql';
header('Content-Type: application/sql; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($dump));
echo $dump;
exit;
