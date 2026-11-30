<?php
/**
 * handles skill creation and modification requests from administrators.
 * validates skill effects, target types, and combat settings before
 * saving skill definitions and uploaded icons.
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
$session_token = $_SESSION['admin_skill_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

function readSkillInteger($column, $min = 0, $max = 2147483647){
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
 * validates decimal values against the supported range and precision.
 */
function readSkillDecimal($column, $min, $max, $precision){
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
$old_icon = null;
$new_icon = null;
$transaction_started = false;

try {
    // validate operation mode
    $mode = $_POST['mode'] ?? '';

    if (!in_array($mode, ['create', 'edit'], true)){
        throw new RuntimeException('Invalid operation.');
    }

    // read basic information
    $id = readSkillInteger('id', 1);

    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';

    if (!is_string($name) || !is_string($description)){
        throw new RuntimeException('Invalid skill information.');
    }

    $name = trim($name);
    $description = trim($description);

    if ($name === '' || strlen($name) > 100){
        throw new RuntimeException('Invalid skill name.');
    }

    if (strlen($description) > 255){
        throw new RuntimeException('Skill description is too long.');
    }

    if ($description === ''){
        $description = null;
    }

    // validate effect and target types
    $effect_type = $_POST['effect_type'] ?? '';
    $target_type = $_POST['target_type'] ?? '';

    $allowed_targets = [
        'damage' => ['enemy', 'all_enemies'],
        'heal' => ['self'],
        'restore_mp' => ['self']
    ];

    if (!is_string($effect_type) || !isset($allowed_targets[$effect_type])){
        throw new RuntimeException('Invalid skill effect type.');
    }

    if (!in_array($target_type, $allowed_targets[$effect_type], true)){
        throw new RuntimeException('Invalid target for the selected skill effect.');
    }

    // read combat settings
    $power = readSkillDecimal('power', 0.0001, 9999.9999, 4);
    $cooldown = readSkillDecimal('cooldown', 0, 9999.99, 2);
    $cast_time = readSkillDecimal('cast_time', 0, 9999.99, 2);
    $mp_cost = readSkillInteger('mp_cost');
    $power_growth = readSkillDecimal('power_growth', 0, 9999.9999, 4);
    $max_level = readSkillInteger('max_level', 1);

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // check existing skill
    $sql = "SELECT *
            FROM skills
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($mode === 'create' && $existing){
        throw new RuntimeException('Skill ID already exists.');
    }

    if ($mode === 'edit' && !$existing){
        throw new RuntimeException('Skill not found.');
    }

    if ($existing){
        $old_icon = $existing['icon'];
    }

    // check duplicate skill name
    $sql = "SELECT id
            FROM skills
            WHERE name = ?
            AND id <> ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $name, $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $duplicate = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($duplicate){
        throw new RuntimeException('Skill name already exists.');
    }

    // upload or preserve skill icon
    $new_icon = uploadAssetImage(
        $_FILES['icon'] ?? [],
        'skills',
        $id,
        $name,
        $old_icon
    );

    // prepare skill values
    $values = [
        $name,
        $description,
        $new_icon,
        $effect_type,
        $target_type,
        $power,
        $power_growth,
        $max_level,
        $cooldown,
        $cast_time,
        $mp_cost,
        $id
    ];

    if ($mode === 'create'){
        // create skill definition
        $sql = "INSERT INTO skills (
                    name,
                    description,
                    icon,
                    effect_type,
                    target_type,
                    power,
                    power_growth,
                    max_level,
                    cooldown,
                    cast_time,
                    mp_cost,
                    id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    }
    else {
        // update skill definition
        $sql = "UPDATE skills
                SET name = ?,
                    description = ?,
                    icon = ?,
                    effect_type = ?,
                    target_type = ?,
                    power = ?,
                    power_growth = ?,
                    max_level = ?,
                    cooldown = ?,
                    cast_time = ?,
                    mp_cost = ?
                WHERE id = ?";
    }

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_execute($stmt, $values);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../skills.php');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    // remove newly uploaded icon if saving fails
    if ($new_icon !== null && $new_icon !== $old_icon){
        $path = __DIR__ . '/../../assets/skills/' . $new_icon . '.png';

        if (is_file($path)){
            unlink($path);
        }
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to save skill. Check the skill values.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Save Skill', 'skills', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <a href="../skills.php">Back to Skill Management</a>

<?php renderAdminFooter(); ?>
