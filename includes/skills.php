<?php
/**
 * handles skill data, level requirements, MP costs, and cooldowns.
 * provides shared skill functions for the combat system.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/assets.php';



function getClassSkills($conn, $class_id){
    $sql = "SELECT s.*, cs.required_level
            FROM skills s, class_skills cs
            WHERE s.id = cs.skill_id 
            AND cs.class_id = ?
            ORDER BY cs.required_level, s.id";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $class_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $skills = [];

    while ($skill = mysqli_fetch_assoc($result)){
        $skill['hit_count'] = getSkillHitCount($skill);
        $skills[] = $skill;
    }

    mysqli_stmt_close($stmt);
    return $skills;
}

function getMonsterSkills($conn, $monster_id){
    $sql = "SELECT s.*, ms.use_weight
            FROM skills s, monster_skills ms
            WHERE s.id = ms.skill_id 
            AND ms.monster_id = ?
            ORDER BY s.id";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $monster_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $skills = [];
    while ($skill = mysqli_fetch_assoc($result)){
        $skill['hit_count'] = getSkillHitCount($skill);
        $skills[] = $skill;
    }
    mysqli_stmt_close($stmt);
    return $skills;
}


function getUnlockedSkills($skills, $level){
    $unlocked = [];
    foreach ($skills as $skill) {
        if ($level >= $skill['required_level']) {
            $unlocked[] = $skill;
        }
    }
    return $unlocked;
}

/**
 * checks whether a skill can be used.
 *
 * @param array $skill skill data
 * @param int $current_mp remaining MP
 * @param array $cooldowns skill ids mapped to ready times
 * @param float $current_time current simulation time in seconds
 * @return bool whether the skill is available
 */

function canUseSkill($skill, $current_mp, $cooldowns, $current_time){
    if ($current_mp < $skill['mp_cost']) {
        return false;
    }

    $skill_id = $skill['id'];

    if (isset($cooldowns[$skill_id])) {
        if ($current_time < $cooldowns[$skill_id]) {
            return false;
        }
    }
    return true;
}


function getAvailableSkills($skills, $current_mp, $cooldowns, $current_time){
    $available = [];
    foreach ($skills as $skill) {
        if (canUseSkill(
            $skill,
            $current_mp,
            $cooldowns,
            $current_time
        )) {
            $available[] = $skill;
        }
    }

    return $available;
}

// cooldown starts after casting ends

function getSkillReadyTime($skill, $cast_end_time){
    return $cast_end_time + $skill['cooldown'];
}

/**
 * retrieves class skills and the character's learned skill levels.
 * unlearned skills are returned with a skill level of zero.
 */
function getCharacterSkillList($conn, $character_id){
    $sql = "SELECT s.*, cs.required_level,
                   COALESCE(ls.skill_level, 0) AS skill_level
            FROM characters c
            JOIN class_skills cs ON c.class_id = cs.class_id
            JOIN skills s ON cs.skill_id = s.id
            LEFT JOIN character_skills ls
                ON ls.character_id = c.id
                AND ls.skill_id = s.id
            WHERE c.id = ?
            ORDER BY cs.required_level, s.id";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $skills = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    foreach ($skills as &$skill){
        $skill['hit_count'] = getSkillHitCount($skill);
    }

    unset($skill);

    return $skills;
}

// retrieve learned skills available to the character
function getLearnedSkills($conn, $character_id,$level){
    $skills = getCharacterSkillList($conn, $character_id);

    $learned = [];

    foreach ($skills as $skill){
        if ($skill['skill_level'] > 0 &&
            $level >= $skill['required_level']){

            $skill['current_power'] = getSkillPower(
                $skill, $skill['skill_level']
            );

            $learned[] = $skill;
        }
    }

    return $learned;
}

// calculate skill power at the current skill level
function getSkillPower($skill, $skill_level){
    if ($skill_level < 1){
        return 0;
    }

    return $skill['power'] + ($skill_level - 1) * $skill['power_growth'];
}

/**
 * retrieves the four configured skill slots for a character.
 * preserves empty slots and their original positions.
 *
 * @param mysqli $conn database connection
 * @param int $character_id character id
 * @return array configured skill queue
 */
function getSkillQueue($conn, $character_id){
    $queue = [null, null, null, null];

    $sql = "SELECT slot, skill_id
            FROM character_skill_queue
            WHERE character_id = ?
            ORDER BY slot";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)){
        $index = (int)$row['slot'] - 1;

        if ($index >= 0 && $index < 4){
            $queue[$index] = (int)$row['skill_id'];
        }
    }

    mysqli_stmt_close($stmt);

    return $queue;
}
/**
 * prepares the queue for the page and the automatic update response.
 * uses the adventure clock for remaining cooldown and casting time.
 */
function getSkillQueueDisplay($player, $time, $active){
    $skills = array_column($player['skills'] ?? [], null, 'id');
    $slots = [];
    for ($i = 0; $i < 4; $i++){
        $id = $player['skill_queue'][$i] ?? null;
        $skill = $skills[$id] ?? null;
        $slots[] = [
            'slot' => $i + 1,
            'name' => $skill['name'] ?? 'Empty',
            'icon' => $skill ? getAssetImage('skills', $skill['icon'] ?? null) : null,
            'level' => $skill ? (int)$skill['skill_level'] : 0,
            'cooldown' => $skill && $active ? max(0, round(($player['cooldowns'][$id] ?? 0) - $time, 2)) : 0,
            'next' => $active && ($player['skill_queue_index'] ?? 0) === $i
        ];
    }
    $casting = $active ? ($player['casting'] ?? null) : null;
    return [
        'slots' => $slots,
        'casting' => $casting ? $casting['skill']['name'] . ' (' . max(0, round($casting['end_at'] - $time, 2)) . 's)' : ''
    ];
}

/**
 * validates submitted slots against the character's learned skill list.
 * returns only occupied slots using the database's one-based numbering.
 */
function validateSkillQueue($slots, $learned){
    if (!is_array($slots) || count($slots) !== 4){
        throw new DomainException('Invalid skill queue.');
    }
    $allowed = array_map('intval', array_column($learned, 'id'));
    $queue = [];
    for ($slot = 1; $slot <= 4; $slot++){
        $value = $slots[$slot] ?? null;
        if (!is_string($value)){
            throw new DomainException('Invalid skill slot.');
        }
        if ($value === ''){
            continue;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id || !in_array($id, $allowed, true)){
            throw new DomainException('Only learned class skills can be queued.');
        }
        $queue[$slot] = $id;
    }
    return $queue;
}
// retrieve the number of hits performed by a skill
function getSkillHitCount($skill){
    return max(1, min(10, (int)($skill['hit_count'] ?? 1)));
}
