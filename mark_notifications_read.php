<?php
// [แก้ไข] เพิ่ม require และ session_start() ให้ครบถ้วน
require_once '../db.php';
session_start();

// ตรวจสอบว่าล็อกอินแล้วหรือยัง
if (!isset($_SESSION['user_id'])) {
    // ส่งสถานะ lỗi กลับไป ถ้าไม่ได้ล็อกอิน
    http_response_code(403); // Forbidden
    exit();
}

$user_id = $_SESSION['user_id'];

// [แก้ไข] ใช้ Prepared Statement เพื่อความปลอดภัย
$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// ส่งสถานะสำเร็จกลับไป
http_response_code(200); // OK
echo "Notifications marked as read.";
?>
