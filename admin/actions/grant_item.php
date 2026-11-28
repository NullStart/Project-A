<?php
/**
 * handles item granting requests from administrators.
 * supports stackable items and individual equipment instances,
 * and protects player inventory changes with a database transaction.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/admin.php';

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
    // validate character and item IDs
    $character_id = filter_var($_POST['character_id'] ?? '', FILTER_VALIDATE_INT);
    $item_id = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);

    if ($character_id === false || $character_id <= 0){
        throw new RuntimeException('Invalid character ID.');
    }

    if ($item_id === false || $item_id <= 0){
        throw new RuntimeException('Invalid item ID.');
    }
    if (($_POST['confirm'] ?? '') !== '1'){
        throw new RuntimeException('Item granting must be confirmed.');
    }

    // validate quantity
    $quantity = filter_var(
        $_POST['quantity'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 1000
        ]]
    );

    if ($quantity === false){
        throw new RuntimeException('Invalid item quantity.');
    }

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // validate and lock the selected character
    $sql = "SELECT id, name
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

    // load and lock the item definition
    $sql = "SELECT id, name, type_id
            FROM items
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $item_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $item = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$item){
        throw new RuntimeException('Item not found.');
    }

    $type_id = (int)$item['type_id'];

    // grant individual equipment instances
    if ($type_id === 1){
        $sql = "INSERT INTO equipment_instances (
                    character_id,
                    item_id,
                    enhancement_level,
                    equipped_slot
                )
                VALUES (?, ?, 0, NULL)";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $character_id, $item_id);
        for ($i = 0; $i < $quantity; $i++){
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    // grant stackable items
    else if ($type_id === 2 || $type_id === 3){
        $sql = "INSERT INTO inventory_stacks (
                    character_id,
                    item_id,
                    quantity
                )
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    quantity = quantity + ?";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt, "iiii",
            $character_id,
            $item_id,
            $quantity,
            $quantity
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    else {
        throw new RuntimeException('Unsupported item type.');
    }

    mysqli_commit($conn);
    $transaction_started = false;

    // record successful administrator operation
    error_log(
        'Admin ' . getUserId() .
        ' granted item ' . $item_id .
        ' x' . $quantity .
        ' to character ' . $character_id
    );

    header('Location: ../player_inventory.php?id=' . $character_id . '&granted=1');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to grant item.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Grant Item', 'players', '../../');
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
