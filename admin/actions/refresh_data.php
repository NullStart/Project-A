<?php
/**
 * processes database refresh requests from administrators.
 * synchronizes CSV game data and displays the operation results.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/admin.php';
require_once __DIR__ . '/../../includes/data_sync.php';

requireLogin($conn, '../../login.html');
requireAdmin($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    http_response_code(405);
    exit('Invalid request method.');
}

// validate csrf token
$token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['admin_data_token'] ?? '';

if (!is_string($token) || empty($session_token) || !hash_equals($session_token, $token)){
    http_response_code(403);
    exit('Invalid request token.');
}

// confirm database refresh
if (($_POST['confirm'] ?? '') !== '1'){
    http_response_code(400);
    exit('Database refresh was not confirmed.');
}

$error = null;
$counts = [];

try {
    $counts = refreshGameData($conn);
}
catch (Throwable $e){
    error_log($e->getMessage());

    $error = $e->getMessage();
}

require_once __DIR__ . '/../../includes/admin_layout.php';
renderAdminHeader('Refresh Database', 'data', '../../');
?>

    <?php if ($error !== null){ ?>

        <p>Unable to refresh game data.</p>

        <p>No database changes were committed.</p>

        <p><?php echo htmlspecialchars($error); ?></p>

    <?php } else { ?>

        <p>Database refreshed successfully.</p>

        <div class="table-container">
<table>
            <tr>
                 <th>Table</th>
                <th>Inserted</th>
                <th>Updated</th>
                <th>Unchanged</th>
                <th>Deleted</th>
            </tr>

            <?php foreach ($counts as $table => $count){ ?>
                <tr>
                    <td><?php echo htmlspecialchars($table); ?></td>
                    <td><?php echo $count['inserted']; ?></td>
                    <td><?php echo $count['updated']; ?></td>
                    <td><?php echo $count['unchanged']; ?></td>
                    <td><?php echo $count['deleted']; ?></td>
                </tr>
            <?php } ?>

        </table>
</div>

    <?php } ?>

    <p><a href="../data.php">Back to Data Management</a></p>

<?php renderAdminFooter(); ?>
