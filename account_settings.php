<?php
require_once '../db.php';
session_start();

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = "";
$success = "";

// [เพิ่ม] ดึงข้อความ error จาก session (ถ้ามี)
if (isset($_SESSION['delete_error'])) {
    $error = $_SESSION['delete_error'];
    unset($_SESSION['delete_error']); // ลบข้อความออกหลังจากแสดงผลแล้ว
}

// ส่วนประมวลผลฟอร์ม "เปลี่ยนรหัสผ่าน"
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // ดึงรหัสผ่านปัจจุบันจากฐานข้อมูล
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // 1. ตรวจสอบว่ารหัสผ่านปัจจุบันถูกต้องหรือไม่
    if ($user && password_verify($current_password, $user['password'])) {
        // 2. ตรวจสอบว่ารหัสผ่านใหม่ตรงกับยืนยันรหัสผ่านหรือไม่
        if ($new_password === $confirm_password) {
            // 3. ตรวจสอบว่ารหัสผ่านใหม่มีความยาวอย่างน้อย 8 ตัวอักษร
            if (strlen($new_password) >= 8) {
                // 4. ทำการ Hash รหัสผ่านใหม่และอัปเดตลงฐานข้อมูล
                $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_new_password, $user_id);
                $update_stmt->execute();
                $update_stmt->close();
                $success = "เปลี่ยนรหัสผ่านเรียบร้อยแล้ว!";
            } else {
                $error = "รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร";
            }
        } else {
            $error = "รหัสผ่านใหม่และการยืนยันไม่ตรงกัน";
        }
    } else {
        $error = "รหัสผ่านปัจจุบันไม่ถูกต้อง";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ตั้งค่าบัญชี - RiderNews</title>
    <link rel="stylesheet" href="ac.css"> 
</head>
<body>
<div class="container" style="max-width: 600px;">
    <div class="button-bar">
        <a href="index.php" class="btn-secondary">← กลับหน้าหลัก</a>
    </div>

    <h2>ตั้งค่าบัญชี</h2>
    
    <?php if (!empty($success)): ?>
        <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert error"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- ฟอร์มเปลี่ยนรหัสผ่าน -->
    <div class="form-section">
        <h3>เปลี่ยนรหัสผ่าน</h3>
        <form method="post">
            <input type="hidden" name="change_password" value="1">
            <div class="form-group">
                <label for="current_password">รหัสผ่านปัจจุบัน</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">ยืนยันรหัสผ่านใหม่</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn-primary">บันทึกรหัสผ่านใหม่</button>
        </form>
    </div>

    <hr class="separator">

    <!-- ส่วนลบบัญชี -->
    <div class="form-section delete-account-section">
        <h3>ลบบัญชีผู้ใช้</h3>
        <p>การลบบัญชีเป็นการกระทำที่ถาวร เพื่อยืนยัน โปรดพิมพ์ข้อความต่อไปนี้ลงในช่องด้านล่าง:</p>
        <p class="confirmation-text-box">ลบบัญชีของฉัน</p>
        
        <form method="post" action="delete_account.php">
            <div class="form-group">
                <input type="text" id="delete_confirmation" name="delete_confirmation" required>
            </div>
            <button type="submit" id="delete-btn" class="btn-danger" disabled>ฉันเข้าใจและต้องการลบบัญชีนี้</button>
        </form>
    </div>
</div>

<!-- JavaScript สำหรับตรวจสอบการพิมพ์ -->
<script>
    const confirmInput = document.getElementById('delete_confirmation');
    const deleteBtn = document.getElementById('delete-btn');
    const requiredText = document.querySelector('.confirmation-text-box').innerText;

    confirmInput.addEventListener('input', function() {
        if (confirmInput.value === requiredText) {
            deleteBtn.disabled = false;
        } else {
            deleteBtn.disabled = true;
        }
    });
</script>

</body>
</html>

