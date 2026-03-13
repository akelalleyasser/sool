<?php
// =====================================================
// ملف تشغيل الأرباح اليومية - للاستخدام اليدوي
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

// التحقق من أن المستخدم أدمن
$user = getCurrentUser();
if ($user['account_number'] !== 'ADMIN001') {
    die('غير مصرح');
}

// تضمين ملف الأرباح
include 'cron_profit_24h.php';
?>