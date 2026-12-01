<?php
/**
 * provides potion inventory queries for automatic recovery.
 * retrieves available potions, recovery values, and quantities
 * for use by the active and offline combat simulation.
 */

/**
 * retrieves all usable potions owned by a character.
 * prioritizes potions with smaller recovery amounts.
 */
function getCharacterPotions($conn, $character_id){
    $sql = "SELECT i.id AS item_id,
                   i.name,
                   i.restore_hp,
                   i.restore_mp,
                   s.quantity
            FROM inventory_stacks s
            JOIN items i ON s.item_id = i.id
            WHERE s.character_id = ?
            AND i.type_id = 2
            AND s.quantity > 0
            AND (i.restore_hp > 0 OR i.restore_mp > 0)
            ORDER BY (i.restore_hp + i.restore_mp), i.id";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $potions = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    foreach ($potions as &$potion){
        $potion['item_id'] = (int)$potion['item_id'];
        $potion['restore_hp'] = (int)$potion['restore_hp'];
        $potion['restore_mp'] = (int)$potion['restore_mp'];
        $potion['quantity'] = (int)$potion['quantity'];
    }

    unset($potion);

    return $potions;
}

// retrieve automatic potion settings
function getPotionSettings($character){
    return [
        'auto_hp_percent' => (int)($character['auto_hp_percent'] ?? 50),
        'auto_mp_percent' => (int)($character['auto_mp_percent'] ?? 30)
    ];
}

/**
 * checks whether automatic recovery should be triggered.
 * disabled thresholds and full resources are ignored.
 */
function shouldUsePotion($current, $maximum, $threshold){
    if ($threshold <= 0 || $maximum <= 0){
        return false;
    }

    if ($current >= $maximum){
        return false;
    }

    return $current * 100 <= $maximum * $threshold;
}

// select an available potion for the requested resource
function selectPotion($potions, $resource){
    if ($resource !== 'hp' && $resource !== 'mp'){
        return null;
    }

    $restore_key = 'restore_' . $resource;

    foreach ($potions as $potion){
        if ($potion['quantity'] > 0 && $potion[$restore_key] > 0){
            return $potion;
        }
    }

    return null;
}