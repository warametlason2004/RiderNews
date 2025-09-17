<?php
require_once '../db.php';
session_start();

// [แก้ไข] 1. ตรวจสอบการล็อกอินเป็นอันดับแรก
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php"); // แก้ Path ให้ถูกต้อง
    exit();
}

// ถ้าล็อกอินแล้ว ค่อยทำงานส่วนที่เหลือ
$user_id = $_SESSION['user_id'];

// [แก้ไข] 2. ใช้ Prepared Statement เพื่อป้องกัน SQL Injection (สำคัญมาก)
$unread_notifications = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$unread_notifications = $result->fetch_assoc()['count'];
$stmt->close();

// กำหนดรูปโปรไฟล์ default (เหมือนเดิม)
$profile_pic = isset($_SESSION['profile_pic']) && !empty($_SESSION['profile_pic'])
               ? $_SESSION['profile_pic']
               : 'default.png';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>RiderNews - ศูนย์รวมข่าวสารไรเดอร์</title>
    <link rel="stylesheet" href="indexstyles.css" />
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <video autoplay muted loop id="bg-video">
        <source src="../background_video.mp4" type="video/mp4">
        Your browser does not support the video tag.
    </video>
    
    <header>
        <div class="header-container">
            <div class="logo">
                <h1>RiderNews</h1>
            </div>
            <div class="user-info">
                <a href="edit_profile.php" title="แก้ไขโปรไฟล์">
                    <img src="./uploads/<?php echo htmlspecialchars($profile_pic); ?>?v=<?php echo time(); ?>" alt="Profile Pic" class="header-profile">
                </a>
                <span>สวัสดีคุณ: <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
                 <a href="account_settings.php" title="ตั้งค่าบัญชี"><i class="fas fa-cog"></i></a>
                
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="../admin/index.php" class="btn-admin-simple">
                        <i class="fas fa-user-shield"></i>
                        <span>Admin Panel</span>
                    </a>
                <?php endif; ?>

                <div class="notification-bell">
                    <i class="fas fa-bell"></i>
                    <?php if ($unread_notifications > 0): ?>
                        <span class="notification-count"><?php echo $unread_notifications; ?></span>
                    <?php endif; ?>
                    <div class="notification-dropdown">
                        </div>
                </div>

                <a href="./logout.php" class="btn-logout">ออกจากระบบ</a>
            </div>
        </div>
    </header>

    <main>
        <div class="main-actions">
            <a href="threads.php" class="btn-thread">ไปยังกระดานสนทนาไรเดอร์</a>
        </div>
        <div class="grid">
            <a href="shopee/shopeeindex.html" class="card">
                <img src="./image/shopee.png" alt="Shopee">
                <h2>Shopee</h2>
            </a>
            <a href="lineman/linemanindex.html" class="card">
                <img src="./image/lineman.jpg" alt="Lineman">
                <h2>Lineman</h2>
            </a>
            <a href="Grab/grabindex.html" class="card">
                <img src="./image/grab.png" alt="Grab">
                <h2>Grab</h2>
            </a>
            <a href="lalamove/lalamoveindex.html" class="card">
                <img src="./image/lalamove.jpg" alt="Lalamove">
                <h2>Lalamove</h2>
            </a>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> RiderNews - พัฒนาเพื่อไรเดอร์ไทย</p>
    </footer>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const bell = document.querySelector('.notification-bell > .fa-bell');
        const dropdown = document.querySelector('.notification-dropdown');
        const countBadge = document.querySelector('.notification-count');

        if(bell) { // ตรวจสอบว่ามีปุ่มกระดิ่งหรือไม่
            bell.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdown.classList.toggle('active');

                if (dropdown.classList.contains('active')) {
                    fetch('fetch_notifications.php')
                        .then(response => response.text())
                        .then(data => {
                            dropdown.innerHTML = data;
                        });
                    
                    if (countBadge) {
                        fetch('mark_notifications_read.php').then(() => {
                            setTimeout(() => { countBadge.style.display = 'none'; }, 500);
                        });
                    }
                }
            });
        }

        document.addEventListener('click', function() {
            if (dropdown && dropdown.classList.contains('active')) {
                dropdown.classList.remove('active');
            }
        });
    });
    </script>
</body>
</html>