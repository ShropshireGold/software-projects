<?php

session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$pid = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$pid) {
    http_response_code(400);
    exit('Invalid project ID.');
}
//Retrieve the project only if it belongs to the logged-in user.
$stmt = $pdo->prepare(
    'SELECT
        pid,
        title,
        start_date,
        end_date,
        short_description,
        phase
     FROM projects
     WHERE pid = :pid
       AND uid = :uid'
);

$stmt->execute([
    'pid' => $pid,
    'uid' => (int) $_SESSION['uid']
]);

$project = $stmt->fetch();

//Deny access if the project does not belong to the logged-in user.
if (!$project) {
    http_response_code(403);
    exit('You are not authorised to edit this project.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];

$allowedPhases = [
    'design',
    'development',
    'testing',
    'deployment',
    'complete'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        $csrfToken === '' ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    $title = trim($_POST['title'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $shortDescription = trim($_POST['short_description'] ?? '');
    $phase = $_POST['phase'] ?? '';

    if ($title === '' || strlen($title) > 100) {
        $errors[] = 'Please enter a project title of no more than 100 characters.';
    }

    if ($startDate === '' || $endDate === '') {
        $errors[] = 'Both start date and end date are required.';
    } elseif ($endDate < $startDate) {
        $errors[] = 'The end date cannot be before the start date.';
    }

    if ($shortDescription === '' || strlen($shortDescription) > 255) {
        $errors[] = 'Please enter a short description of no more than 255 characters.';
    }

    if (!in_array($phase, $allowedPhases, true)) {
        $errors[] = 'Please select a valid project phase.';
    }

    if (empty($errors)) {
        //Update the project only when both the project ID and owner ID match.
        $update = $pdo->prepare(
            'UPDATE projects
             SET title = :title,
                 start_date = :start_date,
                 end_date = :end_date,
                 short_description = :short_description,
                 phase = :phase
             WHERE pid = :pid
               AND uid = :uid'
        );

        $update->execute([
            'title' => $title,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'short_description' => $shortDescription,
            'phase' => $phase,
            'pid' => $pid,
            'uid' => (int) $_SESSION['uid']
        ]);

        header('Location: my_projects.php');
        exit;
    }

    $project['title'] = $title;
    $project['start_date'] = $startDate;
    $project['end_date'] = $endDate;
    $project['short_description'] = $shortDescription;
    $project['phase'] = $phase;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project | Software Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>Edit Project</h1>

    <nav>
        <a href="index.php">All Projects</a>
        <a href="my_projects.php">My Projects</a>
        <a href="logout.php">Log Out</a>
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

    <form method="post" action="edit_project.php?id=<?= (int) $pid ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <div>
            <label for="title">Project title</label>
            <input
                type="text"
                id="title"
                name="title"
                maxlength="100"
                required
                value="<?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="start_date">Start date</label>
            <input
                type="date"
                id="start_date"
                name="start_date"
                required
                value="<?= htmlspecialchars($project['start_date'], ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="end_date">End date</label>
            <input
                type="date"
                id="end_date"
                name="end_date"
                required
                value="<?= htmlspecialchars($project['end_date'], ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="short_description">Short description</label>
            <textarea
                id="short_description"
                name="short_description"
                maxlength="255"
                required
            ><?= htmlspecialchars($project['short_description'], ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div>
            <label for="phase">Project phase</label>
            <select id="phase" name="phase" required>

                <?php foreach ($allowedPhases as $allowedPhase): ?>
                    <option
                        value="<?= htmlspecialchars($allowedPhase, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $project['phase'] === $allowedPhase ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(ucfirst($allowedPhase), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <button type="submit">Update Project</button>

    </form>

</main>

</body>
</html>