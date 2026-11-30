<?php
/**
 * handles item purchases from npc shops.
 * validates shop access, item availability, purchase quantity,
 * and character gold before updating the inventory.
 * uses a transaction to keep gold and inventory changes consistent.
 */
require_once __DIR__ . '/../includes/db.php';

require_once __DIR__ . '/adventure_request.php';
require_once __DIR__ . '/../includes/npc.php';

$world_map_id = filter_input(INPUT_POST, 'world_map_id', FILTER_VALIDATE_INT);
$node_id = filter_input(INPUT_POST, 'node_id', FILTER_VALIDATE_INT);
$npc_id = filter_input(INPUT_POST, 'npc_id', FILTER_VALIDATE_INT);
$item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

// validate purchase parameters
if (!$world_map_id || $world_map_id < 1 ||
    !$node_id || $node_id < 1 ||
    !$npc_id || $npc_id < 1 ||
    !$item_id || $item_id < 1 ||
    !$quantity || $quantity < 1 || $quantity > 999){

    http_response_code(400);
    exit('Invalid purchase request.');
}

mysqli_begin_transaction($conn);

try {
    // lock the character before changing gold and inventory
    lockCharacter($conn, $character_id, $user_id);

    $character = getCharacter($conn, $character_id, $user_id);

    if (!$character){
        throw new DomainException('Character not found.');
    }

    // prevent purchases during active adventures
    $adventure = getAdventureState($conn, $character_id);

    if ($adventure && $adventure['status'] === 'active'){
        throw new DomainException('Stop your adventure before purchasing items.');
    }

    // validate the selected town
    $sql = "SELECT id
            FROM map_nodes
            WHERE id = ?
            AND world_map_id = ?
            AND node_type = 1";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $node_id, $world_map_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $node = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$node){
        throw new DomainException('Invalid town.');
    }

    // validate the selected npc
    $npc = getTownNPC($conn, $node_id, $npc_id);

    if (!$npc){
        throw new DomainException('NPC not found.');
    }

    $config = getNPCDialogue($npc['dialogue_id']);

    if (!$config || ($config['type'] ?? null) !== 'shop'){
        throw new DomainException('This NPC does not provide a shop.');
    }

    // retrieve the shop item and server-side price
    $items = getShopItems($conn, $config['shop_id']);
    $selected_item = null;

    foreach ($items as $item){
        if ($item['id'] == $item_id){
            $selected_item = $item;
            break;
        }
    }

    if (!$selected_item){
        throw new DomainException('Item is unavailable in this shop.');
    }

    // currently supports consumable purchases only
    if ((int)$selected_item['type_id'] !== 2){
        throw new DomainException('Unsupported item type.');
    }

    // calculate the total purchase cost
    $total_price = $selected_item['shop_price'] * $quantity;

    if ($character['gold'] < $total_price){
        throw new DomainException('Not enough gold.');
    }

    // deduct character gold
    $sql = "UPDATE characters
            SET gold = gold - ?
            WHERE id = ?
            AND user_id = ?
            AND gold >= ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $total_price, $character_id, $user_id, $total_price);
    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    // add purchased items to the inventory
    $sql = "INSERT INTO inventory_stacks (
                character_id,
                item_id,
                quantity
            )
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
                quantity = quantity + ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $character_id, $item_id, $quantity, $quantity);
    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    mysqli_close($conn);

    // return to the current shop
    $return_url = '../world_map.php?character_id=' . $character_id .
        '&world_map_id=' . $world_map_id .
        '&node_id=' . $node_id .
        '&npc_id=' . $npc_id .
        '&shop_tab=buy&purchased=1';

    header('Location: ' . $return_url);
    exit();

} catch (DomainException $e){
    mysqli_rollback($conn);

    http_response_code(400);
    echo htmlspecialchars($e->getMessage());

} catch (Throwable $e){
    mysqli_rollback($conn);

    error_log($e->getMessage());

    http_response_code(500);
    echo 'Unable to purchase item.';
}

mysqli_close($conn);