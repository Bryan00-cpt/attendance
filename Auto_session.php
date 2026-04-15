<?php
header("Content-Type: application/json");

$conn = new mysqli("localhost", "root", "", "attendance");

// CHECK CONNECTION
if ($conn->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "Connection failed: " . $conn->connect_error
    ]);
    exit;
}

// READ JSON INPUT FROM POSTMAN
$data = json_decode(file_get_contents("php://input"), true);

// DEFAULT DATA IF NO JSON SENT
$trades = $data["trades"] ?? ["NIT", "SOD", "CSA", "FAD", "ACC"];
$levels = $data["levels"] ?? ["Level3", "Level4", "Level5"];

$date = date("Y-m-d");

$created = 0;
$skipped = 0;

// LOOP TRADES
foreach ($trades as $trade) {
    foreach ($levels as $level) {

        $check = $conn->query("
            SELECT id FROM sessions 
            WHERE trade='$trade' 
            AND level='$level' 
            AND session_date='$date'
            LIMIT 1
        ");

        if (!$check) {
            echo json_encode([
                "status" => "error",
                "message" => $conn->error
            ]);
            exit;
        }

        if ($check->num_rows == 0) {

            $insert = $conn->query("
                INSERT INTO sessions (trade, level, session_date, status)
                VALUES ('$trade', '$level', '$date', 'open')
            ");

            if (!$insert) {
                echo json_encode([
                    "status" => "error",
                    "message" => $conn->error
                ]);
                exit;
            }

            $created++;
        } else {
            $skipped++;
        }
    }
}

// RESPONSE JSON
echo json_encode([
    "status" => "success",
    "message" => "Sessions processed successfully",
    "created" => $created,
    "skipped" => $skipped,
    "date" => $date
]);
?>