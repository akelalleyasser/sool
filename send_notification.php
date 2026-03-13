<?php
// =====================================================
// إرسال إشعار لمستخدم (للمسؤولين فقط)
// =====================================================

define('ACCESS_ALLOWED', true);
require_once '../config.php';
require_once '../auth.php';

requireLogin();
$admin = getCurrentUser();

// التحقق من أن المستخدم أدمن
if ($admin['account_number'] !== 'ADMIN001') {
    header('Location: ../dashboard.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = intval($_POST['user_id']);
    $title = $conn->real_escape_string($_POST['title']);
    $message_text = $conn->real_escape_string($_POST['message']);
    $icon = $conn->real_escape_string($_POST['icon']);
    
    if (addNotification($conn, $user_id, $title, $message_text, $icon)) {
        $message = 'تم إرسال الإشعار بنجاح';
    } else {
        $error = 'حدث خطأ في الإرسال';
    }
}

// جلب قائمة المستخدمين
$users = $conn->query("SELECT id, full_name, email, account_number FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إرسال إشعار - Admin</title>
    <style>
        body { font-family: 'Tajawal', sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 20px; }
        h1 { color: #333; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #555; }
        select, input, textarea { 
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 10px; 
            font-family: 'Tajawal', sans-serif;
        }
        button { 
            background: #667eea; color: white; border: none; padding: 12px 30px; 
            border-radius: 30px; cursor: pointer; font-size: 16px;
        }
        .alert { padding: 10px; border-radius: 10px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📨 إرسال إشعار لمستخدم</h1>
        
        <?php if ($message): ?>
        <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>اختر المستخدم</label>
                <select name="user_id" required>
                    <option value="">-- اختر --</option>
                    <?php while($user = $users->fetch_assoc()): ?>
                    <option value="<?php echo $user['id']; ?>">
                        <?php echo $user['full_name']; ?> (<?php echo $user['account_number']; ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>الأيقونة (من Font Awesome)</label>
                <input type="text" name="icon" value="fa-bell" placeholder="مثال: fa-bell, fa-gift, fa-info-circle">
            </div>
            
            <div class="form-group">
                <label>عنوان الإشعار</label>
                <input type="text" name="title" required placeholder="مثال: تحديث هام">
            </div>
            
            <div class="form-group">
                <label>نص الإشعار</label>
                <textarea name="message" rows="4" required placeholder="اكتب محتوى الإشعار"></textarea>
            </div>
            
            <button type="submit"><i class="fas fa-paper-plane"></i> إرسال الإشعار</button>
        </form>
    </div>
</body>
</html>