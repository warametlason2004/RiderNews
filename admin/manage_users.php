<?php 
require_once '../admin-auth.php'; 

$result = $conn->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการผู้ใช้งาน - RiderNews</title>
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <div class="container">
        <div class="button-bar">
            <a href="index.php" class="btn btn-secondary">← กลับไปหน้า Dashboard</a>
        </div>
        <div class="page-header">
            <h2>จัดการผู้ใช้งาน</h2>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>วันที่สมัคร</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php while($user = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo htmlspecialchars($user['role']); ?></td>
                    <td><?php echo date("d M Y", strtotime($user['created_at'])); // จัดรูปแบบวันที่ให้อ่านง่าย ?></td>
                    <td>
                        <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="action-link delete-link" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบผู้ใช้นี้?')">ลบ</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>