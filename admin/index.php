<?php require_once '../admin-auth.php'; // ตรวจสอบสิทธิ์ Admin ก่อน ?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - RiderNews</title>
    <link rel="stylesheet" href="admin-styles.css"> <style>
        .admin-menu a { display: block; margin-bottom: 10px; font-size: 1.2rem; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Admin Dashboard</h2>
        <a href="create_announcement.php" class="btn btn-primary"><i class="fas fa-plus"></i> สร้างประกาศใหม่</a>
        <p>ยินดีต้อนรับ, Admin <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
        <hr>
        <div class="admin-menu">
            <h3>เมนูการจัดการ</h3>
            <a href="manage_users.php">จัดการผู้ใช้งาน (Manage Users)</a>
            <a href="manage_threads.php">จัดการกระทู้ (Manage Threads)</a>
            <a href="manage_comments.php">จัดการคอมเมนต์ (Manage Comments)</a>
            <a href="../main/index.php">กลับสู่หน้าหลัก</a>
        </div>
    </div>
        
    </header>
    </div>
</main>
</body>
</html>