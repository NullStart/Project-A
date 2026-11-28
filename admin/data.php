<?php
/**
 * provides access to game data synchronization tools.
 * allows administrators to export and refresh game definitions.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_data_token'])){
    $_SESSION['admin_data_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Data Management', 'data', '../');
?>

    <h2>Export Game Data</h2>

    <p>Export current game definitions from the database to CSV files.</p>

    <p>Existing CSV files will be replaced and seed.sql will be regenerated.</p>

    <form action="actions/export_data.php" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_data_token']); ?>">

        <button type="submit">Export Data</button>
    </form>

    <hr>

    <h2>Refresh Database</h2>

    <p>
    Refresh game data from the CSV files.
    Existing game definitions will be inserted or updated.
    Outdated relationship records will be removed.
    Player data will not be modified.
    </p>

    <form action="actions/refresh_data.php" method="POST">
        <input type="hidden" name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['admin_data_token']); ?>">

        <label>
            <input type="checkbox" name="confirm" value="1" required>
            I understand that game data will be updated and
            relationship records missing from the CSV files
            will be deleted.
        </label>

        <br><br>

        <button type="submit">Refresh Database</button>
    </form>

    <hr>

    <a href="index.php">Back to Admin Panel</a>

<?php renderAdminFooter(); ?>
