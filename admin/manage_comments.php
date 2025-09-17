<?php
require_once '../admin-auth.php'; // ตรวจสอบสิทธิ์ Admin

// ฟังก์ชันสำหรับย่อข้อความยาวๆ
function truncate_text($text, $length = 100) {
    if (mb_strlen($text, 'UTF-8') > $length) {
        return mb_substr($text, 0, $length, 'UTF-8') . '...';
    }
    return $text;
}

// ดึงข้อมูลคอมเมนต์ทั้งหมด พร้อมชื่อผู้เขียน และชื่อกระทู้
$result = $conn->query("
    SELECT 
        c.id, 
        c.content, 
        c.created_at,
        c.thread_id,
        u.username AS comment_author,
        t.title AS thread_title
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN threads t ON c.thread_id = t.id
    ORDER BY c.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการคอมเมนต์ - RiderNews</title>
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <div class="container">
        <div class="button-bar">
            <a href="index.php" class="btn btn-secondary">← กลับไปหน้า Dashboard</a>
        </div>
        <div class="page-header">
            <h2>จัดการคอมเมนต์ทั้งหมด</h2>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>เนื้อหาคอมเมนต์</th>
                    <th>ผู้เขียน</th>
                    <th>ในกระทู้</th>
                    <th>วันที่โพสต์</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($comment = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $comment['id']; ?></td>
                        <td><?php echo htmlspecialchars(truncate_text($comment['content'], 50)); // ย่อเนื้อหา ?></td>
                        <td><?php echo htmlspecialchars($comment['comment_author']); ?></td>
                        <td><?php echo htmlspecialchars(truncate_text($comment['thread_title'], 30)); ?></td>
                        <td><?php echo date("d M Y, H:i", strtotime($comment['created_at'])); ?></td>
                        <td>
                            <a href="../main/thread_detail.php?id=<?php echo $comment['thread_id']; ?>#comment-<?php echo $comment['id']; ?>" class="action-link edit-link" target="_blank">ดู</a>
                            
                            <a href="delete_comment_admin.php?id=<?php echo $comment['id']; ?>" class="action-link delete-link" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบคอมเมนต์นี้?')">ลบ</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">ยังไม่มีคอมเมนต์ในระบบ</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>