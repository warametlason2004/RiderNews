<?php
require_once '../admin-auth.php'; // ตรวจสอบสิทธิ์ Admin

// ดึงข้อมูลกระทู้ทั้งหมด พร้อมชื่อผู้เขียน
$result = $conn->query("
    SELECT t.id, t.title, u.username, t.created_at 
    FROM threads t
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการกระทู้ - RiderNews</title>
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <div class="container">
        <div class="button-bar">
            <a href="index.php" class="btn btn-secondary">← กลับไปหน้า Dashboard</a>
        </div>
        <div class="page-header">
            <h2>จัดการกระทู้ทั้งหมด</h2>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>หัวข้อกระทู้</th>
                    <th>ผู้เขียน</th>
                    <th>วันที่โพสต์</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($thread = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $thread['id']; ?></td>
                        <td><?php echo htmlspecialchars($thread['title']); ?></td>
                        <td><?php echo htmlspecialchars($thread['username']); ?></td>
                        <td><?php echo date("d M Y, H:i", strtotime($thread['created_at'])); ?></td>
                        <td>
                            <a href="../main/thread_detail.php?id=<?php echo $thread['id']; ?>" class="action-link edit-link" target="_blank">ดู</a>
                            
                            <a href="delete_thread_admin.php?id=<?php echo $thread['id']; ?>" class="action-link delete-link" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบกระทู้นี้ (รวมถึงคอมเมนต์ทั้งหมด)?')">ลบ</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">ยังไม่มีกระทู้ในระบบ</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>