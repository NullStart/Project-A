<?php
/**
 * provides world map and location queries.
 * retrieves map definitions, background images, and clickable
 * location nodes for towns and hunting fields.
 */

// retrieve all available world maps
function getWorldMaps($conn){
    $sql = "SELECT *
            FROM world_maps
            ORDER BY id";

    $result = mysqli_query($conn, $sql);

    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// initialize the session request token
if (empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// retrieve a specific world map
function getWorldMap($conn, $world_map_id){
    $sql = "SELECT *
            FROM world_maps
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $world_map_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $world_map = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $world_map;
}

// retrieve all location nodes on a world map
function getMapNodes($conn, $world_map_id){
    $sql = "SELECT *
            FROM map_nodes
            WHERE world_map_id = ?
            ORDER BY id";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $world_map_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $nodes = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    return $nodes;
}

// retrieve a specific location node
function getMapNode($conn, $node_id){
    $sql = "SELECT *
            FROM map_nodes
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $node_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $node = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $node;
}

// retrieve the world map image path
function getWorldMapImage($world_map){
    $path = 'assets/other/' . basename($world_map['image']) . '.png';

    if (is_file(__DIR__ . '/../' . $path)){
        return $path;
    }

    return 'assets/other/null.png';
}