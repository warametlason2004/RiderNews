<?php
require_once '../admin-auth.php'; // ตรวจสอบสิทธิ์ก่อนเสมอ

if (isset($_GET['id'])) {
    $comment_id_to_delete = intval($_GET['id']);

    // หมายเหตุ: การลบคอมเมนต์ที่มีคนตอบกลับ อาจทำให้คอมเมนต์ที่ตอบกลับนั้นกลายเป็น "คอมเมนต์กำพร้า"
    // ในระบบที่ซับซ้อน อาจจะต้องมีการจัดการส่วนนี้เพิ่มเติม (เช่น ลบคอมเมนต์ลูกทั้งหมด หรือตั้งค่า parent_id เป็น null)
    // แต่สำหรับตอนนี้ เราจะลบแค่คอมเมนต์นั้นๆ ไปก่อน

    $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->bind_param("i", $comment_id_to_delete);
    $stmt->execute();
    $stmt->close();
}
// หลังจากลบเสร็จ ให้กลับไปหน้าจัดการคอมเมนต์
header("Location: manage_comments.php");
exit();
?>