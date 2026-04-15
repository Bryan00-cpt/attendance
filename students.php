<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "attendance");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ===== ADD STUDENT =====
if(isset($_POST['add'])){
    $name = $_POST['name'];
    $uid  = $_POST['rfid_uid'];

    $stmt = $conn->prepare("INSERT INTO students (name, rfid_uid) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $uid);
    $stmt->execute();
}

// ===== DELETE STUDENT =====
if(isset($_GET['delete'])){
    $id = $_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM students WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: students.php");
    exit();
}

// ===== FETCH STUDENTS =====
$result = $conn->query("SELECT * FROM students ORDER BY id DESC");

// ===== API MODE =====
if(isset($_GET['api']) && $_GET['api'] == 'true'){
    header('Content-Type: application/json');

    $rows = [];
    while($r = $result->fetch_assoc()){
        $rows[] = $r;
    }

    echo json_encode($rows);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Students - Attendance System</title>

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

        <!-- ADD STUDENT FORM -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-user-plus"></i> Add Student
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-5">
                            <input type="text" name="name" class="form-control" placeholder="Student Name" required>
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="rfid_uid" class="form-control" placeholder="RFID UID" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" name="add" class="btn btn-primary w-100">
                                <i class="fas fa-plus"></i> Add
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- STUDENTS TABLE -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-table"></i> Students List
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>RFID UID</th>
                            <th>Date Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo $row['name']; ?></td>
                            <td><?php echo $row['rfid_uid']; ?></td>
                            <td><?php echo $row['created_at'] ?? '-'; ?></td>
                            <td>
                                <a href="edit_student.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="students.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this student?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
</div>

</body>
</html>