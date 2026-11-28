<?php
/**
 * displays all zone definitions in the admin panel.
 * provides access to zone editing and monster spawn management.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

$sql = "SELECT zones.*,
               (SELECT COUNT(*)
                FROM zone_monsters
                WHERE zone_id = zones.id) AS monster_count
        FROM zones
        ORDER BY id";

$result = mysqli_query($conn, $sql);

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Zone Management', 'zones', '../');
?>

    <p>
        <a href="index.php">Back to Admin Panel</a>
        |
        <a class="button" href="edit_zone.php">Create Zone</a>
    </p>

    <p>
        Total Zones: <?php echo mysqli_num_rows($result); ?>
    </p>

    <div class="table-container">
<table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Sprite</th>
                <th>Name</th>
                <th>Required Level</th>
                <th>Min Monsters</th>
                <th>Max Monsters</th>
                <th>Encounter Interval</th>
                <th>Monster Types</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($zone = mysqli_fetch_assoc($result)){ ?>

            <tr>
                <td><?php echo $zone['id']; ?></td>

                <td>
                    <img src="../<?php echo htmlspecialchars(getAssetImage('zones', $zone['sprite'])); ?>"
                         width="96" alt="Zone Sprite">
                </td>

                <td><?php echo htmlspecialchars($zone['name']); ?></td>

                <td><?php echo $zone['required_level']; ?></td>

                <td><?php echo $zone['min_monsters']; ?></td>

                <td><?php echo $zone['max_monsters']; ?></td>

                <td>
                    <?php echo $zone['encounter_interval']; ?>s
                </td>

                <td><?php echo $zone['monster_count']; ?></td>

                <td>
                    <a href="edit_zone.php?id=<?php echo $zone['id']; ?>">
                        Edit
                    </a>

                    |

                    <a href="zone_monsters.php?id=<?php echo $zone['id']; ?>">
                        Monsters
                    </a>
                </td>
            </tr>

        <?php } ?>

        </tbody>
    </table>
</div>

<?php renderAdminFooter(); ?>
