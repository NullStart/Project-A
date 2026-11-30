<?php
/**
 * handles stackable inventory quantity adjustments by administrators.
 * validates item ownership and current quantities before updating
 * or removing inventory records within a database transaction.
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
    if (($_POST['confirm'] ?? '') !== '1'){
        throw new RuntimeException('Inventory update must be confirmed.');
    }

    // validate character and item IDs
    $character_id = filter_var($_POST['character_id'] ?? '', FILTER_VALIDATE_INT);
    $item_id = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT);

    if ($character_id === false || $character_id <= 0){
        throw new RuntimeException('Invalid character ID.');
    }

    if ($item_id === false || $item_id <= 0){
        throw new RuntimeException('Invalid item ID.');
    }

    // validate the new quantity
    $quantity = filter_var(
        $_POST['quantity'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 0,
            'max_range' => 2147483647
        ]]
    );

    if ($quantity === false){
        throw new RuntimeException('Invalid item quantity.');
    }

    // validate the original quantity
    $expected_quantity = filter_var(
        $_POST['expected_quantity'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 2147483647
        ]]
    );

    if ($expected_quantity === false){
        throw new RuntimeException('Invalid original quantity.');
    }

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // validate and lock the selected character
    $sql = "SELECT id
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

    // load and lock the inventory record
    $sql = "SELECT s.quantity, i.type_id
            FROM inventory_stacks s, items i
            WHERE s.item_id = i.id
            AND s.character_id = ?
            AND s.item_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $character_id, $item_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $item = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$item){
        throw new RuntimeException('Inventory item not found.');
    }

    // verify stackable item type
    $type_id = (int)$item['type_id'];

    if ($type_id !== 2 && $type_id !== 3){
        throw new RuntimeException('This item is not stackable.');
    }

    $old_quantity = (int)$item['quantity'];

    // prevent overwriting recently changed quantities
    if ($old_quantity !== $expected_quantity){
        throw new RuntimeException('Item quantity has changed. Reload the inventory and try again.');
    }

    // remove the item when quantity reaches zero
    if ($quantity === 0){
        $sql = "DELETE FROM inventory_stacks
                WHERE character_id = ?
                AND item_id = ?";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $character_id, $item_id);
        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);
    }

    // update the existing quantity
    else if ($quantity !== $old_quantity){
        $sql = "UPDATE inventory_stacks
                SET quantity = ?
                WHERE character_id = ?
                AND item_id = ?";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iii", $quantity, $character_id, $item_id);
        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);
    }

    mysqli_commit($conn);
    $transaction_started = false;

    // record administrator operation
    if ($quantity !== $old_quantity){
        error_log(
            'Admin ' . getUserId() .
            ' updated item ' . $item_id .
            ' for character ' . $character_id .
            ' from ' . $old_quantity .
            ' to ' . $quantity
        );
    }

    header('Location: ../player_inventory.php?id=' . $character_id . '&updated=1');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to update inventory.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Update Inventory', 'players', '../../');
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
