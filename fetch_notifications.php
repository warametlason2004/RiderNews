<?php
require_once '../db.php'; // [แก้ไข] ใช้ require_once และ Path ที่ถูกต้อง
session_start();

if (!isset($_SESSION['user_id'])) {
    exit();
}

$user_id = $_SESSION['user_id'];

// [แก้ไข] ใช้ Prepared Statements เพื่อความปลอดภัย
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$output = '';
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $link = '#'; // ลิงก์เริ่มต้น
        
        if ($row['type'] == 'comment_reply') {
            $comment_id = $row['related_id'];
            
            // [แก้ไข] ใช้ Prepared Statements เพื่อความปลอดภัย
            $thread_stmt = $conn->prepare("SELECT thread_id FROM comments WHERE id = ?");
            $thread_stmt->bind_param("i", $comment_id);
            $thread_stmt->execute();
            $thread_result = $thread_stmt->get_result();

            if ($thread_result->num_rows > 0) {
                $thread_id = $thread_result->fetch_assoc()['thread_id'];
                $link = "thread_detail.php?id=$thread_id#comment-$comment_id";
            }
            $thread_stmt->close();

        } elseif ($row['type'] == 'admin_announcement') {
            $link = "thread_detail.php?id=" . $row['related_id'];
        }

        $output .= '<a href="' . $link . '" class="notification-item ' . ($row['is_read'] == 0 ? 'unread' : '') . '">';
        $output .= htmlspecialchars($row['message']);
        $output .= '<small>' . date("d M Y, H:i", strtotime($row['created_at'])) . ' น.</small>';
        $output .= '</a>';
    }
} else {
    $output = '<div class="notification-item">ไม่มีการแจ้งเตือน</div>';
}
echo $output;

$stmt->close();
?>
