<?php
/**
 * handles automatic potion recovery during combat simulation.
 * checks resource thresholds and potion cooldowns,
 * updates simulated inventory quantities, and records potion usage
 * for active and offline adventure settlement.
 */

require_once __DIR__ . '/../includes/potions.php';

const POTION_COOLDOWN = 1.0;

// initialize automatic potion state
function createPotionState($character, $potions){
    return [
        'settings' => getPotionSettings($character),
        'items' => $potions,
        'next_hp_use' => 0.0,
        'next_mp_use' => 0.0,
        'consumed' => []
    ];
}

/**
 * attempts automatic recovery for one resource.
 * updates player resources and simulated potion quantities
 * without directly modifying the database.
 */
function tryUsePotion(&$player, &$potion_state, $resource, $current_time){
    if ($resource !== 'hp' && $resource !== 'mp'){
        return null;
    }

    // prevent potion use after death
    if ($player['cunrrent_hp'] <= 0){
        return null;
    }
    $current_key = 'current_' . $resource;
    $maximum_key = 'max_' . $resource;
    $threshold_key = 'auto_' . $resource . '_percent';
    $cooldown_key = 'next_' . $resource . '_use';
    $restore_key = 'restore_' . $resource;

    // check potion cooldown
    if ($current_time < $potion_state[$cooldown_key]){
        return null;
    }

    $threshold = $potion_state['settings'][$threshold_key];

    if (!shouldUsePotion($player[$current_key], $player[$maximum_key], $threshold)){
        return null;
        }

    // find an available potion
    foreach ($potion_state['items'] as &$potion){
        if ($potion['quantity'] <= 0 || $potion[$restore_key] <= 0){
            continue;
        }

        $old_hp = $player['current_hp'];
        $old_mp = $player['current_mp'];

        // restore player resources
        $player['current_hp'] = min($player['max_hp'], $player['current_hp'] + $potion['restore_hp']);
        $player['current_mp'] = min($player['max_mp'], $player['current_mp'] + $potion['restore_mp']);

        // consume one potion
        $potion['quantity']--;

        $item_id = $potion['item_id'];

        $potion_state['consumed'][$item_id] =
            ($potion_state['consumed'][$item_id] ?? 0) + 1;

        // update potion cooldowns
        if ($potion['restore_hp'] > 0){
            $potion_state['next_hp_use'] = $current_time + POTION_COOLDOWN;
        }

        if ($potion['restore_mp'] > 0){
            $potion_state['next_mp_use'] = $current_time + POTION_COOLDOWN;
        }

        $result = [
            'item_id' => $item_id,
            'name' => $potion['name'],
            'restored_hp' => $player['current_hp'] - $old_hp,
            'restored_mp' => $player['current_mp'] - $old_mp,
            'remaining' => $potion['quantity']
        ];

        unset($potion);

        return $result;
    }

    unset($potion);

    return null;
}

// process both automatic recovery thresholds
function processAutoPotions(&$player, &$potion_state, $current_time){
    $results = [];

    $hp_result = tryUsePotion($player, $potion_state, 'hp', $current_time);

    if ($hp_result){
        $results[] = $hp_result;
    }

    $mp_result = tryUsePotion($player, $potion_state, 'mp', $current_time);

    if ($mp_result){
        $results[] = $mp_result;
    }

    return $results;
}

// retrieve consumed potion quantities
function getConsumedPotions($potion_state){
    return $potion_state['consumed'];
}

// generate a potion usage message
function getPotionMessage($result){
    $message = 'Used ' . $result['name'] . '.';

    if ($result['restored_hp'] > 0){
        $message .= ' Restored ' . $result['restored_hp'] . ' HP.';
    }

    if ($result['restored_mp'] > 0){
        $message .= ' Restored ' . $result['restored_mp'] . ' MP.';
    }

    return $message;
}