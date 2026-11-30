<?php
/**
 * provides shared adventure logic for all three simulation algorithms
 * manages encounters, battle transitions, and adventure progress
 */
require_once __DIR__ . '/battle.php';



function createAdventureState($player, $current_time){
    return [
        'player' => $player,
        'battle' => null,
        'status' => 'active',
        'current_time' => $current_time,
        'next_encounter_at' => $current_time,
        'total_kills' => 0,
        'total_battles' => 0,
        'logs' => []
    ];
}


function startEncounter($state, $zone, $monsters, $current_time){
    $enemies = generateEncounter(
        $zone,
        $monsters,
        $state['monster_skills'] ?? [],
        $current_time
    );

    $state['battle'] = createBattleState(
        $state['player'],
        $enemies,
        $current_time
    );

    $state['next_encounter_at'] = null;

    // record encountered monsters
    $enemy_names = [];

    foreach ($enemies as $enemy){
        $enemy_names[] = $enemy['name'] . ' #' . $enemy['instance_id'];
    }

    $message = 'Encountered ' . implode(', ', $enemy_names) . '.';

    addBattleLog($state, $current_time, 'encounter', $message, [
        'enemies' => $enemy_names
    ]);

    return $state;
}


function finishBattle($state, $zone){
    $battle = $state['battle'];

    $state['player'] = $battle['player'];

    if ($battle['status'] === 'dead'){
        $state['status'] = 'dead';
        $state['next_encounter_at'] = null;

        // record player death
        addBattleLog(
            $state, $battle['current_time'], 'death',
            $state['player']['name'] . ' has been defeated.'
        );

        addBattleLog(
            $state, $battle['current_time'], 'adventure_end',
            'Adventure ended.'
        );

        return $state;
    }

    if ($battle['status'] === 'victory'){
        $state['total_battles']++;

        // record battle victory
        addBattleLog(
            $state, $battle['current_time'], 'victory',
            'Battle won. All monsters have been defeated.'
        );

        $state['next_encounter_at'] = round(
            $battle['current_time'] +
            $zone['encounter_interval'], 3
        );

        $state['battle'] = null;
    }

    return $state;
}

/**
 * finds the next encounter or combat event.
 *
 * @param array $state current adventure state
 * @return float|null next event time in seconds
 */
function getNextAdventureEvent($state){
    if ($state['status'] !== 'active') {
        return null;
    }

    if ($state['battle'] === null) {
        return $state['next_encounter_at'];
    }

    $event = getNextBattleEvent(
        $state['battle']
    );

    if ($event === null) {
        return null;
    }
    return $event['time'];
}

/**
 * processes the next adventure event and updates adventure progress.
 *
 * @param mysqli $conn database connection
 * @param array $state current adventure state
 * @param array $zone zone settings
 * @param array $monsters available monsters
 * @param array $monster_drops drop tables indexed by monster id
 * @param array &$rewards accumulated rewards
 * @return array updated adventure state
 */
function processAdventureEvent($conn, $state, $zone, $monsters, $monster_drops, &$rewards){
    $event_time = getNextAdventureEvent($state);

    if ($event_time === null) {
        return $state;
    }

    $state['current_time'] = $event_time;

    if ($state['battle'] === null) {
        return startEncounter(
            $state,
            $zone,
            $monsters,
            $event_time
        );
    }

    $old_kills = $rewards['kills'];

    $state['battle'] = processNextBattleEvent(
        $conn,
        $state['battle'],
        $monster_drops,
        $rewards
    );

    // transfer combat logs to adventure history
    foreach (getBattleLogs($state['battle']) as $log){
        addBattleLog(
            $state,
            $log['time'],
            $log['type'],
            $log['message'],
            $log['details']
        );
    }

    // prevent duplicate log transfers
    $state['battle']['logs'] = [];

    // count only newly defeated monsters
    $state['total_kills'] +=$rewards['kills'] - $old_kills;
    // sync player data with battle state
    $state['player'] = $state['battle']['player'];

    if ($state['battle']['status'] !== 'fighting') {
        $state = finishBattle($state, $zone);
    }

    
    return $state;
}