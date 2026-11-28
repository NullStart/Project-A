<?php
/**
 * displays skill assignments for a selected character class.
 * allows administrators to configure skill availability and
 * required levels for individual skills.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_class_skill_token'])){
    $_SESSION['admin_class_skill_token'] = bin2hex(random_bytes(32));
}

// validate class ID
$class_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($class_id === false || $class_id <= 0){
    exit('Invalid class ID.');
}

// load class information
$sql = "SELECT *
        FROM classes
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $class_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$class = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$class){
    exit('Class not found.');
}

// load all skills and existing class assignments
$sql = "SELECT s.id,
               s.name,
               s.icon,
               s.effect_type,
               s.target_type,
               s.power,
               s.mp_cost,
               COALESCE(cs.required_level, 0) AS required_level
        FROM skills s
        LEFT JOIN class_skills cs
            ON s.id = cs.skill_id
            AND cs.class_id = ?
        ORDER BY s.id";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $class_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$skills = [];
$skill_count = 0;

// count assigned skills
while ($skill = mysqli_fetch_assoc($result)){
    $skills[] = $skill;

    if ($skill['required_level'] > 0){
        $skill_count++;
    }
}

mysqli_stmt_close($stmt);

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Manage Class Skills', 'classes', '../');
?>

    <p>
        <a href="classes.php">Back to Class Management</a>
        |
        <a href="skills.php">Skill Management</a>
    </p>

    <h2><?php echo htmlspecialchars($class['name']); ?></h2>

    <?php if (isset($_GET['saved']) && $_GET['saved'] === '1'){ ?>

        <p style="color: green;">
            Class skill settings saved successfully.
        </p>

    <?php } ?>

    <p>Class ID: <?php echo $class_id; ?></p>

    <p>
        <?php echo htmlspecialchars($class['description'] ?? ''); ?>
    </p>

    <p>
        Assigned Skills:
        <span id="skill_count"><?php echo $skill_count; ?></span>
    </p>

    <p>Set the required level to 0 to remove a skill from this class.</p>

    <form action="actions/save_class_skills.php" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_class_skill_token']); ?>">

        <input type="hidden" name="class_id"
               value="<?php echo $class_id; ?>">

        <div class="table-container">
<table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Icon</th>
                    <th>Skill</th>
                    <th>Effect</th>
                    <th>Target</th>
                    <th>Power</th>
                    <th>MP Cost</th>
                    <th>Required Level</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($skills as $skill){ ?>

                <tr class="skill_row">

                    <td><?php echo $skill['id']; ?></td>

                    <td>
                        <img src="../<?php echo htmlspecialchars(getAssetImage('skills', $skill['icon'])); ?>"
                             width="40" alt="Skill Icon">
                    </td>

                    <td>
                        <a href="edit_skill.php?id=<?php echo $skill['id']; ?>">
                            <?php echo htmlspecialchars($skill['name']); ?>
                        </a>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($skill['effect_type']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($skill['target_type']); ?>
                    </td>

                    <td>
                        <?php echo number_format($skill['power'] * 100, 2); ?>%
                    </td>

                    <td><?php echo $skill['mp_cost']; ?></td>

                    <td>
                        <input type="number"
                               name="levels[<?php echo $skill['id']; ?>]"
                               class="required_level"
                               min="0"
                               max="2147483647"
                               step="1"
                               value="<?php echo $skill['required_level']; ?>"
                               required>
                    </td>

                    <td class="skill_status">
                        <?php echo $skill['required_level'] > 0 ? 'Assigned' : 'Not Assigned'; ?>
                    </td>

                </tr>

            <?php } ?>

            </tbody>
        </table>
</div>

        <p id="skill_warning" style="color: red;" hidden>
            Please check the required skill levels.
        </p>

        <p>
            <button type="submit" id="save_button">
                Save Class Skills
            </button>

            <a href="classes.php">Cancel</a>
        </p>

    </form>

    <script src="js/class_skills.js"></script>

<?php renderAdminFooter(); ?>
