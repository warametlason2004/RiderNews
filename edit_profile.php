<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success_msg = "";

// [แก้ไข] ดึง display_name และ profile_pic มาแสดงในฟอร์ม
$sql = "SELECT display_name, profile_pic FROM users WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// อัปเดตข้อมูลเมื่อฟอร์มถูกส่ง
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // [แก้ไข] รับค่า display_name แทน username
    $display_name = trim($_POST['display_name']);
    $profile_pic = $user['profile_pic']; // กำหนดรูปปัจจุบันเป็นค่าเริ่มต้น

    // [แก้ไข] ตรวจสอบว่า display_name ไม่ว่างเปล่า
    if (empty($display_name)) {
        $errors[] = "ชื่อที่ใช้แสดงผลต้องไม่ว่างเปล่า";
    }

    // ตรวจสอบการอัปโหลดรูปใหม่
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
        $fileName = $_FILES['profile_pic']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($fileExt, $allowedExts)) {
            $newFileName = uniqid('profile_', true) . '.' . $fileExt;
            $uploadDir = './uploads/'; 
            $destPath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $destPath)) {
                if ($user['profile_pic'] != 'default.png' && file_exists($uploadDir . $user['profile_pic'])) {
                    unlink($uploadDir . $user['profile_pic']);
                }
                $profile_pic = $newFileName;
            } else {
                $errors[] = "ไม่สามารถย้ายไฟล์ไปยังโฟลเดอร์ uploads ได้";
            }
        } else {
            $errors[] = "รองรับเฉพาะไฟล์ JPG, JPEG, PNG และ GIF เท่านั้น";
        }
    }

    if (empty($errors)) {
        // [แก้ไข] อัปเดตเฉพาะ display_name และ profile_pic
        $sqlUpdate = "UPDATE users SET display_name=?, profile_pic=? WHERE id=?";
        $stmtUpdate = $conn->prepare($sqlUpdate);
        $stmtUpdate->bind_param("ssi", $display_name, $profile_pic, $user_id);

        if ($stmtUpdate->execute()) {
            // อัปเดต Session และข้อมูลในตัวแปร $user สำหรับการแสดงผลทันที
            $_SESSION['username'] = $display_name; // อัปเดตชื่อที่แสดงผลใน session
            $_SESSION['profile_pic'] = $profile_pic;
            $user['display_name'] = $display_name;
            $user['profile_pic'] = $profile_pic;
            $success_msg = "อัปเดตข้อมูลเรียบร้อยแล้ว";
        } else {
            $errors[] = "เกิดข้อผิดพลาดในการอัปเดตฐานข้อมูล";
        }
        $stmtUpdate->close();
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แก้ไขโปรไฟล์</title>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="profile.css?v=4"> 
</head>
<body>
<div class="container">
    <h1>แก้ไขโปรไฟล์</h1>

    <?php if (!empty($success_msg)): ?>
        <p class='success'><?php echo $success_msg; ?></p>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class='error-box'>
            <?php foreach ($errors as $error): ?>
                <p><?php echo $error; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <!-- [แก้ไข] เปลี่ยนจาก username เป็น display_name -->
        <label for="displayNameInput">ชื่อที่ใช้แสดงผล:</label>
        <input type="text" id="displayNameInput" name="display_name" value="<?php echo htmlspecialchars($user['display_name']); ?>" required>

        <label>รูปโปรไฟล์ปัจจุบัน:</label>
        <img src="./uploads/<?php echo htmlspecialchars($user['profile_pic']); ?>?v=<?php echo time(); ?>" alt="Profile Pic" class="profile" id="profilePreview">

        <label for="profileInput">เปลี่ยนรูปโปรไฟล์:</label>
        <input type="file" name="profile_pic" accept="image/*" id="profileInput">

        <button type="submit">บันทึกการเปลี่ยนแปลง</button>
    </form>

    <a href="index.php">กลับหน้าหลัก</a>
</div>

<script>
const profileInput = document.getElementById('profileInput');
const profilePreview = document.getElementById('profilePreview');

profileInput.addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            profilePreview.src = e.target.result;
        }
        reader.readAsDataURL(this.files[0]);
    }
});
</script>
</body>
</html>

