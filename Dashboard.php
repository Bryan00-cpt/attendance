<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "attendance");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ===== FETCH DATA =====
$totalStudents = $conn->query("SELECT COUNT(*) as total FROM students")->fetch_assoc()['total'];

$today = date("Y-m-d");

// Present = students with time_in today
$presentToday = $conn->query("SELECT COUNT(DISTINCT student_id) as total FROM attendance WHERE date='$today' AND time_in IS NOT NULL")->fetch_assoc()['total'];

// Absent = total - present
$absentToday = $totalStudents - $presentToday;

// Recent attendance
$recent = $conn->query("
    SELECT students.name, attendance.time_in, attendance.time_out, attendance.status
    FROM attendance
    JOIN students ON students.id = attendance.student_id
    ORDER BY attendance.id DESC LIMIT 5
");

// ===== API MODE =====
if(isset($_GET['api']) && $_GET['api'] == 'true'){
    header('Content-Type: application/json');

    $rows = [];
    while($r = $recent->fetch_assoc()){
        $rows[] = $r;
    }

    echo json_encode([
        "totalStudents" => $totalStudents,
        "presentToday" => $presentToday,
        "absentToday" => $absentToday,
        "recent" => $rows
    ]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard - Attendance System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body {
    background: #f4f6f9;
}

.navbar {
    background: #0606f5;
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

.card-box {
    border-radius: 10px;
    padding: 20px;
    color: white;
}

.bg-students { background: #0d6efd; }
.bg-present { background: #f60acf; }
.bg-absent { background: #38dc35; }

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

        <div class="d-flex">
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
        <a href="Add_student.php"><i class="fas fa-user-graduate"></i> Add</a>
        <a href="Edit_student.php"><i class="fas fa-user-graduate"></i> Edit</a>
        <a href="attendance.php"><i class="fas fa-calendar-check"></i> Attendance</a>
        <a href="session.php"><i class="fas fa-book"></i> Sessions</a>
        <a href="today.php"><i class="fas fa-clock"></i> Today</a>
        <a href="report.php"><i class="fas fa-chart-line"></i> Reports</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="col-md-10 p-4">

        <!-- STATS -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card-box bg-students">
                    <h5><i class="fas fa-user-graduate"></i> Total Students</h5>
                    <h2><?php echo $totalStudents; ?></h2>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-box bg-present">
                    <h5><i class="fas fa-user-check"></i> Present Today</h5>
                    <h2><?php echo $presentToday; ?></h2>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-box bg-absent">
                    <h5><i class="fas fa-user-times"></i> Absent Today</h5>
                    <h2><?php echo $absentToday; ?></h2>
                </div>
            </div>
        </div>

        <!-- CHART -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-bar"></i> Attendance Overview
            </div>
            <div class="card-body">
                <canvas id="attendanceChart"></canvas>
            </div>
        </div>

        <!-- TABLE -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-table"></i> Recent Attendance
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $recent->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['name']; ?></td>
                            <td><?php echo $row['time_in']; ?></td>
                            <td><?php echo $row['time_out']; ?></td>
                            <td><?php echo $row['status']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
</div>

<script>
const ctx = document.getElementById('attendanceChart');

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Present', 'Absent'],
        datasets: [{
            label: 'Today Attendance',
            data: [<?php echo $presentToday; ?>, <?php echo $absentToday; ?>]
        }]
    }
});
</script>

</body>
</html>