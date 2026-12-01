<?php
/**
 * displays character stats, available zones, and current battle progress.
 * provides controls for starting, stopping, and updating adventures
 * as well as reviving dead characters.
 */
// TODO: Add automatic battle update
// TODO: Add progress bars for health, mana, and experience points
// TODO: Add battle log
// TODO: Add death notification
// TODO：AAD maybe shop to sell some item
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/simulation/controller.php';
require_once __DIR__ . '/includes/assets.php';

requireLogin($conn);

$user_id = getUserId();

$character_id = filter_input(INPUT_GET, 'character_id', FILTER_VALIDATE_INT);

$character = getCharacter($conn, $character_id, $user_id);

if (!$character) {
    header('Location: character.php');
    exit();
}
//Get character and adventure
$stats = getCharacterStats($conn, $character);

$sql = "SELECT *
        FROM adventure_state
        WHERE character_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $character_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$adventure = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);
// default to idle before the first adventure
$status = $adventure['status'] ?? 'idle';

$state = [];

if ($adventure){
    $state = json_decode($adventure['state_data'], true) ?? [];
}

$queue_player = $state['player'] ?? [];
if ($status !== 'active'){
    $queue_player['skills'] = getLearnedSkills($conn, $character_id, $character['level']);
    $queue_player['skill_queue'] = getSkillQueue($conn, $character_id);
}
$queue_display = getSkillQueueDisplay($queue_player, $state['current_time'] ?? 0, $status === 'active');

$logs = $state['logs'] ?? [];
$last_summary = $state['last_summary'] ?? null;

$zone_id = filter_input(INPUT_GET, 'zone_id', FILTER_VALIDATE_INT);

if (!$zone_id || $zone_id < 1){
    $zone_id = (int)($adventure['zone_id'] ?? 0);
}

$selected_zone = null;

if ($zone_id > 0){
    $selected_zone = getZone($conn, $zone_id);
}

// reuse the same token throughout the session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Idle Adventure</title>
    <link rel="stylesheet" href="css/adventure.css">
</head>

<body>

    <h1>Idle Adventure v0.1.4</h1>

    <a href="character.php">Character Selection</a>
    <a href="world_map.php?character_id=<?php echo $character_id; ?>">World Map</a>
    <a href="inventory.php?character_id=<?php echo $character_id; ?>">Inventory</a>
    <a href="skills.php?character_id=<?php echo $character_id; ?>">Skills</a>
    <h2><?php echo htmlspecialchars($character['name']); ?></h2>

    <p>Class: <?php echo htmlspecialchars($character['class_name']); ?></p>

    <p>Level: <span id="player-level"><?php echo $character['level']; ?></span></p>

    <p>EXP: <span id="player-exp"><?php echo $character['exp']; ?></span></p>

    <p>Gold: <span id="player-gold"><?php echo $character['gold']; ?></span></p>

    <p>
        HP:
        <span id="player-hp"><?php echo $character['current_hp']; ?></span>
        /
        <span id="player-max-hp"><?php echo $stats['max_hp']; ?></span>
    </p>
    <progress id="player-hp-bar"
          class="status-bar hp-bar"
          value="<?php echo $character['current_hp']; ?>"
          max="<?php echo $stats['max_hp']; ?>">
    </progress>

    <p>
        MP:
        <span id="player-mp"><?php echo $character['current_mp']; ?></span>
        /
        <span id="player-max-mp"><?php echo $stats['max_mp']; ?></span>
    </p>
    <progress id="player-mp-bar"
          class="status-bar mp-bar"
          value="<?php echo $character['current_mp']; ?>"
          max="<?php echo max(1, $stats['max_mp']); ?>">
    </progress>

    <p>Attack: <span id="player-attack"><?php echo $stats['attack']; ?></span></p>

    <p>Defense: <span id="player-defense"><?php echo $stats['defense']; ?></span></p>

    <p>Speed: <span id="player-speed"><?php echo $stats['speed']; ?></span></p>

    <hr>
    
    <h2>Adventure</h2>

    <p>Status: <span id="adventure-status"><?php echo htmlspecialchars($status); ?></span></p>

    <?php if ($status === 'active') { ?>

        <form action="actions/stop_adventure.php" method="POST">

            <input type="hidden" name="character_id"
                   value="<?php echo $character_id; ?>">

            <input type="hidden" name="csrf_token"
                   value="<?php echo $csrf_token; ?>">

            <input type="submit" value="Stop Adventure">

        </form>

    <?php } elseif ($character['current_hp'] > 0) { ?>

        <form action="actions/start_adventure.php" method="POST">

            <input type="hidden" name="character_id"
                   value="<?php echo $character_id; ?>">

            <input type="hidden" name="csrf_token"
                   value="<?php echo $csrf_token; ?>">

            <select name="zone_id">

                <?php if ($selected_zone){ ?>

                    <p>
                        Hunting Field:
                        <?php echo htmlspecialchars($selected_zone['name']); ?>
                    </p>

                    <input type="hidden" name="zone_id"
                        value="<?php echo $selected_zone['id']; ?>">

                <?php } else { ?>

                    <p>Please select a hunting field from the world map.</p>

                <?php } ?>

            </select>

            <input type="submit" value="Start Adventure"
       <?php if (!$selected_zone){ echo 'disabled'; } ?>>

        </form>

    <?php } else { ?>

        <p>Your character is dead.</p>

        <form action="actions/revive.php" method="POST">

            <input type="hidden" name="character_id"
                value="<?php echo $character_id; ?>">

            <input type="hidden" name="csrf_token"
                value="<?php echo $csrf_token; ?>">

            <input type="submit" value="Revive">

        </form>

    <?php } ?>

    <hr>

    <h2>Skill Queue</h2>
    <div id="combat-skill-queue" class="combat-skill-queue">
        <?php foreach ($queue_display['slots'] as $slot){ ?>
            <div class="combat-skill-slot<?php echo $slot['next'] ? ' next-skill' : ''; ?>">
                <p>Slot <?php echo $slot['slot']; ?><?php echo $slot['next'] ? ' (Next)' : ''; ?></p>
                <?php if ($slot['icon']){ ?>
                    <img src="<?php echo htmlspecialchars($slot['icon']); ?>" alt="">
                <?php } ?>
                <p><?php echo htmlspecialchars($slot['name']); ?><?php echo $slot['level'] ? ' Lv. ' . $slot['level'] : ''; ?></p>
                <?php if ($slot['cooldown'] > 0){ ?>
                    <p>Cooldown: <?php echo $slot['cooldown']; ?>s</p>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <p id="player-casting"><?php echo $queue_display['casting'] ? 'Casting: ' . htmlspecialchars($queue_display['casting']) : ''; ?></p>
    <h2>Battle</h2>

    <div id="battle-enemies">
        <?php if (!empty($state['battle']['enemies'])){ ?>
            <?php foreach ($state['battle']['enemies'] as $enemy){ ?>
                <div class="battle-enemy<?php echo $enemy['current_hp'] <= 0 ? ' defeated' : ''; ?>">
                    <img src="<?php echo htmlspecialchars(getAssetImage('monsters', $enemy['sprite'] ?? null)); ?>"
                        alt="<?php echo htmlspecialchars($enemy['name']); ?>"
                        width="80">
                    <p>
                        <?php echo htmlspecialchars($enemy['name']); ?>
                        #<?php echo $enemy['instance_id']; ?>
                        HP: <?php echo $enemy['current_hp']; ?>
                        / <?php echo $enemy['max_hp']; ?>
                    </p>
                    <progress class="hp-bar"
                        value="<?php echo $enemy['current_hp']; ?>"
                        max="<?php echo max(1, $enemy['max_hp']); ?>">
                    </progress>
                    <p>MP: <?php echo $enemy['current_mp']; ?> / <?php echo $enemy['max_mp']; ?></p>
                    <?php if (!empty($enemy['casting']['skill'])){ ?>
                        <p>Casting: <?php echo htmlspecialchars($enemy['casting']['skill']['name']); ?></p>
                    <?php } ?>
                </div>
            <?php } ?>
        <?php } elseif ($status === 'active'){ ?>
            <p>Waiting for next encounter.</p>
        <?php } else { ?>
            <p>No active battle.</p>
        <?php } ?>
    </div>
    <p>Total Kills: <span id="total-kills"><?php echo $state['total_kills'] ?? 0; ?></span></p>
    <p>Battles Won: <span id="total-battles"><?php echo $state['total_battles'] ?? 0; ?></span></p>
    <?php if ($status === 'active'){ ?>
        <form id="battle-update-form"
            action="actions/update_adventure.php"
            method="POST">

            <input type="hidden" name="character_id"
                value="<?php echo $character_id; ?>">

            <input type="hidden" name="csrf_token"
                value="<?php echo $csrf_token; ?>">

            <input type="submit" value="Refresh Battle">
        </form>
    <?php } ?>
    <p id="battle-update-status"></p>
    <hr>
    <h2>Battle Log</h2>
    <div id="battle-log">
        <?php if (empty($logs)){ ?>
            <p>No combat events yet.</p>
        <?php } else { ?>
            <?php foreach ($logs as $log){ ?>
                <p class="log-<?php echo htmlspecialchars($log['type']); ?>">
                    [<?php echo number_format($log['time'], 2); ?>s]
                    <?php echo htmlspecialchars($log['message']); ?>
                </p>
            <?php } ?>
        <?php } ?>

    </div>
        <section id="settlement-summary"
            <?php if (!$last_summary){ echo 'hidden'; } ?>>

        <hr>

        <h2>Last Offline Adventure Summary</h2>

        <p>Elapsed Time: <span id="summary-time"><?php echo round($last_summary['elapsed_time'] ?? 0); ?></span> seconds</p>

        <p>Monsters Defeated: <span id="summary-kills"><?php echo $last_summary['kills'] ?? 0; ?></span></p>

        <p>Battles Won: <span id="summary-battles"><?php echo $last_summary['battles'] ?? 0; ?></span></p>

        <p>EXP Gained: <span id="summary-exp"><?php echo $last_summary['exp'] ?? 0; ?></span></p>

        <p>Gold Obtained: <span id="summary-gold"><?php echo $last_summary['gold'] ?? 0; ?></span></p>

        <h3>Items Obtained</h3>

        <ul id="summary-items">

            <?php foreach ($last_summary['items'] ?? [] as $item){ ?>

                <li>
                    <?php echo htmlspecialchars($item['name']); ?>
                    x<?php echo $item['quantity']; ?>
                </li>

            <?php } ?>

        </ul>

    </section>
    <script src="js/adventure.js"></script>


</body>

</html>
<?php
mysqli_close($conn);
?>