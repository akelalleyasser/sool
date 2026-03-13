<?php
// =====================================================
// عرض تفاصيل التذكرة مع الرد - نسخة نهائية
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';
require_once 'languages.php';
require_once 'theme.php';
requireLogin();
$user = getCurrentUser();

// جلب معرف التذكرة من الرابط
$ticket_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($ticket_id <= 0) {
    header('Location: notifications.php');
    exit;
}

// محاولة جلب التذكرة بعدة طرق
$ticket = null;

// 1. البحث المباشر في جدول التذاكر
$sql = "SELECT * FROM support_tickets WHERE id = $ticket_id AND user_id = {$user['id']}";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $ticket = $result->fetch_assoc();
} else {
    // 2. البحث عن طريق الإشعارات (إذا كان id هو id الإشعار)
    $notif_sql = "SELECT * FROM notifications WHERE id = $ticket_id AND user_id = {$user['id']}";
    $notif_result = $conn->query($notif_sql);
    
    if ($notif_result && $notif_result->num_rows > 0) {
        $notif = $notif_result->fetch_assoc();
        
        // استخراج رقم التذكرة من رسالة الإشعار
        preg_match('/#(\d+)/', $notif['message'], $matches);
        if (isset($matches[1])) {
            $real_ticket_id = intval($matches[1]);
            $ticket_sql = "SELECT * FROM support_tickets WHERE id = $real_ticket_id AND user_id = {$user['id']}";
            $ticket_result = $conn->query($ticket_sql);
            if ($ticket_result && $ticket_result->num_rows > 0) {
                $ticket = $ticket_result->fetch_assoc();
            }
        }
    }
}

// إذا لم نجد التذكرة، نرجع للإشعارات
if (!$ticket) {
    header('Location: notifications.php');
    exit;
}

// تحديث حالة الإشعار المرتبط
$conn->query("UPDATE notifications SET is_read = 1 WHERE id = $ticket_id AND user_id = {$user['id']}");

// تحديث حالة التذكرة إذا كانت جديدة
if ($ticket['status'] == 'new') {
    $conn->query("UPDATE support_tickets SET status = 'read' WHERE id = {$ticket['id']}");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل التذكرة #<?php echo $ticket['id']; ?> - SOL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #000000 0%, #0a0a0a 100%);
            min-height: 100vh;
            color: white;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 80px auto;
            background: rgba(20, 20, 20, 0.7);
            backdrop-filter: blur(15px);
            border-radius: 30px;
            padding: 30px;
            border: 1px solid rgba(247, 147, 26, 0.3);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(247, 147, 26, 0.3);
        }

        .header-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-title i {
            font-size: 40px;
            color: #F7931A;
            background: rgba(247, 147, 26, 0.1);
            padding: 15px;
            border-radius: 20px;
        }

        .header-title h1 {
            font-size: 28px;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .status-badge {
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
        }

        .status-new {
            background: rgba(247, 147, 26, 0.15);
            color: #F7931A;
        }

        .status-replied {
            background: rgba(76, 175, 80, 0.15);
            color: #4CAF50;
        }

        .ticket-info {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 120px;
            color: #888;
            font-size: 14px;
        }

        .info-value {
            flex: 1;
            color: white;
            font-weight: 500;
        }

        .message-box {
            background: rgba(247, 147, 26, 0.05);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(247, 147, 26, 0.2);
        }

        .message-title {
            color: #F7931A;
            font-size: 16px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .message-content {
            color: white;
            line-height: 1.8;
            padding: 15px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        .reply-box {
            background: rgba(76, 175, 80, 0.05);
            border-radius: 20px;
            padding: 20px;
            border: 1px solid rgba(76, 175, 80, 0.3);
        }

        .reply-title {
            color: #4CAF50;
            font-size: 16px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 30px;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(247, 147, 26, 0.3);
        }

        @media (max-width: 480px) {
            .container {
                padding: 20px;
            }
            .header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            .info-row {
                flex-direction: column;
                gap: 5px;
            }
            .info-label {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-title">
                <i class="fas fa-headset"></i>
                <h1>التذكرة #<?php echo $ticket['id']; ?></h1>
            </div>
            <span class="status-badge status-<?php echo $ticket['status']; ?>">
                <?php echo $ticket['status'] == 'replied' ? 'تم الرد' : 'قيد المعالجة'; ?>
            </span>
        </div>

        <div class="ticket-info">
            <div class="info-row">
                <span class="info-label">نوع المشكلة</span>
                <span class="info-value"><?php echo htmlspecialchars($ticket['issue_type']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">تاريخ الإرسال</span>
                <span class="info-value"><?php echo date('Y-m-d H:i', strtotime($ticket['created_at'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">آخر تحديث</span>
                <span class="info-value"><?php echo $ticket['updated_at'] ? date('Y-m-d H:i', strtotime($ticket['updated_at'])) : 'لم يتم'; ?></span>
            </div>
        </div>

        <div class="message-box">
            <div class="message-title">
                <i class="fas fa-user"></i> رسالتك
            </div>
            <div class="message-content">
                <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
            </div>
        </div>

        <?php if (!empty($ticket['admin_reply'])): ?>
        <div class="reply-box">
            <div class="reply-title">
                <i class="fas fa-headset"></i> رد الإدارة
            </div>
            <div class="message-content" style="background: rgba(76, 175, 80, 0.1);">
                <?php echo nl2br(htmlspecialchars($ticket['admin_reply'])); ?>
            </div>
        </div>
        <?php else: ?>
        <div class="reply-box" style="background: rgba(255, 255, 255, 0.05);">
            <div class="reply-title" style="color: #888;">
                <i class="fas fa-clock"></i> في انتظار رد الإدارة
            </div>
            <div class="message-content" style="background: rgba(0,0,0,0.2); color: #888;">
                لم يتم الرد على تذكرتك بعد. سيتم إشعارك فور الرد.
            </div>
        </div>
        <?php endif; ?>

        <a href="notifications.php" class="btn-back">
            <i class="fas fa-arrow-right"></i> العودة للإشعارات
        </a>
    </div>
</body>
</html>