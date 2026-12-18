
<?php
session_start();
include "db.php";

if (isset($_SESSION['email'])) {
    header("Location: home.php");
    exit();
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$error = "";

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    if (!isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid request. Please try again.";
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === "" || $password === "") {
            $error = "Please enter email and password.";
        } else {

            $sql = $conn->prepare(
                "SELECT password FROM emp WHERE email = ?"
            );

            $sql->bind_param("s", $email);
            $sql->execute();
            $sql->store_result();

            if ($sql->num_rows === 1) {

                $sql->bind_result($hashedPassword);
                $sql->fetch();

                if (password_verify($password, $hashedPassword)) {

                    session_regenerate_id(true);

                    $_SESSION['email'] = $email;
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: home.php");
                    exit();

                }
            }

            $error = "Invalid email or password.";
            $sql->close();
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employee Login</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<main class="container col-md-5 mt-5">
    <div class="card shadow p-4">

        <h3 class="text-center mb-4">Login</h3>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">
                Registration successful! Please login.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email"
                       class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password"
                       class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Login
            </button>

            <p class="text-center mt-3">
                Don't have an account?
                <a href="register.php">Register here</a>
            </p>

        </form>

    </div>
</main>

</body>
</html>
