<?php
/**
 * renders npc dialogue and shop windows.
 * determines the window content using npc configuration
 * and provides a shared popup structure for npc interactions.
 */

require_once __DIR__ . '/../npc.php';
require_once __DIR__ . '/../assets.php';
require_once __DIR__ . '/../../simulation/controller.php';
/**
 * renders the selected npc interaction window.
 * supports normal dialogues, shops, and job advancement
 * using local npc configuration files.
 */
function renderNPCDialog($conn, $npc, $character, $close_url, $world_map_id, $node_id, $csrf_token){
    $config = getNPCDialogue($npc['dialogue_id']);

    if (!$config){
        return;
    }

    if ($config['type'] === 'dialogue'){
        renderDialogueWindow($npc, $config, $close_url);
    }
    elseif ($config['type'] === 'shop'){
        $shop = getShopConfig($config['shop_id']);

        if ($shop){
            renderShopWindow($conn, $npc, $shop, $character, $close_url, $world_map_id, $node_id, $csrf_token);
        }
    }
    elseif ($config['type'] === 'job_advancement'){
        renderJobAdvancementWindow($conn, $npc, $config, $character, $close_url, $world_map_id, $node_id, $csrf_token);
    }
}

// render a normal npc dialogue window
function renderDialogueWindow($npc, $config, $close_url){
    $start = $config['start'];
    $dialogue = $config['dialogues'][$start] ?? null;

    if (!$dialogue){
        return;
    }
    ?>

    <dialog id="npc-dialog" class="game-dialog">

        <div class="dialog-header">

            <h2><?php echo htmlspecialchars($npc['name']); ?></h2>

            <a href="<?php echo htmlspecialchars($close_url); ?>">Close</a>

        </div>

        <div class="dialog-content">

            <p><?php echo htmlspecialchars($dialogue['text']); ?></p>

        </div>

        <div class="dialog-options">

            <?php foreach ($dialogue['options'] ?? [] as $option){ ?>

                <?php if ($option['type'] === 'close'){ ?>

                    <a href="<?php echo htmlspecialchars($close_url); ?>">
                        <?php echo htmlspecialchars($option['text']); ?>
                    </a>

                <?php } ?>

            <?php } ?>

        </div>

    </dialog>

    <?php
}

/**
 * renders shop items and purchase controls.
 * uses the selected shop tab to display buying
 * or selling content inside the npc window.
 */
function renderShopWindow($conn, $npc, $shop, $character, $close_url, $world_map_id, $node_id, $csrf_token){
    $items = getShopItems($conn, $shop['id']);

    $tab = filter_input(INPUT_GET, 'shop_tab');

    if ($tab !== 'sell' || empty($shop['allow_sell'])){
        $tab = 'buy';
    }

    $shop_url = $close_url . '&npc_id=' . $npc['id'];
    ?>

    <dialog id="npc-dialog" class="game-dialog shop-dialog">

        <div class="dialog-header">

            <h2><?php echo htmlspecialchars($shop['name']); ?></h2>

            <a href="<?php echo htmlspecialchars($close_url); ?>">Close</a>

        </div>

        <div class="dialog-content">

            <p>Gold: <?php echo $character['gold']; ?></p>

            <?php if (filter_input(INPUT_GET, 'purchased', FILTER_VALIDATE_INT) === 1){ ?>

            <p class="shop-success">Purchase successful.</p>

            <?php } ?>

            <div class="shop-tabs">

                <a class="<?php echo $tab === 'buy' ? 'active-tab' : ''; ?>"
                   href="<?php echo htmlspecialchars($shop_url . '&shop_tab=buy'); ?>">
                    Buy
                </a>

                <?php if ($shop['allow_sell'] ?? false){ ?>

                    <a class="<?php echo $tab === 'sell' ? 'active-tab' : ''; ?>"
                       href="<?php echo htmlspecialchars($shop_url . '&shop_tab=sell'); ?>">
                        Sell
                    </a>

                <?php } ?>

            </div>

            <?php if ($tab === 'buy'){ ?>

                <?php if (empty($items)){ ?>

                    <p>No items available.</p>

                <?php } else { ?>

                    <table class="shop-table">

                        <thead>

                            <tr>
                                <th>Icon</th>
                                <th>Item</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($items as $item){ ?>

                                <?php $form_id = 'buy-item-' . $item['id']; ?>

                                <tr>

                                    <td>
                                        <img src="<?php echo htmlspecialchars(getAssetImage('items', $item['icon'])); ?>"
                                             alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    </td>

                                    <td>

                                        <strong>
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </strong>

                                        <p class="shop-item-description">
                                            <?php echo htmlspecialchars($item['description'] ?? ''); ?>
                                        </p>

                                    </td>

                                    <td>
                                        <?php echo $item['shop_price']; ?> G
                                    </td>

                                    <td>
                                        <input type="number"
                                            name="quantity"
                                            min="1"
                                            max="999"
                                            value="1"
                                            required
                                            form="<?php echo $form_id; ?>">
                                    </td>

                                    <td>

                                        <form id="<?php echo $form_id; ?>"
                                            method="POST"
                                            action="actions/buy_item.php">

                                            <input type="hidden" name="character_id"
                                                value="<?php echo $character['id']; ?>">

                                            <input type="hidden" name="world_map_id"
                                                value="<?php echo $world_map_id; ?>">

                                            <input type="hidden" name="node_id"
                                                value="<?php echo $node_id; ?>">

                                            <input type="hidden" name="npc_id"
                                                value="<?php echo $npc['id']; ?>">

                                            <input type="hidden" name="item_id"
                                                value="<?php echo $item['id']; ?>">

                                            <input type="hidden" name="csrf_token"
                                                value="<?php echo htmlspecialchars($csrf_token); ?>">

                                            <button type="submit"
                                                <?php if ($character['gold'] < $item['shop_price']){ echo 'disabled'; } ?>>
                                                Buy
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                <?php } ?>

            <?php } else { ?>

                <p>Selling is not implemented yet.</p>

            <?php } ?>

        </div>

    </dialog>

    <?php
}

/**
 * renders the job advancement window.
 * checks character level, current class, and adventure status
 * before displaying the available class options.
 */
function renderJobAdvancementWindow($conn, $npc, $config, $character, $close_url, $world_map_id, $node_id, $csrf_token){
    $required_level = (int)$config['required_level'];
    $required_class_id = (int)$config['required_class_id'];
    $messages = $config['messages'];

    $adventure = getAdventureState($conn, $character['id']);
    $status = $adventure['status'] ?? 'idle';

    $classes = [];

    // retrieve available advancement classes
    $sql = "SELECT *
            FROM classes
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    foreach ($config['classes'] as $class_id){
        mysqli_stmt_bind_param($stmt, "i", $class_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $class = mysqli_fetch_assoc($result);

        if ($class){
            $classes[] = $class;
        }

        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);

    ?>

    <dialog id="npc-dialog" class="game-dialog job-dialog">

        <div class="dialog-header">

            <h2><?php echo htmlspecialchars($npc['name']); ?></h2>

            <a href="<?php echo htmlspecialchars($close_url); ?>">Close</a>

        </div>

        <div class="dialog-content">

            <p><?php echo htmlspecialchars($messages['greeting']); ?></p>

            <?php if ((int)$character['class_id'] !== $required_class_id){ ?>

                <?php if (filter_input(INPUT_GET, 'advanced', FILTER_VALIDATE_INT) === 1){ ?>

                    <p class="job-success">
                        <?php echo htmlspecialchars($messages['success']); ?>
                    </p>

                    <p>
                        Current Class:
                        <?php echo htmlspecialchars($character['class_name']); ?>
                    </p>

                <?php } else { ?>

                    <p><?php echo htmlspecialchars($messages['already_advanced']); ?></p>

                <?php } ?>

            <?php } elseif ($character['level'] < $required_level){ ?>

                <p><?php echo htmlspecialchars($messages['level_too_low']); ?></p>

                <p>Required Level: <?php echo $required_level; ?></p>

            <?php } elseif ($status === 'active'){ ?>

                <p>Stop your adventure before advancing your class.</p>

            <?php } elseif (empty($classes)){ ?>

                <p>No classes available.</p>

            <?php } else { ?>

                <p><?php echo htmlspecialchars($messages['available']); ?></p>

                <form method="POST" action="actions/job_advancement.php">

                    <input type="hidden" name="character_id"
                           value="<?php echo $character['id']; ?>">

                    <input type="hidden" name="world_map_id"
                           value="<?php echo $world_map_id; ?>">

                    <input type="hidden" name="node_id"
                           value="<?php echo $node_id; ?>">

                    <input type="hidden" name="npc_id"
                           value="<?php echo $npc['id']; ?>">

                    <input type="hidden" name="csrf_token"
                           value="<?php echo htmlspecialchars($csrf_token); ?>">

                    <div class="job-options">

                        <?php foreach ($classes as $class){ ?>

                            <label class="job-option">

                                <input type="radio"
                                       name="class_id"
                                       value="<?php echo $class['id']; ?>"
                                       required>

                                <div>

                                    <strong>
                                        <?php echo htmlspecialchars($class['name']); ?>
                                    </strong>

                                    <p>
                                        <?php echo htmlspecialchars($class['description'] ?? ''); ?>
                                    </p>

                                </div>

                            </label>

                        <?php } ?>

                    </div>

                    <p class="job-warning">
                        Job advancement cannot be reversed.
                    </p>

                    <div class="dialog-actions">

                        <button type="submit">
                            Job Advancement
                        </button>

                    </div>

                </form>

            <?php } ?>

        </div>

    </dialog>

    <?php
}