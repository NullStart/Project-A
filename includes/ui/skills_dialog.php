<?php
/**
 * displays class skills and skill queue configuration.
 * allows players to learn and upgrade available skills
 * through the shared game interface.
 */

require_once __DIR__ . '/game_dialog.php';
require_once __DIR__ . '/../skills.php';
require_once __DIR__ . '/../assets.php';
require_once __DIR__ . '/../../simulation/controller.php';

function renderSkillsDialog($conn, $character, $csrf_token){
    $character_id = (int)$character['id'];

    $skills = getCharacterSkillList($conn, $character_id);
    $queue = getSkillQueue($conn, $character_id);
    $learned = getLearnedSkills($conn, $character_id, $character['level']);

    $adventure = getAdventureState($conn, $character_id);
    $active = ($adventure['status'] ?? 'idle') === 'active';

    renderDialogStart('skills-dialog', 'Skills', 'skills-dialog');
    ?>
    <p>
        Class: <?php echo htmlspecialchars($character['class_name']); ?>
        | Level: <?php echo $character['level']; ?>
    </p>
    <p>
        Available SP:
        <strong id="skills-player-sp"><?php echo $character['sp']; ?></strong>
    </p>

    <?php if (($_GET['dialog'] ?? '') === 'skills'){ ?>
        <?php if (isset($_GET['saved'])){ ?>
            <p class="skill-success">Skill upgraded successfully.</p>

        <?php } ?>

        <?php if (isset($_GET['queue_saved'])){ ?>

            <p class="skill-success">Skill queue saved.</p>
        <?php } ?>

    <?php } ?>

    <?php if ($active){ ?>

        <p class="settings-warning">
            Stop your adventure before changing skills.
        </p>

    <?php } ?>
    <hr>
    <h3>Skill Queue</h3>

    <p>Skills are used in slot order.</p>

    <form action="actions/save_skill_queue.php" method="POST">

        <input type="hidden" name="character_id"
               value="<?php echo $character_id; ?>">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($csrf_token); ?>">
        <fieldset <?php if ($active){ echo 'disabled'; } ?>>
            <div class="skill-queue">

                <?php for ($i = 0; $i < 4; $i++){ ?>
                    <label>
                        Slot <?php echo $i + 1; ?>
                        <select name="slots[<?php echo $i + 1; ?>]">
                            <option value="">Empty</option>

                            <?php foreach ($learned as $skill){ ?>
                                <option value="<?php echo (int)$skill['id']; ?>"
                                    <?php if ($queue[$i] === (int)$skill['id']){ echo 'selected'; } ?>>

                                    <?php echo htmlspecialchars($skill['name']); ?>
                                    Lv. <?php echo $skill['skill_level']; ?>
                                </option>
                            <?php } ?>

                        </select>

                    </label>

                <?php } ?>

            </div>
            <div class="dialog-actions">

                <button type="submit">Save Queue</button>

            </div>

        </fieldset>

    </form>
    <hr>
    <h3>Class Skills</h3>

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

        $can_learn = !$active
            && $character['level'] >= $skill['required_level']
            && $character['sp'] > 0
            && $skill_level < $max_level;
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

                <?php if ($skill['effect_type'] === 'damage'){ ?>

                    <p>Hit Count: <?php echo $hit_count; ?></p>

                <?php } ?>

                <?php if ($skill_level > 0){ ?>

                    <p>
                        Current Power:
                        <?php echo number_format($current_power * 100, 2); ?>%

                        <?php if ($skill['effect_type'] === 'damage' && $hit_count > 1){ ?>

                            &times; <?php echo $hit_count; ?>
                            (<?php echo number_format($current_power * $hit_count * 100, 2); ?>%)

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

                            &times; <?php echo $hit_count; ?>
                            (<?php echo number_format($next_power * $hit_count * 100, 2); ?>%)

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
                               value="<?php echo htmlspecialchars($csrf_token); ?>">

                        <button type="submit"
                            <?php if (!$can_learn){ echo 'disabled'; } ?>>

                            <?php echo $skill_level === 0 ? 'Learn' : 'Upgrade'; ?>
                            (1 SP)

                        </button>

                    </form>

                <?php } ?>

            </div>

        </div>

    <?php } ?>

    <?php
    renderDialogEnd();
}