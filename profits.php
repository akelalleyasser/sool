<?php
// ... الكود الموجود ...

// جلب آخر 20 ربح من الأرباح كل 5 دقائق
$profits_5min_sql = "SELECT p.*, u.full_name 
                      FROM investment_profits_5min p
                      LEFT JOIN users u ON p.user_id = u.id
                      ORDER BY p.profit_time DESC 
                      LIMIT 20";
$profits_5min_result = $conn->query($profits_5min_sql);

// إحصائيات إضافية
$stats_5min = [];

// عدد عمليات الأرباح اليوم (كل 5 دقائق)
$result = $conn->query("SELECT COUNT(*) as count FROM investment_profits_5min WHERE DATE(profit_time) = CURDATE()");
$stats_5min['today_count'] = $result->fetch_assoc()['count'];

// إجمالي الأرباح اليوم (كل 5 دقائق)
$result = $conn->query("SELECT SUM(amount) as total FROM investment_profits_5min WHERE DATE(profit_time) = CURDATE()");
$stats_5min['today_total'] = $result->fetch_assoc()['total'] ?? 0;

// آخر وقت إضافة
$result = $conn->query("SELECT MAX(profit_time) as last_time FROM investment_profits_5min");
$last_time = $result->fetch_assoc()['last_time'];
?>

<!-- في قسم الإحصائيات، أضف بطاقة جديدة -->
<div class="stat-card" style="background: linear-gradient(135deg, #FF9800, #F44336);">
    <div class="stat-value"><?php echo $stats_5min['today_count']; ?></div>
    <div class="stat-label">عدد الأرباح اليوم (5 دقائق)</div>
</div>

<!-- وفي قسم الجداول، أضف جدول جديد -->
<h2 style="margin-bottom: 20px; margin-top: 40px;">⚡ أرباح كل 5 دقائق (للاختبار)</h2>
<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>المستخدم</th>
                <th>الخطة</th>
                <th>المبلغ</th>
                <th>الوقت</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($profits_5min_result && $profits_5min_result->num_rows > 0): ?>
                <?php while ($profit = $profits_5min_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $profit['full_name'] ?? 'مستخدم #' . $profit['user_id']; ?></td>
                    <td>خطة #<?php echo $profit['plan_id']; ?></td>
                    <td><?php echo number_format($profit['amount'], 4); ?> USDT</td>
                    <td><?php echo date('Y-m-d H:i:s', strtotime($profit['profit_time'])); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: #888;">لا توجد أرباح بعد</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- معلومات إضافية -->
<div style="background: #f8f9fa; border-radius: 15px; padding: 20px; margin-top: 20px;">
    <h3 style="margin-bottom: 10px;">ℹ️ معلومات النظام</h3>
    <p>• كل 5 دقائق = <?php echo round(1/288 * 100, 4); ?>% من الربح اليومي</p>
    <p>• آخر إضافة: <?php echo $last_time ? date('Y-m-d H:i:s', strtotime($last_time)) : 'لم يتم'; ?></p>
    <p>• إجمالي أرباح اليوم: <?php echo number_format($stats_5min['today_total'], 4); ?> USDT</p>
</div>