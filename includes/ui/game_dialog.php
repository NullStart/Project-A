<?php
/**
 * provides shared dialog components for game interfaces.
 * renders consistent window headers and content containers
 * for character, inventory, skills, and settings windows.
 */

// render the beginning of a game dialog
function renderDialogStart($id, $title, $class = ''){
    ?>

    <dialog id="<?php echo htmlspecialchars($id); ?>"
            class="game-dialog <?php echo htmlspecialchars($class); ?>">

        <div class="dialog-header">

            <h2><?php echo htmlspecialchars($title); ?></h2>

            <button type="button" class="dialog-close" data-close-dialog>
                Close
            </button>

        </div>

        <div class="dialog-content">

    <?php
}

// render the end of a game dialog
function renderDialogEnd(){
    ?>

        </div>

    </dialog>

    <?php
}