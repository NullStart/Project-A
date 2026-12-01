<?php
/**
 * handles the core ATB combat system, including player attacks,
 * monster attacks, battle rewards, and action scheduling.
 * provides shared battle logic for all three simulation algorithms.
 */

require_once __DIR__ . '/../includes/character.php';
require_once __DIR__ . '/../includes/level.php';

require_once __DIR__ . '/damage.php';
require_once __DIR__ . '/encounter.php';
require_once __DIR__ . '/rewards.php';

require_once __DIR__ . '/battle_log.php';
require_once __DIR__ . '/skill_combat.php';
require_once __DIR__ . '/../includes/skills.php';
require_once __DIR__ . '/potion_combat.php';

// higher speed means shorter action intervals
function getActionInterval($speed){
    if ($speed < 1) {
        $speed = 1;
    }

    return max(0.001, 100 / $speed);
}


function createPlayerBattleState($character, $stats){
    $player = array_merge($character, $stats);

    $player['next_action_at'] = null;

    // initialize player skill state
    $player['skills'] = [];
    $player['cooldowns'] = [];
    $player['casting'] = null;
    $player['skill_queue'] = [null, null, null, null];
    $player['skill_queue_index'] = 0;

    return $player;
}
/**
 * initializes a battle and schedules the first action of each participant.
 *
 * @param array $player player battle data
 * @param array $enemies monster instances
 * @param float $current_time simulation time in seconds
 * @return array initial battle state
 */
function createBattleState($player, $enemies, $current_time){
    // use millisecond precision for action times
    $player['next_action_at'] = round(
        $current_time + getActionInterval($player['speed']), 3
    );

    foreach ($enemies as $index => $enemy) {

        $enemies[$index]['next_action_at'] = round(
            $current_time + getActionInterval($enemy['speed']), 3
        );

        $enemies[$index]['rewarded'] = false;
    }

    return [
        'player' => $player,
        'enemies' => $enemies,
        'status' => 'fighting',
        'current_time' => $current_time
    ];
}

// target the first living enemy
function selectPlayerTarget($enemies){
    foreach ($enemies as $index => $enemy) {

        if ($enemy['current_hp'] > 0) {
            return $index;
        }
    }

    return null;
}

/**
 * applies kill rewards and level progression once per defeated enemy.
 *
 * @param mysqli $conn database connection
 * @param array &$battle current battle state
 * @param int $index defeated enemy index
 * @param array $monster_drops drop tables indexed by monster id
 * @param array &$rewards accumulated rewards passed by reference
 */
function rewardDefeatedEnemy($conn, &$battle, $index, $monster_drops, &$rewards){
    $player = $battle['player'];
    $enemy = $battle['enemies'][$index];
    $enemy_name = $enemy['name'] . ' #' . $enemy['instance_id'];
    // prevent duplicate kill rewards
    if ($battle['enemies'][$index]['current_hp'] <= 0 &&
        !$enemy['rewarded']) {

        $reward = getMonsterRewards($enemy, $monster_drops);

        $rewards = mergeRewards($rewards, $reward);

        $player['gold'] += $reward['gold'];

        // record monster defeat
        addBattleLog(
            $battle, $battle['current_time'], 'kill',
            $enemy_name . ' has been defeated.'
        );

        // record experience and gold rewards
        $message = 'Gained ' . $reward['exp'] . ' EXP and ' .
            $reward['gold'] . ' Gold.';

        addBattleLog($battle, $battle['current_time'], 'reward', $message, [
            'exp' => $reward['exp'],
            'gold' => $reward['gold']
        ]);

        // record dropped items
        foreach ($reward['items'] as $item_id => $quantity){
            $item_name = getLootItemName($conn, $item_id);

            $message = 'Obtained ' . $item_name . ' x' . $quantity . '.';

            addBattleLog($battle, $battle['current_time'], 'drop', $message, [
                'item_id' => $item_id,
                'item_name' => $item_name,
                'quantity' => $quantity
            ]);
        }

        $old_level = $player['level'];

        $player = addExperience(
            $player, $reward['exp']
        );
        //recalculate stats and restore HP and MP after leveling up
        if ($player['level'] > $old_level){

            $stats = getCharacterStats($conn, $player);
        
            $player = array_merge($player, $stats);
        
            $player['current_hp'] = $stats['max_hp'];
            $player['current_mp'] = $stats['max_mp'];
        
            // record level progression
            $message = 'Level up! Level ' . $old_level .
                ' -> ' . $player['level'] . '.';
        
            addBattleLog($battle, $battle['current_time'], 'level_up', $message, [
                'old_level' => $old_level,
                'new_level' => $player['level']
            ]);
        
            // record health and mana restoration
            addBattleLog(
                $battle, $battle['current_time'], 'recovery',
                'HP and MP have been fully restored.'
            );
        }

        $battle['enemies'][$index]['rewarded'] = true;
        $battle['enemies'][$index]['casting'] = null;

        $battle['enemies'][$index]['next_action_at'] = null;
    }

    $battle['player'] = $player;
}

function processPlayerAction($conn, $battle, $monster_drops, &$rewards){
    return processCombatAction($conn, $battle, null, $monster_drops, $rewards);
}

function processMonsterAction($conn, $battle, $index, $monster_drops, &$rewards){
    return processCombatAction($conn, $battle, $index, $monster_drops, $rewards);
}

function checkBattleStatus($battle){
    if ($battle['player']['current_hp'] <= 0) {

        $battle['status'] = 'dead';
        $battle['player']['casting'] = null;

        $battle['player']['next_action_at'] = null;

    } elseif (
        selectPlayerTarget($battle['enemies']) === null
    ) {

        $battle['status'] = 'victory';

        $battle['player']['next_action_at'] = null;

    } else {

        $battle['status'] = 'fighting';
    }

    return $battle;
}

/**
 * finds the next action based on scheduled action times.
 *
 * @param array $battle current battle state
 * @return array|null next actor, enemy index, and action time
 */
function getNextBattleEvent($battle){
    if ($battle['status'] !== 'fighting') {
        return null;
    }

    $event = [
        'actor' => 'player',
        'index' => null,
        'time' => $battle['player']['next_action_at']
    ];

    foreach ($battle['enemies'] as $index => $enemy) {

        if ($enemy['current_hp'] <= 0) {
            continue;
        }
        // When the attack times of the player and the monster are the same, the player will attack first
        if ($enemy['next_action_at'] < $event['time']) {

            $event = [
                'actor' => 'monster',
                'index' => $index,
                'time' => $enemy['next_action_at']
            ];
        }
    }

    return $event;
}

/**
 * processes automatic potion recovery for the current battle.
 * preserves potion state across combat events
 * and records actual recovery in the battle log.
 */
function processBattlePotions(&$battle){
    if ($battle['player']['current_hp'] <= 0){
        return;
    }

    if (!isset($battle['player']['potion_state'])){
        return;
    }

    $results = processAutoPotions(
        $battle['player'],
        $battle['player']['potion_state'],
        $battle['current_time']
    );

    foreach ($results as $result){
        addBattleLog(
            $battle,
            $battle['current_time'],
            'potion',
            getPotionMessage($result),
            [
                'item_id' => $result['item_id'],
                'restored_hp' => $result['restored_hp'],
                'restored_mp' => $result['restored_mp'],
                'remaining' => $result['remaining']
            ]
        );
    }
}

/**
 * executes the next scheduled combat event.
 * processes automatic potion recovery before and after
 * combat actions and checks the current battle outcome.
 *
 * @param mysqli $conn database connection
 * @param array $battle current battle state
 * @param array $monster_drops drop tables indexed by monster id
 * @param array &$rewards accumulated rewards passed by reference
 * @return array updated battle state
 */
function processNextBattleEvent($conn, $battle, $monster_drops, &$rewards){
    $event = getNextBattleEvent($battle);

    if ($event === null){
        return $battle;
    }

    // advance directly to the scheduled action time
    $battle['current_time'] = $event['time'];

    // check automatic recovery before the action
    processBattlePotions($battle);

    if ($event['actor'] === 'player'){
        $battle = processPlayerAction(
            $conn,
            $battle,
            $monster_drops,
            $rewards
        );

    } else {
        $battle = processMonsterAction(
            $conn,
            $battle,
            $event['index'],
            $monster_drops,
            $rewards
        );
    }

    // check automatic recovery after the action
    if ($battle['player']['current_hp'] > 0 &&
        selectPlayerTarget($battle['enemies']) !== null){

        processBattlePotions($battle);
    }

    return checkBattleStatus($battle);
}