<?php
/**
 * displays character gameplay settings.
 * allows players to configure automatic hp and mp recovery
 * thresholds for active and offline adventures.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/character.php';
require_once __DIR__ . '/simulation/controller.php';

requireLogin($conn);

$user_id = getUserId();
// reuse the session request token
if (empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$character_id = filter_input(INPUT_GET, 'character_id', FILTER_VALIDATE_INT);

if (!$character_id || $character_id < 1){
    header('Location: character.php');
    exit();
}

$character = getCharacter($conn, $character_id, $user_id);

if (!$character){
    header('Location: character.php');
    exit();
}

$auto_hp_percent = (int)($character['auto_hp_percent'] ?? 50);
$auto_mp_percent = (int)($character['auto_mp_percent'] ?? 30);

// retrieve current adventure status
$adventure = getAdventureState($conn, $character_id);
$status = $adventure['status'] ?? 'idle';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Settings</title>

    <link rel="stylesheet" href="css/settings.css">

</head>

<body>

    <h1>Settings</h1>

    <nav>

        <a href="world_map.php?character_id=<?php echo $character_id; ?>">
            World Map
        </a>

        <a href="inventory.php?character_id=<?php echo $character_id; ?>">
            Inventory
        </a>

        <a href="skills.php?character_id=<?php echo $character_id; ?>">
            Skills
        </a>

    </nav>

    <hr>

    <p>
        Character: <?php echo htmlspecialchars($character['name']); ?>
        | Level: <?php echo $character['level']; ?>
    </p>

    <?php if (filter_input(INPUT_GET, 'saved', FILTER_VALIDATE_INT) === 1){ ?>

        <p class="settings-success">Settings saved.</p>

    <?php } ?>

    <form method="POST" action="actions/save_settings.php">

        <input type="hidden" name="character_id"
               value="<?php echo $character_id; ?>">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($csrf_token); ?>">

        <div class="settings-panel">

            <h2>Auto Potion</h2>
            <?php if ($status === 'active'){ ?>
                <p class="settings-warning">
                    Stop your adventure before changing settings.
                </p>
            <?php } ?>

            <div class="setting-row">

                <div class="setting-header">

                    <label for="auto-hp-percent">
                        Auto HP Potion
                    </label>

                    <output id="hp-percent-value"></output>

                </div>

                <input type="range"
                       id="auto-hp-percent"
                       name="auto_hp_percent"
                       min="0"
                       max="100"
                       step="5"
                       value="<?php echo $auto_hp_percent; ?>"
                       <?php if ($status === 'active'){ echo 'disabled'; } ?>>

                <div class="range-labels">
                    <span>OFF</span>
                    <span>25%</span>
                    <span>50%</span>
                    <span>75%</span>
                    <span>100%</span>
                </div>

                <p>Automatically use HP potions at the selected HP percentage.</p>

            </div>

            <hr>

            <div class="setting-row">

                <div class="setting-header">

                    <label for="auto-mp-percent">
                        Auto MP Potion
                    </label>

                    <output id="mp-percent-value"></output>

                </div>

                <input type="range"
                       id="auto-mp-percent"
                       name="auto_mp_percent"
                       min="0"
                       max="100"
                       step="5"
                       value="<?php echo $auto_mp_percent; ?>"
                       <?php if ($status === 'active'){ echo 'disabled'; } ?>>

                <div class="range-labels">
                    <span>OFF</span>
                    <span>25%</span>
                    <span>50%</span>
                    <span>75%</span>
                    <span>100%</span>
                </div>

                <p>Automatically use MP potions at the selected MP percentage.</p>

            </div>

            <hr>

            <div class="settings-actions">

                <button type="submit"
                    <?php if ($status === 'active'){ echo 'disabled'; } ?>>
                    Save Settings
                </button>

            </div>

        </div>

    </form>

    <script src="js/settings.js"></script>

</body>

</html>

<?php mysqli_close($conn); ?>