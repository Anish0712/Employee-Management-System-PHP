
<?php
session_start();
include "db.php";

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$error = "";

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    if (!isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid request. Please try again.";
    } else {

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === "" || $phone === "" || $email === "" || $password === "") {
            $error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email.";
        } elseif (!preg_match('/^[0-9]{7,15}$/', $phone)) {
            $error = "Enter a valid phone number (7-15 digits).";
        } elseif (strlen($password) < 8) {
            $error = "Password must contain at least 8 characters.";
        } else {

            $check = $conn->prepare("SELECT email FROM emp WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error = "Email is already registered.";
            } else {

                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

                $sql = $conn->prepare(
                    "INSERT INTO emp(name, phone, email, password)
                     VALUES (?, ?, ?, ?)"
                );

                $sql->bind_param(
                    "ssss",
                    $name,
                    $phone,
                    $email,
                    $hashedPassword
                );

                if ($sql->execute()) {
                    header("Location: login.php?registered=1");
                    exit();
                } else {
                    $error = "Registration failed. Please try again.";
                }

                $sql->close();
            }

            $check->close();
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employee Registration</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<main class="container col-md-5 mt-5">
    <div class="card shadow p-4">
        <h3 class="text-center mb-4">Create Account</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                       required maxlength="100">
            </div>

            <div class="mb-3">
                <label class="form-label">Phone</label>
                <input type="tel" name="phone" class="form-control"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                       required maxlength="15">
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password"
                       class="form-control" required minlength="8">
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Register
            </button>

            <p class="text-center mt-3">
                Already registered?
                <a href="login.php">Login here</a>
            </p>

        </form>
    </div>
</main>

</body>
</html>
