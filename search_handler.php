<?php
require_once '../db.php';

if (isset($_GET['query']) && !empty(trim($_GET['query']))) {
    $search_query = trim($_GET['query']);
    $search_term = "%" . $search_query . "%";

    // ใช้ Prepared Statement เพื่อค้นหาหัวข้อกระทู้
    $stmt = $conn->prepare("SELECT id, title FROM threads WHERE title LIKE ? ORDER BY created_at DESC LIMIT 5");
    $stmt->bind_param("s", $search_term);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // ส่งผลลัพธ์กลับไปเป็นลิงก์
            echo '<a href="thread_detail.php?id=' . $row['id'] . '" class="result-item">';
            echo htmlspecialchars($row['title']);
            echo '</a>';
        }
    } else {
        // ถ้าไม่เจอผลลัพธ์
        echo '<div class="result-item no-result">ไม่พบผลลัพธ์ที่ตรงกัน</div>';
    }
    $stmt->close();
}
?>
