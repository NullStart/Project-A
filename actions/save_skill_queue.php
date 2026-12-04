<?php
/**
 * saves the four skill slots after validating ownership and learned skills.
 * replaces the queue atomically while the character is not adventuring.
 */
require_once __DIR__ . '/adventure_request.php';
require_once __DIR__ . '/../includes/db.php';

$slots = $_POST['slots'] ?? null;
if (!is_array($slots) || count($slots) !== 4){
    http_response_code(400);
    exit('Invalid skill queue.');
}

mysqli_begin_transaction($conn);
try {
    lockCharacter($conn, $character_id, $user_id);
    $adventure = getAdventureState($conn, $character_id);
    if ($adventure && $adventure['status'] === 'active'){
        throw new DomainException('Stop your adventure before changing skills.');
    }
    $character = getCharacter($conn, $character_id, $user_id);
    $learned = getLearnedSkills($conn, $character_id, $character['level']);
    $queue = validateSkillQueue($slots, $learned);
    $stmt = mysqli_prepare($conn, 'DELETE FROM character_skill_queue WHERE character_id = ?');
    mysqli_stmt_execute($stmt, [$character_id]);
    mysqli_stmt_close($stmt);
    $stmt = mysqli_prepare($conn, 'INSERT INTO character_skill_queue (character_id, slot, skill_id) VALUES (?, ?, ?)');
    foreach ($queue as $slot => $id){
        mysqli_stmt_execute($stmt, [$character_id, $slot, $id]);
    }
    mysqli_stmt_close($stmt);
    mysqli_commit($conn);
    header('Location: ../world_map.php?character_id=' . $character_id . '&dialog=skills&queue_saved=1');
    exit();
} catch (Throwable $e){
    mysqli_rollback($conn);
    http_response_code($e instanceof DomainException ? 400 : 500);
    if (!($e instanceof DomainException)){
        error_log($e->getMessage());
    }
    echo htmlspecialchars($e instanceof DomainException ? $e->getMessage() : 'Unable to save skill queue.');
    echo '<p><a href="../world_map.php?character_id=' . $character_id . '&dialog=skills">Go Back</a></p>';
}
