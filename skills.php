<?php
/**
 * displays available class skills and learned skill levels.
 * allows players to spend skill points to learn and upgrade skills
 * based on character level and skill requirements.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/character.php';
require_once __DIR__ . '/includes/skills.php';
require_once __DIR__ . '/includes/assets.php';

requireLogin($conn);

$user_id = getUserId();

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

$skills = getCharacterSkillList($conn, $character_id);
$queue = getSkillQueue($conn, $character_id);
$learned = getLearnedSkills($conn, $character_id, $character['level']);

// retrieve current adventure status
$sql = "SELECT status
        FROM adventure_state
        WHERE character_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $character_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$adventure = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

$status = $adventure['status'] ?? 'idle';

// reuse the session request token
if (empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Skills - Idle Adventure</title>
    <link rel="stylesheet" href="css/skills.css">
</head>

<body>

    <h1>Skills</h1>

    <a href="character.php">Character Selection</a>
    <a href="adventure.php?character_id=<?php echo $character_id; ?>">Adventure</a>
    <a href="inventory.php?character_id=<?php echo $character_id; ?>">Inventory</a>

    <hr>

    <h2><?php echo htmlspecialchars($character['name']); ?></h2>

    <p>Class: <?php echo htmlspecialchars($character['class_name']); ?></p>

    <p>Level: <?php echo $character['level']; ?></p>

    <p>Available SP: <strong><?php echo $character['sp']; ?></strong></p>

    <?php if (isset($_GET['saved'])){ ?>

        <p class="success">Skill upgraded successfully.</p>

    <?php } ?>

    <?php if ($status === 'active'){ ?>

        <p>Stop your adventure before learning or upgrading skills.</p>

    <?php } ?>

    <hr>

    <h2>Skill Queue</h2>
    <p>Skills are used in slot order. Empty or unavailable skills are skipped.</p>
    <?php if (isset($_GET['queue_saved'])){ ?>
        <p class="success">Skill queue saved.</p>
    <?php } ?>
    <form action="actions/save_skill_queue.php" method="POST">
        <input type="hidden" name="character_id" value="<?php echo $character_id; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <fieldset <?php if ($status === 'active'){ echo 'disabled'; } ?>>
            <legend>Configure four slots</legend>
            <div class="skill-queue">
                <?php for ($i = 0; $i < 4; $i++){ ?>
                    <label>
                        Slot <?php echo $i + 1; ?>
                        <select name="slots[<?php echo $i + 1; ?>]">
                            <option value="">Empty</option>
                            <?php foreach ($learned as $skill){ ?>
                                <option value="<?php echo (int)$skill['id']; ?>" <?php if ($queue[$i] === (int)$skill['id']){ echo 'selected'; } ?>>
                                    <?php echo htmlspecialchars($skill['name']); ?> Lv. <?php echo (int)$skill['skill_level']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </label>
                <?php } ?>
            </div>
            <button type="submit">Save Queue</button>
        </fieldset>
    </form>
    <hr>
    <h2>Class Skills</h2>

    <?php if (empty($skills)){ ?>

        <p>No skills available for this class.</p>

    <?php } ?>

    <?php foreach ($skills as $skill){ ?>

        <?php
        $skill_level = (int)$skill['skill_level'];
        $max_level = (int)$skill['max_level'];
        $hit_count = getSkillHitCount($skill);

        $current_power = getSkillPower($skill, $skill_level);
        $next_power = getSkillPower($skill, $skill_level + 1);

        $current_total_power = $current_power * $hit_count;
        $next_total_power = $next_power * $hit_count;

        $can_learn = $character['level'] >= $skill['required_level']
            && $character['sp'] > 0
            && $skill_level < $max_level
            && $status !== 'active';
        ?>

        <div class="skill-entry">

            <img class="skill-icon"
                 src="<?php echo htmlspecialchars(getAssetImage('skills', $skill['icon'])); ?>"
                 alt="<?php echo htmlspecialchars($skill['name']); ?>">

            <div class="skill-info">

                <h3><?php echo htmlspecialchars($skill['name']); ?></h3>

                <p><?php echo htmlspecialchars($skill['description'] ?? ''); ?></p>

                <p>Skill Level: <?php echo $skill_level; ?> / <?php echo $max_level; ?></p>

                <p>Required Level: <?php echo $skill['required_level']; ?></p>

                <p>Effect: <?php echo htmlspecialchars($skill['effect_type']); ?></p>

                <p>Target: <?php echo htmlspecialchars($skill['target_type']); ?></p>

                <?php if ($skill['effect_type'] === 'damage'){ ?>

                    <p>Hit Count: <?php echo $hit_count; ?></p>

                <?php } ?>

                <?php if ($skill_level > 0){ ?>

                    <p>
                        Current Power:
                        <?php echo number_format($current_power * 100, 2); ?>%

                        <?php if ($skill['effect_type'] === 'damage' && $hit_count > 1){ ?>

                            ¡Á <?php echo $hit_count; ?>
                            (<?php echo number_format($current_total_power * 100, 2); ?>%)

                        <?php } ?>
                    </p>

                <?php } else { ?>

                    <p>Current Power: Not Learned</p>

                <?php } ?>

<?php if ($skill_level < $max_level){ ?>

    <p>
        Next Level Power:
        <?php echo number_format($next_power * 100, 2); ?>%

        <?php if ($skill['effect_type'] === 'damage' && $hit_count > 1){ ?>

            ¡Á <?php echo $hit_count; ?>
            (<?php echo number_format($next_total_power * 100, 2); ?>%)

        <?php } ?>
    </p>

<?php } ?>

                <p>MP Cost: <?php echo $skill['mp_cost']; ?></p>

                <p>Cooldown: <?php echo $skill['cooldown']; ?>s</p>

                <p>Cast Time: <?php echo $skill['cast_time']; ?>s</p>

                <?php if ($skill_level >= $max_level){ ?>

                    <p>Max Level</p>

                <?php } elseif ($character['level'] < $skill['required_level']){ ?>

                    <p>Locked</p>

                <?php } else { ?>

                    <form action="actions/learn_skill.php" method="POST">

                        <input type="hidden" name="character_id"
                               value="<?php echo $character_id; ?>">

                        <input type="hidden" name="skill_id"
                               value="<?php echo $skill['id']; ?>">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo $csrf_token; ?>">

                        <button type="submit" <?php if (!$can_learn){ echo 'disabled'; } ?>>

                            <?php echo $skill_level === 0 ? 'Learn' : 'Upgrade'; ?>
                            (1 SP)

                        </button>

                    </form>

                <?php } ?>

            </div>

        </div>

    <?php } ?>

</body>
</html>

<?php mysqli_close($conn); ?>