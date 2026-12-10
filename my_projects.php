<?php

session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT
        pid,
        title,
        start_date,
        end_date,
        short_description,
        phase
     FROM projects
     WHERE uid = :uid
     ORDER BY start_date DESC'
);

$stmt->execute([
    'uid' => (int) $_SESSION['uid']
]);

$projects = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Projects | Software Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>My Projects</h1>

    <nav>
        <a href="index.php">All Projects</a>
        <a href="add_project.php">Add Project</a>
        <a href="my_projects.php">My Projects</a>
        <a href="logout.php">Log Out</a>
    </nav>
</header>

<main>

    <?php if (empty($projects)): ?>
        <p>You have not added any projects yet.</p>
    <?php else: ?>

        <?php foreach ($projects as $project): ?>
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
                    <?= htmlspecialchars($project['short_description'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <a href="edit_project.php?id=<?= (int) $project['pid'] ?>">
                    Edit Project
                </a>
            </article>
        <?php endforeach; ?>

    <?php endif; ?>

</main>

</body>
</html>