<?php
require_once __DIR__ . '/../config/config.php';
require_admin();
$page_title = 'Analytics';

$monthly = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, SUM(total) AS total
    FROM orders WHERE status != 'cancelled'
    GROUP BY ym ORDER BY ym DESC LIMIT 6
")->fetchAll();

$byCategory = $pdo->query("
    SELECT c.name, SUM(oi.quantity * oi.price) AS revenue
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    LEFT JOIN categories c ON c.id = p.category_id
    GROUP BY c.name ORDER BY revenue DESC
")->fetchAll();

$maxMonthly = max(array_column($monthly, 'total') ?: [1]);
$maxCategory = max(array_column($byCategory, 'revenue') ?: [1]);

include __DIR__ . '/includes/admin_header.php';
?>
<h1>Sales Analytics</h1>

<div class="grid-2">
    <div class="admin-card">
        <h3>Revenue — Last 6 Months</h3>
        <?php foreach ($monthly as $m): ?>
            <div style="margin-bottom:14px;">
                <div style="display:flex; justify-content:space-between; font-size:0.85rem; margin-bottom:6px;">
                    <span><?= date('M Y', strtotime($m['ym'].'-01')) ?></span><span><?= format_price($m['total']) ?></span>
                </div>
                <div style="background:var(--hairline-soft); height:8px;">
                    <div style="background:var(--gold); height:8px; width:<?= ($m['total']/$maxMonthly*100) ?>%;"></div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$monthly): ?><p style="color:var(--muted);">No sales data yet.</p><?php endif; ?>
    </div>

    <div class="admin-card">
        <h3>Revenue by Category</h3>
        <?php foreach ($byCategory as $c): ?>
            <div style="margin-bottom:14px;">
                <div style="display:flex; justify-content:space-between; font-size:0.85rem; margin-bottom:6px;">
                    <span><?= clean($c['name'] ?? 'Uncategorized') ?></span><span><?= format_price($c['revenue']) ?></span>
                </div>
                <div style="background:var(--hairline-soft); height:8px;">
                    <div style="background:var(--gold); height:8px; width:<?= ($c['revenue']/$maxCategory*100) ?>%;"></div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$byCategory): ?><p style="color:var(--muted);">No sales data yet.</p><?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
