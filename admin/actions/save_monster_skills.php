<?php
/**
 * handles skill assignment updates for a selected monster.
 * validates skill weights and saves all monster skill relationships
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
$session_token = $_SESSION['admin_monster_skill_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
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

    // validate submitted skill weights
    $weights = $_POST['weights'] ?? [];

    if (!is_array($weights) || empty($weights)){
        throw new RuntimeException('Invalid monster skill settings.');
    }

    $validated_weights = [];

    foreach ($weights as $skill_id => $weight){
        $skill_id = filter_var($skill_id, FILTER_VALIDATE_INT);

        if ($skill_id === false || $skill_id <= 0){
            throw new RuntimeException('Invalid skill ID.');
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
            throw new RuntimeException('Invalid skill weight.');
        }

        $validated_weights[$skill_id] = $weight;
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

    // load valid skill IDs
    $sql = "SELECT id
            FROM skills
            ORDER BY id";

    $result = mysqli_query($conn, $sql);

    $valid_skills = [];

    while ($skill = mysqli_fetch_assoc($result)){
        $valid_skills[(int)$skill['id']] = true;
    }

    // reject unknown skills
    foreach ($validated_weights as $skill_id => $weight){
        if (!isset($valid_skills[$skill_id])){
            throw new RuntimeException('Skill not found: ' . $skill_id);
        }
    }

    // reject incomplete skill settings
    foreach ($valid_skills as $skill_id => $value){
        if (!array_key_exists($skill_id, $validated_weights)){
            throw new RuntimeException('Incomplete monster skill settings. Reload the page and try again.');
        }
    }

    // load existing monster skill relationships
    $sql = "SELECT skill_id, use_weight
            FROM monster_skills
            WHERE monster_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $monster_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $existing_weights = [];

    while ($row = mysqli_fetch_assoc($result)){
        $existing_weights[(int)$row['skill_id']] = (int)$row['use_weight'];
    }

    mysqli_stmt_close($stmt);

    // prepare insert statement
    $insert_sql = "INSERT INTO monster_skills (
                       monster_id,
                       skill_id,
                       use_weight
                   )
                   VALUES (?, ?, ?)";

    $insert_stmt = mysqli_prepare($conn, $insert_sql);

    // prepare update statement
    $update_sql = "UPDATE monster_skills
                   SET use_weight = ?
                   WHERE monster_id = ?
                   AND skill_id = ?";

    $update_stmt = mysqli_prepare($conn, $update_sql);

    // prepare delete statement
    $delete_sql = "DELETE FROM monster_skills
                   WHERE monster_id = ?
                   AND skill_id = ?";

    $delete_stmt = mysqli_prepare($conn, $delete_sql);

    // save monster skill relationships
    foreach ($validated_weights as $skill_id => $weight){
        $exists = isset($existing_weights[$skill_id]);

        // remove unassigned skills
        if ($weight === 0){
            if ($exists){
                mysqli_stmt_execute($delete_stmt, [$monster_id, $skill_id]);
            }

            continue;
        }

        // create new skill assignments
        if (!$exists){
            mysqli_stmt_execute($insert_stmt, [$monster_id, $skill_id, $weight]);
        }

        // update modified skill weights
        else if ($existing_weights[$skill_id] !== $weight){
            mysqli_stmt_execute($update_stmt, [$weight, $monster_id, $skill_id]);
        }
    }

    mysqli_stmt_close($insert_stmt);
    mysqli_stmt_close($update_stmt);
    mysqli_stmt_close($delete_stmt);

    mysqli_commit($conn);
    $transaction_started = false;

    header('Location: ../monster_skills.php?id=' . $monster_id . '&saved=1');
    exit();
}
catch (Throwable $e){
    if ($transaction_started){
        mysqli_rollback($conn);
    }

    error_log($e->getMessage());

    $error = $e instanceof mysqli_sql_exception
        ? 'Unable to save monster skill settings.'
        : $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Unable to Save Monster Skills', 'monsters', '../../');
?>

    <p><?php echo htmlspecialchars($error); ?></p>

    <?php if ($monster_id > 0){ ?>

        <a href="../monster_skills.php?id=<?php echo $monster_id; ?>">
            Back to Monster Skills
        </a>

        |

    <?php } ?>

    <a href="../monsters.php">Back to Monster Management</a>

<?php renderAdminFooter(); ?>
