<?php

session_start();

require_once __DIR__ . '/config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
    //Retrieve the user securely using a prepared SQL statement.    
    $stmt = $pdo->prepare(
            'SELECT uid, username, password
             FROM users
             WHERE username = :username'
        );

        $stmt->execute([
            'username' => $username
        ]);

        $user = $stmt->fetch();

       //Verify the submitted password against the stored password hash.
        if ($user && password_verify($password, $user['password'])) {
        //Regenerate the session ID after login to reduce session fixation risk.    
        session_regenerate_id();

            $_SESSION['uid'] = (int) $user['uid'];
            $_SESSION['username'] = $user['username'];

            header('Location: index.php');
            exit;
        }

        $error = 'Invalid username or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | Software Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>Log In</h1>

    <nav>
        <a href="index.php">All Projects</a>
        <a href="register.php">Register</a>
        <a href="login.php">Log In</a>
    </nav>
</header>

<main>

    <?php if ($error !== ''): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <div>
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                required
                autocomplete="username"
            >
        </div>

        <div>
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
            >
        </div>

        <button type="submit">Log In</button>
    </form>

</main>

</body>
</html>