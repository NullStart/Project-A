<?php
/**
 * handles item creation and modification requests from administrators.
 * validates item attributes, processes image uploads, and saves item definitions.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/admin.php';
require_once __DIR__ . '/../../includes/upload.php';

requireLogin($conn, '../../login.html');
requireAdmin($conn);

// validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    http_response_code(405);
    exit('Invalid request method.');
}

// validate csrf token
$token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['admin_item_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

/**
 * reads and validates an integer value from the item form.
 */
function readItemInteger($column, $min = -2147483648, $max = 2147483647){
    $value = filter_var(
        $_POST[$column] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => $min,
            'max_range' => $max
        ]]
    );

    if ($value === false){
        throw new RuntimeException("Invalid value for $column.");
    }

    return $value;
}

/**
 * reads and validates a decimal value from the item form.
 */
function readItemDecimal($column, $min, $max, $precision){
    $value = $_POST[$column] ?? '';

    if (!is_string($value) || !preg_match('/^-?\d+(\.\d+)?$/D', $value)){
        throw new RuntimeException("Invalid value for $column.");
    }

    $parts = explode('.', $value);

    if (isset($parts[1]) && strlen($parts[1]) > $precision){
        throw new RuntimeException("Too many decimal places in $column.");
    }

    if ((float)$value < $min || (float)$value > $max){
        throw new RuntimeException("Value out of range for $column.");
    }

    return $value;
}

$error = null;
$old_icon = null;
$new_icon = null;
$transaction_started = false;

try {
    // read basic information
    $mode = $_POST['mode'] ?? '';

    if (!in_array($mode, ['create', 'edit'], true)){
        throw new RuntimeException('Invalid operation.');
    }

    $id = readItemInteger('id', 1);

    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';

    if (!is_string($name) || !is_string($description)){
        throw new RuntimeException('Invalid item information.');
    }

    $name = trim($name);
    $description = trim($description);

    if ($name === '' || strlen($name) > 100){
        throw new RuntimeException('Invalid item name.');
    }

    if (strlen($description) > 255){
        throw new RuntimeException('Item description is too long.');
    }

    if ($description === ''){
        $description = null;
    }

    // read item type and prices
    $type_id = readItemInteger('type_id', 1, 3);
    $required_level = readItemInteger('required_level', 1);
    $buy_price = readItemInteger('buy_price', 0);
    $sell_price = readItemInteger('sell_price', 0);

    // validate equipment slot
    $equip_slot = $_POST['equip_slot'] ?? '';

    $allowed_slots = [
        'weapon',
        'armor',
        'boots',
        'ring'
    ];

    if ($type_id === 1){
        if (!in_array($equip_slot, $allowed_slots, true)){
            throw new RuntimeException('Equipment must have a valid slot.');
        }
    }
    else {
        $equip_slot = null;
    }

    // read stat bonuses
    $bonus_hp = readItemInteger('bonus_hp');
    $bonus_mp = readItemInteger('bonus_mp');
    $bonus_attack = readItemInteger('bonus_attack');
    $bonus_defense = readItemInteger('bonus_defense');
    $bonus_speed = readItemInteger('bonus_speed');

    $bonus_crit_rate = readItemDecimal('bonus_crit_rate', -1, 1, 5);
    $bonus_crit_damage = readItemDecimal('bonus_crit_damage', -999.99, 999.99, 2);

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // check existing item
    $sql = "SELECT *
            FROM items
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // validate creation or editing
    if ($mode === 'create' && $existing){
        throw new RuntimeException('Item ID already exists.');
    }

    if ($mode === 'edit' && !$existing){
        throw new RuntimeException('Item not found.');
    }

    // protect existing inventory relationships
    if ($existing){
        if ((int)$existing['type_id'] !== $type_id ||
            $existing['equip_slot'] !== $equip_slot){

            throw new RuntimeException('Cannot change existing item type or equipment slot.');
        }

        $old_icon = $existing['icon'];
    }

    // check duplicate item name
    $sql = "SELECT id
            FROM items
            WHERE name = ?
            AND id <> ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $name, $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $duplicate = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($duplicate){
        throw new RuntimeException('Item name already exists.');
    }

    // upload or preserve item icon
    $new_icon = uploadAssetImage(
        $_FILES['icon'] ?? [],
        'items',
        $id,
        $name,
        $old_icon
    );

    // prepare item values
    $values = [
        $name,
        $description,
        $new_icon,
        $type_id,
        $required_level,
        $buy_price,
        $sell_price,
        $equip_slot,
        $bonus_hp,
        $bonus_mp,
        $bonus_attack,
        $bonus_defense,
        $bonus_speed,
        $bonus_crit_rate,
        $bonus_crit_damage,
        $id
    ];

    if ($mode === 'create'){
        // create item definition
        $sql = "INSERT INTO items (
                    name,
                    description,
                    icon,
                    type_id,
                    required_level,
                    buy_price,
                    sell_price,
                    equip_slot,
                    bonus_hp,
                    bonus_mp,
                    bonus_attack,
                    bonus_defense,
                    bonus_speed,
                    bonus_crit_rate,
                    bonus_crit_damage,
                    id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    }
    else {
        // update item definition
        $sql = "UPDATE items
                SET name = ?,
                    description = ?,
                    icon = ?,
                    type_id = ?,
                    required_level = ?,
                    buy_price = ?,
                    sell_price = ?,
                    equip_slot = ?,
                    bonus_hp = ?,
                    bonus_mp = ?,
                    bonus_attack = ?,
                    bonus_defense = ?,
                    bonus_speed = ?,
                    bonus_crit_rate = ?,
                    bonus_crit_damage = ?
                WHERE id = ?";
    }

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_execute($stmt, $values);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../items.php');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    // remove newly uploaded image if saving fails
    if ($new_icon !== null && $new_icon !== $old_icon){
        $path = __DIR__ . '/../../assets/items/' . $new_icon . '.png';

        if (is_file($path)){
            unlink($path);
        }
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to save item. Check the item values.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Save Item', 'items', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <a href="../items.php">Back to Item Management</a>

<?php renderAdminFooter(); ?>
