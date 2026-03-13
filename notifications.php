<?php
// =====================================================
// صفحة الإشعارات - نسخة نهائية
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';
require_once 'languages.php';
require_once 'theme.php';
requireLogin();
$user = getCurrentUser();

if (!$user) {
    logoutUser();
    header('Location: login.php');
    exit;
}

$user_id = $user['id'];

// تحديث حالة الإشعارات
if (isset($_GET['mark_read']) && $_GET['mark_read'] == 'all') {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");
    header('Location: notifications.php');
    exit;
}

// حذف الإشعارات المقروءة
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_all_read'])) {
    header('Content-Type: application/json');
    $conn->query("DELETE FROM notifications WHERE user_id = $user_id AND is_read = 1");
    echo json_encode(['success' => true]);
    exit;
}

// جلب الإشعارات
$notifications_sql = "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC";
$notifications_result = $conn->query($notifications_sql);
$notifications = [];
while ($row = $notifications_result->fetch_assoc()) {
    $notifications[] = $row;
}

$unread_count = 0;
foreach ($notifications as $notif) {
    if (!$notif['is_read']) $unread_count++;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإشعارات - SOL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }
        body {
            background: linear-gradient(135deg, #000000 0%, #0a0a0a 100%);
            color: white;
            padding: 20px;
        }
        .container {
            max-width: 700px;
            margin: 80px auto;
        }
        .page-title {
            text-align: center;
            margin-bottom: 30px;
        }
        .page-title h1 {
            font-size: 42px;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(20,20,20,0.7);
            border-radius: 20px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        .notifications-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .notification-item {
            background: rgba(20,20,20,0.7);
            border-radius: 16px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid rgba(247,147,26,0.1);
            text-decoration: none;
            color: inherit;
            transition: all 0.2s;
        }
        .notification-item:hover {
            background: rgba(247,147,26,0.1);
            transform: translateX(-5px);
        }
        .notification-item.unread {
            background: rgba(247,147,26,0.08);
            border-right: 3px solid #F7931A;
        }
        .notification-icon {
            width: 48px;
            height: 48px;
            background: rgba(247,147,26,0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .notification-icon i {
            color: #F7931A;
            font-size: 20px;
        }
        .notification-content {
            flex: 1;
        }
        .notification-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .notification-message {
            font-size: 14px;
            color: #aaa;
            margin-bottom: 8px;
        }
        .notification-time {
            font-size: 12px;
            color: #888;
        }
        .btn-back {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 25px;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-title">
            <h1>الإشعارات</h1>
        </div>

        <div class="notifications-header">
            <span><?php echo $unread_count; ?> غير مقروءة</span>
            <?php if (!empty($notifications)): ?>
            <button onclick="deleteAllRead()" style="background: #f44336; color: white; border: none; padding: 8px 15px; border-radius: 30px; cursor: pointer;">
                <i class="fas fa-trash"></i> حذف المقروء
            </button>
            <?php endif; ?>
        </div>

        <div class="notifications-list">
            <?php if (empty($notifications)): ?>
            <div style="text-align: center; padding: 50px; color: #888;">
                <i class="fas fa-bell-slash" style="font-size: 60px; opacity: 0.3;"></i>
                <p style="margin-top: 15px;">لا توجد إشعارات</p>
            </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                <a href="ticket.php?id=<?php echo $notif['id']; ?>" class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                    <div class="notification-icon">
                        <i class="fas <?php echo $notif['icon']; ?>"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                        <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                        <div class="notification-time"><?php echo timeAgo($notif['created_at']); ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-right"></i> العودة للرئيسية
        </a>
    </div>

    <script>
    async function deleteAllRead() {
        if (!confirm('حذف جميع الإشعارات المقروءة؟')) return;
        const formData = new FormData();
        formData.append('delete_all_read', '1');
        const response = await fetch('notifications.php', { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) location.reload();
    }
    </script>
</body>
</html>