<?php
/**
 * displays player characters and their account information.
 * allows administrators to search for characters and access
 * individual player inventory management pages.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin.php';

requireLogin($conn, '../login.html');
requireAdmin($conn);

// read search keyword
$search = $_GET['search'] ?? '';

if (!is_string($search)){
    $search = '';
}

$search = trim($search);

// load player characters
$sql = "SELECT c.id AS character_id,
               c.name AS character_name,
               c.level,
               c.exp,
               c.gold,
               c.current_hp,
               c.current_mp,
               u.id AS user_id,
               u.username,
               cl.name AS class_name
        FROM characters c
        JOIN users u ON c.user_id = u.id
        JOIN classes cl ON c.class_id = cl.id";

// apply search conditions
if ($search !== ''){
    $sql .= " WHERE (
                  u.username LIKE ?
                  OR c.name LIKE ?
                  OR u.id = ?
                  OR c.id = ?
              )";
}

$sql .= " ORDER BY u.id, c.id";

$stmt = mysqli_prepare($conn, $sql);

if ($search !== ''){
    $keyword = '%' . $search . '%';

    $search_id = filter_var(
        $search,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($search_id === false){
        $search_id = 0;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssii",
        $keyword,
        $keyword,
        $search_id,
        $search_id
    );
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

mysqli_stmt_close($stmt);

require_once __DIR__ . '/../includes/admin_layout.php';
renderAdminHeader('Player Management', 'players', '../');
?>

    <p>
        <a href="index.php">Back to Admin Panel</a>
    </p>

    <h2>Search Players</h2>

    <form action="players.php" method="GET">

        <input type="text"
               name="search"
               placeholder="Username, character name or ID"
               value="<?php echo htmlspecialchars($search); ?>">

        <button type="submit">Search</button>

        <a href="players.php">Reset</a>

    </form>

    <p>
        Characters Found:
        <?php echo mysqli_num_rows($result); ?>
    </p>

    <div class="table-container">
<table>

        <thead>
            <tr>
                <th>User ID</th>
                <th>Username</th>
                <th>Character ID</th>
                <th>Character Name</th>
                <th>Class</th>
                <th>Level</th>
                <th>EXP</th>
                <th>Gold</th>
                <th>HP</th>
                <th>MP</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($player = mysqli_fetch_assoc($result)){ ?>

            <tr>

                <td><?php echo $player['user_id']; ?></td>

                <td>
                    <?php echo htmlspecialchars($player['username']); ?>
                </td>

                <td><?php echo $player['character_id']; ?></td>

                <td>
                    <?php echo htmlspecialchars($player['character_name']); ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($player['class_name']); ?>
                </td>

                <td><?php echo $player['level']; ?></td>

                <td><?php echo $player['exp']; ?></td>

                <td><?php echo $player['gold']; ?></td>

                <td><?php echo $player['current_hp']; ?></td>

                <td><?php echo $player['current_mp']; ?></td>

                <td>
                    <a href="player_inventory.php?id=<?php echo $player['character_id']; ?>">
                        Inventory
                    </a>
                </td>

            </tr>

        <?php } ?>

        <?php if (mysqli_num_rows($result) === 0){ ?>

            <tr>
                <td colspan="11">No characters found.</td>
            </tr>

        <?php } ?>

        </tbody>

    </table>
</div>

<?php renderAdminFooter(); ?>
