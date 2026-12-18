
<?php
session_start();
include "db.php";

// Check login
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$successMessage = "";
$errorMessage = "";

// Handle Add Employee and Delete Employee
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        $errorMessage = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';

        // ADD EMPLOYEE
        if ($action === "add") {

            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $designation = trim($_POST['designation'] ?? '');
            $salary = trim($_POST['salary'] ?? '');

            if (
                $name === '' ||
                $phone === '' ||
                $designation === '' ||
                $salary === ''
            ) {
                $errorMessage = "Please fill in all employee details.";

            } elseif (!preg_match('/^[0-9]{7,15}$/', $phone)) {
                $errorMessage = "Please enter a valid phone number.";

            } elseif (!is_numeric($salary) || (float)$salary < 0) {
                $errorMessage = "Please enter a valid salary.";

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO sal (name, phone, designation, salary)
                     VALUES (?, ?, ?, ?)"
                );

                $salaryValue = (float)$salary;

                $stmt->bind_param(
                    "sssd",
                    $name,
                    $phone,
                    $designation,
                    $salaryValue
                );

                if ($stmt->execute()) {
                    header("Location: home.php?added=1");
                    exit();
                } else {
                    $errorMessage = "Unable to add employee. Please try again.";
                }

                $stmt->close();
            }
        }

        // DELETE EMPLOYEE
        elseif ($action === "delete") {

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

            if (!$id || $id <= 0) {
                $errorMessage = "Invalid employee ID.";
            } else {

                $stmt = $conn->prepare("DELETE FROM sal WHERE id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    header("Location: home.php?deleted=1");
                    exit();
                } else {
                    $errorMessage = "Unable to delete employee.";
                }

                $stmt->close();
            }
        }
    }
}

// Success messages
if (isset($_GET['added'])) {
    $successMessage = "Employee added successfully.";
} elseif (isset($_GET['updated'])) {
    $successMessage = "Employee updated successfully.";
} elseif (isset($_GET['deleted'])) {
    $successMessage = "Employee deleted successfully.";
}

// Search and designation filter
$search = trim($_GET['search'] ?? '');
$designationFilter = trim($_GET['designation'] ?? '');

$keyword = "%" . $search . "%";

// Pagination
$limit = 5;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $limit;

// Build dynamic WHERE conditions
$conditions = [];
$params = [];
$types = "";

if ($search !== '') {
    $conditions[] = "(name LIKE ? OR phone LIKE ? OR designation LIKE ?)";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

    $types .= "sss";
}

if ($designationFilter !== '') {
    $conditions[] = "designation = ?";

    $params[] = $designationFilter;
    $types .= "s";
}

$where = "";

if (!empty($conditions)) {
    $where = " WHERE " . implode(" AND ", $conditions);
}

// Dashboard statistics
$totalEmployeesResult = $conn->query(
    "SELECT COUNT(*) AS total FROM sal"
);

$totalEmployees = $totalEmployeesResult->fetch_assoc()['total'];

$totalSalaryResult = $conn->query(
    "SELECT SUM(salary) AS total_salary FROM sal"
);

$totalSalary = $totalSalaryResult->fetch_assoc()['total_salary'] ?? 0;

$totalDesignationsResult = $conn->query(
    "SELECT COUNT(DISTINCT designation) AS total
     FROM sal
     WHERE designation != ''"
);

$totalDesignations = $totalDesignationsResult->fetch_assoc()['total'];

// Fetch designation list
$designationList = $conn->query(
    "SELECT DISTINCT designation
     FROM sal
     WHERE designation != ''
     ORDER BY designation ASC"
);

// Count filtered employees
$countSql = $conn->prepare(
    "SELECT COUNT(*) AS total FROM sal" . $where
);

if (!empty($params)) {
    $countSql->bind_param($types, ...$params);
}

$countSql->execute();

$totalRecords = $countSql->get_result()->fetch_assoc()['total'];

$countSql->close();

// Calculate pagination
$totalPages = (int)ceil($totalRecords / $limit);

// Correct page if it exceeds the available pages
if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

// Fetch employees
$employeeSql = $conn->prepare(
    "SELECT id, name, phone, designation, salary
     FROM sal" . $where . "
     ORDER BY id DESC
     LIMIT ? OFFSET ?"
);

$fetchParams = $params;
$fetchTypes = $types . "ii";

$fetchParams[] = $limit;
$fetchParams[] = $offset;

$employeeSql->bind_param($fetchTypes, ...$fetchParams);

$employeeSql->execute();
$employees = $employeeSql->get_result();

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Pagination URL parameters
$paginationParams = [
    'search' => $search,
    'designation' => $designationFilter
];

$paginationParams = array_filter(
    $paginationParams,
    function ($value) {
        return $value !== '';
    }
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Employee Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background-color: #f4f6f9;
        }

        .navbar {
            background-color: #212529;
        }

        .dashboard-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .dashboard-card h6 {
            color: #6c757d;
        }

        .dashboard-card h3 {
            font-weight: 700;
        }

        .main-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .table th {
            background-color: #212529;
            color: white;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .section-title {
            font-weight: 600;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark">
    <div class="container-fluid px-4">

        <a class="navbar-brand fw-bold" href="home.php">
            Employee Management System
        </a>

        <div class="d-flex align-items-center gap-3">

            <span class="text-white">
                Welcome, <?= e($_SESSION['email']) ?>
            </span>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Logout
            </a>

        </div>
    </div>
</nav>


<div class="container-fluid px-4 py-4">

    <!-- MESSAGES -->
    <?php if ($successMessage !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= e($successMessage) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= e($errorMessage) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>
    <?php endif; ?>


    <!-- DASHBOARD STATISTICS -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card dashboard-card p-3">
                <h6>Total Employees</h6>
                <h3><?= e($totalEmployees) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card p-3">
                <h6>Total Salary</h6>
                <h3>₹<?= number_format((float)$totalSalary, 2) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card p-3">
                <h6>Total Designations</h6>
                <h3><?= e($totalDesignations) ?></h3>
            </div>
        </div>

    </div>


    <!-- ADD EMPLOYEE -->
    <div class="card main-card mb-4">

        <div class="card-body p-4">

            <h5 class="section-title mb-3">
                Add New Employee
            </h5>

            <form method="POST" action="home.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($csrfToken) ?>">

                <input type="hidden"
                       name="action"
                       value="add">

                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">Employee Name</label>

                        <input type="text"
                               name="name"
                               class="form-control"
                               placeholder="Enter employee name"
                               maxlength="100"
                               required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Phone Number</label>

                        <input type="tel"
                               name="phone"
                               class="form-control"
                               placeholder="Enter phone number"
                               pattern="[0-9]{7,15}"
                               maxlength="15"
                               required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Designation</label>

                        <input type="text"
                               name="designation"
                               class="form-control"
                               placeholder="Enter designation"
                               maxlength="100"
                               required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Salary</label>

                        <input type="number"
                               name="salary"
                               class="form-control"
                               placeholder="Enter salary"
                               min="0"
                               step="0.01"
                               required>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            Add Employee
                        </button>
                    </div>

                </div>

            </form>

        </div>
    </div>


    <!-- EMPLOYEE RECORDS -->
    <div class="card main-card">

        <div class="card-body p-4">

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap gap-2 mb-3">

                <h5 class="section-title mb-0">
                    Employee Records
                </h5>

                <span class="text-muted">
                    <?= e($totalRecords) ?> matching records
                </span>

            </div>


            <!-- SEARCH AND FILTER -->
            <form method="GET" action="home.php" class="mb-3">

                <div class="row g-2">

                    <div class="col-md-5">

                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search name, phone or designation..."
                               value="<?= e($search) ?>">

                    </div>

                    <div class="col-md-4">

                        <select name="designation" class="form-select">

                            <option value="">
                                All Designations
                            </option>

                            <?php while ($designation = $designationList->fetch_assoc()): ?>

                                <option
                                    value="<?= e($designation['designation']) ?>"
                                    <?= $designationFilter === $designation['designation'] ? 'selected' : '' ?>
                                >
                                    <?= e($designation['designation']) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <div class="col-md-3 d-flex gap-2">

                        <button type="submit" class="btn btn-primary">
                            Search
                        </button>

                        <a href="home.php" class="btn btn-secondary">
                            Reset
                        </a>

                    </div>

                </div>

            </form>


            <!-- CSV EXPORT -->
            <div class="mb-3">

                <a href="export.php?<?= e(http_build_query([
                    'search' => $search,
                    'designation' => $designationFilter
                ])) ?>"
                   class="btn btn-success">

                    Download Employee CSV

                </a>

            </div>


            <!-- EMPLOYEE TABLE -->
            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Designation</th>
                            <th>Salary</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($employees->num_rows > 0): ?>

                            <?php while ($row = $employees->fetch_assoc()): ?>

                                <tr>

                                    <td><?= e($row['id']) ?></td>

                                    <td><?= e($row['name']) ?></td>

                                    <td><?= e($row['phone']) ?></td>

                                    <td><?= e($row['designation']) ?></td>

                                    <td>
                                        ₹<?= number_format((float)$row['salary'], 2) ?>
                                    </td>

                                    <td>

                                        <div class="d-flex gap-2">

                                            <a href="edit.php?id=<?= (int)$row['id'] ?>"
                                               class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <form method="POST"
                                                  action="home.php"
                                                  onsubmit="return confirm('Are you sure you want to delete this employee?');">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= e($csrfToken) ?>">

                                                <input type="hidden"
                                                       name="action"
                                                       value="delete">

                                                <input type="hidden"
                                                       name="id"
                                                       value="<?= (int)$row['id'] ?>">

                                                <button type="submit"
                                                        class="btn btn-danger btn-sm">
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    No employee records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- PAGINATION -->
            <?php if ($totalPages > 1): ?>

                <nav aria-label="Employee pagination">

                    <ul class="pagination justify-content-center mt-4">

                        <!-- PREVIOUS -->
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                            <a class="page-link"
                               href="?<?= e(http_build_query(
                                   array_merge($paginationParams, [
                                       'page' => max(1, $page - 1)
                                   ])
                               )) ?>">

                                Previous

                            </a>

                        </li>


                        <!-- PAGE NUMBERS -->
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                            <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                                <a class="page-link"
                                   href="?<?= e(http_build_query(
                                       array_merge($paginationParams, [
                                           'page' => $i
                                       ])
                                   )) ?>">

                                    <?= $i ?>

                                </a>

                            </li>

                        <?php endfor; ?>


                        <!-- NEXT -->
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                            <a class="page-link"
                               href="?<?= e(http_build_query(
                                   array_merge($paginationParams, [
                                       'page' => min($totalPages, $page + 1)
                                   ])
                               )) ?>">

                                Next

                            </a>

                        </li>

                    </ul>

                </nav>

            <?php endif; ?>

        </div>
    </div>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js">
</script>

</body>
</html>

<?php
$employeeSql->close();
$conn->close();
?>
