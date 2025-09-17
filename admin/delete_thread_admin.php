<?php
require_once '../admin-auth.php'; // ตรวจสอบสิทธิ์ก่อนเสมอ

if (isset($_GET['id'])) {
    $thread_id_to_delete = intval($_GET['id']);

    // --- การลบแบบมืออาชีพ: ใช้ Transaction ---
    $conn->begin_transaction();

    try {
        // 1. ลบคอมเมนต์ทั้งหมดที่อยู่ในกระทู้นี้ก่อน
        $stmt_comments = $conn->prepare("DELETE FROM comments WHERE thread_id = ?");
        $stmt_comments->bind_param("i", $thread_id_to_delete);
        $stmt_comments->execute();
        $stmt_comments->close();

        // 2. ลบตัวกระทู้หลัก
        $stmt_thread = $conn->prepare("DELETE FROM threads WHERE id = ?");
        $stmt_thread->bind_param("i", $thread_id_to_delete);
        $stmt_thread->execute();
        $stmt_thread->close();

        // ถ้าทุกอย่างสำเร็จ ให้ยืนยันการเปลี่ยนแปลง
        $conn->commit();

    } catch (mysqli_sql_exception $exception) {
        // หากมีข้อผิดพลาดเกิดขึ้น ให้ยกเลิกการเปลี่ยนแปลงทั้งหมด
        $conn->rollback();
        // คุณอาจจะสร้างหน้าแสดงข้อความ error ที่สวยงามกว่านี้
        die("เกิดข้อผิดพลาดในการลบข้อมูล: " . $exception->getMessage());
    }
}
// หลังจากลบเสร็จ ให้กลับไปหน้าจัดการกระทู้
header("Location: manage_threads.php");
exit();
?>