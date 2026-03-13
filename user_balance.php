<?php
// =====================================================
// إدارة أرصدة المستخدمين (إيداع/سحب يدوي)
// =====================================================

define('ACCESS_ALLOWED', true);
require_once '../config.php';
require_once '../auth.php';

requireLogin();
$admin = getCurrentUser();

if ($admin['account_number'] !== 'ADMIN001') {
    header('Location: ../dashboard.php');
    exit;
}

$message = '';
$error = '';

// معالجة إضافة/سحب الرصيد
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = intval($_POST['user_id']);
    $amount = floatval($_POST['amount']);
    $type = $_POST['type']; // add or subtract
    $note = $conn->real_escape_string($_POST['note'] ?? '');
    
    if ($amount <= 0) {
        $error = 'المبلغ يجب أن يكون أكبر من صفر';
    } else {
        // جلب بيانات المستخدم
        $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
        
        if (!$user) {
            $error = 'المستخدم غير موجود';
        } else {
            $conn->begin_transaction();
            
            try {
                if ($type == 'add') {
                    // إضافة رصيد
                    $new_balance = $user['balance'] + $amount;
                    $conn->query("UPDATE users SET balance = $new_balance WHERE id = $user_id");
                    
                    // تسجيل معاملة
                    $tracking = 'ADMIN' . date('Ymd') . rand(1000, 9999);
                    $desc = "إيداع يدوي من الإدارة: $note";
                    $conn->query("INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
                                 VALUES ($user_id, 'deposit', $amount, 0, $amount, 'success', '$desc', '$tracking')");
                    
                    // إضافة إشعار
                    addNotification($conn, $user_id, '💰 إيداع يدوي', "تم إضافة $amount USDT إلى رصيدك", 'fa-arrow-down');
                    
                    $message = "تم إضافة $amount USDT إلى حساب {$user['full_name']}";
                    
                } else {
                    // سحب رصيد
                    if ($user['balance'] < $amount) {
                        throw new Exception('الرصيد غير كافي');
                    }
                    
                    $new_balance = $user['balance'] - $amount;
                    $conn->query("UPDATE users SET balance = $new_balance WHERE id = $user_id");
                    
                    // تسجيل معاملة
                    $tracking = 'ADMIN' . date('Ymd') . rand(1000, 9999);
                    $desc = "سحب يدوي من الإدارة: $note";
                    $conn->query("INSERT INTO transactions (user_id, transaction_type, amount, fee, total_amount, status, description, tracking_number) 
                                 VALUES ($user_id, 'withdrawal', $amount, 0, $amount, 'success', '$desc', '$tracking')");
                    
                    // إضافة إشعار
                    addNotification($conn, $user_id, '💸 سحب يدوي', "تم خصم $amount USDT من رصيدك", 'fa-arrow-up');
                    
                    $message = "تم خصم $amount USDT من حساب {$user['full_name']}";
                }
                
                $conn->commit();
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = $e->getMessage();
            }
        }
    }
}

// جلب المستخدم المحدد للعرض
$selected_user = null;
if (isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
    $selected_user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
}

// جلب جميع المستخدمين
$users = $conn->query("SELECT id, full_name, email, account_number, balance FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة أرصدة المستخدمين - SOL Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 30px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #333;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .header h1 i { color: #667eea; }
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: rgba(76,175,80,0.1);
            color: #4CAF50;
            border: 1px solid #4CAF50;
        }
        .alert-error {
            background: rgba(244,67,54,0.1);
            color: #f44336;
            border: 1px solid #f44336;
        }
        .user-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }
        .user-list {
            background: #f8f9fa;
            border-radius: 20px;
            padding: 20px;
            height: 600px;
            overflow-y: auto;
        }
        .user-list h3 {
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .user-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 5px;
        }
        .user-item:hover {
            background: rgba(102,126,234,0.1);
        }
        .user-item.selected {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        .user-item .user-name {
            font-weight: 600;
        }
        .user-item .user-balance {
            font-size: 12px;
            color: #888;
        }
        .user-item.selected .user-balance {
            color: white;
        }
        .balance-form {
            background: #f8f9fa;
            border-radius: 20px;
            padding: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            color: #333;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: 'Tajawal', sans-serif;
            font-size: 16px;
        }
        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }
        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-add {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
        }
        .btn-subtract {
            background: linear-gradient(135deg, #f44336, #d32f2f);
            color: white;
        }
        .user-info {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .user-info p {
            margin: 8px 0;
            color: #555;
        }
        .user-info strong {
            color: #333;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-right"></i> العودة للرئيسية</a>
        
        <div class="header">
            <h1><i class="fas fa-wallet"></i> إدارة أرصدة المستخدمين</h1>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="user-grid">
            <!-- قائمة المستخدمين -->
            <div class="user-list">
                <h3><i class="fas fa-users"></i> المستخدمين</h3>
                <?php while ($user = $users->fetch_assoc()): ?>
                <a href="?user_id=<?php echo $user['id']; ?>" style="text-decoration: none;">
                    <div class="user-item <?php echo ($selected_user && $selected_user['id'] == $user['id']) ? 'selected' : ''; ?>">
                        <div>
                            <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                            <div class="user-balance"><?php echo $user['account_number']; ?> | رصيد: <?php echo number_format($user['balance'], 2); ?> USDT</div>
                        </div>
                        <i class="fas fa-chevron-left"></i>
                    </div>
                </a>
                <?php endwhile; ?>
            </div>
            
            <!-- نموذج تعديل الرصيد -->
            <div class="balance-form">
                <h3 style="margin-bottom: 20px;">تعديل الرصيد</h3>
                
                <?php if ($selected_user): ?>
                <div class="user-info">
                    <p><strong>الاسم:</strong> <?php echo htmlspecialchars($selected_user['full_name']); ?></p>
                    <p><strong>البريد:</strong> <?php echo $selected_user['email']; ?></p>
                    <p><strong>رقم الحساب:</strong> <?php echo $selected_user['account_number']; ?></p>
                    <p><strong>الرصيد الحالي:</strong> <?php echo number_format($selected_user['balance'], 2); ?> USDT</p>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $selected_user['id']; ?>">
                    
                    <div class="form-group">
                        <label>نوع العملية</label>
                        <div class="radio-group">
                            <label class="radio-option">
                                <input type="radio" name="type" value="add" checked> <i class="fas fa-plus-circle" style="color: #4CAF50;"></i> إضافة رصيد
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="type" value="subtract"> <i class="fas fa-minus-circle" style="color: #f44336;"></i> خصم رصيد
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>المبلغ (USDT)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="أدخل المبلغ">
                    </div>
                    
                    <div class="form-group">
                        <label>ملاحظة (اختياري)</label>
                        <input type="text" name="note" class="form-control" placeholder="سبب العملية">
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-add" onclick="return confirm('تأكيد العملية؟')">
                            <i class="fas fa-check"></i> تنفيذ
                        </button>
                    </div>
                </form>
                <?php else: ?>
                <p style="color: #888; text-align: center; padding: 50px;">اختر مستخدم من القائمة</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>