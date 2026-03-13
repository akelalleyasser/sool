<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div style="position: fixed; bottom: 0; left: 0; right: 0; background: black; color: white; padding: 10px; text-align: center; z-index: 9999;">
    هذا اختبار - الصفحة الحالية: <?php echo $current_page; ?>
</div>