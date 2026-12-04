<?php
/**
 * displays automatic potion settings in a shared game dialog.
 * reuses the existing settings action and prevents configuration
 * changes while the character is actively adventuring.
 */

require_once __DIR__ . '/game_dialog.php';
require_once __DIR__ . '/../../simulation/controller.php';

function renderSettingsDialog($conn, $character, $csrf_token){
    $character_id = (int)$character['id'];

    $auto_hp_percent = (int)($character['auto_hp_percent'] ?? 50);
    $auto_mp_percent = (int)($character['auto_mp_percent'] ?? 30);

    $adventure = getAdventureState($conn, $character_id);
    $active = ($adventure['status'] ?? 'idle') === 'active';

    renderDialogStart('settings-dialog', 'Settings', 'settings-dialog');
    ?>

    <form method="POST" action="actions/save_settings.php">

        <input type="hidden" name="character_id"
               value="<?php echo $character_id; ?>">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($csrf_token); ?>">

        <h3>Auto Potion</h3>
        <?php if (filter_input(INPUT_GET, 'saved', FILTER_VALIDATE_INT) === 1 &&
          filter_input(INPUT_GET, 'dialog') === 'settings'){ ?>

        <p class="settings-success">Settings saved.</p>

        <?php } ?>

        <?php if ($active){ ?>

            <p class="settings-warning">
                Stop your adventure before changing settings.
            </p>

        <?php } ?>

        <div class="setting-row">

            <div class="setting-header">

                <label for="auto-hp-percent">Auto HP Potion</label>

                <output id="hp-percent-value"></output>

            </div>

            <input type="range"
                   id="auto-hp-percent"
                   name="auto_hp_percent"
                   min="0"
                   max="100"
                   step="5"
                   value="<?php echo $auto_hp_percent; ?>"
                   <?php if ($active){ echo 'disabled'; } ?>>

            <div class="range-labels">
                <span>OFF</span>
                <span>25%</span>
                <span>50%</span>
                <span>75%</span>
                <span>100%</span>
            </div>

        </div>

        <hr>

        <div class="setting-row">

            <div class="setting-header">

                <label for="auto-mp-percent">Auto MP Potion</label>

                <output id="mp-percent-value"></output>

            </div>

            <input type="range"
                   id="auto-mp-percent"
                   name="auto_mp_percent"
                   min="0"
                   max="100"
                   step="5"
                   value="<?php echo $auto_mp_percent; ?>"
                   <?php if ($active){ echo 'disabled'; } ?>>

            <div class="range-labels">
                <span>OFF</span>
                <span>25%</span>
                <span>50%</span>
                <span>75%</span>
                <span>100%</span>
            </div>

        </div>

        <hr>

        <div class="dialog-actions">

            <button type="submit"
                <?php if ($active){ echo 'disabled'; } ?>>
                Save Settings
            </button>

        </div>

    </form>

    <?php
    renderDialogEnd();
}