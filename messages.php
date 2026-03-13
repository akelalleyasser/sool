<?php
// =====================================================
// API للرسائل - مع خاصية الحذف والمفضلة
// =====================================================

define('ACCESS_ALLOWED', true);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'غير مصرح']);
    exit;
}

$user_id = $_SESSION['user_id'];

// جلب بيانات المستخدم
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_sql);
if (!$user_result || $user_result->num_rows == 0) {
    http_response_code(401);
    echo json_encode(['error' => 'المستخدم غير موجود']);
    exit;
}
$user = $user_result->fetch_assoc();

// التأكد من وجود جدول contacts
$conn->query("CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    contact_id INT NOT NULL,
    last_message_time TIMESTAMP NULL,
    is_blocked BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_contact (user_id, contact_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_contact (contact_id),
    INDEX idx_last_time (last_message_time)
)");

// التأكد من وجود عمود is_blocked (للتأكد)
$conn->query("ALTER TABLE contacts ADD COLUMN IF NOT EXISTS is_blocked BOOLEAN DEFAULT 0");

header('Content-Type: application/json');

// تحديد الإجراء المطلوب
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// إذا كان الطلب POST مع JSON
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($action)) {
    $data = json_decode(file_get_contents('php://input'), true);
    if ($data && isset($data['action'])) {
        $action = $data['action'];
    }
}

switch ($action) {
    
    // الحصول على محادثة أو إنشاؤها مع مستخدم
    case 'get_or_create':
        $other_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
        
        if ($other_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'معرف مستخدم غير صحيح']);
            exit;
        }
        
        // التحقق من وجود المحادثة
        $sql = "SELECT id FROM conversations 
                WHERE (user1_id = $user_id AND user2_id = $other_id) 
                   OR (user1_id = $other_id AND user2_id = $user_id)";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            $conv = $result->fetch_assoc();
            $conversation_id = $conv['id'];
        } else {
            // إنشاء محادثة جديدة
            $insert = "INSERT INTO conversations (user1_id, user2_id) VALUES ($user_id, $other_id)";
            if ($conn->query($insert)) {
                $conversation_id = $conn->insert_id;
                
                // إضافة جهة اتصال للمستخدم الحالي (بدون حظر)
                $check_contact = "SELECT id FROM contacts WHERE user_id = $user_id AND contact_id = $other_id";
                $check_result = $conn->query($check_contact);
                if ($check_result->num_rows == 0) {
                    $conn->query("INSERT INTO contacts (user_id, contact_id, is_blocked) VALUES ($user_id, $other_id, 0)");
                }
                
                // إضافة جهة اتصال للمستخدم الآخر (بدون حظر)
                $check_contact2 = "SELECT id FROM contacts WHERE user_id = $other_id AND contact_id = $user_id";
                $check_result2 = $conn->query($check_contact2);
                if ($check_result2->num_rows == 0) {
                    $conn->query("INSERT INTO contacts (user_id, contact_id, is_blocked) VALUES ($other_id, $user_id, 0)");
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'فشل إنشاء المحادثة: ' . $conn->error]);
                exit;
            }
        }
        
        echo json_encode(['success' => true, 'conversation_id' => $conversation_id]);
        break;
    
    // جلب جميع جهات الاتصال (المحادثات)
    case 'get_contacts':
        $sql = "SELECT c.*, 
                       u.id as contact_id, 
                       u.full_name as contact_name, 
                       u.account_number as contact_account,
                       (SELECT message FROM messages 
                        WHERE (sender_id = $user_id AND receiver_id = u.id) 
                           OR (sender_id = u.id AND receiver_id = $user_id) 
                        ORDER BY created_at DESC LIMIT 1) as last_message,
                       (SELECT created_at FROM messages 
                        WHERE (sender_id = $user_id AND receiver_id = u.id) 
                           OR (sender_id = u.id AND receiver_id = $user_id) 
                        ORDER BY created_at DESC LIMIT 1) as last_message_time,
                       (SELECT COUNT(*) FROM messages 
                        WHERE sender_id = u.id AND receiver_id = $user_id AND is_read = 0) as unread,
                       IFNULL(c.is_blocked, 0) as is_blocked
                FROM contacts c
                LEFT JOIN users u ON c.contact_id = u.id
                WHERE c.user_id = $user_id
                ORDER BY c.last_message_time DESC";
        $result = $conn->query($sql);
        
        if (!$result) {
            echo json_encode([]);
            exit;
        }
        
        $contacts = [];
        while ($row = $result->fetch_assoc()) {
            // حساب الوقت المنقضي
            if ($row['last_message_time']) {
                $time = strtotime($row['last_message_time']);
                $now = time();
                $diff = $now - $time;
                
                if ($diff < 60) {
                    $row['last_message_time_ago'] = 'الآن';
                } elseif ($diff < 3600) {
                    $mins = floor($diff / 60);
                    $row['last_message_time_ago'] = "منذ $mins دقيقة";
                } elseif ($diff < 86400) {
                    $hours = floor($diff / 3600);
                    $row['last_message_time_ago'] = "منذ $hours ساعة";
                } elseif ($diff < 2592000) {
                    $days = floor($diff / 86400);
                    $row['last_message_time_ago'] = "منذ $days يوم";
                } else {
                    $row['last_message_time_ago'] = date('Y-m-d', $time);
                }
            } else {
                $row['last_message_time_ago'] = '';
            }
            
            $contacts[] = $row;
        }
        
        echo json_encode($contacts);
        break;
    
    // جلب الرسائل مع مستخدم معين
    case 'get_messages':
        $other_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
        
        if ($other_id <= 0) {
            echo json_encode([]);
            exit;
        }
        
        // تحديث حالة القراءة
        $conn->query("UPDATE messages SET is_read = 1, read_at = NOW() 
                     WHERE sender_id = $other_id AND receiver_id = $user_id");
        
        $sql = "SELECT m.*, u.full_name as sender_name 
                FROM messages m
                LEFT JOIN users u ON m.sender_id = u.id
                WHERE (m.sender_id = $user_id AND m.receiver_id = $other_id)
                   OR (m.sender_id = $other_id AND m.receiver_id = $user_id)
                ORDER BY m.created_at ASC";
        $result = $conn->query($sql);
        
        if (!$result) {
            echo json_encode([]);
            exit;
        }
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            // حساب الوقت المنقضي
            $time = strtotime($row['created_at']);
            $now = time();
            $diff = $now - $time;
            
            if ($diff < 60) {
                $row['time_ago'] = 'الآن';
            } elseif ($diff < 3600) {
                $mins = floor($diff / 60);
                $row['time_ago'] = "منذ $mins دقيقة";
            } elseif ($diff < 86400) {
                $hours = floor($diff / 3600);
                $row['time_ago'] = "منذ $hours ساعة";
            } elseif ($diff < 2592000) {
                $days = floor($diff / 86400);
                $row['time_ago'] = "منذ $days يوم";
            } else {
                $row['time_ago'] = date('Y-m-d', $time);
            }
            
            $row['is_mine'] = ($row['sender_id'] == $user_id);
            $messages[] = $row;
        }
        
        echo json_encode($messages);
        break;
    
    // إرسال رسالة جديدة (مع حفظ جهات الاتصال)
    case 'send':
        // محاولة قراءة البيانات
        $receiver_id = 0;
        $message = '';
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            if ($data) {
                $receiver_id = isset($data['receiver_id']) ? intval($data['receiver_id']) : 0;
                $message = isset($data['message']) ? trim($data['message']) : '';
            } else {
                $receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
                $message = isset($_POST['message']) ? trim($_POST['message']) : '';
            }
        }
        
        if ($receiver_id <= 0 || empty($message)) {
            echo json_encode(['success' => false, 'error' => 'بيانات ناقصة']);
            exit;
        }
        
        // التحقق مما إذا كان المستلم قد حظر المرسل
        $check_blocked = "SELECT is_blocked FROM contacts WHERE user_id = $receiver_id AND contact_id = $user_id";
        $blocked_result = $conn->query($check_blocked);
        if ($blocked_result && $blocked_result->num_rows > 0) {
            $blocked = $blocked_result->fetch_assoc();
            if ($blocked['is_blocked'] == 1) {
                echo json_encode(['success' => false, 'error' => 'لا يمكنك إرسال رسالة، لقد قام هذا المستخدم بحظرك']);
                exit;
            }
        }
        
        // التحقق من وجود محادثة
        $conv_sql = "SELECT id FROM conversations 
                     WHERE (user1_id = $user_id AND user2_id = $receiver_id) 
                        OR (user1_id = $receiver_id AND user2_id = $user_id)";
        $conv_result = $conn->query($conv_sql);
        
        if ($conv_result && $conv_result->num_rows > 0) {
            $conv = $conv_result->fetch_assoc();
            $conversation_id = $conv['id'];
        } else {
            // إنشاء محادثة جديدة
            $insert = "INSERT INTO conversations (user1_id, user2_id) VALUES ($user_id, $receiver_id)";
            $conn->query($insert);
            $conversation_id = $conn->insert_id;
        }
        
        $message = $conn->real_escape_string($message);
        
        // حفظ الرسالة
        $sql = "INSERT INTO messages (conversation_id, sender_id, receiver_id, message) 
                VALUES ($conversation_id, $user_id, $receiver_id, '$message')";
        
        if ($conn->query($sql)) {
            // تحديث آخر رسالة في المحادثة
            $conn->query("UPDATE conversations SET 
                         last_message = '$message', 
                         last_message_time = NOW(),
                         updated_at = NOW() 
                         WHERE id = $conversation_id");
            
            // =====================================================
            // حفظ جهات الاتصال تلقائياً (بدون حظر)
            // =====================================================
            
            // حفظ جهة اتصال للمرسل (بدون حظر)
            $check_contact = "SELECT id FROM contacts WHERE user_id = $user_id AND contact_id = $receiver_id";
            $check_result = $conn->query($check_contact);
            if ($check_result->num_rows == 0) {
                $conn->query("INSERT INTO contacts (user_id, contact_id, last_message_time, is_blocked) 
                             VALUES ($user_id, $receiver_id, NOW(), 0)");
            } else {
                $conn->query("UPDATE contacts SET last_message_time = NOW() 
                             WHERE user_id = $user_id AND contact_id = $receiver_id");
            }
            
            // حفظ جهة اتصال للمستلم (بدون حظر)
            $check_contact2 = "SELECT id FROM contacts WHERE user_id = $receiver_id AND contact_id = $user_id";
            $check_result2 = $conn->query($check_contact2);
            if ($check_result2->num_rows == 0) {
                $conn->query("INSERT INTO contacts (user_id, contact_id, last_message_time, is_blocked) 
                             VALUES ($receiver_id, $user_id, NOW(), 0)");
            } else {
                $conn->query("UPDATE contacts SET last_message_time = NOW() 
                             WHERE user_id = $receiver_id AND contact_id = $user_id");
            }
            
            // إضافة إشعار للمستلم
            $notify_sql = "INSERT INTO notifications (user_id, title, message, icon) 
                          VALUES ($receiver_id, '📨 رسالة جديدة', 'لديك رسالة جديدة من " . $conn->real_escape_string($user['full_name']) . "', 'fa-comment')";
            $conn->query($notify_sql);
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        break;
    
    // =====================================================
    // حذف محادثة كاملة (مع جميع الرسائل)
    // =====================================================
    case 'delete_conversation':
        $contact_id = isset($_POST['contact_id']) ? intval($_POST['contact_id']) : 0;
        
        if ($contact_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'معرف غير صحيح']);
            exit;
        }
        
        // بدء المعاملة لضمان سلامة البيانات
        $conn->begin_transaction();
        
        try {
            // البحث عن معرف المحادثة
            $conv_sql = "SELECT id FROM conversations 
                         WHERE (user1_id = $user_id AND user2_id = $contact_id) 
                            OR (user1_id = $contact_id AND user2_id = $user_id)";
            $conv_result = $conn->query($conv_sql);
            
            if ($conv_result && $conv_result->num_rows > 0) {
                $conv = $conv_result->fetch_assoc();
                $conversation_id = $conv['id'];
                
                // حذف جميع رسائل المحادثة
                $delete_messages = "DELETE FROM messages WHERE conversation_id = $conversation_id";
                if (!$conn->query($delete_messages)) {
                    throw new Exception($conn->error);
                }
                
                // حذف المحادثة نفسها
                $delete_conversation = "DELETE FROM conversations WHERE id = $conversation_id";
                if (!$conn->query($delete_conversation)) {
                    throw new Exception($conn->error);
                }
            }
            
            // حذف جهة الاتصال (اختياري - يمكنك إبقاؤها إذا أردت)
            $delete_contact = "DELETE FROM contacts WHERE user_id = $user_id AND contact_id = $contact_id";
            if (!$conn->query($delete_contact)) {
                throw new Exception($conn->error);
            }
            
            $conn->commit();
            echo json_encode(['success' => true]);
            
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
    
    // حظر جهة اتصال
    case 'block_contact':
        $contact_id = isset($_POST['contact_id']) ? intval($_POST['contact_id']) : 0;
        
        if ($contact_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'معرف غير صحيح']);
            exit;
        }
        
        $sql = "UPDATE contacts SET is_blocked = 1 WHERE user_id = $user_id AND contact_id = $contact_id";
        if ($conn->query($sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        break;

    // إلغاء حظر جهة اتصال
    case 'unblock_contact':
        $contact_id = isset($_POST['contact_id']) ? intval($_POST['contact_id']) : 0;
        
        if ($contact_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'معرف غير صحيح']);
            exit;
        }
        
        $sql = "UPDATE contacts SET is_blocked = 0 WHERE user_id = $user_id AND contact_id = $contact_id";
        if ($conn->query($sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        break;
    
    // حذف جهة اتصال فقط (بدون حذف المحادثة)
    case 'delete_contact':
        $contact_id = isset($_POST['contact_id']) ? intval($_POST['contact_id']) : 0;
        
        if ($contact_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'معرف غير صحيح']);
            exit;
        }
        
        $sql = "DELETE FROM contacts WHERE user_id = $user_id AND contact_id = $contact_id";
        if ($conn->query($sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        break;
    
    default:
        echo json_encode(['error' => 'طلب غير صحيح']);
}
?>