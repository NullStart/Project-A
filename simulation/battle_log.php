<?php
/**
 * provides shared logging functions for combat events,
 * battle rewards, and adventure progress.
 * limits the log history to prevent excessive state growth.
 */

const BATTLE_LOG_LIMIT = 100;

/**
 * appends a combat event to the current state.
 *
 * @param array &$state current simulation state
 * @param float $time simulation event time
 * @param string $type event category
 * @param string $message event description
 * @param array $details additional event data
 */
function addBattleLog(&$state, $time, $type, $message, $details = []){
    if (!isset($state['logs'])){
        $state['logs'] = [];
    }

    $state['logs'][] = [
        'time' => round($time, 3),
        'type' => $type,
        'message' => $message,
        'details' => $details
    ];

    if (count($state['logs']) > BATTLE_LOG_LIMIT){
        $state['logs'] = array_slice($state['logs'], -BATTLE_LOG_LIMIT);
    }
}

function getBattleLogs($state){
    return $state['logs'] ?? [];
}

// retrieve and cache item names for battle logs
function getLootItemName($conn, $item_id){
    static $names = [];

    if (isset($names[$item_id])){
        return $names[$item_id];
    }

    $sql = "SELECT name FROM items WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $item_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $item = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    $names[$item_id] = $item['name'] ?? 'Item #' . $item_id;

    return $names[$item_id];
}