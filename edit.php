
<?php
session_start();
require_once "db.php";

// Check whether the user is logged in
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token if it doesn't exist
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

// Validate employee ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: home.php");
    exit();
}

$errors = [];

// Fetch employee details
$stmt = $conn->prepare("SELECT * FROM sal WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$employee = $result->fetch_assoc();
$stmt->close();

if (!$employee) {
    header("Location: home.php?error=notfound");
    exit();
}

// Keep existing values in the form
$name = $employee['name'];
$phone = $employee['phone'];
$designation = $employee['designation'];
$salary = $employee['salary'];

// Handle update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = "Invalid request. Please refresh the page and try again.";
    }

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $salary = trim($_POST['salary'] ?? '');

    // Validate fields
    if ($name === '') {
        $errors[] = "Name is required.";
    }

    if (!preg_match('/^[0-9]{7,15}$/', $phone)) {
        $errors[] = "Enter a valid phone number (7 to 15 digits).";
    }

    if ($designation === '') {
        $errors[] = "Designation is required.";
    }

    if ($salary === '' || !is_numeric($salary) || $salary < 0) {
        $errors[] = "Enter a valid non-negative salary.";
    }

    // Update employee if there are no errors
    if (empty($errors)) {

        $stmt = $conn->prepare(
            "UPDATE sal SET name = ?, phone = ?, designation = ?, salary = ? WHERE id = ?"
        );

        $stmt->bind_param(
            "ssssi",
            $name,
            $phone,
            $designation,
            $salary,
            $id
        );

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: home.php?updated=1");
            exit();
        } else {
            $errors[] = "Unable to update employee. Please try again.";
            $stmt->close();
        }
    }
}

// Helper for safely displaying values
function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!doctype html>
<html lang="en">
<head>
    <title>Edit Employee</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container col-md-5 mt-5">

    <div class="card shadow p-4">

        <h3 class="text-center mb-4">Edit Employee</h3>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="edit.php?id=<?= (int)$id ?>" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>"
            >

            <div class="mb-3">
                <label class="form-label">Employee Name</label>
                <input
                    type="text"
                    class="form-control"
                    name="name"
                    value="<?= escape($name) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Phone</label>
                <input
                    type="tel"
                    class="form-control"
                    name="phone"
                    value="<?= escape($phone) ?>"
                    pattern="[0-9]{7,15}"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Designation</label>
                <input
                    type="text"
                    class="form-control"
                    name="designation"
                    value="<?= escape($designation) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Salary</label>
                <input
                    type="number"
                    class="form-control"
                    name="salary"
                    value="<?= escape($salary) ?>"
                    min="0"
                    step="0.01"
                    required
                >
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    Update Employee
                </button>

                <a href="home.php" class="btn btn-secondary">
                    Cancel
                </a>
            </div>

        </form>

    </div>

</div>

</body>
</html>
