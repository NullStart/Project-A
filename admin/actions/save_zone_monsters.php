<?php
/**
 * handles monster spawn configuration updates for a selected zone.
 * validates submitted weights and saves all spawn relationships in a transaction.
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
$session_token = $_SESSION['admin_spawn_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

$error = null;
$transaction_started = false;
$zone_id = 0;

try {
    // validate zone ID
    $zone_id = filter_var(
        $_POST['zone_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($zone_id === false || $zone_id <= 0){
        throw new RuntimeException('Invalid zone ID.');
    }

    // validate submitted weights
    $weights = $_POST['weights'] ?? [];

    if (!is_array($weights) || empty($weights)){
        throw new RuntimeException('Invalid spawn settings.');
    }

    $validated_weights = [];
    $total_weight = 0;

    foreach ($weights as $monster_id => $weight){
        $monster_id = filter_var($monster_id, FILTER_VALIDATE_INT);

        if ($monster_id === false || $monster_id <= 0){
            throw new RuntimeException('Invalid monster ID.');
        }

        $weight = filter_var(
            $weight,
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 0,
                'max_range' => 10000
            ]]
        );

        if ($weight === false){
            throw new RuntimeException('Invalid spawn weight.');
        }

        $validated_weights[$monster_id] = $weight;
        $total_weight += $weight;
    }

    if ($total_weight <= 0){
        throw new RuntimeException('At least one monster must have a positive spawn weight.');
    }

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    // validate and lock the selected zone
    $sql = "SELECT id
            FROM zones
            WHERE id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $zone_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $zone = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$zone){
        throw new RuntimeException('Zone not found.');
    }

    // load valid monster IDs
    $sql = "SELECT id
            FROM monsters
            ORDER BY id";

    $result = mysqli_query($conn, $sql);

    $valid_monsters = [];

    while ($monster = mysqli_fetch_assoc($result)){
        $valid_monsters[(int)$monster['id']] = true;
    }

    // reject unknown monsters
    foreach ($validated_weights as $monster_id => $weight){
        if (!isset($valid_monsters[$monster_id])){
            throw new RuntimeException('Monster not found: ' . $monster_id);
        }
    }

    // reject incomplete spawn settings
    foreach ($valid_monsters as $monster_id => $value){
        if (!array_key_exists($monster_id, $validated_weights)){
            throw new RuntimeException('Incomplete spawn settings. Reload the page and try again.');
        }
    }

    // load existing spawn relationships
    $sql = "SELECT monster_id, spawn_weight
            FROM zone_monsters
            WHERE zone_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $zone_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $existing_weights = [];

    while ($row = mysqli_fetch_assoc($result)){
        $existing_weights[(int)$row['monster_id']] = (int)$row['spawn_weight'];
    }

    mysqli_stmt_close($stmt);

    // prepare insert statement
    $insert_sql = "INSERT INTO zone_monsters (
                       zone_id,
                       monster_id,
                       spawn_weight
                   )
                   VALUES (?, ?, ?)";

    $insert_stmt = mysqli_prepare($conn, $insert_sql);

    // prepare update statement
    $update_sql = "UPDATE zone_monsters
                   SET spawn_weight = ?
                   WHERE zone_id = ?
                   AND monster_id = ?";

    $update_stmt = mysqli_prepare($conn, $update_sql);

    // prepare delete statement
    $delete_sql = "DELETE FROM zone_monsters
                   WHERE zone_id = ?
                   AND monster_id = ?";

    $delete_stmt = mysqli_prepare($conn, $delete_sql);

    // save monster spawn relationships
    foreach ($validated_weights as $monster_id => $weight){
        $exists = isset($existing_weights[$monster_id]);

        if ($weight === 0){
            if ($exists){
                mysqli_stmt_execute($delete_stmt, [$zone_id, $monster_id]);
            }

            continue;
        }

        if (!$exists){
            mysqli_stmt_execute($insert_stmt, [$zone_id, $monster_id, $weight]);
        }
        else if ($existing_weights[$monster_id] !== $weight){
            mysqli_stmt_execute($update_stmt, [$weight, $zone_id, $monster_id]);
        }
    }

    mysqli_stmt_close($insert_stmt);
    mysqli_stmt_close($update_stmt);
    mysqli_stmt_close($delete_stmt);

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../zone_monsters.php?id=' . $zone_id . '&saved=1');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to save spawn settings.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Save Spawn Settings', 'zones', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <?php if ($zone_id > 0){ ?>

        <a href="../zone_monsters.php?id=<?php echo $zone_id; ?>">
            Back to Spawn Settings
        </a>

        |

    <?php } ?>

    <a href="../zones.php">Back to Zone Management</a>

<?php renderAdminFooter(); ?>
