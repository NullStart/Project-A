<?php
/**
 * displays detailed character information in a shared game dialog.
 * uses existing character stats and equipment bonuses
 * to show the final attributes used by the combat system.
 */

require_once __DIR__ . '/game_dialog.php';
require_once __DIR__ . '/../character.php';

// render character information
function renderCharacterDialog($conn, $character){
    $stats = getCharacterStats($conn, $character);

    renderDialogStart('character-dialog', 'Character', 'character-dialog');
    ?>

    <div class="character-information">

        <h3><?php echo htmlspecialchars($character['name']); ?></h3>

        <p>Class: <?php echo htmlspecialchars($character['class_name']); ?></p>

        <table class="character-stat-table">

            <tr>
                <td>Level</td>
                <td id="dialog-player-level"><?php echo $character['level']; ?></td>
            </tr>

            <tr>
                <td>EXP</td>
                <td id="dialog-player-exp"><?php echo $character['exp']; ?></td>
            </tr>

            <tr>
                <td>Gold</td>
                <td id="dialog-player-gold"><?php echo $character['gold']; ?></td>
            </tr>

            <tr>
                <td>SP</td>
                <td id="dialog-player-sp"><?php echo $character['sp']; ?></td>
            </tr>

            <tr>
                <td>HP</td>
                <td>
                    <span id="dialog-player-hp"><?php echo $character['current_hp']; ?></span>
                    /
                    <span id="dialog-player-max-hp"><?php echo $stats['max_hp']; ?></span>
                </td>
            </tr>

            <tr>
                <td>MP</td>
                <td>
                    <span id="dialog-player-mp"><?php echo $character['current_mp']; ?></span>
                    /
                    <span id="dialog-player-max-mp"><?php echo $stats['max_mp']; ?></span>
                </td>
            </tr>

            <tr>
                <td>Attack</td>
                <td id="dialog-player-attack"><?php echo $stats['attack']; ?></td>
            </tr>

            <tr>
                <td>Defense</td>
                <td id="dialog-player-defense"><?php echo $stats['defense']; ?></td>
            </tr>

            <tr>
                <td>Speed</td>
                <td id="dialog-player-speed"><?php echo $stats['speed']; ?></td>
            </tr>

            <tr>
                <td>Critical Rate</td>
                <td><?php echo number_format($stats['crit_rate'] * 100, 2); ?>%</td>
            </tr>

            <tr>
                <td>Critical Damage</td>
                <td><?php echo number_format($stats['crit_damage'] * 100, 2); ?>%</td>
            </tr>

        </table>

    </div>

    <?php
    renderDialogEnd();
}