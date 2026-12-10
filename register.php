<?php

require_once __DIR__ . '/config/database.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
//Validate the registration details on the server.
    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be between 3 and 50 characters.';
    }

    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare(
            'SELECT uid FROM users
             WHERE username = :username OR email = :email'
        );

        $check->execute([
            'username' => $username,
            'email' => $email
        ]);

        if ($check->fetch()) {
            $errors[] = 'That username or email address is already registered.';
        } else {
        //Hash the password before storing it in the database for security.
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO users (username, password, email)
                 VALUES (:username, :password, :email)'
            );

            $stmt->execute([
                'username' => $username,
                'password' => $passwordHash,
                'email' => $email
            ]);

            $success = 'Registration successful. You can now log in.';

            $username = '';
            $email = '';
        }    
       
        }
    }
    
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Software Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>Register</h1>

    <nav>
        <a href="index.php">All Projects</a>
        <a href="register.php">Register</a>
        <a href="login.php">Log In</a>
    </nav>
</header>

<main>

    <?php if (!empty($errors)): ?>
        <section>
            <h2>Please correct the following:</h2>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="register.php">
        <div>
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                minlength="3"
                maxlength="50"
                required
                value="<?= htmlspecialchars($username ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="email">Email address</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="100"
                required
                value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                required
            >
        </div>

        <button type="submit">Create account</button>
    </form>

</main>

</body>
</html>