<?php
/**
 * displays the form for creating and editing skill definitions.
 * loads existing skill data and provides options for skill effects,
 * combat settings, and icon uploads.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_skill_token'])){
    $_SESSION['admin_skill_token'] = bin2hex(random_bytes(32));
}

// default skill values
$skill = [
    'id' => '',
    'name' => '',
    'description' => '',
    'icon' => null,
    'effect_type' => 'damage',
    'target_type' => 'enemy',
    'power' => 1.0000,
    'power_growth' => 0.0000,
    'max_level' => 20,
    
    'cooldown' => 5.00,
    'cast_time' => 0.00,
    'mp_cost' => 0
];

$is_edit = isset($_GET['id']);

// load existing skill
if ($is_edit){
    $skill_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($skill_id === false || $skill_id <= 0){
        exit('Invalid skill ID.');
    }

    $sql = "SELECT *
            FROM skills
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $skill_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $skill = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$skill){
        exit('Skill not found.');
    }
}

$title = $is_edit ? 'Edit Skill' : 'Create Skill';

// supported skill effects
$effect_types = [
    'damage' => 'Damage',
    'heal' => 'Heal',
    'restore_mp' => 'Restore MP'
];

// supported skill targets
$target_types = [
    'enemy' => 'Single Enemy',
    'all_enemies' => 'All Enemies',
    'self' => 'Self'
];

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader($title, 'skills', '../');
?>

    <form class="editor-form" action="actions/save_skill.php"
          method="POST"
          enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_skill_token']); ?>">

        <input type="hidden" name="mode"
               value="<?php echo $is_edit ? 'edit' : 'create'; ?>">

        <section class="editor-section">
    <h2>Basic Information</h2>
    <div class="form-grid">

        <p>
            <label>Skill ID:</label>

            <input type="number" name="id" min="1"
                   value="<?php echo $skill['id']; ?>"
                   <?php echo $is_edit ? 'readonly' : ''; ?>
                   required>
        </p>

        <p>
            <label>Name:</label>

            <input type="text" name="name" maxlength="100"
                   value="<?php echo htmlspecialchars($skill['name']); ?>"
                   required>
        </p>

        <p class="form-full">
    <label>Description:</label>
    <textarea name="description" rows="4" cols="50"
                      maxlength="255"><?php echo htmlspecialchars($skill['description'] ?? ''); ?></textarea>
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Skill Effect</h2>
    <div class="form-grid">

        <p>
            <label>Effect Type:</label>

            <select name="effect_type">

                <?php foreach ($effect_types as $value => $name){ ?>

                    <option value="<?php echo $value; ?>"
                        <?php echo $skill['effect_type'] === $value ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>

                <?php } ?>

            </select>
        </p>

        <p>
            <label>Target Type:</label>

            <select name="target_type">

                <?php foreach ($target_types as $value => $name){ ?>

                    <option value="<?php echo $value; ?>"
                        <?php echo $skill['target_type'] === $value ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>

                <?php } ?>

            </select>
        </p>

        <p>
             <label>Power:</label>

            <input type="number" name="power"
                min="0.0001" max="9999.9999" step="0.0001"
                value="<?php echo $skill['power']; ?>"
                required>

            multiplier
        </p>

            <p>
                <label>Power Growth:</label>

                <input type="number" name="power_growth"
                    min="0" max="9999.9999" step="0.0001"
                    value="<?php echo $skill['power_growth']; ?>"
                    required>

                multiplier per level
            </p>

            <p>
                <label>Max Skill Level:</label>

                <input type="number" name="max_level"
                    min="1" max="2147483647"
                    value="<?php echo $skill['max_level']; ?>"
                    required>
            </p>

            <p class="form-full form-help">Example: 1.5 = 150%, 0.25 = 25%.</p>

        </div>
</section>

<section class="editor-section">
    <h2>Combat Settings</h2>
    <div class="form-grid">

        <p>
            <label>Cooldown:</label>

            <input type="number" name="cooldown"
                   min="0" max="9999.99" step="0.01"
                   value="<?php echo $skill['cooldown']; ?>"
                   required>

            seconds
        </p>

        <p>
            <label>Cast Time:</label>

            <input type="number" name="cast_time"
                   min="0" max="9999.99" step="0.01"
                   value="<?php echo $skill['cast_time']; ?>"
                   required>

            seconds
        </p>

        <p>
            <label>MP Cost:</label>

            <input type="number" name="mp_cost"
                   min="0" max="2147483647"
                   value="<?php echo $skill['mp_cost']; ?>"
                   required>
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Skill Icon</h2>
    <div class="form-grid">

        <p>
            <img src="../<?php echo htmlspecialchars(getAssetImage('skills', $skill['icon'])); ?>"
                 width="64" alt="Skill Icon">
        </p>

        <p>
            Current Icon:
            <?php echo htmlspecialchars($skill['icon'] ?? 'None'); ?>
        </p>

        <p>
            <label>Upload PNG:</label>
            <input type="file" name="icon" accept="image/png">
        </p>

        <p class="form-full form-help">Leave empty to keep the current icon.</p>

        </div>
</section>

<div class="form-actions">

        <button type="submit">
            <?php echo $is_edit ? 'Save Changes' : 'Create Skill'; ?>
        </button>

        <a class="button button-secondary" href="skills.php">Cancel</a>

    </div>
</form>

<?php renderAdminFooter(); ?>
