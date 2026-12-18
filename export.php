
<?php
session_start();
include "db.php";

// Check login
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

// Get search and designation filters
$search = trim($_GET['search'] ?? '');
$designationFilter = trim($_GET['designation'] ?? '');

$keyword = "%" . $search . "%";

// Build SQL conditions
$conditions = [];
$params = [];
$types = "";

if ($search !== "") {
    $conditions[] = "(name LIKE ? OR phone LIKE ? OR designation LIKE ?)";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

    $types .= "sss";
}

if ($designationFilter !== "") {
    $conditions[] = "designation = ?";

    $params[] = $designationFilter;
    $types .= "s";
}

$where = "";

if (!empty($conditions)) {
    $where = " WHERE " . implode(" AND ", $conditions);
}

// Fetch all matching employees (not just the current page)
$sql = $conn->prepare(
    "SELECT id, name, phone, designation, salary
     FROM sal" . $where . "
     ORDER BY id DESC"
);

if (!empty($params)) {
    $sql->bind_param($types, ...$params);
}

$sql->execute();
$result = $sql->get_result();

// Prepare CSV download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="employee_records.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fwrite($output, "\xEF\xBB\xBF");

// CSV headings
fputcsv($output, [
    'Employee ID',
    'Name',
    'Phone',
    'Designation',
    'Salary'
]);

// Protect text fields against CSV formula injection
function safeCsvValue($value) {
    $value = (string)$value;

    if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/', $value)) {
        return "'" . $value;
    }

    return $value;
}

// Export employee records
while ($row = $result->fetch_assoc()) {

    fputcsv($output, [
        (int)$row['id'],
        safeCsvValue($row['name']),
        safeCsvValue($row['phone']),
        safeCsvValue($row['designation']),
        number_format((float)$row['salary'], 2, '.', '')
    ]);
}

fclose($output);
$sql->close();
$conn->close();

exit();
?>
