<?php
session_start();
header('Content-Type: application/json');

// ================= DB =================
$conn = new mysqli("localhost", "root", "", "attendance");
if ($conn->connect_error) {
    echo json_encode(["status"=>"error","message"=>"DB Error"]);
    exit();
}

// ================= TIME =================
date_default_timezone_set("Africa/Kigali");
$today = date("Y-m-d");
$now = date("H:i:s");

// ================= GET UID =================
$uid = $_GET['uid'] ?? '';

if(empty($uid)){
    echo json_encode(["status"=>"error","message"=>"No UID"]);
    exit();
}

// ================= FIND STUDENT =================
$stmt = $conn->prepare("
    SELECT * FROM students 
    WHERE UPPER(rfid_uid)=UPPER(?)
");
$stmt->bind_param("s", $uid);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Student not found",
        "uid"=>$uid
    ]);
    exit();
}

$student = $result->fetch_assoc();
$student_id = $student['id'];

// ================= FIND ACTIVE SESSION =================
$stmt = $conn->prepare("
    SELECT * FROM sessions 
    WHERE session_date=? 
    AND start_time <= ? 
    AND end_time >= ?
    LIMIT 1
");

$stmt->bind_param("sss", $today, $now, $now);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows == 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"No active session now"
    ]);
    exit();
}

$session = $res->fetch_assoc();
$session_id = $session['id'];

// ================= CHECK ATTENDANCE =================
$stmt = $conn->prepare("
    SELECT * FROM attendance 
    WHERE student_id=? 
    AND session_id=? 
    AND date=?
");

$stmt->bind_param("iis", $student_id, $session_id, $today);
$stmt->execute();
$check = $stmt->get_result();

// ================= TIME IN =================
if($check->num_rows == 0){

    $stmt = $conn->prepare("
        INSERT INTO attendance (student_id, session_id, date, time_in, status)
        VALUES (?, ?, ?, ?, 'Present')
    ");
    $stmt->bind_param("iiss", $student_id, $session_id, $today, $now);
    $stmt->execute();

    echo json_encode([
        "status"=>"success",
        "result"=>"success",
        "message"=>"Check-in recorded",
        "student"=>$student['name'],
        "session"=>$session['lesson_name'],
        "time"=>$now
    ]);
    exit();
}

// ================= TIME OUT =================
$row = $check->fetch_assoc();

if(empty($row['time_out'])){

    $stmt = $conn->prepare("
        UPDATE attendance 
        SET time_out=? 
        WHERE student_id=? AND session_id=? AND date=?
    ");
    $stmt->bind_param("siis", $now, $student_id, $session_id, $today);
    $stmt->execute();

    echo json_encode([
        "status"=>"success",
        "result"=>"success",
        "message"=>"Check-out recorded",
        "student"=>$student['name'],
        "session"=>$session['lesson_name'],
        "time"=>$now
    ]);
    exit();
}

// ================= ALREADY DONE =================
echo json_encode([
    "status"=>"info",
    "message"=>"Attendance already completed",
    "student"=>$student['name']
]);
exit();