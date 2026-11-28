<?php
/**
 * displays item drop settings for a selected monster.
 * allows administrators to configure drop chances and quantity ranges.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_drop_token'])){
    $_SESSION['admin_drop_token'] = bin2hex(random_bytes(32));
}

// validate monster ID
$monster_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($monster_id === false || $monster_id <= 0){
    exit('Invalid monster ID.');
}

// load monster information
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

// load items and existing drop settings
$sql = "SELECT i.id,
               i.name,
               i.icon,
               i.type_id,
               COALESCE(md.drop_chance, 0) AS drop_chance,
               COALESCE(md.min_quantity, 1) AS min_quantity,
               COALESCE(md.max_quantity, 1) AS max_quantity
        FROM items i
        LEFT JOIN monster_drops md
            ON i.id = md.item_id
            AND md.monster_id = ?
        ORDER BY i.id";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $monster_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$items = [];
$drop_count = 0;

while ($item = mysqli_fetch_assoc($result)){
    $items[] = $item;

    if ($item['drop_chance'] > 0){
        $drop_count++;
    }
}

mysqli_stmt_close($stmt);

$types = [
    1 => 'Equipment',
    2 => 'Consumable',
    3 => 'Material'
];

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Manage Monster Drops', 'monsters', '../');
?>

    <p>
        <a href="monsters.php">Back to Monster Management</a>
        |
        <a href="edit_monster.php?id=<?php echo $monster_id; ?>">
            Edit Monster
        </a>
    </p>

    <h2><?php echo htmlspecialchars($monster['name']); ?></h2>

    <?php if (isset($_GET['saved']) && $_GET['saved'] === '1'){ ?>
        <p style="color: green;">
            Drop settings saved successfully.
        </p>
    <?php } ?>

    <p>
        <img src="../<?php echo htmlspecialchars(getAssetImage('monsters', $monster['sprite'])); ?>"
             width="96" alt="Monster Sprite">
    </p>

    <p>Monster ID: <?php echo $monster_id; ?></p>

    <p>Level: <?php echo $monster['level']; ?></p>

    <p>
        Drop Items:
        <span id="drop_count"><?php echo $drop_count; ?></span>
    </p>

    <p>Drop chances are calculated independently for each item.</p>

    <p>Set a drop chance to 0 to remove the item from the drop table.</p>

    <form action="actions/save_monster_drops.php" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_drop_token']); ?>">

        <input type="hidden" name="monster_id"
               value="<?php echo $monster_id; ?>">

        <div class="table-container">
<table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Icon</th>
                    <th>Item</th>
                    <th>Type</th>
                    <th>Drop Chance (%)</th>
                    <th>Min Quantity</th>
                    <th>Max Quantity</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($items as $item){ ?>

                <tr class="drop_row">

                    <td><?php echo $item['id']; ?></td>

                    <td>
                        <img src="../<?php echo htmlspecialchars(getAssetImage('items', $item['icon'])); ?>"
                             width="40" alt="Item Icon">
                    </td>

                    <td><?php echo htmlspecialchars($item['name']); ?></td>

                    <td>
                        <?php echo $types[$item['type_id']] ?? 'Unknown'; ?>
                    </td>

                    <td>
                        <input type="number"
                               name="drops[<?php echo $item['id']; ?>][chance]"
                               class="drop_chance"
                               min="0"
                               max="100"
                               step="0.001"
                               value="<?php echo number_format($item['drop_chance'] * 100, 3, '.', ''); ?>"
                               required>
                    </td>

                    <td>
                        <input type="number"
                               name="drops[<?php echo $item['id']; ?>][min]"
                               class="min_quantity"
                               min="1"
                               max="100"
                               step="1"
                               value="<?php echo $item['min_quantity']; ?>"
                               required>
                    </td>

                    <td>
                        <input type="number"
                               name="drops[<?php echo $item['id']; ?>][max]"
                               class="max_quantity"
                               min="1"
                               max="100"
                               step="1"
                               value="<?php echo $item['max_quantity']; ?>"
                               required>
                    </td>

                </tr>

            <?php } ?>

            </tbody>

        </table>
</div>

        <p id="drop_warning" style="color: red;" hidden>
            Please check the drop chances and quantity ranges.
        </p>

        <p>
            <button type="submit" id="save_button">
                Save Drop Settings
            </button>

            <a href="monsters.php">Cancel</a>
        </p>

    </form>

    <script src="js/monster_drops.js"></script>

<?php renderAdminFooter(); ?>
