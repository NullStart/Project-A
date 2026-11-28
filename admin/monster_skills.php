<?php
/**
 * displays skill assignments for a selected monster.
 * allows administrators to configure available skills
 * and their relative usage weights.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/assets.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

if (empty($_SESSION['admin_monster_skill_token'])){
    $_SESSION['admin_monster_skill_token'] = bin2hex(random_bytes(32));
}

// validate monster ID
$monster_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($monster_id === false || $monster_id <= 0){
    exit('Invalid monster ID.');
}

// load monster information
$sql = "SELECT *
        FROM monsters
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $monster_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$monster = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$monster){
    exit('Monster not found.');
}

// load all skills and existing monster assignments
$sql = "SELECT s.id,
               s.name,
               s.icon,
               s.effect_type,
               s.target_type,
               s.power,
               s.cooldown,
               s.cast_time,
               s.mp_cost,
               COALESCE(ms.use_weight, 0) AS use_weight
        FROM skills s
        LEFT JOIN monster_skills ms
            ON s.id = ms.skill_id
            AND ms.monster_id = ?
        ORDER BY s.id";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $monster_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$skills = [];
$skill_count = 0;
$total_weight = 0;

// calculate skill summary
while ($skill = mysqli_fetch_assoc($result)){
    $skills[] = $skill;

    if ($skill['use_weight'] > 0){
        $skill_count++;
        $total_weight += $skill['use_weight'];
    }
}

mysqli_stmt_close($stmt);

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Manage Monster Skills', 'monsters', '../');
?>

    <p>
        <a href="monsters.php">Back to Monster Management</a>
        |
        <a href="edit_monster.php?id=<?php echo $monster_id; ?>">
            Edit Monster
        </a>
        |
        <a href="skills.php">Skill Management</a>
    </p>

    <h2><?php echo htmlspecialchars($monster['name']); ?></h2>

    <?php if (isset($_GET['saved']) && $_GET['saved'] === '1'){ ?>

        <p style="color: green;">
            Monster skill settings saved successfully.
        </p>

    <?php } ?>

    <p>
        <img src="../<?php echo htmlspecialchars(getAssetImage('monsters', $monster['sprite'])); ?>"
             width="96" alt="Monster Sprite">
    </p>

    <p>Monster ID: <?php echo $monster_id; ?></p>

    <p>Level: <?php echo $monster['level']; ?></p>

    <p>Max MP: <?php echo $monster['max_mp']; ?></p>

    <p>
        Assigned Skills:
        <span id="skill_count"><?php echo $skill_count; ?></span>
    </p>

    <p>
        Total Skill Weight:
        <span id="total_weight"><?php echo $total_weight; ?></span>
    </p>

    <p>Set a skill weight to 0 to remove it from this monster.</p>

    <p>Weight shares are calculated among assigned skills only.</p>

    <form action="actions/save_monster_skills.php" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['admin_monster_skill_token']); ?>">

        <input type="hidden" name="monster_id"
               value="<?php echo $monster_id; ?>">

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
                    <th>Cooldown</th>
                    <th>Cast Time</th>
                    <th>MP Cost</th>
                    <th>Use Weight</th>
                    <th>Weight Share</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($skills as $skill){ ?>

                <?php
                $probability = $total_weight > 0
                    ? $skill['use_weight'] / $total_weight * 100
                    : 0;
                ?>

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

                    <td><?php echo $skill['cooldown']; ?>s</td>

                    <td><?php echo $skill['cast_time']; ?>s</td>

                    <td>
                        <?php echo $skill['mp_cost']; ?>

                        <?php if ($skill['mp_cost'] > $monster['max_mp']){ ?>

                            <span style="color: red;"
                                  title="Skill MP cost exceeds monster maximum MP.">
                                !
                            </span>

                        <?php } ?>
                    </td>

                    <td>
                        <input type="number"
                               name="weights[<?php echo $skill['id']; ?>]"
                               class="use_weight"
                               min="0"
                               max="10000"
                               step="1"
                               value="<?php echo $skill['use_weight']; ?>"
                               required>
                    </td>

                    <td class="skill_probability">
                        <?php echo number_format($probability, 2); ?>%
                    </td>

                </tr>

            <?php } ?>

            </tbody>
        </table>
</div>

        <p id="skill_warning" style="color: red;" hidden>
            Please check the skill weights.
        </p>

        <p>
            <button type="submit" id="save_button">
                Save Monster Skills
            </button>

            <a href="monsters.php">Cancel</a>
        </p>

    </form>

    <script src="js/monster_skills.js"></script>

<?php renderAdminFooter(); ?>
