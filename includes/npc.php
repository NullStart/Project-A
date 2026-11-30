<?php
/**
 * provides npc queries and configuration loading functions.
 * retrieves town npcs and loads dialogue and shop definitions
 * from local json configuration files.
 */

// retrieve all npcs in a town
function getTownNPCs($conn, $node_id){
    $sql = "SELECT n.*
            FROM npcs n
            JOIN town_npcs tn ON n.id = tn.npc_id
            JOIN map_nodes mn ON tn.node_id = mn.id
            WHERE tn.node_id = ?
            AND mn.node_type = 1
            ORDER BY n.id";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $node_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $npcs = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    return $npcs;
}

// retrieve a specific npc in a town
function getTownNPC($conn, $node_id, $npc_id){
    $sql = "SELECT n.*
            FROM npcs n
            JOIN town_npcs tn ON n.id = tn.npc_id
            JOIN map_nodes mn ON tn.node_id = mn.id
            WHERE tn.node_id = ?
            AND n.id = ?
            AND mn.node_type = 1";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $node_id, $npc_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $npc = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $npc;
}

/**
 * loads a local npc configuration file.
 * validates the configuration directory and identifier
 * before reading and decoding the json content.
 */
function loadNPCConfig($folder, $id){
    $allowed_folders = ['dialogues', 'shops'];

    if (!in_array($folder, $allowed_folders, true)){
        return null;
    }

    $id = filter_var($id, FILTER_VALIDATE_INT);

    if (!$id || $id < 1){
        return null;
    }

    $path = __DIR__ . '/../data/' . $folder . '/' . $id . '.json';

    if (!is_file($path)){
        return null;
    }

    $content = file_get_contents($path);

    if ($content === false){
        return null;
    }

    $config = json_decode($content, true);

    if (!is_array($config) || json_last_error() !== JSON_ERROR_NONE){
        return null;
    }

    if (($config['id'] ?? null) !== $id){
        return null;
    }

    return $config;
}

// retrieve npc dialogue configuration
function getNPCDialogue($dialogue_id){
    return loadNPCConfig('dialogues', $dialogue_id);
}

// retrieve shop configuration
function getShopConfig($shop_id){
    return loadNPCConfig('shops', $shop_id);
}

/**
 * retrieves shop items using the local shop configuration.
 * combines configured prices with item definitions
 * stored in the database.
 */
function getShopItems($conn, $shop_id){
    $shop = getShopConfig($shop_id);
    $items = [];

    if (!$shop || empty($shop['items'])){
        return $items;
    }

    $sql = "SELECT *
            FROM items
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    foreach ($shop['items'] as $entry){
        $item_id = (int)$entry['item_id'];
        $price = (int)$entry['price'];

        if ($item_id < 1 || $price < 0){
            continue;
        }

        mysqli_stmt_bind_param($stmt, "i", $item_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $item = mysqli_fetch_assoc($result);

        if ($item){
            $item['shop_price'] = $price;
            $items[] = $item;
        }

        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);

    return $items;
}