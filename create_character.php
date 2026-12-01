<?php
/**
 * displays the character creation form.
 * all new characters start as beginners
 * and can advance to a class at level 10.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin($conn);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Create Character - Idle Adventure</title>
</head>

<body>

    <h1>Idle Adventure</h1>
    <h2>Create Character</h2>

    <form action="actions/create_character.php" method="POST">

        <div>
            <label for="name">Character Name:</label>

            <input type="text" id="name" name="name" required>
        </div>

        <p>Class: Beginner</p>

        <p>
            Reach level 10 and visit the Village Chief
            to choose your class.
        </p>

        <input type="submit" value="Create Character">

    </form>

    <p>
        <a href="character.php">Go Back</a>
    </p>

</body>

</html>

<?php mysqli_close($conn); ?>