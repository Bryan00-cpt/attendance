<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "attendance");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ===== TODAY DATE =====
$today = date("Y-m-d");

// ===== FETCH TODAY ATTENDANCE =====
$query = "
    SELECT students.name, attendance.time_in, attendance.time_out, attendance.status
    FROM attendance
    JOIN students ON students.id = attendance.student_id
    WHERE attendance.date = '$today'
    ORDER BY attendance.id DESC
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
        "date" => $today,
        "data" => $rows
    ]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Today's Attendance</title>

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
        <a href="today.php"><i class="fas fa-clock"></i> Today</a>
        <a href="session.php"><i class="fas fa-book"></i> Sessions</a>
        <a href="report.php"><i class="fas fa-chart-line"></i> Reports</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="col-md-10 p-4">

        <!-- HEADER -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-calendar-day"></i> Today's Attendance (<?php echo $today; ?>)
            </div>
        </div>

        <!-- TABLE -->
        <div class="card">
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

                        <?php if($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['name']; ?></td>
                                <td><?php echo $row['time_in'] ?? '-'; ?></td>
                                <td><?php echo $row['time_out'] ?? '-'; ?></td>
                                <td>
                                    <?php
                                        if($row['status'] == "Present"){
                                            echo "<span class='text-success'>Present</span>";
                                        } else {
                                            echo "<span class='text-danger'>Absent</span>";
                                        }
                                    ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No attendance recorded today</td>
                            </tr>
                        <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>

    </div>
</div>
</div>

</body>
</html>