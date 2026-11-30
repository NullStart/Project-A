<?php
/**
 * displays all skill definitions in the admin panel.
 * provides access to skill creation and modification,
 * including effect types, targets, and combat settings.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

$sql = "SELECT *
        FROM skills
        ORDER BY id";

$result = mysqli_query($conn, $sql);

$effect_types = [
    'damage' => 'Damage',
    'heal' => 'Heal',
    'restore_mp' => 'Restore MP'
];

$target_types = [
    'enemy' => 'Single Enemy',
    'all_enemies' => 'All Enemies',
    'self' => 'Self'
];

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Skill Management', 'skills', '../');
?>

    <p>
        <a href="index.php">Back to Admin Panel</a>
        |
        <a class="button" href="edit_skill.php">Create Skill</a>
    </p>

    <p>
        Total Skills: <?php echo mysqli_num_rows($result); ?>
    </p>

    <div class="table-container">
<table>

        <thead>
            <tr>
                <th>ID</th>
                <th>Icon</th>
                <th>Name</th>
                <th>Effect Type</th>
                <th>Target Type</th>
                <th>Power</th>
                <th>Power Growth</th>
                <th>Max Level</th>
                <th>Cooldown</th>
                <th>Cast Time</th>
                <th>MP Cost</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($skill = mysqli_fetch_assoc($result)){ ?>

            <tr>

                <td><?php echo $skill['id']; ?></td>

                <td>
                    <img src="../<?php echo htmlspecialchars(getAssetImage('skills', $skill['icon'])); ?>"
                         width="48" alt="Skill Icon">
                </td>

                <td>
                    <?php echo htmlspecialchars($skill['name']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($effect_types[$skill['effect_type']] ?? $skill['effect_type']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($target_types[$skill['target_type']] ?? $skill['target_type']); ?>
                </td>

                <td>
                    <?php echo number_format($skill['power'] * 100, 2); ?>%
                </td>
                <td>
                    <?php echo number_format($skill['power_growth'] * 100, 2); ?>%
                </td>
                <td>
                    <?php echo $skill['max_level']; ?>
                </td>

                <td>
                    <?php echo $skill['cooldown']; ?>s
                </td>

                <td>
                    <?php echo $skill['cast_time']; ?>s
                </td>

                <td>
                    <?php echo $skill['mp_cost']; ?>
                </td>

                <td>
                    <a href="edit_skill.php?id=<?php echo $skill['id']; ?>">
                        Edit
                    </a>
                </td>

            </tr>

        <?php } ?>

        </tbody>

    </table>
</div>

<?php renderAdminFooter(); ?>
