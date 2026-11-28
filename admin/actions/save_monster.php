<?php
/**
 * handles monster creation and modification requests from administrators.
 * validates monster attributes, processes sprite uploads, and saves monster definitions.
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
$session_token = $_SESSION['admin_monster_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

/**
 * reads and validates an integer value from the monster form.
 */
function readMonsterInteger($column, $min = 0, $max = 2147483647){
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
 * reads and validates a decimal value from the monster form.
 */
function readMonsterDecimal($column, $min, $max, $precision){
    $value = $_POST[$column] ?? '';

    if (!is_string($value) || !preg_match('/^\d+(\.\d+)?$/D', $value)){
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
$old_sprite = null;
$new_sprite = null;
$transaction_started = false;

try {
    // read basic information
    $mode = $_POST['mode'] ?? '';

    if (!in_array($mode, ['create', 'edit'], true)){
        throw new RuntimeException('Invalid operation.');
    }

    $id = readMonsterInteger('id', 1);

    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';

    if (!is_string($name) || !is_string($description)){
        throw new RuntimeException('Invalid monster information.');
    }

    $name = trim($name);
    $description = trim($description);

    if ($name === '' || strlen($name) > 100){
        throw new RuntimeException('Invalid monster name.');
    }

    if (strlen($description) > 255){
        throw new RuntimeException('Monster description is too long.');
    }

    if ($description === ''){
        $description = null;
    }

    // read combat attributes
    $level = readMonsterInteger('level', 1);
    $max_hp = readMonsterInteger('max_hp', 1);
    $max_mp = readMonsterInteger('max_mp');
    $attack = readMonsterInteger('attack');
    $defense = readMonsterInteger('defense');
    $speed = readMonsterInteger('speed', 1);

    $crit_rate = readMonsterDecimal('crit_rate', 0, 1, 5);
    $crit_damage = readMonsterDecimal('crit_damage', 1, 999.99, 2);

    // read reward attributes
    $exp_reward = readMonsterInteger('exp_reward');
    $gold_min = readMonsterInteger('gold_min');
    $gold_max = readMonsterInteger('gold_max');

    if ($gold_max < $gold_min){
        throw new RuntimeException('Maximum gold cannot be less than minimum gold.');
    }

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // check existing monster
    $sql = "SELECT *
            FROM monsters
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($mode === 'create' && $existing){
        throw new RuntimeException('Monster ID already exists.');
    }

    if ($mode === 'edit' && !$existing){
        throw new RuntimeException('Monster not found.');
    }

    if ($existing){
        $old_sprite = $existing['sprite'];
    }

    // check duplicate monster name
    $sql = "SELECT id
            FROM monsters
            WHERE name = ?
            AND id <> ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $name, $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $duplicate = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($duplicate){
        throw new RuntimeException('Monster name already exists.');
    }

    // upload or preserve monster sprite
    $new_sprite = uploadAssetImage(
        $_FILES['sprite'] ?? [],
        'monsters',
        $id,
        $name,
        $old_sprite
    );

    // prepare monster values
    $values = [
        $name,
        $description,
        $new_sprite,
        $level,
        $max_hp,
        $max_mp,
        $attack,
        $defense,
        $speed,
        $crit_rate,
        $crit_damage,
        $exp_reward,
        $gold_min,
        $gold_max,
        $id
    ];

    if ($mode === 'create'){
        // create monster definition
        $sql = "INSERT INTO monsters (
                    name,
                    description,
                    sprite,
                    level,
                    max_hp,
                    max_mp,
                    attack,
                    defense,
                    speed,
                    crit_rate,
                    crit_damage,
                    exp_reward,
                    gold_min,
                    gold_max,
                    id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    }
    else {
        // update monster definition
        $sql = "UPDATE monsters
                SET name = ?,
                    description = ?,
                    sprite = ?,
                    level = ?,
                    max_hp = ?,
                    max_mp = ?,
                    attack = ?,
                    defense = ?,
                    speed = ?,
                    crit_rate = ?,
                    crit_damage = ?,
                    exp_reward = ?,
                    gold_min = ?,
                    gold_max = ?
                WHERE id = ?";
    }

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_execute($stmt, $values);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../monsters.php');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    // remove newly uploaded sprite if saving fails
    if ($new_sprite !== null && $new_sprite !== $old_sprite){
        $path = __DIR__ . '/../../assets/monsters/' . $new_sprite . '.png';

        if (is_file($path)){
            unlink($path);
        }
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to save monster. Check the monster values.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Save Monster', 'monsters', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <a href="../monsters.php">Back to Monster Management</a>

<?php renderAdminFooter(); ?>
