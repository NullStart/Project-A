<?php
/**
 * displays the shared player status panel.
 * shows character identity, current resources,
 * experience, and gold across the main game pages.
 */

require_once __DIR__ . '/../character.php';
require_once __DIR__ . '/../inventory.php';

function renderPlayerStatus($conn, $character){
    $stats = getCharacterStats($conn, $character);

    $items = getInventoryItems($conn, $character['id']);
    $potions = getPotionQuantities($items);

    $auto_hp_percent = (int)$character['auto_hp_percent'];
    $auto_mp_percent = (int)$character['auto_mp_percent'];
    ?>

    <div class="battle-player">

        <div class="player-information">

            <h2><?php echo htmlspecialchars($character['name']); ?></h2>

            <p>
                Class: <?php echo htmlspecialchars($character['class_name']); ?>
                | Level: <span id="player-level"><?php echo $character['level']; ?></span>
            </p>

            <p>
                EXP: <span id="player-exp"><?php echo $character['exp']; ?></span>
                | Gold: <span id="player-gold"><?php echo $character['gold']; ?></span>
            </p>

        </div>

        <div class="player-resources">

            <div class="resource-row">

                <span>HP</span>

                <span>
                    <span id="player-hp"><?php echo $character['current_hp']; ?></span>
                    /
                    <span id="player-max-hp"><?php echo $stats['max_hp']; ?></span>
                </span>

            </div>

            <progress id="player-hp-bar"
                      class="status-bar hp-bar"
                      value="<?php echo $character['current_hp']; ?>"
                      max="<?php echo max(1, $stats['max_hp']); ?>">
            </progress>

            <div class="potion-status">
                <span>
                    HP Potions:
                    <strong id="player-hp-potions">
                        <?php echo $potions['hp']; ?>
                    </strong>
                </span>
                <span>
                    Auto:
                    <?php echo $auto_hp_percent === 0 ? 'OFF' : $auto_hp_percent . '%'; ?>
                </span>
            </div>

            <div class="resource-row">

                <span>MP</span>

                <span>
                    <span id="player-mp"><?php echo $character['current_mp']; ?></span>
                    /
                    <span id="player-max-mp"><?php echo $stats['max_mp']; ?></span>
                </span>

            </div>

            <progress id="player-mp-bar"
                      class="status-bar mp-bar"
                      value="<?php echo $character['current_mp']; ?>"
                      max="<?php echo max(1, $stats['max_mp']); ?>">
            </progress>
            <div class="potion-status">
                <span>
                    MP Potions:
                    <strong id="player-mp-potions">
                        <?php echo $potions['mp']; ?>
                    </strong>
                </span>
                <span>
                    Auto:
                    <?php echo $auto_mp_percent === 0 ? 'OFF' : $auto_mp_percent . '%'; ?>
                </span>

</div>

        </div>

    </div>

    <?php
}