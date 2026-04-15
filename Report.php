<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "attendance");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ===== FETCH STUDENTS FOR DROPDOWN =====
$students = $conn->query("SELECT * FROM students ORDER BY name ASC");

// ===== FILTER VALUES =====
$from = isset($_GET['from']) ? $_GET['from'] : "";
$to   = isset($_GET['to']) ? $_GET['to'] : "";
$student_id = isset($_GET['student_id']) ? $_GET['student_id'] : "";

// ===== BUILD QUERY =====
$where = "WHERE 1=1";

if($from != "" && $to != ""){
    $where .= " AND attendance.date BETWEEN '$from' AND '$to'";
}

if($student_id != ""){
    $where .= " AND attendance.student_id = '$student_id'";
}

// ===== FETCH REPORT DATA =====
$query = "
    SELECT students.name, attendance.date, attendance.time_in, attendance.time_out, attendance.status
    FROM attendance
    JOIN students ON students.id = attendance.student_id
    $where
    ORDER BY attendance.date DESC
";

$result = $conn->query($query);

// ===== API MODE =====
if(isset($_GET['api']) && $_GET['api'] == 'true'){
    header('Content-Type: application/json');

    $rows = [];
    while($row = $result->fetch_assoc()){
        $rows[] = $row;
    }

    echo json_encode([
        "from" => $from,
        "to" => $to,
        "student_id" => $student_id,
        "data" => $rows
    ]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Generator</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
}

.navbar {
    background: #1e1e2f;
}

.navbar a {
    color: #fff !important;
}

.sidebar {
    height: 100vh;
    background: #1e1e2f;
    color: white;
    padding-top: 20px;
}

.sidebar a {
    display: block;
    color: #ccc;
    padding: 10px;
    text-decoration: none;
}

.sidebar a:hover {
    background: #343a40;
    color: #fff;
}

.table {
    background: white;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand text-white" href="#">
            <i class="fas fa-user-graduate"></i> Attendance System
        </a>

        <div>
            <a href="logout.php" class="btn btn-outline-light">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>

<div class="container-fluid">
<div class="row">

    <!-- SIDEBAR -->
    <div class="col-md-2 sidebar">
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="students.php"><i class="fas fa-user-graduate"></i> Students</a>
        <a href="attendance.php"><i class="fas fa-calendar-check"></i> Attendance</a>
        <a href="session.php"><i class="fas fa-book"></i> Sessions</a>
        <a href="today.php"><i class="fas fa-clock"></i> Today</a>
        <a href="report.php"><i class="fas fa-chart-line"></i> Reports</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="col-md-10 p-4">

        <!-- FILTER SECTION -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-file-alt"></i> Report Generator
            </div>

            <div class="card-body">
                <form method="GET" class="row g-2">

                    <div class="col-md-3">
                        <label>From</label>
                        <input type="date" name="from" class="form-control" value="<?php echo $from; ?>">
                    </div>

                    <div class="col-md-3">
                        <label>To</label>
                        <input type="date" name="to" class="form-control" value="<?php echo $to; ?>">
                    </div>

                    <div class="col-md-4">
                        <label>Student</label>
                        <select name="student_id" class="form-control">
                            <option value="">All Students</option>
                            <?php while($s = $students->fetch_assoc()): ?>
                                <option value="<?php echo $s['id']; ?>">
                                    <?php echo $s['name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Generate
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- TABLE -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-table"></i> Report Results
            </div>

            <div class="card-body">

                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Date</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['name']; ?></td>
                                <td><?php echo $row['date']; ?></td>
                                <td><?php echo $row['time_in'] ?? '-'; ?></td>
                                <td><?php echo $row['time_out'] ?? '-'; ?></td>
                                <td><?php echo $row['status']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">No records found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>

                <!-- EXPORT BUTTON -->
                <div class="mt-3">
                    <button class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </button>
                </div>

            </div>
        </div>

    </div>
</div>
</div>

</body>
</html>