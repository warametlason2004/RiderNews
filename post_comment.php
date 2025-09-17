<?php
require_once '../db.php';
session_start();

// 1. ตรวจสอบว่าล็อกอินแล้ว และมีข้อมูลส่งมาครบถ้วน
if (!isset($_SESSION['user_id']) || !isset($_POST['thread_id'], $_POST['content'])) {
    // อาจจะส่งกลับไปพร้อมข้อความ error
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit();
}

$user_id = $_SESSION['user_id'];
$thread_id = intval($_POST['thread_id']);
$content = trim($_POST['content']);
$parent_id = isset($_POST['parent_id']) && !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;

if (!empty($content)) {
    // 2. บันทึกคอมเมนต์ใหม่ลงฐานข้อมูล
    $stmt = $conn->prepare("INSERT INTO comments (thread_id, user_id, content, parent_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iisi", $thread_id, $user_id, $content, $parent_id);
    $stmt->execute();
    $new_comment_id = $stmt->insert_id; // ID ของคอมเมนต์ที่เพิ่งสร้าง
    $stmt->close();

    // 3. [สำคัญ] ถ้าเป็นการตอบกลับ (มี parent_id) ให้สร้างการแจ้งเตือน
    if ($parent_id) {
        // ค้นหาเจ้าของคอมเมนต์หลัก (parent comment)
        $parent_stmt = $conn->prepare("SELECT user_id FROM comments WHERE id = ?");
        $parent_stmt->bind_param("i", $parent_id);
        $parent_stmt->execute();
        $parent_result = $parent_stmt->get_result();
        
        if ($parent_result->num_rows > 0) {
            $parent_user_id = $parent_result->fetch_assoc()['user_id'];

            // สร้าง Notification ต่อเมื่อ "ไม่ได้ตอบกลับตัวเอง"
            if ($parent_user_id != $user_id) {
                $message = $_SESSION['username'] . " ได้ตอบกลับความคิดเห็นของคุณ";
                
                $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, related_id, message) VALUES (?, 'comment_reply', ?, ?)");
                // แจ้งเตือนไปที่: $parent_user_id
                // สิ่งที่เกี่ยวข้องคือ ID ของคอมเมนต์ใหม่: $new_comment_id
                $notify_stmt->bind_param("iis", $parent_user_id, $new_comment_id, $message);
                $notify_stmt->execute();
                $notify_stmt->close();
            }
        }
        $parent_stmt->close();
    }
}

// 4. ส่งผู้ใช้กลับไปที่หน้ากระทู้เดิม
header("Location: thread_detail.php?id=" . $thread_id);
exit();
?>
