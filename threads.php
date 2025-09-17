<?php
require_once '../db.php';
session_start();

// ดึงข้อมูลกระทู้ทั้งหมด พร้อมข้อมูลผู้เขียน
$result = $conn->query("
    SELECT t.id, t.title, t.user_id, u.display_name, u.profile_pic, t.created_at 
    FROM threads t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY t.created_at DESC
");

// สร้างตัวจัดรูปแบบวันที่และเวลาเป็นภาษาไทย
$formatter = new IntlDateFormatter(
    'th_TH',
    IntlDateFormatter::LONG,
    IntlDateFormatter::NONE,
    'Asia/Bangkok',
    IntlDateFormatter::GREGORIAN,
    'd MMMM yyyy'
);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>กระดานสนทนา - RiderNews</title>
    <link rel="stylesheet" href="threadstyles.css"> 
</head>
<body>

<div class="container">
    <div class="button-bar">
        <a href="index.php" class="btn-secondary">← กลับหน้าหลัก</a>
        <a href="new_thread.php" class="btn-primary">สร้างกระทู้ใหม่</a> 
    </div>

<div class="search-container">
    <i class="fas fa-search search-icon"></i>
    <input type="search" id="thread-search" class="form-control" placeholder="ค้นหาหัวข้อกระทู้...">
    <button id="search-clear-btn" class="search-clear-btn">&times;</button>
    <div id="search-results" class="search-results-dropdown"></div>
</div>

    <div class="thread-list">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="thread">
                    <div class="thread-header">
                        <img src="./uploads/<?php echo !empty($row['profile_pic']) ? htmlspecialchars($row['profile_pic']) : 'default.png'; ?>" 
                             alt="Profile" class="thread-profile">
                        <div class="thread-info">
                            <span class="username"><?php echo htmlspecialchars($row['display_name']); ?></span>
                            <span class="timestamp"><?php echo $formatter->format(strtotime($row['created_at'])); ?></span>
                        </div>
                    </div>
                    <h3 class="thread-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                    
                    <div class="thread-actions">
                        <a href="thread_detail.php?id=<?php echo $row['id']; ?>" class="action-link view-link">ดูรายละเอียด / คอมเมนต์</a>
                        
                        <?php if(isset($_SESSION['user_id']) && ($_SESSION['user_id'] == $row['user_id'] || ($_SESSION['role'] ?? '') === 'admin') ): ?>
                            <a href="delete_thread.php?id=<?php echo $row['id']; ?>" 
                               class="action-link delete-link"
                               onclick="return confirm('คุณต้องการลบกระทู้นี้หรือไม่?')">ลบกระทู้</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; padding: 40px; color: #718096;">ยังไม่มีกระทู้ในขณะนี้ มาเริ่มสร้างกระทู้แรกกันเลย!</p>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('thread-search');
    const resultsDropdown = document.getElementById('search-results');
    const clearBtn = document.getElementById('search-clear-btn');
    const threadList = document.querySelector('.thread-list');

    function toggleClearButton() {
        if (searchInput.value.length > 0) {
            clearBtn.style.display = 'block';
        } else {
            clearBtn.style.display = 'none';
        }
    }

    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        toggleClearButton();

        if (query.length >= 2) {
            fetch(`search_handler.php?query=${encodeURIComponent(query)}`)
                .then(response => response.text())
                .then(data => {
                    resultsDropdown.innerHTML = data;
                    resultsDropdown.style.display = 'block';
                });
        } else {
            resultsDropdown.innerHTML = '';
            resultsDropdown.style.display = 'none';
        }
    });

    clearBtn.addEventListener('click', function() {
        searchInput.value = '';
        toggleClearButton();
        resultsDropdown.innerHTML = '';
        resultsDropdown.style.display = 'none';
        searchInput.focus();
    });

    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target)) {
            resultsDropdown.style.display = 'none';
        }
    });
});
</script>
</body>
</html>