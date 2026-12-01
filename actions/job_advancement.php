<?php
/**
 * handles character job advancement requests.
 * validates npc configuration, character ownership,
 * level requirements, and adventure status before changing
 * the character class and recalculating resource limits.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/adventure_request.php';
require_once __DIR__ . '/../includes/npc.php';
require_once __DIR__ . '/../includes/character.php';

$world_map_id = filter_input(INPUT_POST, 'world_map_id', FILTER_VALIDATE_INT);
$node_id = filter_input(INPUT_POST, 'node_id', FILTER_VALIDATE_INT);
$npc_id = filter_input(INPUT_POST, 'npc_id', FILTER_VALIDATE_INT);
$class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);

// validate advancement parameters
if (!$world_map_id || $world_map_id < 1 ||
    !$node_id || $node_id < 1 ||
    !$npc_id || $npc_id < 1 ||
    !$class_id || $class_id < 1){

    http_response_code(400);
    exit('Invalid advancement request.');
}

$return_url = '../world_map.php?character_id=' . $character_id .
    '&world_map_id=' . $world_map_id .
    '&node_id=' . $node_id .
    '&npc_id=' . $npc_id;

mysqli_begin_transaction($conn);

try {
    // lock the character before changing class
    lockCharacter($conn, $character_id, $user_id);

    $character = getCharacter($conn, $character_id, $user_id);
    $adventure = getAdventureState($conn, $character_id);

    if (!$character){
        throw new DomainException('Character not found.');
    }

    if ($adventure && $adventure['status'] === 'active'){
        throw new DomainException('Stop your adventure before advancing.');
    }

    if ($character['current_hp'] <= 0 ||
        ($adventure && $adventure['status'] === 'dead')){
        throw new DomainException('Character is dead.');
    }

    // validate the selected town
    $sql = "SELECT id
            FROM map_nodes
            WHERE id = ?
            AND world_map_id = ?
            AND node_type = 1";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $node_id, $world_map_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $node = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$node){
        throw new DomainException('Invalid town.');
    }

    // retrieve npc advancement configuration
    $npc = getTownNPC($conn, $node_id, $npc_id);

    if (!$npc){
        throw new DomainException('NPC not found.');
    }

    $config = getNPCDialogue($npc['dialogue_id']);

    if (!$config || ($config['type'] ?? null) !== 'job_advancement'){
        throw new DomainException('Job advancement is unavailable.');
    }

    // validate advancement requirements
    if ((int)$character['class_id'] !== (int)$config['required_class_id']){
        throw new DomainException('Character has already advanced.');
    }

    if ($character['level'] < $config['required_level']){
        throw new DomainException('Character level is too low.');
    }

    if (!in_array($class_id, $config['classes'], true) ||
        $class_id === (int)$character['class_id']){
        throw new DomainException('Invalid advancement class.');
    }

    // update character class
    $sql = "UPDATE characters
            SET class_id = ?
            WHERE id = ?
            AND user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iii", $class_id, $character_id, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // retrieve the new class attributes
    $character = getCharacter($conn, $character_id, $user_id);

    if (!$character){
        throw new RuntimeException('Unable to retrieve new class.');
    }

    $stats = getCharacterStats($conn, $character);

    $max_hp = $stats['max_hp'];
    $max_mp = $stats['max_mp'];

    // restore resources using the new class stats
    $sql = "UPDATE characters
            SET current_hp = ?,
                current_mp = ?
            WHERE id = ?
            AND user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $max_hp, $max_mp, $character_id, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // clear the previous skill queue
    $sql = "DELETE FROM character_skill_queue
            WHERE character_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    mysqli_close($conn);

    header('Location: ' . $return_url . '&advanced=1');
    exit();

} catch (Throwable $e){
    mysqli_rollback($conn);

    http_response_code($e instanceof DomainException ? 400 : 500);

    if (!($e instanceof DomainException)){
        error_log($e->getMessage());
    }

    echo htmlspecialchars($e instanceof DomainException ?
        $e->getMessage() : 'Unable to advance character class.');

    echo '<p><a href="' . htmlspecialchars($return_url) . '">Go Back</a></p>';
}

mysqli_close($conn);