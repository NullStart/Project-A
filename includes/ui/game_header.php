<?php
/**
 * provides shared navigation for the game interface.
 * supports independent game pages and popup windows
 * using the same navigation structure.
 */

function renderGameHeader($character, $current_page){
    $character_id = (int)$character['id'];

    $pages = [
        'world_map' => 'World Map',
        'adventure' => 'Adventure',
        'character' => 'Character',
        'inventory' => 'Inventory',
        'skills' => 'Skills',
        'settings' => 'Settings'
    ];

    $dialogs = [
        'character',
        'inventory',
        'skills',
        'settings'
    ];
    ?>

    <header class="game-header">
        <div class="game-header-title">

            <h1>Idle Adventure</h1>

            <a href="logout.php">Logout</a>
        </div>

        <nav class="game-nav">
            <?php foreach ($pages as $page => $name){ ?>

                <?php if (in_array($page, $dialogs, true)){ ?>

                    <button type="button" data-open-dialog="<?php echo $page; ?>-dialog">
                        <?php echo $name; ?>
                    </button>

                <?php } else { ?>

                    <a href="<?php echo $page; ?>.php?character_id=<?php echo $character_id; ?>"
                       class="<?php echo $current_page === $page ? 'active-page' : ''; ?>">

                        <?php echo $name; ?>

                    </a>
                <?php } ?>
            <?php } ?>

            <a href="character.php">Character Selection</a>
        </nav>
    </header>

    <hr>
    <?php
}