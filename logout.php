<?php
// =====================================================
// صفحة تسجيل الخروج
// =====================================================

define('ACCESS_ALLOWED', true);
require_once 'config.php';
require_once 'auth.php';

// تسجيل الخروج
logoutUser();

// التوجيه إلى صفحة تسجيل الدخول
header('Location: index.php');
exit;
?>