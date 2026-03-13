<?php
// =====================================================
// لوحة تحكم الأدمن - إدارة تذاكر الدعم
// =====================================================

define('ACCESS_ALLOWED', true);
require_once '../config.php';
require_once '../auth.php';

// التحقق من تسجيل الدخول
requireLogin();
$user = getCurrentUser();

// التحقق من أن المستخدم أدمن
if ($user['account_number'] !== 'ADMIN001') {
    header('Location: ../dashboard.php');
    exit;
}

// تحديث حالة التذكرة إلى مقروءة
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    $conn->query("UPDATE support_tickets SET status = 'read', updated_at = NOW() WHERE id = $id");
    header('Location: tickets.php');
    exit;
}

// حذف تذكرة
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM support_tickets WHERE id = $id");
    header('Location: tickets.php');
    exit;
}

// جلب جميع التذاكر
$tickets_sql = "SELECT * FROM support_tickets ORDER BY 
                CASE status 
                    WHEN 'new' THEN 1 
                    WHEN 'read' THEN 2 
                    ELSE 3 
                END, created_at DESC";
$tickets_result = $conn->query($tickets_sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الأدمن - تذاكر الدعم</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }
        body {
            background: linear-gradient(135deg, #000000 0%, #0a0a0a 100%);
            color: white;
            padding: 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 {
            font-size: 42px;
            background: linear-gradient(135deg, #F7931A, #FFB347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 30px;
            text-align: center;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(20,20,20,0.7);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            border: 1px solid #F7931A;
        }
        .stat-number { font-size: 32px; font-weight: 700; color: #F7931A; }
        .stat-label { color: #888; margin-top: 5px; }
        .ticket-card {
            background: rgba(20,20,20,0.7);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid rgba(247,147,26,0.2);
        }
        .ticket-card.new { border-right: 4px solid #F7931A; background: rgba(247,147,26,0.05); }
        .ticket-card.replied { border-right: 4px solid #27ae60; }
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .ticket-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-new { background: #F7931A; color: black; }
        .status-read { background: #3498db; color: white; }
        .status-replied { background: #27ae60; color: white; }
        .ticket-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
            padding: 15px;
            background: rgba(0,0,0,0.3);
            border-radius: 10px;
        }
        .info-item .label { color: #888; font-size: 12px; margin-bottom: 5px; }
        .info-item .value { color: white; font-weight: 600; }
        .ticket-description {
            background: rgba(0,0,0,0.3);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            line-height: 1.6;
            color: #ddd;
        }
        .reply-section {
            background: rgba(247,147,26,0.05);
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .reply-section textarea {
            width: 100%;
            padding: 12px;
            background: #2a2a2a;
            border: 1px solid #F7931A;
            border-radius: 8px;
            color: white;
            font-family: 'Tajawal', sans-serif;
            margin-bottom: 10px;
            resize: vertical;
        }
        .reply-btn {
            background: linear-gradient(135deg, #F7931A, #FFB347);
            color: black;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .admin-reply {
            background: rgba(39, 174, 96, 0.1);
            border: 1px solid #27ae60;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .admin-reply .label { color: #27ae60; margin-bottom: 5px; }
        .ticket-actions {
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-mark { background: #3498db; color: white; }
        .btn-delete { background: #e74c3c; color: white; }
        .btn:hover { transform: translateY(-2px); }
        .no-data {
            text-align: center;
            color: #888;
            padding: 50px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📬 تذاكر الدعم الفني</h1>
        
        <?php
        $new_count = $conn->query("SELECT COUNT(*) as count FROM support_tickets WHERE status = 'new'")->fetch_assoc()['count'];
        $total_count = $conn->query("SELECT COUNT(*) as count FROM support_tickets")->fetch_assoc()['count'];
        ?>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $new_count; ?></div>
                <div class="stat-label">تذاكر جديدة</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_count; ?></div>
                <div class="stat-label">إجمالي التذاكر</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_count - $new_count; ?></div>
                <div class="stat-label">تمت مشاهدتها</div>
            </div>
        </div>
        
        <?php if ($tickets_result->num_rows > 0): ?>
            <?php while ($ticket = $tickets_result->fetch_assoc()): ?>
            <div class="ticket-card <?php echo $ticket['status']; ?>" id="ticket-<?php echo $ticket['id']; ?>">
                <div class="ticket-header">
                    <div>
                        <span class="ticket-status status-<?php echo $ticket['status']; ?>">
                            <?php 
                            if ($ticket['status'] == 'new') echo '🟢 جديد';
                            elseif ($ticket['status'] == 'read') echo '🔵 تمت المشاهدة';
                            else echo '✅ تم الرد';
                            ?>
                        </span>
                        <span style="color: #888; margin-right: 10px;">
                            <i class="far fa-clock"></i> 
                            <?php echo date('Y-m-d H:i', strtotime($ticket['created_at'])); ?>
                        </span>
                    </div>
                    <div class="ticket-actions">
                        <?php if ($ticket['status'] != 'replied'): ?>
                        <a href="?mark_read=<?php echo $ticket['id']; ?>" class="btn btn-mark" onclick="return confirm('تحديد كمقروء؟')">
                            <i class="fas fa-check"></i> تمت المشاهدة
                        </a>
                        <?php endif; ?>
                        <a href="?delete=<?php echo $ticket['id']; ?>" class="btn btn-delete" onclick="return confirm('هل أنت متأكد من الحذف؟')">
                            <i class="fas fa-trash"></i> حذف
                        </a>
                    </div>
                </div>
                
                <div class="ticket-info">
                    <div class="info-item">
                        <div class="label">👤 الاسم</div>
                        <div class="value"><?php echo htmlspecialchars($ticket['user_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">📧 البريد</div>
                        <div class="value"><?php echo htmlspecialchars($ticket['user_email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">🔢 رقم الحساب</div>
                        <div class="value"><?php echo htmlspecialchars($ticket['user_account']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">📌 نوع المشكلة</div>
                        <div class="value"><?php echo htmlspecialchars($ticket['issue_type']); ?></div>
                    </div>
                </div>
                
                <div class="ticket-description">
                    <strong>📝 وصف المشكلة:</strong><br>
                    <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                </div>
                
                <?php if (!empty($ticket['admin_reply'])): ?>
                <div class="admin-reply">
                    <div class="label">✅ رد الأدمن:</div>
                    <?php echo nl2br(htmlspecialchars($ticket['admin_reply'])); ?>
                </div>
                <?php endif; ?>
                
                <?php if ($ticket['status'] != 'replied'): ?>
                <div class="reply-section">
                    <textarea id="reply-<?php echo $ticket['id']; ?>" placeholder="اكتب ردك هنا..." rows="3"></textarea>
                    <button class="reply-btn" onclick="sendReply(<?php echo $ticket['id']; ?>)">
                        <i class="fas fa-paper-plane"></i> إرسال الرد
                    </button>
                </div>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-inbox" style="font-size: 50px; opacity: 0.3; margin-bottom: 15px;"></i>
                <p>لا توجد تذاكر دعم حتى الآن</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    async function sendReply(ticketId) {
        const reply = document.getElementById('reply-' + ticketId).value;
        
        if (!reply) {
            alert('الرجاء كتابة الرد');
            return;
        }
        
        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
        btn.disabled = true;
        
        try {
            const formData = new FormData();
            formData.append('ticket_id', ticketId);
            formData.append('reply', reply);
            
            const response = await fetch('admin_reply.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert(result.message);
            }
        } catch (error) {
            alert('حدث خطأ في الاتصال');
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }
    </script>
</body>
</html>