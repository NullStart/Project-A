<?php
/**
 * handles item drop configuration updates for a selected monster.
 * validates drop chances and quantity ranges before saving all changes
 * within a single database transaction.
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
$session_token = $_SESSION['admin_drop_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

/**
 * validates and converts a percentage into a database probability.
 */
function readDropChance($value){
    if (!is_string($value) || !preg_match('/^\d+(\.\d{1,3})?$/D', $value)){
        throw new RuntimeException('Invalid drop chance.');
    }

    if ((float)$value < 0 || (float)$value > 100){
        throw new RuntimeException('Drop chance must be between 0 and 100.');
    }

    return number_format((float)$value / 100, 5, '.', '');
}

function readDropQuantity($value){
    $quantity = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 100
        ]]
    );

    if ($quantity === false){
        throw new RuntimeException('Invalid drop quantity.');
    }

    return $quantity;
}

$error = null;
$transaction_started = false;
$monster_id = 0;

try {
    // validate monster ID
    $monster_id = filter_var(
        $_POST['monster_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($monster_id === false || $monster_id <= 0){
        throw new RuntimeException('Invalid monster ID.');
    }

    // validate submitted drop settings
    $drops = $_POST['drops'] ?? [];

    if (!is_array($drops) || empty($drops)){
        throw new RuntimeException('Invalid drop settings.');
    }

    $validated_drops = [];

    foreach ($drops as $item_id => $drop){
        $item_id = filter_var($item_id, FILTER_VALIDATE_INT);

        if ($item_id === false || $item_id <= 0){
            throw new RuntimeException('Invalid item ID.');
        }

        if (!is_array($drop)){
            throw new RuntimeException('Invalid item drop settings.');
        }

        $drop_chance = readDropChance($drop['chance'] ?? '');
        $min_quantity = readDropQuantity($drop['min'] ?? '');
        $max_quantity = readDropQuantity($drop['max'] ?? '');

        if ($max_quantity < $min_quantity){
            throw new RuntimeException(
                'Invalid quantity range for item ' . $item_id
            );
        }

        $validated_drops[$item_id] = [
            'drop_chance' => $drop_chance,
            'min_quantity' => $min_quantity,
            'max_quantity' => $max_quantity
        ];
    }

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // validate and lock the selected monster
    $sql = "SELECT id
            FROM monsters
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $monster_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $monster = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$monster){
        throw new RuntimeException('Monster not found.');
    }

    // load valid item IDs
    $sql = "SELECT id
            FROM items
            ORDER BY id";

    $result = mysqli_query($conn, $sql);

    $valid_items = [];

    while ($item = mysqli_fetch_assoc($result)){
        $valid_items[(int)$item['id']] = true;
    }

    // reject unknown items
    foreach ($validated_drops as $item_id => $drop){
        if (!isset($valid_items[$item_id])){
            throw new RuntimeException('Item not found: ' . $item_id);
        }
    }

    // reject incomplete drop settings
    foreach ($valid_items as $item_id => $value){
        if (!array_key_exists($item_id, $validated_drops)){
            throw new RuntimeException('Incomplete drop settings. Reload the page and try again.');
        }
    }

    // load existing drop relationships
    $sql = "SELECT item_id,
                   drop_chance,
                   min_quantity,
                   max_quantity
            FROM monster_drops
            WHERE monster_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $monster_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $existing_drops = [];

    while ($row = mysqli_fetch_assoc($result)){
        $existing_drops[(int)$row['item_id']] = [
            'drop_chance' => number_format((float)$row['drop_chance'], 5, '.', ''),
            'min_quantity' => (int)$row['min_quantity'],
            'max_quantity' => (int)$row['max_quantity']
        ];
    }

    mysqli_stmt_close($stmt);

    // prepare insert statement
    $insert_sql = "INSERT INTO monster_drops (
                       monster_id,
                       item_id,
                       drop_chance,
                       min_quantity,
                       max_quantity
                   )
                   VALUES (?, ?, ?, ?, ?)";

    $insert_stmt = mysqli_prepare($conn, $insert_sql);

    // prepare update statement
    $update_sql = "UPDATE monster_drops
                   SET drop_chance = ?,
                       min_quantity = ?,
                       max_quantity = ?
                   WHERE monster_id = ?
                   AND item_id = ?";

    $update_stmt = mysqli_prepare($conn, $update_sql);

    // prepare delete statement
    $delete_sql = "DELETE FROM monster_drops
                   WHERE monster_id = ?
                   AND item_id = ?";

    $delete_stmt = mysqli_prepare($conn, $delete_sql);

    // save item drop relationships
    foreach ($validated_drops as $item_id => $drop){
        $exists = isset($existing_drops[$item_id]);

        $drop_chance = $drop['drop_chance'];
        $min_quantity = $drop['min_quantity'];
        $max_quantity = $drop['max_quantity'];

        // remove inactive drop relationships
        if ($drop_chance === '0.00000'){
            if ($exists){
                mysqli_stmt_execute($delete_stmt, [$monster_id, $item_id]);
            }

            continue;
        }

        // create new drop relationships
        if (!$exists){
            mysqli_stmt_execute($insert_stmt, [
                $monster_id,
                $item_id,
                $drop_chance,
                $min_quantity,
                $max_quantity
            ]);
        }

        // update modified drop relationships
        else if ($existing_drops[$item_id] !== $drop){
            mysqli_stmt_execute($update_stmt, [
                $drop_chance,
                $min_quantity,
                $max_quantity,
                $monster_id,
                $item_id
            ]);
        }
    }

    mysqli_stmt_close($insert_stmt);
    mysqli_stmt_close($update_stmt);
    mysqli_stmt_close($delete_stmt);

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../monster_drops.php?id=' . $monster_id . '&saved=1');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to save drop settings.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Save Drop Settings', 'monsters', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <?php if ($monster_id > 0){ ?>

        <a href="../monster_drops.php?id=<?php echo $monster_id; ?>">
            Back to Drop Settings
        </a>

        |

    <?php } ?>

    <a href="../monsters.php">Back to Monster Management</a>

<?php renderAdminFooter(); ?>
