<?php
/**
 * handles character gameplay settings updates.
 * validates character ownership and csrf token
 * before saving automatic potion recovery thresholds.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/character.php';
require_once __DIR__ . '/../simulation/controller.php';

requireLogin($conn);

$user_id = getUserId();

// validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    http_response_code(405);
    exit('Invalid request method.');
}

// validate csrf token
$csrf_token = $_POST['csrf_token'] ?? '';

if (!is_string($csrf_token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)){

    http_response_code(403);
    exit('Invalid CSRF token.');
}

// retrieve settings
$character_id = filter_input(INPUT_POST, 'character_id', FILTER_VALIDATE_INT);
$auto_hp_percent = filter_input(INPUT_POST, 'auto_hp_percent', FILTER_VALIDATE_INT);
$auto_mp_percent = filter_input(INPUT_POST, 'auto_mp_percent', FILTER_VALIDATE_INT);

// validate character id
if (!$character_id || $character_id < 1){
    http_response_code(400);
    exit('Invalid character.');
}

// validate potion thresholds
if ($auto_hp_percent === false || $auto_hp_percent === null ||
    $auto_mp_percent === false || $auto_mp_percent === null ||
    $auto_hp_percent < 0 || $auto_hp_percent > 100 ||
    $auto_mp_percent < 0 || $auto_mp_percent > 100 ||
    $auto_hp_percent % 5 !== 0 ||
    $auto_mp_percent % 5 !== 0){

    http_response_code(400);
    exit('Invalid potion settings.');
}

// validate character ownership
mysqli_begin_transaction($conn);

try {
    // lock the character before changing settings
    lockCharacter($conn, $character_id, $user_id);

    $adventure = getAdventureState($conn, $character_id);

    // prevent settings changes during active adventures
    if ($adventure && $adventure['status'] === 'active'){
        throw new DomainException('Stop your adventure before changing settings.');
    }

    // save character settings
    $sql = "UPDATE characters
            SET auto_hp_percent = ?,
                auto_mp_percent = ?
            WHERE id = ?
            AND user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iiii",
        $auto_hp_percent,
        $auto_mp_percent,
        $character_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    mysqli_close($conn);

    header('Location: ../world_map.php?character_id=' . $character_id . '&dialog=settings&saved=1');
    exit();

} catch (Throwable $e){
    mysqli_rollback($conn);

    http_response_code($e instanceof DomainException ? 400 : 500);

    if (!($e instanceof DomainException)){
        error_log($e->getMessage());
    }

    echo htmlspecialchars($e instanceof DomainException ? $e->getMessage() : 'Unable to save settings.');

    echo '<p><a href="../world_map.php?character_id=' . $character_id . '&dialog=settings">Go Back</a></p>';
}

mysqli_close($conn);