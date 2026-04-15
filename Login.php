<?php
session_start();
$_SESSION['active_session'] = true;
$conn = new mysqli("localhost", "root", "", "attendance");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ===== API MODE (FOR POSTMAN / ESP32) =====
if(isset($_GET['api']) && $_GET['api'] == 'true'){
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents("php://input"), true);

    if(!isset($data['username']) || !isset($data['password'])){
        echo json_encode([
            "status" => "error",
            "message" => "Username and password required"
        ]);
        exit();
    }

    $username = $data['username'];
    $password = md5($data['password']); // simple hashing

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username=? AND password=?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        echo json_encode([
            "status" => "success",
            "message" => "Login successful"
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid credentials"
        ]);
    }
    exit();
}

// ===== NORMAL FORM LOGIN =====
$error = "";
if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username=? AND password=?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        $_SESSION['user'] = $username;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - Attendance System</title>

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome (Professional Icons) -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: Arial, sans-serif;
}

.login-card {
    width: 400px;
    padding: 30px;
    border-radius: 10px;
    background: #ffffff;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.logo {
    font-size: 40px;
    color: #0d6efd;
    text-align: center;
    margin-bottom: 10px;
}

.title {
    text-align: center;
    font-weight: bold;
    margin-bottom: 20px;
}

.btn-login {
    width: 100%;
}
</style>
</head>

<body>

<div class="login-card">
    <div class="logo">
        <i class="fas fa-user-clock"></i>
    </div>

    <div class="title">ATTENDANCE SYSTEM</div>

    <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label>Username</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
                <input type="text" name="username" class="form-control" required>
            </div>
        </div>

        <div class="mb-3">
            <label>Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" class="form-control" required>
            </div>
        </div>

        <button type="submit" name="login" class="btn btn-primary btn-login">
            <i class="fas fa-sign-in-alt"></i> Login
        </button>
    </form>

    <div class="text-center mt-3">
        <a href="#">Forgot Password?</a>
    </div>
</div>

</body>
</html>