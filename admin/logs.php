<?php
/**
 * displays recorded administrator operations.
 * supports filtering by administrator ID and operation type.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

// read search filters
$action = $_GET['action'] ?? '';

if (!is_string($action)){
    $action = '';
}

$admin_id = filter_var(
    $_GET['admin_id'] ?? '0',
    FILTER_VALIDATE_INT
);

if ($admin_id === false || $admin_id < 0){
    $admin_id = 0;
}

// load recorded operation types
$sql = "SELECT DISTINCT action
        FROM admin_logs
        ORDER BY action";

$actions = mysqli_query($conn, $sql);

// load administrator operation history
$sql = "SELECT l.*, u.username
        FROM admin_logs l
        LEFT JOIN users u ON l.admin_id = u.id
        WHERE (? = '' OR l.action = ?)
        AND (? = 0 OR l.admin_id = ?)
        ORDER BY l.id DESC
        LIMIT 200";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt, "ssii",
    $action,
    $action,
    $admin_id,
    $admin_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

mysqli_stmt_close($stmt);

function formatLogData($data){
    if ($data === null){
        return 'None';
    }

    return json_encode(
        json_decode($data, true),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );
}

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Administrator Logs', 'logs', '../');
?>

    <p>
        <a href="index.php">Back to Admin Panel</a>
    </p>

    <form action="logs.php" method="GET">

        <label>Admin ID:</label>

        <input type="number" name="admin_id"
               min="0"
               value="<?php echo $admin_id; ?>">

        <label>Operation:</label>

        <select name="action">

            <option value="">All Operations</option>

            <?php while ($row = mysqli_fetch_assoc($actions)){ ?>

                <option value="<?php echo htmlspecialchars($row['action']); ?>"
                    <?php echo $action === $row['action'] ? 'selected' : ''; ?>>

                    <?php echo htmlspecialchars($row['action']); ?>

                </option>

            <?php } ?>

        </select>

        <button type="submit">Search</button>

        <a href="logs.php">Reset</a>

    </form>

    <p>Showing up to 200 matching records. All times are UTC.</p>

    <div class="table-container">
<table>

        <thead>
            <tr>
                <th>ID</th>
                <th>Time</th>
                <th>Administrator</th>
                <th>Action</th>
                <th>Target</th>
                <th>Reason</th>
                <th>Changes</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($log = mysqli_fetch_assoc($result)){ ?>

            <tr>
                <td><?php echo $log['id']; ?></td>

                <td><?php echo htmlspecialchars($log['created_at']); ?></td>

                <td>
                    <?php echo htmlspecialchars($log['username'] ?? 'Unknown'); ?>
                    (<?php echo $log['admin_id']; ?>)
                </td>

                <td><?php echo htmlspecialchars($log['action']); ?></td>

                <td>
                    <?php echo htmlspecialchars($log['target_type']); ?>
                    #<?php echo $log['target_id'] ?? '-'; ?>
                </td>

                <td><?php echo htmlspecialchars($log['reason'] ?? ''); ?></td>

                <td>
                    <details>

                        <summary>View Changes</summary>

                        <strong>Previous Data</strong>

                        <pre><?php echo htmlspecialchars(formatLogData($log['old_data'])); ?></pre>

                        <strong>Updated Data</strong>

                        <pre><?php echo htmlspecialchars(formatLogData($log['new_data'])); ?></pre>

                    </details>
                </td>
            </tr>

        <?php } ?>

        <?php if (mysqli_num_rows($result) === 0){ ?>

            <tr>
                <td colspan="7">No operation records found.</td>
            </tr>

        <?php } ?>

        </tbody>

    </table>
</div>

<?php renderAdminFooter(); ?>
