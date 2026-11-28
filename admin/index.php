<?php
/**
 * displays the administration dashboard.
 * provides centralized access to game content, player management,
 * data synchronization, and administrator operation history.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/admin_layout.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

$sections = [
    'Game Content' => [
        [
            'title' => 'Item Management',
            'description' => 'Create and modify items, equipment, and consumables.',
            'link' => 'items.php'
        ],
        [
            'title' => 'Monster Management',
            'description' => 'Manage monster attributes, sprites, drops, and skills.',
            'link' => 'monsters.php'
        ],
        [
            'title' => 'Zone Management',
            'description' => 'Configure zones, encounters, and monster spawn weights.',
            'link' => 'zones.php'
        ],
        [
            'title' => 'Skill Management',
            'description' => 'Create and modify combat skills and skill icons.',
            'link' => 'skills.php'
        ],
        [
            'title' => 'Class Management',
            'description' => 'View character classes and configure skill assignments.',
            'link' => 'classes.php'
        ]
    ],

    'Player Management' => [
        [
            'title' => 'Player Management',
            'description' => 'Search characters, inspect inventories, and grant items.',
            'link' => 'players.php'
        ]
    ],

    'Administration' => [
        [
            'title' => 'Game Data',
            'description' => 'Export game definitions and refresh the database from CSV files.',
            'link' => 'data.php'
        ],
        [
            'title' => 'Administrator Logs',
            'description' => 'Review recorded administrator operations.',
            'link' => 'logs.php'
        ]
    ]
];

renderAdminHeader('Dashboard', 'dashboard');
?>

<div class="dashboard-welcome">

    <h2>
        Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Administrator'); ?>
    </h2>

    <p>Manage game content and player data from the administration panel.</p>

</div>

<?php foreach ($sections as $heading => $cards){ ?>

    <h2><?php echo htmlspecialchars($heading); ?></h2>

    <div class="dashboard-grid">

        <?php foreach ($cards as $card){ ?>

            <a class="dashboard-card"
               href="<?php echo htmlspecialchars($card['link']); ?>">

                <span class="card-category">
                    <?php echo htmlspecialchars($heading); ?>
                </span>

                <h3><?php echo htmlspecialchars($card['title']); ?></h3>

                <p><?php echo htmlspecialchars($card['description']); ?></p>

            </a>

        <?php } ?>

    </div>

<?php } ?>

<?php renderAdminFooter(); ?>