<?php
/**
 * displays monster spawn settings for a selected zone.
 * allows administrators to manage monster weights and view spawn probabilities.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_spawn_token'])){
    $_SESSION['admin_spawn_token'] = bin2hex(random_bytes(32));
}

// validate zone ID
$zone_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($zone_id === false || $zone_id <= 0){
    exit('Invalid zone ID.');
}

// load zone information
$sql = "SELECT *
        FROM zones
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $zone_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$zone = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$zone){
    exit('Zone not found.');
}

// load all monsters and their current spawn weights
$sql = "SELECT m.id,
               m.name,
               m.sprite,
               m.level,
               COALESCE(zm.spawn_weight, 0) AS spawn_weight
        FROM monsters m
        LEFT JOIN zone_monsters zm
            ON m.id = zm.monster_id
            AND zm.zone_id = ?
        ORDER BY m.id";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $zone_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$monsters = [];
$total_weight = 0;
$monster_count = 0;

// calculate total spawn weight
while ($monster = mysqli_fetch_assoc($result)){
    $monsters[] = $monster;
    $total_weight += $monster['spawn_weight'];

    if ($monster['spawn_weight'] > 0){
        $monster_count++;
    }
}

mysqli_stmt_close($stmt);

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Manage Zone Monsters', 'zones', '../');
?>

    <p>
        <a href="zones.php">Back to Zone Management</a>
        |
        <a href="edit_zone.php?id=<?php echo $zone_id; ?>">
            Edit Zone
        </a>
    </p>

    <h2><?php echo htmlspecialchars($zone['name']); ?></h2>
    <?php if (isset($_GET['saved']) && $_GET['saved'] === '1'){ ?>

    <p style="color: green;">
        Spawn settings saved successfully.
    </p>

    <?php } ?>

    <p>Zone ID: <?php echo $zone_id; ?></p>

    <p>
        Required Level:
        <?php echo $zone['required_level']; ?>
    </p>

    <p>
        Encounter Size:
        <?php echo $zone['min_monsters']; ?>
        -
        <?php echo $zone['max_monsters']; ?>
    </p>

    <p>
        Monster Types:
        <span id="monster_count"><?php echo $monster_count; ?></span>
    </p>

    <p>
        Total Spawn Weight:
        <span id="total_weight"><?php echo $total_weight; ?></span>
    </p>

    <p>Set a monster's weight to 0 to remove it from this zone.</p>

    <form action="actions/save_zone_monsters.php" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_spawn_token']); ?>">

        <input type="hidden" name="zone_id"
               value="<?php echo $zone_id; ?>">

        <div class="table-container">
<table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Sprite</th>
                    <th>Monster</th>
                    <th>Level</th>
                    <th>Spawn Weight</th>
                    <th>Probability</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($monsters as $monster){ ?>

                <?php
                $probability = $total_weight > 0
                    ? $monster['spawn_weight'] / $total_weight * 100
                    : 0;
                ?>

                <tr>
                    <td><?php echo $monster['id']; ?></td>

                    <td>
                        <img src="../<?php echo htmlspecialchars(getAssetImage('monsters', $monster['sprite'])); ?>"
                             width="48" alt="Monster Sprite">
                    </td>

                    <td><?php echo htmlspecialchars($monster['name']); ?></td>

                    <td><?php echo $monster['level']; ?></td>

                    <td>
                        <input type="number"
                               name="weights[<?php echo $monster['id']; ?>]"
                               class="spawn_weight"
                               min="0"
                               max="10000"
                               step="1"
                               value="<?php echo $monster['spawn_weight']; ?>"
                               required>
                    </td>

                    <td class="spawn_probability">
                        <?php echo number_format($probability, 2); ?>%
                    </td>
                </tr>

            <?php } ?>

            </tbody>

        </table>
</div>

        <p id="spawn_warning" style="color: red;"
           <?php echo $total_weight > 0 ? 'hidden' : ''; ?>>
            At least one monster must have a positive spawn weight.
        </p>

        <p>
            <button type="submit" id="save_button"
                    <?php echo $total_weight === 0 ? 'disabled' : ''; ?>>
                Save Spawn Settings
            </button>

            <a href="zones.php">Cancel</a>
        </p>

    </form>

    <script src="js/zone_monsters.js"></script>

<?php renderAdminFooter(); ?>
