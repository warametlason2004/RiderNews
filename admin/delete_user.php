<?php
require_once '../admin-auth.php';

if (isset($_GET['id'])) {
    $user_id_to_delete = intval($_GET['id']);

    // ป้องกันไม่ให้ Admin ลบตัวเอง
    if ($user_id_to_delete == $_SESSION['user_id']) {
        // อาจจะสร้างหน้าแสดงข้อความ error ที่สวยงามกว่านี้
        die("แอดมินไม่สามารถลบบัญชีของตัวเองได้");
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id_to_delete);
    $stmt->execute();
    $stmt->close();
}
// หลังจากลบเสร็จ ให้กลับไปหน้าจัดการผู้ใช้
header("Location: manage_users.php");
exit();
?>

