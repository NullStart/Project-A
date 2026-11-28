<?php
/**
 * displays the form for creating and editing monster definitions.
 * loads existing monster data and provides sprite upload options.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_monster_token'])){
    $_SESSION['admin_monster_token'] = bin2hex(random_bytes(32));
}

// default monster values
$monster = [
    'id' => '',
    'name' => '',
    'description' => '',
    'sprite' => null,
    'level' => 1,
    'max_hp' => 10,
    'max_mp' => 0,
    'attack' => 1,
    'defense' => 0,
    'speed' => 10,
    'crit_rate' => 0,
    'crit_damage' => 1.5,
    'exp_reward' => 1,
    'gold_min' => 0,
    'gold_max' => 0
];

$is_edit = isset($_GET['id']);

// load existing monster
if ($is_edit){
    $monster_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($monster_id === false || $monster_id <= 0){
        exit('Invalid monster ID.');
    }

    $sql = "SELECT *
            FROM monsters
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $monster_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $monster = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$monster){
        exit('Monster not found.');
    }
}

$title = $is_edit ? 'Edit Monster' : 'Create Monster';

// combat attribute definitions
$stats = [
    'max_hp' => ['Max HP', 1, '1'],
    'max_mp' => ['Max MP', 0, '1'],
    'attack' => ['Attack', 0, '1'],
    'defense' => ['Defense', 0, '1'],
    'speed' => ['Speed', 1, '1'],
    'crit_rate' => ['Crit Rate', 0, '0.00001'],
    'crit_damage' => ['Crit Damage', 1, '0.01']
];

// reward attribute definitions
$rewards = [
    'exp_reward' => 'EXP Reward',
    'gold_min' => 'Minimum Gold',
    'gold_max' => 'Maximum Gold'
];

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader($title, 'monsters', '../');
?>

    <form class="editor-form" action="actions/save_monster.php"
          method="POST"
          enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_monster_token']); ?>">

        <input type="hidden" name="mode"
               value="<?php echo $is_edit ? 'edit' : 'create'; ?>">

        <section class="editor-section">
    <h2>Basic Information</h2>
    <div class="form-grid">

        <p>
            <label>Monster ID:</label>

            <input type="number" name="id" min="1"
                   value="<?php echo $monster['id']; ?>"
                   <?php echo $is_edit ? 'readonly' : ''; ?>
                   required>
        </p>

        <p>
            <label>Name:</label>

            <input type="text" name="name" maxlength="100"
                   value="<?php echo htmlspecialchars($monster['name']); ?>"
                   required>
        </p>

        <p class="form-full">
    <label>Description:</label>
    <textarea name="description" rows="4" cols="50"
                      maxlength="255"><?php echo htmlspecialchars($monster['description'] ?? ''); ?></textarea>
        </p>

        <p>
            <label>Level:</label>

            <input type="number" name="level" min="1"
                   value="<?php echo $monster['level']; ?>"
                   required>
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Combat Attributes</h2>
    <div class="form-grid">

        <?php foreach ($stats as $column => $config){ ?>

            <p>
                <label><?php echo $config[0]; ?>:</label>

                <input type="number"
                       name="<?php echo $column; ?>"
                       min="<?php echo $config[1]; ?>"
                       step="<?php echo $config[2]; ?>"
                       value="<?php echo $monster[$column]; ?>"
                       <?php echo $column === 'crit_rate' ? 'max="1"' : ''; ?>
                       required>
            </p>

        <?php } ?>

        </div>
</section>

<section class="editor-section">
    <h2>Rewards</h2>
    <div class="form-grid">

        <?php foreach ($rewards as $column => $label){ ?>

            <p>
                <label><?php echo $label; ?>:</label>

                <input type="number"
                       name="<?php echo $column; ?>"
                       min="0"
                       value="<?php echo $monster[$column]; ?>"
                       required>
            </p>

        <?php } ?>

        </div>
</section>

<section class="editor-section">
    <h2>Monster Sprite</h2>
    <div class="form-grid">

        <p>
            <img src="../<?php echo htmlspecialchars(getAssetImage('monsters', $monster['sprite'])); ?>"
                 width="96" alt="Monster Sprite">
        </p>

        <p>
            Current Sprite:
            <?php echo htmlspecialchars($monster['sprite'] ?? 'None'); ?>
        </p>

        <p>
            <label>Upload PNG:</label>
            <input type="file" name="sprite" accept="image/png">
        </p>

        <p class="form-full form-help">Leave empty to keep the current sprite.</p>

        </div>
</section>

<div class="form-actions">

        <button type="submit">
            <?php echo $is_edit ? 'Save Changes' : 'Create Monster'; ?>
        </button>

        <a class="button button-secondary" href="monsters.php">Cancel</a>

    </div>
</form>

<?php renderAdminFooter(); ?>
