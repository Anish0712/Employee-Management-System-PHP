
<?php
session_start();
include "db.php";

// Check login
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

// Validate employee ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: home.php");
    exit();
}

// Generate CSRF token
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$error = "";

// Fetch employee details
$sql = $conn->prepare("SELECT * FROM sal WHERE id = ?");
$sql->bind_param("i", $id);
$sql->execute();

$result = $sql->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    header("Location: home.php");
    exit();
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $sql = $conn->prepare("DELETE FROM sal WHERE id = ?");
        $sql->bind_param("i", $id);

        if ($sql->execute()) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header("Location: home.php?deleted=1");
            exit();
        } else {
            $error = "Unable to delete employee. Please try again.";
        }
    }
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!doctype html>
<html lang="en">
<head>
    <title>Delete Employee</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<main class="container col-md-5 mt-5">
    <div class="card shadow p-4">

        <h3 class="text-center text-danger mb-3">
            Delete Employee
        </h3>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>

        <div class="alert alert-warning">
            Are you sure you want to delete this employee?
            This action cannot be undone.
        </div>

        <p><strong>ID:</strong> <?= (int)$user['id'] ?></p>
        <p><strong>Name:</strong> <?= escape($user['name']) ?></p>
        <p><strong>Designation:</strong> <?= escape($user['designation']) ?></p>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>"
            >

            <button type="submit" class="btn btn-danger w-100">
                Yes, Delete Employee
            </button>

            <a href="home.php" class="btn btn-secondary w-100 mt-2">
                Cancel
            </a>

        </form>

    </div>
</main>

</body>
</html>
