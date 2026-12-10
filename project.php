<?php

session_start();

require_once __DIR__ . '/config/database.php';

$pid = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$pid) {
    http_response_code(400);
    exit('Invalid project ID.');
}

$stmt = $pdo->prepare(
    'SELECT
        projects.pid,
        projects.title,
        projects.start_date,
        projects.end_date,
        projects.short_description,
        projects.phase,
        users.email
     FROM projects
     JOIN users ON projects.uid = users.uid
     WHERE projects.pid = :pid'
);

$stmt->execute([
    'pid' => $pid
]);

$project = $stmt->fetch();

if (!$project) {
    http_response_code(404);
    exit('Project not found.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Details | Software Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>Project Details</h1>

    <nav>
        <a href="index.php">All Projects</a>

        <?php if (isset($_SESSION['uid'])): ?>
            <a href="add_project.php">Add Project</a>
            <a href="my_projects.php">My Projects</a>
            <a href="logout.php">Log Out</a>
        <?php else: ?>
            <a href="register.php">Register</a>
            <a href="login.php">Log In</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <article>
        <h2>
            <?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>
        </h2>

        <p>
            <strong>Start date:</strong>
            <?= htmlspecialchars($project['start_date'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>End date:</strong>
            <?= htmlspecialchars($project['end_date'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Phase:</strong>
            <?= htmlspecialchars(ucfirst($project['phase']), ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Description:</strong>
            <?= htmlspecialchars($project['short_description'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Project owner email:</strong>
            <?= htmlspecialchars($project['email'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    </article>

    <p>
        <a href="index.php">Back to all projects</a>
    </p>
</main>

</body>
</html>