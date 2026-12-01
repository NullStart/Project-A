<?php
/**
 * handles synchronization between database records and CSV game data.
 * only public game definitions are included in the synchronization process.
 */

function getGameDataTables(){
    return [
        'classes',
        'items',
        'zones',
        'monsters',
        'zone_monsters',
        'monster_drops',
        'skills',
        'class_skills',
        'monster_skills',
        'world_maps',
        'map_nodes',
        'npcs',
        'town_npcs'
    ];
}

/**
 * exports public game definitions from the database to CSV files.
 *
 * @param mysqli $conn database connection
 * @return array number of exported records for each table
 */
function exportGameData($conn){
    $data_dir = __DIR__ . '/../data';
    $tables = getGameDataTables();
    $counts = [];

    foreach ($tables as $table){
        $path = $data_dir . '/' . $table . '.csv';

        $sql = "SELECT *
                FROM `$table`
                ORDER BY 1, 2";

        $result = mysqli_query($conn, $sql);
        $fields = mysqli_fetch_fields($result);

        $header = [];

        foreach ($fields as $field){
            $header[] = $field->name;
        }

        $file = fopen($path . '.tmp', 'w');

        if ($file === false){
            throw new RuntimeException("Cannot write $table.csv");
        }

        try {
            if (fputcsv($file, $header, ',', '"', '') === false){
                throw new RuntimeException("Cannot write CSV header");
            }

            $count = 0;

            while ($row = mysqli_fetch_row($result)){
                if (fputcsv($file, $row, ',', '"', '') === false){
                    throw new RuntimeException("Cannot write CSV record");
                }

                $count++;
            }
        }
        finally {
            fclose($file);
        }

        if (!rename($path . '.tmp', $path)){
            throw new RuntimeException("Cannot replace $table.csv");
        }

        mysqli_free_result($result);

        $counts[$table] = $count;
    }

    return $counts;
}
function getGameDataKeys(){
    return [
        'classes' => ['id'],
        'items' => ['id'],
        'zones' => ['id'],
        'monsters' => ['id'],
        'zone_monsters' => ['zone_id', 'monster_id'],
        'monster_drops' => ['monster_id', 'item_id'],
        'skills' => ['id'],
        'class_skills' => ['class_id', 'skill_id'],
        'monster_skills' => ['monster_id', 'skill_id'],
        'world_maps' => ['id'],
        'map_nodes' => ['id'],
        'npcs' => ['id'],
        'town_npcs' => ['node_id', 'npc_id']
    ];
}

function getRelationshipTables(){
    return [
        'zone_monsters',
        'monster_drops',
        'class_skills',
        'monster_skills',
        'town_npcs'
    ];
}

/**
 * builds a comparison key from the primary key values of a data row.
 * supports both single-column and composite primary keys.
 */
function buildGameDataKey($row, $keys){
    $values = [];

    foreach ($keys as $column){
        $value = filter_var(
            $row[$column] ?? '',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($value === false){
            throw new RuntimeException('Invalid primary key: ' . $column);
        }

        $values[] = (string)$value;
    }

    return implode(':', $values);
}

/**
 * removes relationship records that no longer exist in the CSV data.
 * only explicitly allowed relationship tables can be synchronized
 * using deletion operations.
 *
 * @param mysqli $conn database connection
 * @param string $table relationship table name
 * @param array $rows validated CSV data
 * @return int number of deleted records
 */
function deleteMissingRelationships($conn, $table, $rows){
    // restrict deletion to relationship tables
    if (!in_array($table, getRelationshipTables(), true)){
        throw new RuntimeException('Deletion is not allowed for this table.');
    }

    $keys = getGameDataKeys()[$table];

    // build a set of existing CSV keys
    $csv_keys = [];

    foreach ($rows as $row){
        $key = buildGameDataKey($row, $keys);
        $csv_keys[$key] = true;
    }

    // load current database keys
    $columns = implode(', ', $keys);

    $sql = "SELECT $columns
            FROM $table
            FOR UPDATE";

    $result = mysqli_query($conn, $sql);

    $missing_rows = [];

    // identify relationships missing from the CSV
    while ($row = mysqli_fetch_assoc($result)){
        $key = buildGameDataKey($row, $keys);

        if (!isset($csv_keys[$key])){
            $missing_rows[] = $row;
        }
    }

    mysqli_free_result($result);

    if (empty($missing_rows)){
        return 0;
    }

    // prepare deletion statement
    $conditions = [];

    foreach ($keys as $column){
        $conditions[] = "$column = ?";
    }

    $where = implode(' AND ', $conditions);

    $sql = "DELETE FROM $table
            WHERE $where";

    $stmt = mysqli_prepare($conn, $sql);

    $deleted = 0;

    // delete outdated relationships
    foreach ($missing_rows as $row){
        $values = [];

        foreach ($keys as $column){
            $values[] = $row[$column];
        }

        mysqli_stmt_execute($stmt, $values);

        $deleted += mysqli_stmt_affected_rows($stmt);
    }

    mysqli_stmt_close($stmt);

    return $deleted;
}

/**
 * validates game-specific numeric attributes.
 * checks potion recovery, skill hit counts,
 * map coordinates, node types, and dialogue references.
 */
function validateGameDataValue($column, $value){
    $integer_ranges = [
        'restore_hp' => [0, 2147483647],
        'restore_mp' => [0, 2147483647],
        'hit_count' => [1, 10],
        'dialogue_id' => [1, 2147483647],
        'node_type' => [1, 2],
        'zone_id' => [1, 2147483647]
    ];

    if (isset($integer_ranges[$column])){
        $range = $integer_ranges[$column];
        $number = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => $range[0],
                'max_range' => $range[1]
            ]
        ]);

        if ($number === false){
            throw new RuntimeException("Invalid value in $column: $value");
        }
    }

    if ($column === 'pos_x' || $column === 'pos_y'){
        if (!is_numeric($value) || $value < 0 || $value > 100){
            throw new RuntimeException("Invalid map coordinate in $column");
        }
    }
}

/**
 * validates relationships between fields in a game data record.
 * prevents invalid recovery items, map nodes,
 * and missing npc configuration references.
 */
function validateGameDataRow($table, $row){
    if ($table === 'items'){
        $type_id = (int)$row['type_id'];
        $restore_hp = (int)$row['restore_hp'];
        $restore_mp = (int)$row['restore_mp'];

        if ($type_id !== 2 && ($restore_hp > 0 || $restore_mp > 0)){
            throw new RuntimeException('Only consumable items can restore HP or MP.');
        }
    }

    if ($table === 'skills'){
        if ($row['effect_type'] !== 'damage' && (int)$row['hit_count'] !== 1){
            throw new RuntimeException('Only damage skills can have multiple hits.');
        }
    }

    if ($table === 'map_nodes'){
        $node_type = (int)$row['node_type'];
        $zone_id = $row['zone_id'];

        if ($node_type === 1 && $zone_id !== null){
            throw new RuntimeException('Town nodes cannot contain a hunting zone.');
        }

        if ($node_type === 2 && ($zone_id === null || (int)$zone_id < 1)){
            throw new RuntimeException('Hunting fields require a valid zone.');
        }
    }

    if ($table === 'npcs'){
        $dialogue_id = (int)$row['dialogue_id'];
        $path = __DIR__ . '/../data/dialogues/' . $dialogue_id . '.json';

        if (!is_file($path) || !is_readable($path)){
            throw new RuntimeException('Missing NPC dialogue: ' . $dialogue_id);
        }

        $content = file_get_contents($path);
        $config = $content === false ? null : json_decode($content, true);

        if (!is_array($config) || ($config['id'] ?? null) !== $dialogue_id){
            throw new RuntimeException('Invalid NPC configuration: ' . $dialogue_id);
        }

        $allowed_types = ['dialogue', 'shop', 'job_advancement'];

        if (!in_array($config['type'] ?? '', $allowed_types, true)){
            throw new RuntimeException('Invalid NPC interaction type.');
        }
    }
}

/**
 * reads and validates CSV records before database synchronization.
 * checks column names, record length, and required values.
 *
 * @param mysqli $conn database connection
 * @param string $table game data table
 * @return array validated CSV records
 */
function readGameCSV($conn, $table){
    $path = __DIR__ . '/../data/' . $table . '.csv';

    $nullable_columns = [
        'description',
        'equip_slot',
        'icon',
        'sprite',
        'zone_id'
    ];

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

    // read actual database columns
    $result = mysqli_query($conn, "SELECT * FROM `$table` LIMIT 0");

    $columns = [];

    foreach (mysqli_fetch_fields($result) as $field){
        $columns[] = $field->name;
    }

    mysqli_free_result($result);

    // open CSV file
    $file = fopen($path, 'r');

    if ($file === false){
        throw new RuntimeException("Cannot open $table.csv");
    }

    try {
        $header = fgetcsv($file, 0, ',', '"', '');

        if ($header === false || $header === [null]){
            throw new RuntimeException("Missing header in $table.csv");
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map('trim', $header);

        // verify CSV columns against database columns
        $expected = $columns;
        $actual = $header;

        sort($expected);
        sort($actual);

        if ($expected !== $actual){
            throw new RuntimeException("Column mismatch in $table.csv");
        }

        $rows = [];
        $record = 1;

        // read CSV records
        while (($row = fgetcsv($file, 0, ',', '"', '')) !== false){
            $record++;

            if ($row === [null]){
                continue;
            }

            if (count($row) !== count($header)){
                throw new RuntimeException("Wrong column count in $table.csv, record $record");
            }

            $values = [];

            foreach ($header as $i => $column){
                $value = trim($row[$i]);

                // handle nullable values
                if ($value === ''){
                    if (in_array($column, $nullable_columns, true)){
                        $values[$column] = null;
                        continue;
                    }

                    throw new RuntimeException("Empty $column in $table.csv, record $record");
                }

                // validate numeric values
                if (!in_array($column, $text_columns, true)){
                    if (!preg_match('/^-?\d+(\.\d+)?$/D', $value)){
                        throw new RuntimeException("Invalid $column in $table.csv, record $record");
                    }
                }

                // validate image resource names
                if ($column === 'icon' || $column === 'sprite' || $column === 'image'){
                    if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $value)){
                        throw new RuntimeException("Invalid image name in $table.csv, record $record");
                    }
                }

                validateGameDataValue($column, $value);

                $values[$column] = $value;
            }

            validateGameDataRow($table, $values);

            $rows[] = $values;
        }

        return $rows;
    }
    finally {
        fclose($file);
    }
}

/**
 * inserts or updates a game definition using its primary key.
 * preserves existing record IDs and foreign key relationships.
 *
 * @param mysqli $conn database connection
 * @param string $table game data table
 * @param array $row CSV record
 * @param array $keys primary key columns
 * @return string synchronization result
 */
function saveGameDataRow($conn, $table, $row, $keys){
    $conditions = [];
    $key_values = [];

    foreach ($keys as $key){
        if (!preg_match('/^[1-9]\d*$/D', $row[$key])){
            throw new RuntimeException("Invalid primary key in $table");
        }

        $conditions[] = "`$key` = ?";
        $key_values[] = $row[$key];
    }

    $where = implode(" AND ", $conditions);

    // check existing record
    $sql = "SELECT *
            FROM `$table`
            WHERE $where
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_execute($stmt, $key_values);

    $result = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // insert new record
    if (!$existing){
        $columns = implode('`, `', array_keys($row));
        $placeholders = implode(', ', array_fill(0, count($row), '?'));

        $sql = "INSERT INTO `$table` (`$columns`)
                VALUES ($placeholders)";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_execute($stmt, array_values($row));
        mysqli_stmt_close($stmt);

        return 'inserted';
    }

    // prevent changes to existing item types and equipment slots
    if ($table === 'items'){
        if ((string)$existing['type_id'] !== (string)$row['type_id'] ||
            $existing['equip_slot'] !== $row['equip_slot']){

            throw new RuntimeException("Cannot change item type or slot for item " . $row['id']);
        }
    }

    // build update values
    $updates = [];
    $values = [];

    foreach ($row as $column => $value){
        if (in_array($column, $keys, true)){
            continue;
        }

        $updates[] = "`$column` = ?";
        $values[] = $value;
    }

    $set = implode(', ', $updates);
    $values = array_merge($values, $key_values);

    // update existing record
    $sql = "UPDATE `$table`
            SET $set
            WHERE $where";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_execute($stmt, $values);

    $affected = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($affected > 0){
        return 'updated';
    }

    return 'unchanged';
}

/**
 * synchronizes CSV game definitions with the database.
 * rolls back all database changes if any record fails.
 *
 * @param mysqli $conn database connection
 * @return array synchronization statistics
 */
function refreshGameData($conn){
    $tables = getGameDataTables();
    $keys = getGameDataKeys();

    $data = [];
    $counts = [];

    // validate all CSV files before modifying the database
    foreach ($tables as $table){
        $data[$table] = readGameCSV($conn, $table);
        $seen = [];

        foreach ($data[$table] as $row){
            $key_values = [];

            foreach ($keys[$table] as $key){
                if (!preg_match('/^[1-9]\d*$/D', $row[$key])){
                    throw new RuntimeException("Invalid primary key in $table.csv");
                }

                $key_values[] = $row[$key];
            }

            $record_key = implode(':', $key_values);

            if (isset($seen[$record_key])){
                throw new RuntimeException("Duplicate primary key in $table.csv: $record_key");
            }

            $seen[$record_key] = true;
        }
    }

    mysqli_begin_transaction($conn);

    try {
        foreach ($tables as $table){
            $counts[$table] = [
                'inserted' => 0,
                'updated' => 0,
                'unchanged' => 0,
                'deleted' => 0
            ];

            foreach ($data[$table] as $row){
                $status = saveGameDataRow($conn, $table, $row, $keys[$table]);

                $counts[$table][$status]++;
            }
        }

        // synchronize deleted relationships
        foreach (getRelationshipTables() as $table){
            $counts[$table]['deleted'] = deleteMissingRelationships(
                $conn,
                $table,
                $data[$table]
            );
        }

        mysqli_commit($conn);

        return $counts;
    }
    catch (Throwable $e){
        mysqli_rollback($conn);

        throw $e;
    }
}