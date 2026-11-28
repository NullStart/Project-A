<?php
/**
 * displays the form for creating and editing item definitions.
 * loads existing item data when an item ID is provided.
 */

 require_once __DIR__ . '/../includes/db.php';
 require_once __DIR__ . '/../includes/admin.php';
 require_once __DIR__ . '/../includes/assets.php';


requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_item_token'])){
    $_SESSION['admin_item_token'] = bin2hex(random_bytes(32));
}

// default item values
$item = [
    'id' => '',
    'name' => '',
    'description' => '',
    'icon' => null,
    'type_id' => 1,
    'required_level' => 1,
    'buy_price' => 0,
    'sell_price' => 0,
    'equip_slot' => 'weapon',
    'bonus_hp' => 0,
    'bonus_mp' => 0,
    'bonus_attack' => 0,
    'bonus_defense' => 0,
    'bonus_speed' => 0,
    'bonus_crit_rate' => 0,
    'bonus_crit_damage' => 0
];

$is_edit = isset($_GET['id']);

// load existing item
if ($is_edit){
    $item_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($item_id === false || $item_id <= 0){
        exit('Invalid item ID.');
    }

    $sql = "SELECT *
            FROM items
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $item_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $item = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$item){
        exit('Item not found.');
    }
}

$title = $is_edit ? 'Edit Item' : 'Create Item';

$types = [
    1 => 'Equipment',
    2 => 'Consumable',
    3 => 'Material'
];

$slots = [
    '' => 'None',
    'weapon' => 'Weapon',
    'armor' => 'Armor',
    'boots' => 'Boots',
    'ring' => 'Ring'
];

$stats = [
    'bonus_hp' => 'Bonus HP',
    'bonus_mp' => 'Bonus MP',
    'bonus_attack' => 'Bonus Attack',
    'bonus_defense' => 'Bonus Defense',
    'bonus_speed' => 'Bonus Speed',
    'bonus_crit_rate' => 'Bonus Crit Rate',
    'bonus_crit_damage' => 'Bonus Crit Damage'
];

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader($title, 'items', '../');
?>

    <form class="editor-form" action="actions/save_item.php"
          method="POST"
          enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_item_token']); ?>">

        <input type="hidden" name="mode"
               value="<?php echo $is_edit ? 'edit' : 'create'; ?>">

        <section class="editor-section">
    <h2>Basic Information</h2>
    <div class="form-grid">

        <p>
            <label>Item ID:</label>
            <input type="number" name="id" min="1"
                   value="<?php echo $item['id']; ?>"
                   <?php echo $is_edit ? 'readonly' : ''; ?>
                   required>
        </p>

        <p>
            <label>Name:</label>
            <input type="text" name="name" maxlength="100"
                   value="<?php echo htmlspecialchars($item['name']); ?>"
                   required>
        </p>

        <p class="form-full">
    <label>Description:</label>
    <textarea name="description" rows="4" cols="50"
                      maxlength="255"><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>
        </p>

        <p>
            <label>Item Type:</label>

            <?php if ($is_edit){ ?>
                <input type="hidden" name="type_id"
                    value="<?php echo $item['type_id']; ?>">
            <?php } ?>

            <select name="type_id" <?php echo $is_edit ? 'disabled' : ''; ?>>
                <?php foreach ($types as $id => $name){ ?>
                    <option value="<?php echo $id; ?>"
                        <?php echo (int)$item['type_id'] === $id ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>
                <?php } ?>
            </select>
        </p>

        <p>
            <label>Required Level:</label>
            <input type="number" name="required_level" min="1"
                   value="<?php echo $item['required_level']; ?>"
                   required>
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Price</h2>
    <div class="form-grid">

        <p>
            <label>Buy Price:</label>
            <input type="number" name="buy_price" min="0"
                   value="<?php echo $item['buy_price']; ?>"
                   required>
        </p>

        <p>
            <label>Sell Price:</label>
            <input type="number" name="sell_price" min="0"
                   value="<?php echo $item['sell_price']; ?>"
                   required>
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Equipment</h2>
    <div class="form-grid">

        <p>
            <label>Equipment Slot:</label>

            <?php if ($is_edit){ ?>
                <input type="hidden" name="equip_slot"
                    value="<?php echo htmlspecialchars($item['equip_slot'] ?? ''); ?>">
            <?php } ?>

            <select name="equip_slot" <?php echo $is_edit ? 'disabled' : ''; ?>>
                <?php foreach ($slots as $value => $name){ ?>
                    <option value="<?php echo $value; ?>"
                        <?php echo ($item['equip_slot'] ?? '') === $value ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>
                <?php } ?>
            </select>
        </p>

        </div>
</section>

<section class="editor-section">
    <h2>Stat Bonuses</h2>
    <div class="form-grid">

        <?php foreach ($stats as $column => $label){ ?>

            <p>
                <label><?php echo $label; ?>:</label>

                <input type="number"
                       name="<?php echo $column; ?>"
                       step="<?php echo $column === 'bonus_crit_rate' ? '0.00001' : ($column === 'bonus_crit_damage' ? '0.01' : '1'); ?>"
                       value="<?php echo $item[$column]; ?>"
                       required>
            </p>

        <?php } ?>

        </div>
</section>

<section class="editor-section">
    <h2>Item Icon</h2>
    <div class="form-grid">

        <p>
            <img src="../<?php echo htmlspecialchars(getAssetImage('items', $item['icon'])); ?>"
                 width="64" alt="Item Icon">
        </p>

        <p>
            Current Icon:
            <?php echo htmlspecialchars($item['icon'] ?? 'None'); ?>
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
            <?php echo $is_edit ? 'Save Changes' : 'Create Item'; ?>
        </button>

        <a class="button button-secondary" href="items.php">Cancel</a>

    </div>
</form>

<?php renderAdminFooter(); ?>
