<?php
session_start();

// LESSONS DATA
$lessons = [

"NIT" => [
    "Level3" => [
        ["code"=>"GENBE302", "name"=>"Basics of Electricity"],
        ["code"=>"GENCP302", "name"=>"C PROGRAMMING_FUNDAMENTALS"],
        ["code"=>"GENEF302", "name"=>"Electronics Fundamentals"],
        ["code"=>"NITCI301", "name"=>"CCTV SYSTEM INSTALLATION"],
        ["code"=>"NITIS301", "name"=>"IOT System Installation"],
        ["code"=>"NITLI301", "name"=>"LAN Instalation"],
        ["code"=>"NITVI301", "name"=>"VOIP System Installation"],
        ["code"=>"NITWI301", "name"=>"Wireless Network Indoor Installation"]
    ],
    "Level4" => [
        ["code"=>"NITL4_PHP", "name"=>"PHP Programming"],
        ["code"=>"NITL4_DB", "name"=>"Database Basics"]
    ],
    "Level5" => [
        ["code"=>"NITL5_PY", "name"=>"Python Programming"],
        ["code"=>"NITL5_NET", "name"=>"Networking"]
    ]
],

"SOD" => [
    "Level3" => [["code"=>"SODL3_DES","name"=>"Design Basics"]],
    "Level4" => [["code"=>"SODL4_UI","name"=>"UI/UX Design"]],
    "Level5" => [["code"=>"SODL5_ADV","name"=>"Advanced Design"]]
],

"CSA" => [
    "Level3" => [["code"=>"CSAL3_FND","name"=>"Computer Fundamentals"]],
    "Level4" => [["code"=>"CSAL4_C","name"=>"C Programming"]],
    "Level5" => [["code"=>"CSAL5_SEC","name"=>"Cyber Security"]]
],

"ACC" => [
    "S4" => [["code"=>"ACCS4_BK","name"=>"Bookkeeping"]],
    "S5" => [["code"=>"ACCS5_FIN","name"=>"Financial Accounting"]],
    "S6" => [["code"=>"ACCS6_AUD","name"=>"Auditing"]]
],

"FAD" => [
    "Level3" => [["code"=>"FADL3_BAS","name"=>"Fashion Basics"]],
    "Level4" => [["code"=>"FADL4_PAT","name"=>"Pattern Making"]],
    "Level5" => [["code"=>"FADL5_ADV","name"=>"Advanced Fashion Design"]]
]

];

// AUTH CHECK
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// DB CONNECTION
include __DIR__ . "/config/db.php";

// SAVE SESSION
if(isset($_POST['save'])){

    $code = $_POST['lesson_code'];
    $name = $_POST['lesson_name'];
    $teacher = $_POST['teacher_id'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];
    $date = $_POST['session_date'];

    $stmt = $conn->prepare("
        INSERT INTO sessions (lesson_code, lesson_name, teacher_id, session_date, start_time, end_time)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param("ssisss", $code, $name, $teacher, $date, $start, $end);
    $stmt->execute();

    header("Location: Session.php");
    exit();
}

// DELETE SESSION
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM sessions WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: Session.php");
    exit();
}

// ACTIVATE SESSION
if(isset($_GET['id'])){

    $id = intval($_GET['id']);

    $check = $conn->query("SELECT * FROM sessions WHERE id=$id");

    if($check && $check->num_rows > 0){

        $conn->query("UPDATE sessions SET status='active' WHERE id=$id");
        $conn->query("UPDATE sessions SET status='pending' WHERE id!=$id");

        echo "<p style='color:green;'>Session activated successfully!</p>";
    } else {
        echo "<p style='color:red;'>Session not found</p>";
    }
}

// FETCH SESSIONS
$result = $conn->query("SELECT * FROM sessions ORDER BY id DESC");
$trade = $_POST['trade'] ?? '';
$level = $_POST['level'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>
<title>Session System</title>

<style>
body{ font-family: Arial; background:#f4f6f9; }
.container{ width:95%; margin:auto; }
.card{
    background:white; padding:20px; margin-top:20px;
    border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.1);
}
.form{ display:flex; flex-wrap:wrap; gap:10px; }
select,input,button{
    padding:10px; border:1px solid #ccc; border-radius:6px;
}
button{ background:#007bff; color:white; cursor:pointer; }
table{ width:100%; margin-top:20px; border-collapse: collapse; }
table th, table td{
    border:1px solid #ddd; padding:10px;
}
table th{ background:#007bff; color:white; }
</style>
</head>

<body>

<div class="container">

<!-- FORM -->
<div class="card">
<h3>Add Session</h3>

<form method="POST">

<select name="trade" id="trade" required>
    <option value="">Trade</option>
    <option value="NIT">NIT</option>
    <option value="SOD">SOD</option>
    <option value="CSA">CSA</option>
    <option value="ACC">ACC</option>
    <option value="FAD">FAD</option>
</select>

<select name="level" id="level" required>
    <option value="">Select Level</option>
</select>

<select name="lesson_code" id="lesson" required>
    <option value="">Select Lesson</option>
</select>

<input type="text" name="lesson_name" id="lesson_name" readonly required>
<input type="number" name="teacher_id" placeholder="Teacher ID" required>
<input type="date" name="session_date" required>
<input type="time" name="start_time" required>
<input type="time" name="end_time" required>

<button name="save">Save</button>

</form>
</div>

<!-- TABLE -->
<div class="card">
<h3>Sessions</h3>

<table>
<tr>
<th>ID</th>
<th>Code</th>
<th>Lesson</th>
<th>Teacher</th>
<th>Date</th>
<th>Start</th>
<th>End</th>
<th>Action</th>
</tr>

<?php while($row = $result->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= $row['lesson_code'] ?></td>
<td><?= $row['lesson_name'] ?></td>
<td><?= $row['teacher_id'] ?></td>
<td><?= $row['session_date'] ?></td>
<td><?= $row['start_time'] ?></td>
<td><?= $row['end_time'] ?></td>
<td>
<a href="?id=<?= $row['id'] ?>" style="color:green;">Activate</a> |
<a href="?delete=<?= $row['id'] ?>" style="color:red;">Delete</a>
</td>
</tr>
<?php endwhile; ?>

</table>
</div>

</div>

<script>
const lessons = <?= json_encode($lessons); ?>;

const tradeSelect = document.getElementById("trade");
const levelSelect = document.getElementById("level");
const lessonSelect = document.getElementById("lesson");

// TRADE CHANGE
tradeSelect.addEventListener("change", function () {
    let trade = this.value;
    levelSelect.innerHTML = '<option value="">Select Level</option>';
    lessonSelect.innerHTML = '<option value="">Select Lesson</option>';

    if (lessons[trade]) {
        Object.keys(lessons[trade]).forEach(level => {
            let opt = document.createElement("option");
            opt.value = level;
            opt.textContent = level;
            levelSelect.appendChild(opt);
        });
    }
});

// LEVEL CHANGE
levelSelect.addEventListener("change", function () {
    let trade = tradeSelect.value;
    let level = this.value;
    lessonSelect.innerHTML = '<option value="">Select Lesson</option>';

    if (lessons[trade] && lessons[trade][level]) {
        lessons[trade][level].forEach(lesson => {
            let opt = document.createElement("option");
            opt.value = lesson.code;
            opt.textContent = lesson.name;
            lessonSelect.appendChild(opt);
        });
    }
});

// LESSON SELECT
lessonSelect.addEventListener("change", function () {
    let trade = tradeSelect.value;
    let level = levelSelect.value;
    let code = this.value;

    let found = lessons[trade][level].find(l => l.code === code);
    if(found){
        document.getElementById("lesson_name").value = found.name;
    }
});
</script>

</body>
</html>