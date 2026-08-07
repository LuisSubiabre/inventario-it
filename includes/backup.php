<?php

declare(strict_types=1);

/**
 * Genera y descarga un respaldo SQL completo de la base configurada.
 * Solo debe llamarse tras require_admin().
 */
function download_database_backup(): never
{
    $config = app_config();
    $db = $config['db'] ?? [];
    $dbName = (string) ($db['name'] ?? 'inventario');
    $pdo = db();

    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $dbName)
        . '-backup-'
        . date('Ymd-His')
        . '.sql';

    header('Content-Type: application/sql; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    echo "-- Respaldo Inventario IT\n";
    echo '-- Generado: ' . date('Y-m-d H:i:s') . "\n";
    echo '-- Base de datos: ' . $dbName . "\n";
    echo "--\n\n";
    echo "SET NAMES utf8mb4;\n";
    echo "SET FOREIGN_KEY_CHECKS = 0;\n";
    echo "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";

    $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_NUM);
    foreach ($tables as $row) {
        $table = (string) $row[0];
        dump_table_sql($pdo, $table);
    }

    echo "SET FOREIGN_KEY_CHECKS = 1;\n";
    exit;
}

function dump_table_sql(PDO $pdo, string $table): void
{
    $quoted = '`' . str_replace('`', '``', $table) . '`';

    echo "-- ----------------------------\n";
    echo '-- Tabla: ' . $table . "\n";
    echo "-- ----------------------------\n";
    echo 'DROP TABLE IF EXISTS ' . $quoted . ";\n";

    $createStmt = $pdo->query('SHOW CREATE TABLE ' . $quoted);
    $create = $createStmt->fetch(PDO::FETCH_ASSOC);
    if (!$create) {
        return;
    }

    $createSql = null;
    foreach ($create as $key => $value) {
        if (stripos((string) $key, 'create') !== false) {
            $createSql = (string) $value;
            break;
        }
    }

    if (!$createSql) {
        return;
    }

    echo $createSql . ";\n\n";

    $count = (int) $pdo->query('SELECT COUNT(*) FROM ' . $quoted)->fetchColumn();
    if ($count === 0) {
        echo "-- Sin datos\n\n";
        return;
    }

    $stmt = $pdo->query('SELECT * FROM ' . $quoted);
    $batch = [];
    $batchSize = 100;
    $columns = null;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($columns === null) {
            $columns = array_map(
                static fn (string $col): string => '`' . str_replace('`', '``', $col) . '`',
                array_keys($row)
            );
        }

        $values = [];
        foreach ($row as $value) {
            if ($value === null) {
                $values[] = 'NULL';
            } else {
                $values[] = $pdo->quote((string) $value);
            }
        }
        $batch[] = '(' . implode(', ', $values) . ')';

        if (count($batch) >= $batchSize) {
            echo 'INSERT INTO ' . $quoted . ' (' . implode(', ', $columns) . ") VALUES\n";
            echo implode(",\n", $batch) . ";\n";
            $batch = [];
        }
    }

    if ($batch && $columns !== null) {
        echo 'INSERT INTO ' . $quoted . ' (' . implode(', ', $columns) . ") VALUES\n";
        echo implode(",\n", $batch) . ";\n";
    }

    echo "\n";
}
