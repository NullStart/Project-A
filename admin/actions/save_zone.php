<?php
/**
 * handles zone creation and modification requests from administrators.
 * validates encounter settings, processes image uploads, and saves zone definitions.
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
$session_token = $_SESSION['admin_zone_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

/**
 * reads and validates an integer value from the zone form.
 */
function readZoneInteger($column, $min = 1, $max = 2147483647){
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

    $id = readZoneInteger('id');

    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';

    if (!is_string($name) || !is_string($description)){
        throw new RuntimeException('Invalid zone information.');
    }

    $name = trim($name);
    $description = trim($description);

    if ($name === '' || strlen($name) > 100){
        throw new RuntimeException('Invalid zone name.');
    }

    if (strlen($description) > 255){
        throw new RuntimeException('Zone description is too long.');
    }

    if ($description === ''){
        $description = null;
    }

    // read encounter settings
    $required_level = readZoneInteger('required_level');
    $min_monsters = readZoneInteger('min_monsters', 1, 10);
    $max_monsters = readZoneInteger('max_monsters', 1, 10);

    if ($max_monsters < $min_monsters){
        throw new RuntimeException('Maximum monsters cannot be less than minimum monsters.');
    }

    // validate encounter interval
    $encounter_interval = $_POST['encounter_interval'] ?? '';

    if (!is_string($encounter_interval) ||
        !preg_match('/^\d+(\.\d{1,2})?$/D', $encounter_interval)){

        throw new RuntimeException('Invalid encounter interval.');
    }

    if ((float)$encounter_interval <= 0){
        throw new RuntimeException('Encounter interval must be greater than zero.');
    }

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // check existing zone
    $sql = "SELECT *
            FROM zones
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($mode === 'create' && $existing){
        throw new RuntimeException('Zone ID already exists.');
    }

    if ($mode === 'edit' && !$existing){
        throw new RuntimeException('Zone not found.');
    }

    if ($existing){
        $old_sprite = $existing['sprite'];
    }

    // check duplicate zone name
    $sql = "SELECT id
            FROM zones
            WHERE name = ?
            AND id <> ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $name, $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $duplicate = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($duplicate){
        throw new RuntimeException('Zone name already exists.');
    }

    // upload or preserve zone image
    $new_sprite = uploadAssetImage(
        $_FILES['sprite'] ?? [],
        'zones',
        $id,
        $name,
        $old_sprite
    );

    // prepare zone values
    $values = [
        $name,
        $description,
        $new_sprite,
        $required_level,
        $min_monsters,
        $max_monsters,
        $encounter_interval,
        $id
    ];

    if ($mode === 'create'){
        // create zone definition
        $sql = "INSERT INTO zones (
                    name,
                    description,
                    sprite,
                    required_level,
                    min_monsters,
                    max_monsters,
                    encounter_interval,
                    id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    }
    else {
        // update zone definition
        $sql = "UPDATE zones
                SET name = ?,
                    description = ?,
                    sprite = ?,
                    required_level = ?,
                    min_monsters = ?,
                    max_monsters = ?,
                    encounter_interval = ?
                WHERE id = ?";
    }

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_execute($stmt, $values);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../zones.php');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    // remove newly uploaded image if saving fails
    if ($new_sprite !== null && $new_sprite !== $old_sprite){
        $path = __DIR__ . '/../../assets/zones/' . $new_sprite . '.png';

        if (is_file($path)){
            unlink($path);
        }
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to save zone. Check the zone values.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Save Zone', 'zones', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <a href="../zones.php">Back to Zone Management</a>

<?php renderAdminFooter(); ?>
