<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "attendance");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// ===== GET STUDENT ID =====
if(!isset($_GET['id'])){
    die("Student ID required");
}

$id = $_GET['id'];

// ===== FETCH STUDENT =====
$stmt = $conn->prepare("SELECT * FROM students WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    die("Student not found");
}

$student = $result->fetch_assoc();

// ===== UPDATE STUDENT =====
if(isset($_POST['update'])){
    $name = $_POST['name'];
    $uid  = $_POST['rfid_uid'];

    $stmt = $conn->prepare("UPDATE students SET name=?, rfid_uid=? WHERE id=?");
    $stmt->bind_param("ssi", $name, $uid, $id);

    if($stmt->execute()){
        $message = "Student updated successfully";
        // refresh data
        $student['name'] = $name;
        $student['rfid_uid'] = $uid;
    } else {
        $message = "Update failed";
    }
}

// ===== API MODE =====
if(isset($_GET['api']) && $_GET['api'] == 'true'){
    header('Content-Type: application/json');

    // GET student info
    if($_SERVER['REQUEST_METHOD'] === 'GET'){
        echo json_encode($student);
        exit();
    }

    // UPDATE via JSON
    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $data = json_decode(file_get_contents("php://input"), true);

        if(!isset($data['name']) || !isset($data['rfid_uid'])){
            echo json_encode([
                "status" => "error",
                "message" => "Missing fields"
            ]);
            exit();
        }

        $stmt = $conn->prepare("UPDATE students SET name=?, rfid_uid=? WHERE id=?");
        $stmt->bind_param("ssi", $data['name'], $data['rfid_uid'], $id);

        if($stmt->execute()){
            echo json_encode([
                "status" => "success",
                "message" => "Student updated"
            ]);
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "Update failed"
            ]);
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Student</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
}

.card-box {
    max-width: 500px;
    margin: 60px auto;
    padding: 25px;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
</style>
</head>

<body>

<div class="card-box">

    <h4 class="text-center mb-4">
        <i class="fas fa-user-edit"></i> Edit Student
    </h4>

    <?php if($message): ?>
        <div class="alert alert-info"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label>Name</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
                <input type="text" name="name" class="form-control" value="<?php echo $student['name']; ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label>RFID UID</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                <input type="text" name="rfid_uid" class="form-control" value="<?php echo $student['rfid_uid']; ?>" required>
            </div>
        </div>

        <div class="d-flex justify-content-between">
            <button type="submit" name="update" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Student
            </button>

            <a href="students.php" class="btn btn-danger">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>

    </form>
</div>

</body>
</html>