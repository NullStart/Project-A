<?php
/**
 * displays world maps and clickable location nodes.
 * shows the selected town or hunting field beside the map.
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/character.php';
require_once __DIR__ . '/includes/world_map.php';
require_once __DIR__ . '/includes/assets.php';

require_once __DIR__ . '/includes/npc.php';
require_once __DIR__ . '/includes/ui/npc_dialog.php';

require_once __DIR__ . '/includes/ui/game_header.php';
require_once __DIR__ . '/includes/ui/game_dialog.php';
require_once __DIR__ . '/includes/ui/character_dialog.php';
require_once __DIR__ . '/includes/ui/settings_dialog.php';
require_once __DIR__ . '/includes/ui/inventory_dialog.php';
require_once __DIR__ . '/includes/ui/skills_dialog.php';
require_once __DIR__ . '/includes/ui/player_status.php';

requireLogin($conn);
$user_id = getUserId();
if (empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$character_id = filter_input(INPUT_GET, 'character_id', FILTER_VALIDATE_INT);
$world_map_id = filter_input(INPUT_GET, 'world_map_id', FILTER_VALIDATE_INT) ?? 1;


if (!$character_id || $character_id < 1){
    header('Location: character.php');
    exit();
}

$character = getCharacter($conn, $character_id, $user_id);
if (!$character){
    header('Location: character.php');
    exit();
}

$world_maps = getWorldMaps($conn);
$world_map = getWorldMap($conn, $world_map_id);
if (!$world_map){
    http_response_code(404);
    exit('World map not found.');
}

$nodes = getMapNodes($conn, $world_map_id);
$map_image = getWorldMapImage($world_map);
$node_id = filter_input(INPUT_GET, 'node_id', FILTER_VALIDATE_INT);
$selected_node = null;
$selected_zone = null;
$monsters = [];
$npcs = [];

$selected_npc = null;
$npc_id = filter_input(INPUT_GET, 'npc_id', FILTER_VALIDATE_INT);

// retrieve selected location
if ($node_id && $node_id > 0){
    $selected_node = getMapNode($conn, $node_id);
    if ($selected_node && $selected_node['world_map_id'] != $world_map_id){
        $selected_node = null;
    }
}

// retrieve npcs in the selected town
if ($selected_node && $selected_node['node_type'] == 1){
    $npcs = getTownNPCs($conn, $selected_node['id']);

    if ($npc_id && $npc_id > 0){
        $selected_npc = getTownNPC(
            $conn, $selected_node['id'], $npc_id
        );
    }
}

// retrieve hunting field and monster information
if ($selected_node && $selected_node['node_type'] == 2){
    $zone_id = (int)$selected_node['zone_id'];
    $sql = "SELECT * FROM zones WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $zone_id);
    mysqli_stmt_execute($stmt);
    $selected_zone = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $sql = "SELECT m.*, zm.spawn_weight
            FROM monsters m
            JOIN zone_monsters zm ON m.id = zm.monster_id
            WHERE zm.zone_id = ?
            AND zm.spawn_weight > 0
            ORDER BY m.level, m.id";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $zone_id);
    mysqli_stmt_execute($stmt);
    $monsters = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
}

$is_field = $selected_node && $selected_node['node_type'] == 2 && $selected_zone;
$can_enter = $is_field && !empty($monsters);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>World Map - Idle Adventure</title>  
    <link rel="stylesheet" href="css/game.css">
    <link rel="stylesheet" href="css/world_map.css">
    <link rel="stylesheet" href="css/settings.css">
    
</head>
<body>
    <?php renderGameHeader($character, 'world_map'); ?>

<div class="map-header">

    <div class="map-information">

        <h2><?php echo htmlspecialchars($world_map['name']); ?></h2>

        <p>
            <?php echo htmlspecialchars($world_map['description'] ?? ''); ?>
        </p>

        <div class="map-legend">

            <span class="legend-dot town-node"></span>
            Town

            <span class="legend-dot field-node"></span>
            Hunting Field

        </div>

    </div>

    <div class="map-character-status">
        <?php renderPlayerStatus($conn, $character); ?>
        <form method="GET" action="world_map.php">
            <input type="hidden" name="character_id" value="<?php echo $character_id; ?>">
            <label for="world-map">World Map:</label>
            <select name="world_map_id" id="world-map">
                <?php foreach ($world_maps as $map){ ?>
                    <option value="<?php echo $map['id']; ?>"
                        <?php if ($map['id'] == $world_map_id){ echo 'selected'; } ?>>
                        <?php echo htmlspecialchars($map['name']); ?>
                    </option>
                <?php } ?>
            </select>
            <button type="submit">View Map</button>
        </form>
    </div>
</div>

    <div class="world-map-layout">
        <div class="world-map-container">
            <img class="world-map-image" src="<?php echo htmlspecialchars($map_image); ?>" alt="<?php echo htmlspecialchars($world_map['name']); ?>">
            <?php foreach ($nodes as $node){ ?>
                <?php
                $node_class = (int)$node['node_type'] === 1 ? 'town-node' : 'field-node';
                if ($selected_node && $selected_node['id'] == $node['id']){
                    $node_class .= ' selected-node';
                }
                $url = 'world_map.php?character_id=' . $character_id .
                    '&world_map_id=' . $world_map_id . '&node_id=' . $node['id'];
                ?>
                <a class="map-node <?php echo $node_class; ?>"
                   href="<?php echo htmlspecialchars($url); ?>"
                   style="left: <?php echo (float)$node['pos_x']; ?>%; top: <?php echo (float)$node['pos_y']; ?>%;"
                   title="<?php echo htmlspecialchars($node['name']); ?>"
                   aria-label="<?php echo htmlspecialchars($node['name']); ?>">
                    <span class="map-tooltip"><?php echo htmlspecialchars($node['name']); ?></span>
                </a>
            <?php } ?>
        </div>

        <div class="location-column">
            <aside class="location-panel">
                <?php if (!$selected_node){ ?>
                    <h2>Location</h2>
                    <p>Select a location on the world map.</p>
                <?php } else { ?>
                    <h2><?php echo htmlspecialchars($selected_node['name']); ?></h2>
                    <p><?php echo htmlspecialchars($selected_node['description'] ?? ''); ?></p>
                    <?php if ($is_field){ ?>
                        <p>Type: Hunting Field</p>
                        <p>Recommended Level: <?php echo $selected_zone['required_level']; ?></p>
                        <hr>
                        <h3>Monsters</h3>
                        <?php if (empty($monsters)){ ?>
                            <p>No monsters available.</p>
                        <?php } ?>
                        <?php foreach ($monsters as $monster){ ?>
                            <div class="location-monster">
                                <img src="<?php echo htmlspecialchars(getAssetImage('monsters', $monster['sprite'] ?? null)); ?>"
                                     alt="<?php echo htmlspecialchars($monster['name']); ?>">
                                <div>
                                    <strong><?php echo htmlspecialchars($monster['name']); ?></strong>
                                    <p>Level: <?php echo $monster['level']; ?></p>
                                    <p>HP: <?php echo $monster['max_hp']; ?></p>
                                </div>
                            </div>
                        <?php } ?>
                        <?php } elseif ($selected_node['node_type'] == 1){ ?>

                            <p>Type: Town</p>

                            <hr>

                            <h3>NPCs</h3>

                            <?php if (empty($npcs)){ ?>

                                <p>No NPCs available.</p>

                            <?php } ?>

                            <?php foreach ($npcs as $npc){ ?>

                                <div class="location-npc">

                                    <div>

                                        <strong>
                                            <?php echo htmlspecialchars($npc['name']); ?>
                                        </strong>

                                        <p>
                                            <?php echo htmlspecialchars($npc['description'] ?? ''); ?>
                                        </p>

                                    </div>

                                    <a href="world_map.php?character_id=<?php echo $character_id; ?>&amp;world_map_id=<?php echo $world_map_id; ?>&amp;node_id=<?php echo $selected_node['id']; ?>&amp;npc_id=<?php echo $npc['id']; ?>">
                                        Talk
                                    </a>

                                </div>

                            <?php } ?>

                            <?php } else { ?>

                            <p>Location unavailable.</p>

                            <?php } ?>
                <?php } ?>
            </aside>

            <?php if ($is_field){ ?>
                <div class="location-actions">
                    <form action="adventure.php" method="GET">
                        <input type="hidden" name="character_id" value="<?php echo $character_id; ?>">
                        <input type="hidden" name="zone_id" value="<?php echo $selected_zone['id']; ?>">
                        <button type="submit" <?php if (!$can_enter){ echo 'disabled'; } ?>>Enter Battle</button>
                    </form>
                    <?php if (empty($monsters)){ ?>
                        <p>No monsters available.</p>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php if ($selected_npc){ ?>

        <?php
        $close_url = 'world_map.php?character_id=' . $character_id .
            '&world_map_id=' . $world_map_id .
            '&node_id=' . $selected_node['id'];

            renderNPCDialog(
                $conn,
                $selected_npc,
                $character,
                $close_url,
                $world_map_id,
                $selected_node['id'],
                $csrf_token
            );
        ?>

        <?php } ?>

        <script src="js/world_map.js"></script>
    <?php renderCharacterDialog($conn, $character); ?>
    <?php renderInventoryDialog($conn, $character); ?>
    <?php renderSkillsDialog($conn, $character, $csrf_token); ?>
    <?php renderSettingsDialog($conn, $character, $csrf_token); ?>
    <script src="js/game.js"></script>
    <script src="js/settings.js"></script>

    </body>
</html>
<?php mysqli_close($conn); ?>
