<?php
require_once '../db.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$error_message = null;

$thread_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($thread_id <= 0) {
    $error_message = "กระทู้ที่ระบุไม่ถูกต้อง";
}

if (!$error_message) {
    $formatter = new IntlDateFormatter('th_TH', IntlDateFormatter::FULL, IntlDateFormatter::SHORT, 'Asia/Bangkok', IntlDateFormatter::GREGORIAN, 'd MMMM GGGGG yyyy, HH:mm น.');

    // [แก้ไข] 1. ดึง display_name ของผู้เขียนกระทู้
    $stmt = $conn->prepare("SELECT t.title, t.content, u.display_name, t.created_at, t.user_id FROM threads t JOIN users u ON t.user_id=u.id WHERE t.id=?");
    $stmt->bind_param("i", $thread_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $error_message = "ไม่พบกระทู้ที่คุณต้องการ";
    } else {
        $thread = $result->fetch_assoc();
    }
    $stmt->close();
}

if (!$error_message) {
    // [แก้ไข] 2. ดึง display_name ของผู้คอมเมนต์
    $comments_stmt = $conn->prepare("SELECT c.id, c.content, c.parent_id, c.user_id, u.display_name, u.profile_pic, c.created_at FROM comments c JOIN users u ON c.user_id = u.id WHERE c.thread_id = ? ORDER BY c.created_at ASC");
    $comments_stmt->bind_param("i", $thread_id);
    $comments_stmt->execute();
    $comments_result = $comments_stmt->get_result();
    $flat_comments = [];
    while ($row = $comments_result->fetch_assoc()) {
        $flat_comments[] = $row;
    }
    $comments_stmt->close();

    // [แก้ไข] 3. สร้าง Map โดยใช้ display_name
    $comment_author_map = [];
    foreach ($flat_comments as $comment) {
        $comment_author_map[$comment['id']] = $comment['display_name'];
    }

    // ตรวจสอบการตอบกลับ
    $parent_id = isset($_GET['reply_to']) ? intval($_GET['reply_to']) : '';
    $reply_username = '';
    if ($parent_id && isset($comment_author_map[$parent_id])) {
        $reply_username = $comment_author_map[$parent_id];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($thread) ? htmlspecialchars($thread['title']) : 'Error'; ?> - RiderNews</title>
    <link rel="stylesheet" href="threadstyles.css" /> 
</head>
<body>

<div class="container">
    <div class="button-bar">
        <a href="threads.php" class="btn-secondary">← กลับไปหน้ารวมกระทู้</a>
    </div>
    
    <?php if ($error_message): ?>
        <div class="error-message">
            <p><?php echo htmlspecialchars($error_message); ?></p>
        </div>
    <?php else: ?>
        <!-- ส่วนแสดงเนื้อหากระทู้หลัก -->
        <div class="thread-main">
            <h2 class="thread-title-main"><?php echo htmlspecialchars($thread['title']); ?></h2>
            <div class="thread-meta">
                <!-- [แก้ไข] 4. แสดง display_name ของผู้เขียนกระทู้ -->
                <span>โดย: <?php echo htmlspecialchars($thread['display_name']); ?></span>
                <span>เมื่อ: <?php echo $formatter->format(strtotime($thread['created_at'])); ?></span>
            </div>
            <div class="thread-content-main">
                <p><?php echo nl2br(htmlspecialchars($thread['content'])); ?></p>
            </div>
        </div>
        <hr class="separator">

        <!-- ส่วนคอมเมนต์ -->
        <div class="comments-section">
            <h3>คอมเมนต์ทั้งหมด (<?php echo count($flat_comments); ?>)</h3>
            <div class="comment-list">
                <?php foreach ($flat_comments as $comment): ?>
                    <div class="comment" id="comment-<?php echo $comment['id']; ?>">
                        <div class="thread-header">
                    
                            <img src="./uploads/<?php echo htmlspecialchars($comment['profile_pic'] ?: 'default.png'); ?>" alt="Profile" class="thread-profile">
                            <div class="thread-info">
                                <span class="username">
                                    <!-- [แก้ไข] 5. แสดง display_name ของผู้คอมเมนต์ -->
                                    <?php echo htmlspecialchars($comment['display_name']); ?>
                                    <?php if ($comment['user_id'] == $thread['user_id']): ?>
                                        <span class="author-tag">ผู้เขียน</span>
                                    <?php endif; ?>
                                </span>
                                <span class="timestamp"><?php echo $formatter->format(strtotime($comment['created_at'])); ?></span>
                            </div>
                        </div>

                        <?php
                        // เพิ่มส่วนแสดง "ตอบกลับถึง"
                        if ($comment['parent_id'] && isset($comment_author_map[$comment['parent_id']])):
                            $parent_username = $comment_author_map[$comment['parent_id']];
                        ?>
                            <div class="reply-to-info">
                                <p>ตอบกลับถึง: <strong>@<?php echo htmlspecialchars($parent_username); ?></strong></p>
                            </div>
                        <?php endif; ?>

                        <div class="comment-content">
                            <p><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                        </div>
                        
                        <div class="thread-actions">
                            <a class="action-link reply-link" href="?id=<?php echo $thread_id; ?>&reply_to=<?php echo $comment['id']; ?>#comment-form">ตอบกลับ</a>
                            <?php if ($user_id && ($user_id == $comment['user_id'] || ($_SESSION['role'] ?? '') === 'admin')): ?>
                                <a href="delete_comment.php?id=<?php echo $comment['id']; ?>&thread_id=<?php echo $thread_id; ?>" class="action-link delete-link" onclick="return confirm('คุณต้องการลบคอมเมนต์นี้หรือไม่?')">ลบ</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <hr class="separator">

        <!-- ส่วนฟอร์มแสดงความคิดเห็น -->
        <div class="comment-form-section" id="comment-form">
            <h3>แสดงความคิดเห็น</h3>
            <?php if($user_id): ?>
                <form method="post" action="post_comment.php">
                    <input type="hidden" name="thread_id" value="<?php echo $thread_id; ?>">
                    <input type="hidden" name="parent_id" value="<?php echo $parent_id; ?>">
                    <textarea name="content" rows="4" placeholder="แสดงความคิดเห็นของคุณ..." required><?php echo $reply_username ? '@' . htmlspecialchars($reply_username) . ' ' : ''; ?></textarea>
                    <button type="submit" class="btn-primary">โพสต์คอมเมนต์</button>
                </form>
            <?php else: ?>
                <p>กรุณา <a href="../login.php">เข้าสู่ระบบ</a> เพื่อแสดงความคิดเห็น</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>

