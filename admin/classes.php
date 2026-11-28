<?php
/**
 * displays all character classes in the admin panel.
 * provides access to class skill configuration.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

$sql = "SELECT c.*,
               (SELECT COUNT(*)
                FROM class_skills cs
                WHERE cs.class_id = c.id) AS skill_count
        FROM classes c
        ORDER BY c.id";

$result = mysqli_query($conn, $sql);

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Class Management', 'classes', '../');
?>

    <p>
        <a href="index.php">Back to Admin Panel</a>
    </p>

    <p>
        Total Classes: <?php echo mysqli_num_rows($result); ?>
    </p>

    <div class="table-container">
<table>

        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Base HP</th>
                <th>Base MP</th>
                <th>Base Attack</th>
                <th>Base Defense</th>
                <th>Base Speed</th>
                <th>Skills</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($class = mysqli_fetch_assoc($result)){ ?>

            <tr>
                <td><?php echo $class['id']; ?></td>
                <td><?php echo htmlspecialchars($class['name']); ?></td>
                <td><?php echo $class['base_hp']; ?></td>
                <td><?php echo $class['base_mp']; ?></td>
                <td><?php echo $class['base_attack']; ?></td>
                <td><?php echo $class['base_defense']; ?></td>
                <td><?php echo $class['base_speed']; ?></td>
                <td><?php echo $class['skill_count']; ?></td>

                <td>
                    <a href="class_skills.php?id=<?php echo $class['id']; ?>">
                        Skills
                    </a>
                </td>
            </tr>

        <?php } ?>

        </tbody>
    </table>
</div>

<?php renderAdminFooter(); ?>
