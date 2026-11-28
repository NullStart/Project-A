<?php
/**
 * displays the form for creating and editing zone definitions.
 * loads existing zone data and provides map image upload options.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_zone_token'])){
    $_SESSION['admin_zone_token'] = bin2hex(random_bytes(32));
}

// default zone values
$zone = [
    'id' => '',
    'name' => '',
    'description' => '',
    'sprite' => null,
    'required_level' => 1,
    'min_monsters' => 1,
    'max_monsters' => 3,
    'encounter_interval' => 2.00
];

$is_edit = isset($_GET['id']);

// load existing zone
if ($is_edit){
    $zone_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($zone_id === false || $zone_id <= 0){
        exit('Invalid zone ID.');
    }

    $sql = "SELECT *
            FROM zones
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $zone_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $zone = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$zone){
        exit('Zone not found.');
    }
}

$title = $is_edit ? 'Edit Zone' : 'Create Zone';

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader($title, 'zones', '../');
?>

    <form class="editor-form" action="actions/save_zone.php"
          method="POST"
          enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_zone_token']); ?>">

        <input type="hidden" name="mode"
               value="<?php echo $is_edit ? 'edit' : 'create'; ?>">

        <section class="editor-section">
    <h2>Basic Information</h2>
    <div class="form-grid">

        <p>
            <label>Zone ID:</label>

            <input type="number" name="id" min="1"
                   value="<?php echo $zone['id']; ?>"
                   <?php echo $is_edit ? 'readonly' : ''; ?>
                   required>
        </p>

        <p>
            <label>Name:</label>

            <input type="text" name="name" maxlength="100"
                   value="<?php echo htmlspecialchars($zone['name']); ?>"
                   required>
        </p>

        <p class="form-full">
    <label>Description:</label>
    <textarea name="description" rows="4" cols="50"
                      maxlength="255"><?php echo htmlspecialchars($zone['description'] ?? ''); ?></textarea>
        </p>

        <p>
            <label>Required Level:</label>

            <input type="number" name="required_level" min="1"
                   value="<?php echo $zone['required_level']; ?>"
                   required>
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Encounter Settings</h2>
    <div class="form-grid">

        <p>
            <label>Minimum Monsters:</label>

            <input type="number" name="min_monsters" min="1" max="10"
                   value="<?php echo $zone['min_monsters']; ?>"
                   required>
        </p>

        <p>
            <label>Maximum Monsters:</label>

            <input type="number" name="max_monsters" min="1" max="10"
                   value="<?php echo $zone['max_monsters']; ?>"
                   required>
        </p>

        <p>
            <label>Encounter Interval:</label>

            <input type="number" name="encounter_interval"
                   min="0.01" step="0.01"
                   value="<?php echo $zone['encounter_interval']; ?>"
                   required>

            seconds
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Zone Image</h2>
    <div class="form-grid">

        <p>
            <img src="../<?php echo htmlspecialchars(getAssetImage('zones', $zone['sprite'])); ?>"
                 width="240" alt="Zone Image">
        </p>

        <p>
            Current Image:
            <?php echo htmlspecialchars($zone['sprite'] ?? 'None'); ?>
        </p>

        <p>
            <label>Upload PNG:</label>
            <input type="file" name="sprite" accept="image/png">
        </p>

        <p class="form-full form-help">Leave empty to keep the current image.</p>

        </div>
</section>

<div class="form-actions">

        <button type="submit">
            <?php echo $is_edit ? 'Save Changes' : 'Create Zone'; ?>
        </button>

        <a class="button button-secondary" href="zones.php">Cancel</a>

        <?php if ($is_edit){ ?>
            |
            <a href="zone_monsters.php?id=<?php echo $zone['id']; ?>">
                Manage Monsters
            </a>
        <?php } ?>

    </div>
</form>

<?php renderAdminFooter(); ?>
