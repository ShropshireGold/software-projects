<?php

session_start();

require_once __DIR__ . '/config/database.php';

$search = trim($_GET['search'] ?? '');

//Search projects by partial title or exact start date.
if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT pid, title, start_date, short_description
         FROM projects
         WHERE title LIKE :search
            OR start_date = :start_date
         ORDER BY start_date DESC'
    );

    $stmt->execute([
        'search' => '%' . $search . '%',
        'start_date' => $search
    ]);
} else {
    $stmt = $pdo->query(
        'SELECT pid, title, start_date, short_description
         FROM projects
         ORDER BY start_date DESC'
    );
}

$projects = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Software Projects</title>
     <link rel="stylesheet" href="style.css">
    </head>
<body>

<header>
    <h1>Software Projects</h1>

   <nav>
    <a href="index.php">All Projects</a>

    <?php if (isset($_SESSION['uid'])): ?>
        <span>
            Welcome,
            <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
        </span>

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
    <h2>All Projects</h2>

    <form method="get" action="index.php">
    <div>
        <label for="search">Search by project title or start date</label>
        <input
            type="text"
            id="search"
            name="search"
            placeholder="e.g. Customer or 2027-01-11"
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
        >
        <button type="submit">Search</button>
        <a href="index.php">Clear search</a>
    </div>
</form>

   <?php if (empty($projects)): ?>

    <?php if ($search !== ''): ?>
        <p>No projects matched your search.</p>
    <?php else: ?>
        <p>No projects are currently available.</p>
    <?php endif; ?>

<?php else: ?>
<!-- Display each project returned from the database. -->
    <?php foreach ($projects as $project): ?>
        <article>
            <h3>
                <?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>
            </h3>

            <p>
                <strong>Start date:</strong>
                <?= htmlspecialchars($project['start_date'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <?= htmlspecialchars($project['short_description'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <a href="project.php?id=<?= (int) $project['pid'] ?>">
                View project details
            </a>
        </article>
    <?php endforeach; ?>

<?php endif; ?>

</main>
</body>
</html>
