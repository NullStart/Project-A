<?php
/**
 * provides shared inventory queries for game interfaces.
 * retrieves stackable items and automatic potion quantities
 * for inventory displays and live combat updates.
 */

require_once __DIR__ . '/assets.php';

function getInventoryItems($conn, $character_id){
    $sql = "SELECT i.id AS item_id,
                   i.name,
                   i.icon,
                   i.description,
                   i.restore_hp,
                   i.restore_mp,
                   s.quantity
            FROM items i, inventory_stacks s
            WHERE i.id = s.item_id
            AND s.character_id = ?
            AND s.quantity > 0
            ORDER BY i.id";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $items = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    foreach ($items as &$item){
        $item['item_id'] = (int)$item['item_id'];
        $item['quantity'] = (int)$item['quantity'];
        $item['restore_hp'] = (int)$item['restore_hp'];
        $item['restore_mp'] = (int)$item['restore_mp'];
        $item['image'] = getAssetImage('items', $item['icon']);
    }

    unset($item);

    return $items;
}

// count available hp and mp recovery items
function getPotionQuantities($items){
    $quantities = [
        'hp' => 0,
        'mp' => 0
    ];

    foreach ($items as $item){
        if ($item['restore_hp'] > 0){
            $quantities['hp'] += $item['quantity'];
        }

        if ($item['restore_mp'] > 0){
            $quantities['mp'] += $item['quantity'];
        }
    }

    return $quantities;
}