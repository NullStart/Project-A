<?php
/**
 * renders shared administration navigation and page structure.
 * authentication and authorization remain in individual pages.
 */
function renderAdminHeader($title, $active = '', $base = '../'){
    $navigation = [
        'Overview' => ['dashboard' => ['Dashboard', 'index.php']],
        'Game Content' => [
            'items' => ['Item Management', 'items.php'],
            'monsters' => ['Monster Management', 'monsters.php'],
            'zones' => ['Zone Management', 'zones.php'],
            'skills' => ['Skill Management', 'skills.php'],
            'classes' => ['Class Management', 'classes.php']
        ],
        'Player Management' => ['players' => ['Players', 'players.php']],
        'Administration' => [
            'data' => ['Game Data', 'data.php'],
            'logs' => ['Administrator Logs', 'logs.php']
        ]
    ];
    $safe_title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $admin_path = $base . 'admin/';
    $username = htmlspecialchars($_SESSION['username'] ?? 'Administrator', ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $safe_title; ?> - Project-A</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($base); ?>css/admin.css">
</head>
<body class="admin-layout">
    <header class="admin-header">
        <h2>Project-A Admin Panel</h2>
        <p>Administrator: <?php echo $username; ?></p>
        <nav aria-label="Administration">
            <?php foreach ($navigation as $links){ ?>
                <?php foreach ($links as $key => $link){ ?>
                    <a href="<?php echo htmlspecialchars($admin_path . $link[1]); ?>"
                       <?php echo $active === $key ? 'aria-current="page"' : ''; ?>>
                        <?php echo htmlspecialchars($link[0]); ?>
                    </a>
                <?php } ?>
            <?php } ?>
            <a href="<?php echo htmlspecialchars($base); ?>character.php">Back to Game</a>
        </nav>
    </header>
    <main class="admin-main">
        <header class="page-header"><h1><?php echo $safe_title; ?></h1></header>
    <?php
}

function renderAdminFooter(){
    ?>
        <footer class="admin-footer">Project-A &middot; Administration &middot; v0.1.2</footer>
    </main>
</body>
</html>
    <?php
}
