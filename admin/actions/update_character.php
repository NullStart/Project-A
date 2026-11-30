<?php
/**
 * handles administrative changes to character gold and experience.
 * uses the existing level progression system and records all changes
 * within the same database transaction.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/admin.php';
require_once __DIR__ . '/../../includes/admin_log.php';
require_once __DIR__ . '/../../includes/level.php';

requireLogin($conn, '../../login.html');
requireAdmin($conn);

// validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    http_response_code(405);
    exit('Invalid request method.');
}

// validate csrf token
$token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['admin_inventory_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

$error = null;
$transaction_started = false;
$character_id = 0;

try {
    // validate character ID
    $character_id = filter_var($_POST['character_id'] ?? '', FILTER_VALIDATE_INT);

    if ($character_id === false || $character_id <= 0){
        throw new RuntimeException('Invalid character ID.');
    }

    // validate operation
    $action = $_POST['action'] ?? '';

    $allowed_actions = [
        'set_gold',
        'add_gold',
        'remove_gold',
        'add_exp'
    ];

    if (!in_array($action, $allowed_actions, true)){
        throw new RuntimeException('Invalid character operation.');
    }

    // validate amount
    $amount = filter_var(
        $_POST['amount'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => $action === 'set_gold' ? 0 : 1,
            'max_range' => 2147483647
        ]]
    );

    if ($amount === false){
        throw new RuntimeException('Invalid amount.');
    }

    // validate operation reason
    $reason = $_POST['reason'] ?? '';

    if (!is_string($reason) || trim($reason) === '' || strlen($reason) > 255){
        throw new RuntimeException('A valid operation reason is required.');
    }

    $reason = trim($reason);

    if (($_POST['confirm'] ?? '') !== '1'){
        throw new RuntimeException('Operation must be confirmed.');
    }

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // load and lock character data
    $sql = "SELECT *
            FROM characters
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $character = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$character){
        throw new RuntimeException('Character not found.');
    }

    // check current adventure status
    $sql = "SELECT status
            FROM adventure_state
            WHERE character_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $adventure = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (($adventure && $adventure['status'] !== 'idle') ||
        (int)$character['current_hp'] <= 0){

        throw new RuntimeException(
            'Stop the adventure and revive the character before making changes.'
        );
    }

    // load class attributes required by the level system
    $character = getCharacter(
        $conn,
        $character_id,
        $character['user_id']
    );

    if (!$character){
        throw new RuntimeException('Unable to load character attributes.');
    }

    // record previous character values
    $old_data = [
        'level' => (int)$character['level'],
        'exp' => (int)$character['exp'],
        'gold' => (int)$character['gold'],
        'sp' => (int)$character['sp'],
        'current_hp' => (int)$character['current_hp'],
        'current_mp' => (int)$character['current_mp']
    ];

    // apply selected operation
    switch ($action){
        case 'set_gold':
            $character['gold'] = $amount;
            break;

        case 'add_gold':
            if ((int)$character['gold'] > PHP_INT_MAX - $amount){
                throw new RuntimeException('Gold limit exceeded.');
            }

            $character['gold'] += $amount;
            break;

        case 'remove_gold':
            if ($character['gold'] < $amount){
                throw new RuntimeException('Character does not have enough gold.');
            }

            $character['gold'] -= $amount;
            break;

        case 'add_exp':
            if (getRequiredExp($character['level']) === null){
                throw new RuntimeException('Character has reached the maximum level.');
            }

            if ((int)$character['exp'] > PHP_INT_MAX - $amount){
                throw new RuntimeException('Experience limit exceeded.');
            }

            $character = processExperience($conn, $character, $amount);
            break;
    }

    // save updated character values
    $sql = "UPDATE characters
    SET level = ?,
        exp = ?,
        gold = ?,
        sp = ?,
        current_hp = ?,
        current_mp = ?
    WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_execute($stmt, [
    $character['level'],
    $character['exp'],
    $character['gold'],
    $character['sp'],
    $character['current_hp'],
    $character['current_mp'],
    $character_id
    ]);

    mysqli_stmt_close($stmt);

    // record updated character values
    $new_data = [
        'level' => (int)$character['level'],
        'exp' => (int)$character['exp'],
        'gold' => (int)$character['gold'],
        'sp' => (int)$character['sp'],
        'current_hp' => (int)$character['current_hp'],
        'current_mp' => (int)$character['current_mp']
    ];

    // record administrator operation
    logAdminAction(
        $conn,
        $action,
        'character',
        $character_id,
        $old_data,
        $new_data,
        $reason
    );

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../player_inventory.php?id=' . $character_id . '&character_updated=1');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to update character.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Update Character', 'players', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <?php if ($character_id > 0){ ?>

        <a href="../player_inventory.php?id=<?php echo $character_id; ?>">
            Back to Player Inventory
        </a>

        |

    <?php } ?>

    <a href="../players.php">Back to Player Management</a>

<?php renderAdminFooter(); ?>
