<?php
/**
 * handles character skill learning and upgrades.
 * validates class requirements, character level, skill level,
 * and available skill points before updating learned skills.
 * uses a transaction to prevent inconsistent skill point changes.
 */

 require_once __DIR__ . '/../includes/db.php';
 require_once __DIR__ . '/adventure_request.php';
 require_once __DIR__ . '/../includes/skills.php';

$skill_id = filter_input(INPUT_POST, 'skill_id', FILTER_VALIDATE_INT);

if (!$skill_id || $skill_id < 1){
    http_response_code(400);
    exit('Invalid skill.');
}

mysqli_begin_transaction($conn);

try {
    lockCharacter($conn, $character_id, $user_id);

    $adventure = getAdventureState($conn, $character_id);

    // prevent skill changes during active adventures
    if ($adventure && $adventure['status'] === 'active'){
        throw new DomainException('Stop your adventure before learning skills.');
    }

    // retrieve current character data
    $character = getCharacter($conn, $character_id, $user_id);

    if (!$character){
        throw new DomainException('Character not found.');
    }

    if ($character['sp'] < 1){
        throw new DomainException('Not enough skill points.');
    }

    // retrieve skill requirements and learned levels
    $skills = getCharacterSkillList($conn, $character_id);

    $selected_skill = null;

    foreach ($skills as $skill){
        if ($skill['id'] == $skill_id){
            $selected_skill = $skill;
            break;
        }
    }

    if (!$selected_skill){
        throw new DomainException('This skill is unavailable to your class.');
    }

    // validate character level
    if ($character['level'] < $selected_skill['required_level']){
        throw new DomainException('Character level is too low.');
    }

    $skill_level = (int)$selected_skill['skill_level'];
    $max_level = (int)$selected_skill['max_level'];

    if ($skill_level >= $max_level){
        throw new DomainException('Skill has reached its maximum level.');
    }

    // deduct one skill point
    $sql = "UPDATE characters
            SET sp = sp - 1
            WHERE id = ?
            AND sp >= 1";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected !== 1){
        throw new DomainException('Not enough skill points.');
    }

    // learn a new skill or upgrade an existing skill
    if ($skill_level === 0){
        $sql = "INSERT INTO character_skills (
                    character_id,
                    skill_id,
                    skill_level
                )
                VALUES (?, ?, 1)";
    }
    else {
        $sql = "UPDATE character_skills
                SET skill_level = skill_level + 1
                WHERE character_id = ?
                AND skill_id = ?";
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $character_id, $skill_id);
    mysqli_stmt_execute($stmt);

    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected !== 1){
        throw new RuntimeException('Unable to save skill.');
    }

    mysqli_commit($conn);

    mysqli_close($conn);

    header('Location: ../world_map.php?character_id=' . $character_id . '&dialog=skills&saved=1');
    exit();

} catch (DomainException $e){
    mysqli_rollback($conn);

    http_response_code(400);
    echo htmlspecialchars($e->getMessage());

} catch (Throwable $e){
    mysqli_rollback($conn);

    error_log($e->getMessage());

    http_response_code(500);
    echo 'Unable to learn or upgrade skill.';
}

mysqli_close($conn);