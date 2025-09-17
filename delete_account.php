<?php
require_once '../db.php';
session_start();

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// ตรวจสอบข้อความยืนยัน
$required_phrase = 'ลบบัญชีของฉัน';
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['delete_confirmation']) || $_POST['delete_confirmation'] !== $required_phrase) {
    // ถ้าข้อความไม่ถูกต้อง ให้ส่งกลับไปพร้อม error message
    $_SESSION['delete_error'] = "ข้อความยืนยันไม่ถูกต้อง การลบบัญชีถูกยกเลิก";
    header("Location: account_settings.php");
    exit();
}

// ถ้าข้อความถูกต้อง ให้ดำเนินการลบต่อไป
$user_id_to_delete = $_SESSION['user_id'];
$conn->begin_transaction();

try {
    // 1. ลบคอมเมนต์ทั้งหมดของผู้ใช้
    $stmt_comments = $conn->prepare("DELETE FROM comments WHERE user_id = ?");
    $stmt_comments->bind_param("i", $user_id_to_delete);
    $stmt_comments->execute();
    $stmt_comments->close();
    
    // 2. ลบกระทู้ทั้งหมดของผู้ใช้
    $stmt_threads = $conn->prepare("DELETE FROM threads WHERE user_id = ?");
    $stmt_threads->bind_param("i", $user_id_to_delete);
    $stmt_threads->execute();
    $stmt_threads->close();
    
    // 3. ลบบัญชีผู้ใช้
    $stmt_user = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt_user->bind_param("i", $user_id_to_delete);
    $stmt_user->execute();
    $stmt_user->close();
    
    $conn->commit();
    
    // ทำลาย Session ทั้งหมด (Logout)
    session_destroy();

    // ส่งไปหน้า login พร้อมสถานะเพื่อแสดง popup
    header("Location: ../login.php?account_deleted=1");
    exit();

} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    $_SESSION['delete_error'] = "เกิดข้อผิดพลาดในการลบบัญชี: " . $exception->getMessage();
    header("Location: account_settings.php");
    exit();
}
?>