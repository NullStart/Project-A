<?php
/**
 * displays character inventory in a shared game dialog.
 * separates stackable items from equipment instances
 * and displays item icons, quantities, and enhancement levels.
 */

require_once __DIR__ . '/game_dialog.php';
require_once __DIR__ . '/../assets.php';
require_once __DIR__ . '/../inventory.php';

function renderInventoryDialog($conn, $character){
    $character_id = (int)$character['id'];

    // retrieve stackable items
$items = getInventoryItems($conn, $character_id);

    // retrieve equipment instances
    $sql = "SELECT i.name, i.icon, i.description,
                   e.enhancement_level, e.equipped_slot
            FROM items i, equipment_instances e
            WHERE i.id = e.item_id
            AND e.character_id = ?
            ORDER BY i.id";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $equipment = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    renderDialogStart('inventory-dialog', 'Inventory', 'inventory-dialog');
    ?>

    <p>
        Gold:
        <span id="inventory-player-gold">
            <?php echo $character['gold']; ?>
        </span>
    </p>
        <h3>Items</h3>
        <div id="inventory-items" class="inventory-grid">

            <?php if (empty($items)){ ?>
                <p class="inventory-empty">No items available.</p>
            <?php } else { ?>
                <?php foreach ($items as $item){ ?>
                    <div class="inventory-item"
                        title="<?php echo htmlspecialchars($item['description'] ?? ''); ?>">
                        <img src="<?php echo htmlspecialchars($item['image']); ?>"
                            alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <span class="inventory-item-name">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </span>
                        <span class="inventory-quantity">
                            x<?php echo $item['quantity']; ?>
                        </span>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>

        <hr>
    <h3>Equipment</h3>

    <?php if (empty($equipment)){ ?>

        <p class="inventory-empty">No equipment available.</p>

    <?php } else { ?>

        <div class="inventory-grid">
            <?php foreach ($equipment as $item){ ?>
                <div class="inventory-item"
                     title="<?php echo htmlspecialchars($item['description'] ?? ''); ?>">
                    <img src="<?php echo htmlspecialchars(getAssetImage('items', $item['icon'])); ?>"
                         alt="<?php echo htmlspecialchars($item['name']); ?>">

                    <span class="inventory-item-name">
                        <?php echo htmlspecialchars($item['name']); ?>
                    </span>

                    <span class="inventory-quantity">
                        +<?php echo $item['enhancement_level']; ?>
                    </span>
                    <?php if (!empty($item['equipped_slot'])){ ?>

                        <span class="inventory-equipped">Equipped</span>
                    <?php } ?>

                </div>

            <?php } ?>
</div>

    <?php } ?>

    <?php
    renderDialogEnd();
}