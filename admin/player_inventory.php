<?php
/**
 * displays the inventory and equipment owned by a selected character.
 * allows administrators to inspect player items and access item granting.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_inventory_token'])){
    $_SESSION['admin_inventory_token'] = bin2hex(random_bytes(32));
}

// validate character ID
$character_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($character_id === false || $character_id <= 0){
    exit('Invalid character ID.');
}

// load character information
$sql = "SELECT c.*,
               u.username,
               cl.name AS class_name
        FROM characters c, users u, classes cl
        WHERE c.user_id = u.id
        AND c.class_id = cl.id
        AND c.id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $character_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$character = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$character){
    exit('Character not found.');
}

// load stackable inventory items
$sql = "SELECT i.id AS item_id,
               i.name,
               i.icon,
               i.type_id,
               s.quantity
        FROM inventory_stacks s, items i
        WHERE s.item_id = i.id
        AND s.character_id = ?
        ORDER BY i.id";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $character_id);
mysqli_stmt_execute($stmt);

$items = mysqli_stmt_get_result($stmt);

mysqli_stmt_close($stmt);

// load individual equipment instances
$sql = "SELECT e.id AS instance_id,
               e.item_id,
               i.name,
               i.icon,
               i.equip_slot,
               e.enhancement_level,
               e.equipped_slot
        FROM equipment_instances e, items i
        WHERE e.item_id = i.id
        AND e.character_id = ?
        ORDER BY i.id, e.id";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $character_id);
mysqli_stmt_execute($stmt);

$equipment = mysqli_stmt_get_result($stmt);

mysqli_stmt_close($stmt);

// load available items for item granting
$sql = "SELECT id, name, type_id
        FROM items
        ORDER BY type_id, id";

$available_items = mysqli_query($conn, $sql);

$types = [
    1 => 'Equipment',
    2 => 'Consumable',
    3 => 'Material'
];

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Player Inventory', 'players', '../');
?>

    <p>
        <a href="players.php">Back to Player Management</a>
    </p>

    <h2><?php echo htmlspecialchars($character['name']); ?></h2>
    <?php if (isset($_GET['granted']) && $_GET['granted'] === '1'){ ?>
        <p class="status-message">
            Items granted successfully.
        </p>
    <?php } ?>
    <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'){ ?>
        <p class="status-message">
            Inventory updated successfully.
        </p>
    <?php } ?>

    <p>
        Username:
        <?php echo htmlspecialchars($character['username']); ?>
    </p>

    <p>User ID: <?php echo $character['user_id']; ?></p>

    <p>Character ID: <?php echo $character_id; ?></p>

    <p>
        Class:
        <?php echo htmlspecialchars($character['class_name']); ?>
    </p>

    <p>Level: <?php echo $character['level']; ?></p>

    <p>EXP: <?php echo $character['exp']; ?></p>

    <p>Gold: <?php echo $character['gold']; ?></p>

    <p>HP: <?php echo $character['current_hp']; ?></p>

    <p>MP: <?php echo $character['current_mp']; ?></p>

    <hr>

    <h2>Character Management</h2>

    <?php if (isset($_GET['character_updated']) && $_GET['character_updated'] === '1'){ ?>

        <p class="status-message">
            Character updated successfully.
        </p>

    <?php } ?>

    <p>Stop the character's adventure before making changes.</p>

    <form action="actions/update_character.php" method="POST">

        <input type="hidden" name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['admin_inventory_token']); ?>">

        <input type="hidden" name="character_id"
            value="<?php echo $character_id; ?>">

        <p>
            <label>Operation:</label>

            <select name="action" required>
                <option value="set_gold">Set Gold</option>
                <option value="add_gold">Add Gold</option>
                <option value="remove_gold">Remove Gold</option>
                <option value="add_exp">Add EXP</option>
            </select>
        </p>

        <p>
            <label>Amount:</label>

            <input type="number" name="amount"
                min="0" max="2147483647"
                value="0" required>
        </p>

        <p>
            <label>Reason:</label>

            <input type="text" name="reason"
                maxlength="255" required>
        </p>

        <p>
            <label>
                <input type="checkbox" name="confirm" value="1" required>
                I confirm the character modification.
            </label>
        </p>

        <button type="submit">Update Character</button>

    </form>

    <h2>Stackable Items</h2>

    <p>
        Item Types: <?php echo mysqli_num_rows($items); ?>
    </p>

    <div class="table-container">
<table>

        <thead>
            <tr>
                <th>Item ID</th>
                <th>Icon</th>
                <th>Name</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($item = mysqli_fetch_assoc($items)){ ?>

            <tr>

                <td><?php echo $item['item_id']; ?></td>

                <td>
                    <img src="../<?php echo htmlspecialchars(getAssetImage('items', $item['icon'])); ?>"
                         width="40" alt="Item Icon">
                </td>

                <td>
                    <a href="edit_item.php?id=<?php echo $item['item_id']; ?>">
                        <?php echo htmlspecialchars($item['name']); ?>
                    </a>
                </td>

                <td>
                    <?php echo $types[$item['type_id']] ?? 'Unknown'; ?>
                </td>

                <td><?php echo $item['quantity']; ?></td>
                <td>
                    <form action="actions/update_inventory.php" method="POST">

                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['admin_inventory_token']); ?>">

                        <input type="hidden" name="character_id"
                            value="<?php echo $character_id; ?>">

                        <input type="hidden" name="item_id"
                            value="<?php echo $item['item_id']; ?>">

                        <input type="hidden" name="expected_quantity"
                            value="<?php echo $item['quantity']; ?>">

                        <input type="number" name="quantity"
                            min="0" max="2147483647"
                            value="<?php echo $item['quantity']; ?>"
                            required>

                        <label><input type="checkbox" name="confirm" value="1" required> Confirm</label>
                        <button type="submit">Update</button>

                    </form>
                </td>

            </tr>

        <?php } ?>

        <?php if (mysqli_num_rows($items) === 0){ ?>

            <tr>
                <td colspan="6">No stackable items.</td>
            </tr>

        <?php } ?>

        </tbody>
    </table>
</div>

    <hr>

    <h2>Equipment Instances</h2>

    <p>
        Total Equipment: <?php echo mysqli_num_rows($equipment); ?>
    </p>

    <div class="table-container">
<table>

        <thead>
            <tr>
                <th>Instance ID</th>
                <th>Item ID</th>
                <th>Icon</th>
                <th>Name</th>
                <th>Equipment Slot</th>
                <th>Enhancement</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($item = mysqli_fetch_assoc($equipment)){ ?>

            <tr>

                <td><?php echo $item['instance_id']; ?></td>

                <td><?php echo $item['item_id']; ?></td>

                <td>
                    <img src="../<?php echo htmlspecialchars(getAssetImage('items', $item['icon'])); ?>"
                         width="40" alt="Equipment Icon">
                </td>

                <td>
                    <a href="edit_item.php?id=<?php echo $item['item_id']; ?>">
                        <?php echo htmlspecialchars($item['name']); ?>
                    </a>
                </td>

                <td>
                    <?php echo htmlspecialchars($item['equip_slot'] ?? 'None'); ?>
                </td>

                <td>
                    +<?php echo $item['enhancement_level']; ?>
                </td>

                <td>

                    <?php if ($item['equipped_slot'] !== null){ ?>

                        <span class="status-message">
                            Equipped
                            (<?php echo htmlspecialchars($item['equipped_slot']); ?>)
                        </span>

                    <?php } else { ?>

                        Unequipped

                    <?php } ?>

                </td>

            </tr>

        <?php } ?>

        <?php if (mysqli_num_rows($equipment) === 0){ ?>

            <tr>
                <td colspan="7">No equipment instances.</td>
            </tr>

        <?php } ?>

        </tbody>
    </table>
</div>

    <hr>

    <h2>Grant Items</h2>

    <form action="actions/grant_item.php" method="POST">

        <input type="hidden" name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['admin_inventory_token']); ?>">

        <input type="hidden" name="character_id"
            value="<?php echo $character_id; ?>">
        <p>
            <label>Item:</label>
            <select name="item_id" required>
                <?php while ($item = mysqli_fetch_assoc($available_items)){ ?>
                    <option value="<?php echo $item['id']; ?>">
                        <?php echo $item['id']; ?>
                        -
                        <?php echo htmlspecialchars($item['name']); ?>
                        (<?php echo $types[$item['type_id']] ?? 'Unknown'; ?>)
                    </option>
                <?php } ?>
            </select>
        </p>
        <p>
            <label>Quantity:</label>
            <input type="number" name="quantity"
                min="1" max="1000" value="1" required>
        </p>
        <p>
            <label>
                <input type="checkbox" name="confirm" value="1" required>
                I confirm that these items will be granted to
                <?php echo htmlspecialchars($character['name']); ?>.
            </label>
        </p>

        <button type="submit">
            Grant Item
        </button>

    </form>
<?php renderAdminFooter(); ?>
