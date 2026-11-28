<?php
/**
 * displays all monster definitions in the admin panel.
 * provides access to monster creation and modification.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

$sql = "SELECT *
        FROM monsters
        ORDER BY id";

$result = mysqli_query($conn, $sql);

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Monster Management', 'monsters', '../');
?>

    <p>
        <a href="index.php">Back to Admin Panel</a>
        |
        <a class="button" href="edit_monster.php">Create Monster</a>
    </p>

    <p>
        Total Monsters: <?php echo mysqli_num_rows($result); ?>
    </p>

    <div class="table-container">
<table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Sprite</th>
                <th>Name</th>
                <th>Level</th>
                <th>HP</th>
                <th>MP</th>
                <th>Attack</th>
                <th>Defense</th>
                <th>Speed</th>
                <th>Crit Rate</th>
                <th>Crit Damage</th>
                <th>EXP</th>
                <th>Gold</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($monster = mysqli_fetch_assoc($result)){ ?>

            <tr>
                <td><?php echo $monster['id']; ?></td>

                <td>
                    <img src="../<?php echo htmlspecialchars(getAssetImage('monsters', $monster['sprite'])); ?>"
                         width="48" alt="Monster Sprite">
                </td>

                <td><?php echo htmlspecialchars($monster['name']); ?></td>

                <td><?php echo $monster['level']; ?></td>
                <td><?php echo $monster['max_hp']; ?></td>
                <td><?php echo $monster['max_mp']; ?></td>
                <td><?php echo $monster['attack']; ?></td>
                <td><?php echo $monster['defense']; ?></td>
                <td><?php echo $monster['speed']; ?></td>
                <td><?php echo $monster['crit_rate']; ?></td>
                <td><?php echo $monster['crit_damage']; ?></td>
                <td><?php echo $monster['exp_reward']; ?></td>

                <td>
                    <?php echo $monster['gold_min']; ?>
                    -
                    <?php echo $monster['gold_max']; ?>
                </td>

                <td>
                    <a href="edit_monster.php?id=<?php echo $monster['id']; ?>">
                        Edit
                    </a>

                    |

                    <a href="monster_drops.php?id=<?php echo $monster['id']; ?>">
                        Drops
                    </a>

                    |

                    <a href="monster_skills.php?id=<?php echo $monster['id']; ?>">
                        Skills
                    </a>
                </td>
            </tr>

        <?php } ?>

        </tbody>
    </table>
</div>

<?php renderAdminFooter(); ?>
