<?php
// =====================================================
// إدارة طرق السحب والإيداع - تصميم فاخر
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

// معالجة الصور المرفوعة
function uploadNetworkImage($file, $old_image = null) {
    $target_dir = "../uploads/networks/";
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    if ($file && $file['error'] == 0) {
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = time() . '_' . rand(1000, 9999) . '.' . $extension;
        $target_file = $target_dir . $filename;
        
        // التحقق من نوع الصورة
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
        if (in_array(strtolower($extension), $allowed)) {
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // حذف الصورة القديمة إذا وجدت
                if ($old_image && file_exists($target_dir . $old_image)) {
                    unlink($target_dir . $old_image);
                }
                return $filename;
            }
        }
    }
    return $old_image;
}

// إضافة طريقة دفع جديدة
if (isset($_POST['add_method'])) {
    $network_name = $conn->real_escape_string($_POST['network_name']);
    $currency = $conn->real_escape_string($_POST['currency']);
    $address = $conn->real_escape_string($_POST['address']);
    $fee = floatval($_POST['fee']);
    $min_amount = floatval($_POST['min_amount']);
    $max_amount = floatval($_POST['max_amount']);
    $type = $conn->real_escape_string($_POST['type']); // 'deposit', 'withdraw', 'both'
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // رفع الصورة
    $image = '';
    if (isset($_FILES['network_image']) && $_FILES['network_image']['error'] == 0) {
        $image = uploadNetworkImage($_FILES['network_image']);
    }
    
    $sql = "INSERT INTO payment_methods 
            (network_name, currency, address, fee, min_amount, max_amount, type, image, is_active) 
            VALUES 
            ('$network_name', '$currency', '$address', $fee, $min_amount, $max_amount, '$type', '$image', $is_active)";
    
    if ($conn->query($sql)) {
        $message = 'تم إضافة طريقة الدفع بنجاح';
    } else {
        $error = 'حدث خطأ: ' . $conn->error;
    }
}

// تحديث طريقة دفع
if (isset($_POST['update_method'])) {
    $id = intval($_POST['id']);
    $network_name = $conn->real_escape_string($_POST['network_name']);
    $currency = $conn->real_escape_string($_POST['currency']);
    $address = $conn->real_escape_string($_POST['address']);
    $fee = floatval($_POST['fee']);
    $min_amount = floatval($_POST['min_amount']);
    $max_amount = floatval($_POST['max_amount']);
    $type = $conn->real_escape_string($_POST['type']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // جلب الصورة القديمة
    $old = $conn->query("SELECT image FROM payment_methods WHERE id = $id")->fetch_assoc();
    $old_image = $old['image'] ?? '';
    
    // رفع الصورة الجديدة
    $image = $old_image;
    if (isset($_FILES['network_image']) && $_FILES['network_image']['error'] == 0) {
        $image = uploadNetworkImage($_FILES['network_image'], $old_image);
    }
    
    $sql = "UPDATE payment_methods SET 
            network_name = '$network_name',
            currency = '$currency',
            address = '$address',
            fee = $fee,
            min_amount = $min_amount,
            max_amount = $max_amount,
            type = '$type',
            image = '$image',
            is_active = $is_active
            WHERE id = $id";
    
    if ($conn->query($sql)) {
        $message = 'تم تحديث طريقة الدفع بنجاح';
    } else {
        $error = 'حدث خطأ: ' . $conn->error;
    }
}

// حذف طريقة دفع
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // جلب الصورة لحذفها
    $old = $conn->query("SELECT image FROM payment_methods WHERE id = $id")->fetch_assoc();
    if ($old && $old['image'] && file_exists("../uploads/networks/" . $old['image'])) {
        unlink("../uploads/networks/" . $old['image']);
    }
    
    if ($conn->query("DELETE FROM payment_methods WHERE id = $id")) {
        $message = 'تم حذف طريقة الدفع';
    } else {
        $error = 'حدث خطأ في الحذف';
    }
}

// تفعيل/تعطيل
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $conn->query("UPDATE payment_methods SET is_active = NOT is_active WHERE id = $id");
    header('Location: payment_methods.php');
    exit;
}

// التأكد من وجود الجدول
$conn->query("CREATE TABLE IF NOT EXISTS payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    network_name VARCHAR(50) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    address VARCHAR(255) NOT NULL,
    fee DECIMAL(10,2) DEFAULT 0,
    min_amount DECIMAL(10,2) DEFAULT 10,
    max_amount DECIMAL(10,2) DEFAULT 10000,
    type ENUM('deposit', 'withdraw', 'both') DEFAULT 'both',
    image VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// جلب جميع الطرق
$methods = $conn->query("SELECT * FROM payment_methods ORDER BY type, network_name");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>طرق الدفع الفاخرة - SOL Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* ===== الهيدر الفاخر ===== */
        .header {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 25px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .header h1 {
            color: white;
            font-size: 32px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .header h1 i {
            background: linear-gradient(135deg, #667eea, #764ba2);
            width: 60px;
            height: 60px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        .btn-add {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 16px;
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
            transition: all 0.3s;
        }
        .btn-add:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(102,126,234,0.5);
        }
        
        /* ===== التنبيهات ===== */
        .alert {
            padding: 20px 25px;
            border-radius: 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 500;
            backdrop-filter: blur(10px);
        }
        .alert-success {
            background: rgba(76,175,80,0.15);
            border: 1px solid #4CAF50;
            color: #4CAF50;
        }
        .alert-error {
            background: rgba(244,67,54,0.15);
            border: 1px solid #f44336;
            color: #f44336;
        }
        
        /* ===== أقسام الطرق ===== */
        .methods-section {
            margin-bottom: 40px;
        }
        .section-title {
            color: white;
            font-size: 24px;
            margin-bottom: 20px;
            padding-right: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title i {
            color: #667eea;
            font-size: 28px;
        }
        
        /* ===== شبكة البطاقات الفاخرة ===== */
        .methods-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        /* ===== بطاقة طريقة الدفع ===== */
        .method-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .method-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        .method-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            border-color: rgba(102,126,234,0.5);
        }
        .method-card.active {
            border: 2px solid #4CAF50;
        }
        .method-card.inactive {
            opacity: 0.6;
        }
        
        /* ===== رأس البطاقة ===== */
        .method-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .method-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        .method-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .method-icon i {
            font-size: 35px;
            color: white;
        }
        .method-info {
            flex: 1;
            margin-right: 15px;
        }
        .method-name {
            font-size: 22px;
            font-weight: 700;
            color: white;
            margin-bottom: 5px;
        }
        .method-currency {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(102,126,234,0.2);
            border-radius: 30px;
            color: #667eea;
            font-size: 12px;
            font-weight: 600;
        }
        .type-badge {
            padding: 6px 15px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }
        .type-deposit {
            background: rgba(76,175,80,0.2);
            color: #4CAF50;
        }
        .type-withdraw {
            background: rgba(244,67,54,0.2);
            color: #f44336;
        }
        .type-both {
            background: rgba(102,126,234,0.2);
            color: #667eea;
        }
        
        /* ===== تفاصيل البطاقة ===== */
        .method-details {
            background: rgba(0,0,0,0.2);
            border-radius: 20px;
            padding: 20px;
            margin: 20px 0;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #aaa;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .detail-label i {
            color: #667eea;
            width: 20px;
        }
        .detail-value {
            color: white;
            font-weight: 600;
            font-size: 15px;
        }
        .address-value {
            font-family: monospace;
            background: rgba(0,0,0,0.3);
            padding: 5px 10px;
            border-radius: 10px;
            font-size: 12px;
            direction: ltr;
        }
        
        /* ===== أزرار الإجراءات ===== */
        .method-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .btn {
            padding: 12px 20px;
            border-radius: 15px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
            flex: 1;
        }
        .btn-edit {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        .btn-toggle {
            background: #f39c12;
            color: white;
        }
        .btn-delete {
            background: #f44336;
            color: white;
        }
        .btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }
        
        /* ===== النوافذ المنبثقة الفاخرة ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(5px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal.show {
            display: flex;
        }
        .modal-content {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            border-radius: 40px;
            padding: 40px;
            width: 90%;
            max-width: 600px;
            max-height: 85vh;
            overflow-y: auto;
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 30px 60px rgba(0,0,0,0.5);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .modal-header h2 {
            color: white;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .close {
            font-size: 35px;
            color: #aaa;
            cursor: pointer;
            transition: color 0.3s;
        }
        .close:hover {
            color: white;
        }
        
        /* ===== حقول النموذج ===== */
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            color: #ddd;
            margin-bottom: 10px;
            font-weight: 600;
            font-size: 15px;
        }
        .form-control {
            width: 100%;
            padding: 15px 20px;
            background: rgba(0,0,0,0.3);
            border: 2px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            color: white;
            font-family: 'Tajawal', sans-serif;
            font-size: 16px;
            transition: all 0.3s;
        }
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            background: rgba(0,0,0,0.5);
        }
        .form-control option {
            background: #1a1a2e;
        }
        .file-input {
            background: rgba(0,0,0,0.3);
            border: 2px dashed rgba(102,126,234,0.5);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
        }
        .file-input:hover {
            border-color: #667eea;
            background: rgba(102,126,234,0.1);
        }
        .checkbox {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .checkbox input {
            width: 20px;
            height: 20px;
        }
        .btn-save {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(102,126,234,0.4);
        }
        
        /* ===== رجوع ===== */
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-size: 16px;
            background: rgba(255,255,255,0.05);
            padding: 10px 20px;
            border-radius: 30px;
            backdrop-filter: blur(5px);
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }
            .methods-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-right"></i> العودة للرئيسية</a>
        
        <div class="header">
            <h1>
                <i class="fas fa-credit-card"></i>
                طرق السحب والإيداع
            </h1>
            <a href="#" class="btn-add" onclick="openAddModal()">
                <i class="fas fa-plus"></i> إضافة طريقة جديدة
            </a>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <!-- طرق الإيداع -->
        <div class="methods-section">
            <div class="section-title">
                <i class="fas fa-arrow-down"></i>
                طرق الإيداع
            </div>
            <div class="methods-grid">
                <?php 
                $methods->data_seek(0);
                $has_deposit = false;
                while ($method = $methods->fetch_assoc()): 
                    if ($method['type'] == 'deposit' || $method['type'] == 'both'):
                        $has_deposit = true;
                ?>
                <div class="method-card <?php echo $method['is_active'] ? 'active' : 'inactive'; ?>">
                    <div class="method-header">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div class="method-icon">
                                <?php if ($method['image'] && file_exists("../uploads/networks/" . $method['image'])): ?>
                                    <img src="../uploads/networks/<?php echo $method['image']; ?>" alt="<?php echo $method['network_name']; ?>">
                                <?php else: ?>
                                    <i class="fas fa-<?php 
                                        echo strpos($method['network_name'], 'TRC') !== false ? 'bolt' : 
                                            (strpos($method['network_name'], 'BEP') !== false ? 'cube' : 'ethereum'); 
                                    ?>"></i>
                                <?php endif; ?>
                            </div>
                            <div class="method-info">
                                <div class="method-name"><?php echo $method['network_name']; ?></div>
                                <span class="method-currency"><?php echo strtoupper($method['currency']); ?></span>
                            </div>
                        </div>
                        <span class="type-badge type-<?php echo $method['type']; ?>">
                            <?php echo $method['type'] == 'deposit' ? 'إيداع' : ($method['type'] == 'withdraw' ? 'سحب' : 'إيداع وسحب'); ?>
                        </span>
                    </div>
                    
                    <div class="method-details">
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-map-pin"></i> العنوان</span>
                            <span class="address-value"><?php echo substr($method['address'], 0, 20); ?>...</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-percent"></i> الرسوم</span>
                            <span class="detail-value"><?php echo $method['fee']; ?> USDT</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-arrow-down"></i> الحد الأدنى</span>
                            <span class="detail-value"><?php echo $method['min_amount']; ?> USDT</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-arrow-up"></i> الحد الأقصى</span>
                            <span class="detail-value"><?php echo $method['max_amount']; ?> USDT</span>
                        </div>
                    </div>
                    
                    <div class="method-actions">
                        <button class="btn btn-edit" onclick='openEditModal(<?php echo json_encode($method); ?>)'>
                            <i class="fas fa-edit"></i> تعديل
                        </button>
                        <a href="?toggle=<?php echo $method['id']; ?>" class="btn btn-toggle">
                            <i class="fas fa-<?php echo $method['is_active'] ? 'pause' : 'play'; ?>"></i>
                        </a>
                        <a href="?delete=<?php echo $method['id']; ?>" class="btn btn-delete" onclick="return confirm('حذف هذه الطريقة؟')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php 
                    endif;
                endwhile; 
                if (!$has_deposit):
                ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px; color: #888; background: rgba(255,255,255,0.05); border-radius: 30px;">
                    <i class="fas fa-arrow-down" style="font-size: 50px; margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>لا توجد طرق إيداع مضافة</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- طرق السحب -->
        <div class="methods-section">
            <div class="section-title">
                <i class="fas fa-arrow-up"></i>
                طرق السحب
            </div>
            <div class="methods-grid">
                <?php 
                $methods->data_seek(0);
                $has_withdraw = false;
                while ($method = $methods->fetch_assoc()): 
                    if ($method['type'] == 'withdraw' || $method['type'] == 'both'):
                        $has_withdraw = true;
                ?>
                <div class="method-card <?php echo $method['is_active'] ? 'active' : 'inactive'; ?>">
                    <div class="method-header">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div class="method-icon">
                                <?php if ($method['image'] && file_exists("../uploads/networks/" . $method['image'])): ?>
                                    <img src="../uploads/networks/<?php echo $method['image']; ?>" alt="<?php echo $method['network_name']; ?>">
                                <?php else: ?>
                                    <i class="fas fa-<?php 
                                        echo strpos($method['network_name'], 'TRC') !== false ? 'bolt' : 
                                            (strpos($method['network_name'], 'BEP') !== false ? 'cube' : 'ethereum'); 
                                    ?>"></i>
                                <?php endif; ?>
                            </div>
                            <div class="method-info">
                                <div class="method-name"><?php echo $method['network_name']; ?></div>
                                <span class="method-currency"><?php echo strtoupper($method['currency']); ?></span>
                            </div>
                        </div>
                        <span class="type-badge type-<?php echo $method['type']; ?>">
                            <?php echo $method['type'] == 'deposit' ? 'إيداع' : ($method['type'] == 'withdraw' ? 'سحب' : 'إيداع وسحب'); ?>
                        </span>
                    </div>
                    
                    <div class="method-details">
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-map-pin"></i> العنوان</span>
                            <span class="address-value"><?php echo substr($method['address'], 0, 20); ?>...</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-percent"></i> الرسوم</span>
                            <span class="detail-value"><?php echo $method['fee']; ?> USDT</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-arrow-down"></i> الحد الأدنى</span>
                            <span class="detail-value"><?php echo $method['min_amount']; ?> USDT</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label"><i class="fas fa-arrow-up"></i> الحد الأقصى</span>
                            <span class="detail-value"><?php echo $method['max_amount']; ?> USDT</span>
                        </div>
                    </div>
                    
                    <div class="method-actions">
                        <button class="btn btn-edit" onclick='openEditModal(<?php echo json_encode($method); ?>)'>
                            <i class="fas fa-edit"></i> تعديل
                        </button>
                        <a href="?toggle=<?php echo $method['id']; ?>" class="btn btn-toggle">
                            <i class="fas fa-<?php echo $method['is_active'] ? 'pause' : 'play'; ?>"></i>
                        </a>
                        <a href="?delete=<?php echo $method['id']; ?>" class="btn btn-delete" onclick="return confirm('حذف هذه الطريقة؟')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php 
                    endif;
                endwhile; 
                if (!$has_withdraw):
                ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px; color: #888; background: rgba(255,255,255,0.05); border-radius: 30px;">
                    <i class="fas fa-arrow-up" style="font-size: 50px; margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>لا توجد طرق سحب مضافة</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- مودال إضافة طريقة -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> إضافة طريقة جديدة</h2>
                <span class="close" onclick="closeModal('addModal')">&times;</span>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> اسم الشبكة</label>
                    <input type="text" name="network_name" class="form-control" placeholder="مثال: TRC20, BEP20, ERC20" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-coins"></i> العملة</label>
                    <select name="currency" class="form-control" required>
                        <option value="usdt">USDT</option>
                        <option value="usdc">USDC</option>
                        <option value="btc">BTC</option>
                        <option value="eth">ETH</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-qrcode"></i> عنوان المحفظة</label>
                    <input type="text" name="address" class="form-control" placeholder="أدخل عنوان المحفظة" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> صورة الشبكة</label>
                    <div class="file-input" onclick="document.getElementById('network_image').click()">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 40px; color: #667eea; margin-bottom: 10px;"></i>
                        <p>اضغط لرفع صورة</p>
                        <input type="file" id="network_image" name="network_image" accept="image/*" style="display: none;">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-percent"></i> الرسوم (USDT)</label>
                    <input type="number" step="0.1" name="fee" class="form-control" value="1" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-arrow-down"></i> الحد الأدنى (USDT)</label>
                    <input type="number" step="1" name="min_amount" class="form-control" value="10" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-arrow-up"></i> الحد الأقصى (USDT)</label>
                    <input type="number" step="1" name="max_amount" class="form-control" value="10000" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-exchange-alt"></i> نوع الطريقة</label>
                    <select name="type" class="form-control" required>
                        <option value="deposit">إيداع فقط</option>
                        <option value="withdraw">سحب فقط</option>
                        <option value="both">إيداع وسحب</option>
                    </select>
                </div>
                
                <div class="form-group checkbox">
                    <input type="checkbox" name="is_active" id="add_active" checked>
                    <label for="add_active">مفعل</label>
                </div>
                
                <button type="submit" name="add_method" class="btn-save">
                    <i class="fas fa-save"></i> حفظ الطريقة
                </button>
            </form>
        </div>
    </div>
    
    <!-- مودال تعديل طريقة -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> تعديل الطريقة</h2>
                <span class="close" onclick="closeModal('editModal')">&times;</span>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label>اسم الشبكة</label>
                    <input type="text" name="network_name" id="edit_network_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>العملة</label>
                    <select name="currency" id="edit_currency" class="form-control" required>
                        <option value="usdt">USDT</option>
                        <option value="usdc">USDC</option>
                        <option value="btc">BTC</option>
                        <option value="eth">ETH</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>عنوان المحفظة</label>
                    <input type="text" name="address" id="edit_address" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>تغيير الصورة (اختياري)</label>
                    <div class="file-input" onclick="document.getElementById('edit_network_image').click()">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 40px; color: #667eea; margin-bottom: 10px;"></i>
                        <p>اضغط لتغيير الصورة</p>
                        <input type="file" id="edit_network_image" name="network_image" accept="image/*" style="display: none;">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>الرسوم (USDT)</label>
                    <input type="number" step="0.1" name="fee" id="edit_fee" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>الحد الأدنى (USDT)</label>
                    <input type="number" step="1" name="min_amount" id="edit_min" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>الحد الأقصى (USDT)</label>
                    <input type="number" step="1" name="max_amount" id="edit_max" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>نوع الطريقة</label>
                    <select name="type" id="edit_type" class="form-control" required>
                        <option value="deposit">إيداع فقط</option>
                        <option value="withdraw">سحب فقط</option>
                        <option value="both">إيداع وسحب</option>
                    </select>
                </div>
                
                <div class="form-group checkbox">
                    <input type="checkbox" name="is_active" id="edit_active">
                    <label for="edit_active">مفعل</label>
                </div>
                
                <button type="submit" name="update_method" class="btn-save">
                    <i class="fas fa-save"></i> تحديث الطريقة
                </button>
            </form>
        </div>
    </div>
    
    <script>
    function openAddModal() {
        document.getElementById('addModal').classList.add('show');
    }
    
    function openEditModal(method) {
        document.getElementById('edit_id').value = method.id;
        document.getElementById('edit_network_name').value = method.network_name;
        document.getElementById('edit_currency').value = method.currency;
        document.getElementById('edit_address').value = method.address;
        document.getElementById('edit_fee').value = method.fee;
        document.getElementById('edit_min').value = method.min_amount;
        document.getElementById('edit_max').value = method.max_amount;
        document.getElementById('edit_type').value = method.type;
        document.getElementById('edit_active').checked = method.is_active == 1;
        
        document.getElementById('editModal').classList.add('show');
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('show');
    }
    
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('show');
        }
    }
    </script>
</body>
</html>