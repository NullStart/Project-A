<?php
/**
 * resolves queued player skills and weighted monster skills using the shared
 * combat clock. casting is a separate scheduled action so other actors
 * continue attacking while a skill is being prepared.
 */
function hasAdventureSkills($state){
    foreach ($state['player']['skill_queue'] ?? [] as $id){
        if ($id !== null){
            return true;
        }
    }
    foreach ($state['monster_skills'] ?? [] as $skills){
        if ($skills){
            return true;
        }
    }
    return false;
}

function isCombatSkillAvailable($actor, $skill, $time){
    if (!canUseSkill($skill, $actor['current_mp'], $actor['cooldowns'] ?? [], $time)){
        return false;
    }
    // avoid wasting recovery skills on full resources
    if ($skill['effect_type'] === 'heal'){
        return $actor['current_hp'] < $actor['max_hp'];
    }
    if ($skill['effect_type'] === 'restore_mp'){
        return $actor['current_mp'] - $skill['mp_cost'] < $actor['max_mp'];
    }
    return $skill['effect_type'] === 'damage';
}

function selectQueuedSkill(&$actor, $time){
    $queue = $actor['skill_queue'] ?? [];
    $skills = array_column($actor['skills'] ?? [], null, 'id');
    $start = (int)($actor['skill_queue_index'] ?? 0) % 4;
    for ($offset = 0; $offset < 4; $offset++){
        $index = ($start + $offset) % 4;
        $id = $queue[$index] ?? null;
        if ($id !== null && isset($skills[$id]) && isCombatSkillAvailable($actor, $skills[$id], $time)){
            $actor['skill_queue_index'] = ($index + 1) % 4;
            return $skills[$id];
        }
    }
    // a full unsuccessful scan leaves the cursor at its original position
    return null;
}

function selectWeightedMonsterSkill($actor, $time){
    $available = [];
    $total = 0;
    foreach ($actor['skills'] ?? [] as $skill){
        if ($skill['use_weight'] > 0 && isCombatSkillAvailable($actor, $skill, $time)){
            $available[] = $skill;
            $total += $skill['use_weight'];
        }
    }
    if ($total <= 0){
        return null;
    }
    $roll = mt_rand(1, $total);
    foreach ($available as $skill){
        $roll -= $skill['use_weight'];
        if ($roll <= 0){
            return $skill;
        }
    }
    return null;
}

function combatName($actor){
    return $actor['name'] . (isset($actor['instance_id']) ? ' #' . $actor['instance_id'] : '');
}

/**
 * resolves normal attacks and multi-hit skill damage.
 * calculates damage and critical hits independently
 * for each hit and stops attacking defeated targets.
 */
function logCombatDamage(&$battle, $actor, &$target, $skill, $type){
    $hit_count = $skill ? getSkillHitCount($skill) : 1;

    if ($skill){
        $skill['power'] = $skill['current_power'] ?? $skill['power'];
    }

    for ($hit = 1; $hit <= $hit_count; $hit++){

        // stop attacking defeated targets
        if ($target['current_hp'] <= 0){
            break;
        }

        // calculate damage for each hit
        if ($skill){
            $result = skillAttack($actor, $target, $skill);
        } else {
            $result = normalAttack($actor, $target);
        }

        $old_hp = $target['current_hp'];

        $target['current_hp'] = applyDamage($old_hp, $result['damage']);

        $lost = $old_hp - $target['current_hp'];

        // generate attack message
        $message = combatName($actor) .
            ($skill ? ' uses ' . $skill['name'] . ' on ' : ' attacks ') .
            combatName($target);

        if ($hit_count > 1){
            $message .= ' (Hit ' . $hit . '/' . $hit_count . ')';
        }

        $message .= ' for ' . $result['damage'] .
            ' damage. HP -' . $lost . '.';

        if ($result['critical']){
            $message .= ' Critical hit!';
        }

        addBattleLog($battle, $battle['current_time'], $type, $message, [
            'attacker' => combatName($actor),
            'target' => combatName($target),
            'skill_id' => $skill['id'] ?? null,
            'damage' => $result['damage'],
            'hp_lost' => $lost,
            'remaining_hp' => $target['current_hp'],
            'critical' => $result['critical'],
            'hit' => $hit,
            'hit_count' => $hit_count
        ]);
    }
}

/**
 * executes one actor's action or completes a previously scheduled cast.
 * consumes MP once at cast start and starts cooldown after resolution.
 */
function processCombatAction($conn, $battle, $index, $monster_drops, &$rewards){
    $is_player = $index === null;
    if ($is_player){
        $actor =& $battle['player'];
    } else {
        $actor =& $battle['enemies'][$index];
    }
    if ($actor['current_hp'] <= 0){
        return $battle;
    }
    $time = $battle['current_time'];
    $actor['cooldowns'] ??= [];
    $skill = $actor['casting']['skill'] ?? null;
    if ($skill){
        $actor['casting'] = null;
    } else {
        $skill = $is_player ? selectQueuedSkill($actor, $time) : selectWeightedMonsterSkill($actor, $time);
        if ($skill){
            $actor['current_mp'] -= $skill['mp_cost'];
            addBattleLog($battle, $time, 'skill_cast', combatName($actor) . ' prepares ' . $skill['name'] . '. MP -' . $skill['mp_cost'] . '.', [
                'skill_id' => $skill['id'], 'mp_cost' => $skill['mp_cost'], 'remaining_mp' => $actor['current_mp']
            ]);
            if ($skill['cast_time'] > 0){
                $actor['next_action_at'] = round($time + max(0.001, $skill['cast_time']), 3);
                $actor['casting'] = ['skill' => $skill, 'end_at' => $actor['next_action_at']];
                return $battle;
            }
        }
    }
    if ($skill){
        $actor['cooldowns'][$skill['id']] = round(getSkillReadyTime($skill, $time), 3);
    }
    if ($skill && in_array($skill['effect_type'], ['heal', 'restore_mp'], true)){
        $resource = $skill['effect_type'] === 'heal' ? 'hp' : 'mp';
        $key = 'current_' . $resource;
        $maximum = $actor['max_' . $resource];
        $old = $actor[$key];
        $actor[$key] = applyRecovery($old, $maximum, calculateRecovery($maximum, $skill['current_power'] ?? $skill['power']));
        $amount = $actor[$key] - $old;
        addBattleLog($battle, $time, 'skill_recovery', combatName($actor) . ' uses ' . $skill['name'] . ' and restores ' . $amount . ' ' . strtoupper($resource) . '.', [
            'skill_id' => $skill['id'], 'resource' => $resource, 'amount' => $amount, 'remaining' => $actor[$key]
        ]);
    } elseif ($is_player){
        $target = selectPlayerTarget($battle['enemies']);
        $targets = ($skill && $skill['target_type'] === 'all_enemies') ? array_keys($battle['enemies']) : [$target];
        // resolve all hits with the attacker's stats at cast completion
        $attacker = $actor;
        foreach ($targets as $target){
            if ($target === null || $battle['enemies'][$target]['current_hp'] <= 0){
                continue;
            }
            logCombatDamage($battle, $attacker, $battle['enemies'][$target], $skill, 'player_attack');
            rewardDefeatedEnemy($conn, $battle, $target, $monster_drops, $rewards);
        }
    } else {
        logCombatDamage($battle, $actor, $battle['player'], $skill, 'monster_attack');
    }
    $actor['next_action_at'] = round($time + getActionInterval($actor['speed']), 3);
    return $battle;
}
