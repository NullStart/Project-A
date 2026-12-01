<?php

/**
 * generates a database seed file from the CSV game data.
 * validates CSV records and converts them into SQL INSERT statements.
 */

require_once __DIR__ . '/../includes/data_sync.php';

/**
 * converts a CSV value into a valid SQL value.
 *
 * @param string $value CSV field value
 * @param string $column column name
 * @param array $text_columns text column names
 * @param array $nullable_columns nullable column names
 * @return string formatted SQL value
 * @throws RuntimeException invalid or missing value
 */
function sqlValue($value, $column, $text_columns, $nullable_columns){
    $value = trim($value);

    if ($value === ''){
        if (in_array($column, $nullable_columns, true)){
            return 'NULL';
        }

        throw new RuntimeException("Empty value in $column");
    }

    validateGameDataValue($column, $value);

    if (in_array($column, ['icon', 'sprite', 'image'], true) &&
        !preg_match('/^[a-zA-Z0-9_-]+$/D', $value)){
        throw new RuntimeException("Invalid image name in $column");
    }

    if (in_array($column, $text_columns, true)){
        if (strpos($value, "\\") !== false){
            return "CONVERT(X'" . bin2hex($value) . "' USING utf8mb4)";
        }

        return "'" . str_replace("'", "''", $value) . "'";
    }

    if (!preg_match('/^-?\d+(\.\d+)?$/D', $value)){
        throw new RuntimeException("Invalid number in $column: $value");
    }

    return $value;
}


/**
 * generates seed.sql using the current CSV game data.
 *
 * @return array number of records generated for each table
 * @throws RuntimeException invalid CSV data or file errors
 */
function generateSeed(){
    $root = dirname(__DIR__);
    $data_dir = $root . '/data';
    $output = $root . '/database/seed.sql';

    // table import order
    $tables = getGameDataTables();
    $keys = getGameDataKeys();

    $text_columns = [
        'name',
        'description',
        'equip_slot',
        'effect_type',
        'target_type',
        'icon',
        'sprite',
        'image'
    ];

    $nullable_columns = [
        'description',
        'equip_slot',
        'icon',
        'sprite',
        'zone_id'
    ];

    $counts = [];

    // SQL initialization
    $sql = "USE project_demo;\n\n";
    $sql .= "-- Generated from data/*.csv. Do not edit manually.\n\n";
    $sql .= "SET NAMES utf8mb4;\n\n";
    $sql .= "START TRANSACTION;\n\n";

    // process CSV files
    foreach ($tables as $index => $table){
        $path = $data_dir . '/' . $table . '.csv';
        $file = fopen($path, 'r');

        if ($file === false){
            throw new RuntimeException("Cannot open $path");
        }

        try {
            $header = fgetcsv($file, 0, ',', '"', '');

            if ($header === false || $header === [null]){
                throw new RuntimeException("Missing header in $table.csv");
            }

            // remove UTF-8 BOM
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $header = array_map('trim', $header);

            // validate column names
            foreach ($header as $column){
                if (!preg_match('/^[a-z_][a-z0-9_]*$/D', $column)){
                    throw new RuntimeException("Invalid column in $table.csv: $column");
                }
            }

            // check duplicate columns
            if (count(array_unique($header)) !== count($header)){
                throw new RuntimeException("Duplicate columns in $table.csv");
            }

            // require newly added fields and primary keys
            $required = $keys[$table];
            $additional = [
                'items' => ['type_id', 'restore_hp', 'restore_mp'],
                'skills' => ['effect_type', 'hit_count'],
                'map_nodes' => ['node_type', 'zone_id', 'pos_x', 'pos_y'],
                'npcs' => ['dialogue_id']
            ];

            $required = array_merge($required, $additional[$table] ?? []);

            foreach ($required as $column){
                if (!in_array($column, $header, true)){
                    throw new RuntimeException("Missing $column in $table.csv");
                }
            }

            $seen = [];
            $rows = [];
            $record = 1;

            // read CSV records
            while (($row = fgetcsv($file, 0, ',', '"', '')) !== false){
                $record++;

                // skip empty records
                if ($row === [null]){
                    continue;
                }

                // validate column count
                if (count($row) !== count($header)){
                    throw new RuntimeException("Wrong column count in $table.csv, record $record");
                }

                $values = [];
                $record_values = [];

                // convert CSV values
                foreach ($header as $i => $column){
                    try {
                        $values[] = sqlValue($row[$i], $column, $text_columns, $nullable_columns);
                        $value = trim($row[$i]);
                        $record_values[$column] = $value === '' ? null : $value;
                    }
                    catch (RuntimeException $e){
                        throw new RuntimeException("$table.csv, record $record: " . $e->getMessage());
                    }
                }

                try {
                    validateGameDataRow($table, $record_values);
                    $key = buildGameDataKey($record_values, $keys[$table]);

                    if (isset($seen[$key])){
                        throw new RuntimeException("Duplicate primary key: $key");
                    }

                    $seen[$key] = true;
                }
                catch (RuntimeException $e){
                    throw new RuntimeException("$table.csv, record $record: " . $e->getMessage());
                }

                $rows[] = '(' . implode(', ', $values) . ')';
            }
        }
        finally {
            fclose($file);
        }

        // generate table heading
        $sql .= sprintf("-- %02d %s\n\n", $index + 1, $table);

        // generate INSERT statement
        if (count($rows) > 0){
            $columns = implode('`, `', $header);

            $sql .= "INSERT INTO `$table` (`$columns`)\n";
            $sql .= "VALUES\n";
            $sql .= implode(",\n", $rows) . ";\n\n";
        }

        $counts[$table] = count($rows);
    }

    $sql .= "COMMIT;\n";

    // save generated SQL file
    if (file_put_contents($output . '.tmp', $sql) === false){
        throw new RuntimeException("Cannot write seed.sql");
    }

    if (!rename($output . '.tmp', $output)){
        throw new RuntimeException("Cannot replace seed.sql");
    }

    return $counts;
}


// run directly from the command line
if (PHP_SAPI === 'cli' &&
    realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)){

    try {
        $counts = generateSeed();

        foreach ($counts as $table => $count){
            echo "$table: $count rows\n";
        }

        echo "\nseed.sql generated successfully.\n";
    }
    catch (Throwable $e){
        fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
        exit(1);
    }
}
