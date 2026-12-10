<?php

session_start();

require_once __DIR__ . '/config/database.php';
//Only authenticated users are allowed to add projects.
if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}
//Generate a CSRF token to protect the project form.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = '';
//Restrict project phases to the values required by the specification.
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
        //Store the project securely and assign it to the logged-in user.
        $stmt = $pdo->prepare(
            'INSERT INTO projects
                (title, start_date, end_date, short_description, phase, uid)
             VALUES
                (:title, :start_date, :end_date, :short_description, :phase, :uid)'
        );

        $stmt->execute([
            'title' => $title,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'short_description' => $shortDescription,
            'phase' => $phase,
            'uid' => (int) $_SESSION['uid']
        ]);

        $success = 'Project added successfully.';

        $title = '';
        $startDate = '';
        $endDate = '';
        $shortDescription = '';
        $phase = '';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Project | Software Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>Add Project</h1>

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

    <?php if ($success !== ''): ?>
        <p><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="add_project.php">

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
                value="<?= htmlspecialchars($title ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="start_date">Start date</label>
            <input
                type="date"
                id="start_date"
                name="start_date"
                required
                value="<?= htmlspecialchars($startDate ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="end_date">End date</label>
            <input
                type="date"
                id="end_date"
                name="end_date"
                required
                value="<?= htmlspecialchars($endDate ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="short_description">Short description</label>
            <textarea
                id="short_description"
                name="short_description"
                maxlength="255"
                required
            ><?= htmlspecialchars($shortDescription ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div>
            <label for="phase">Project phase</label>
            <select id="phase" name="phase" required>
                <option value="">Select a phase</option>

                <?php foreach ($allowedPhases as $allowedPhase): ?>
                    <option
                        value="<?= htmlspecialchars($allowedPhase, ENT_QUOTES, 'UTF-8') ?>"
                        <?= ($phase ?? '') === $allowedPhase ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(ucfirst($allowedPhase), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit">Add Project</button>

    </form>

</main>

</body>
</html>