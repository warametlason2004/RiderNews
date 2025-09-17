<?php
require_once '../admin-auth.php'; // ตรวจสอบสิทธิ์ Admin ก่อนเสมอ

$success_message = "";
$error_message = "";

// ตรวจสอบเมื่อมีการส่งฟอร์ม
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $admin_user_id = $_SESSION['user_id'];

    if (empty($title) || empty($content)) {
        $error_message = "กรุณากรอกข้อมูลให้ครบถ้วน";
    } else {
        // --- เริ่ม Transaction เพื่อความปลอดภัยของข้อมูล ---
        $conn->begin_transaction();
        try {
            // 1. บันทึกกระทู้ประกาศลงในตาราง threads
            // โดยตั้งค่า is_announcement = 1
            $stmt_thread = $conn->prepare("INSERT INTO threads (user_id, title, content, is_announcement) VALUES (?, ?, ?, 1)");
            $stmt_thread->bind_param("iss", $admin_user_id, $title, $content);
            $stmt_thread->execute();
            $new_thread_id = $stmt_thread->insert_id; // ID ของประกาศใหม่
            $stmt_thread->close();

            // 2. สร้างการแจ้งเตือนให้ผู้ใช้ทุกคน (ยกเว้น admin ที่โพสต์เอง)
            $users_result = $conn->query("SELECT id FROM users WHERE id != $admin_user_id");
            $message = "ประกาศใหม่จาก Admin: " . $title;

            $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, type, related_id, message) VALUES (?, 'admin_announcement', ?, ?)");
            
            while ($user = $users_result->fetch_assoc()) {
                $stmt_notify->bind_param("iis", $user['id'], $new_thread_id, $message);
                $stmt_notify->execute();
            }
            $stmt_notify->close();

            // ยืนยันการทำงานทั้งหมด
            $conn->commit();
            $success_message = "สร้างประกาศและส่งการแจ้งเตือนเรียบร้อยแล้ว!";

        } catch (mysqli_sql_exception $exception) {
            $conn->rollback(); // ยกเลิกการทำงานทั้งหมดหากเกิดข้อผิดพลาด
            $error_message = "เกิดข้อผิดพลาด: " . $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สร้างประกาศใหม่ - RiderNews Admin</title>
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
<div class="admin-wrapper">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2 class="logo">RiderNews<span>Admin</span></h2>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php">Dashboard</a>
            <a href="manage_users.php">จัดการผู้ใช้งาน</a>
            <a href="manage_threads.php">จัดการกระทู้</a>
            <a href="manage_comments.php">จัดการคอมเมนต์</a>
            <hr>
            <a href="../main/index.php">กลับสู่หน้าหลัก</a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="main-header">
            <h1><i class="fas fa-bullhorn"></i> สร้างประกาศใหม่</h1>
        </header>

        <div class="content-body">
            
            <?php if($success_message): ?>
                <div class="alert success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if($error_message): ?>
                <div class="alert error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <form method="POST" action="create_announcement.php">
                <div class="form-group">
                    <label for="title">หัวข้อประกาศ</label>
                    <input type="text" id="title" name="title" placeholder="ใส่หัวข้อที่ต้องการประกาศ..." required>
                </div>
                <div class="form-group">
                    <label for="content">เนื้อหาประกาศ</label>
                    <textarea id="content" name="content" rows="10" placeholder="ใส่เนื้อหา..." required></textarea>
                </div>
                <div class="button-bar" style="justify-content: flex-start;">
                    <button type="submit" class="btn btn-primary">สร้างประกาศและส่งแจ้งเตือน</button>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>