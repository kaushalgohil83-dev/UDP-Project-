<?php
require_once __DIR__ . '/../config/config.php';
require_admin();
$page_title = 'Dashboard';

$totalSales = $pdo->query("SELECT COALESCE(SUM(total),0) AS t FROM orders WHERE status != 'cancelled'")->fetch()['t'];
$totalOrders = $pdo->query("SELECT COUNT(*) AS c FROM orders")->fetch()['c'];
$totalUsers = $pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='customer'")->fetch()['c'];
$totalProducts = $pdo->query("SELECT COUNT(*) AS c FROM products")->fetch()['c'];
$pendingOrders = $pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status='pending'")->fetch()['c'];
$lowStock = $pdo->query("SELECT COUNT(*) AS c FROM products WHERE stock <= 3")->fetch()['c'];

$recentOrders = $pdo->query("
    SELECT o.*, u.full_name FROM orders o JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();

$topProducts = $pdo->query("
    SELECT p.name, p.brand, SUM(oi.quantity) AS sold
    FROM order_items oi JOIN products p ON p.id = oi.product_id
    GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5
")->fetchAll();

include __DIR__ . '/includes/admin_header.php';
?>
<h1>Dashboard</h1>
<p style="color:var(--muted);">Welcome back, <?= clean($_SESSION['user_name']) ?>.</p>

<div class="stat-grid">
    <div class="stat-card"><div class="label">Total Sales</div><div class="value"><?= format_price($totalSales) ?></div></div>
    <div class="stat-card"><div class="label">Total Orders</div><div class="value"><?= $totalOrders ?></div></div>
    <div class="stat-card"><div class="label">Customers</div><div class="value"><?= $totalUsers ?></div></div>
    <div class="stat-card"><div class="label">Products</div><div class="value"><?= $totalProducts ?></div></div>
    <div class="stat-card"><div class="label">Pending Orders</div><div class="value"><?= $pendingOrders ?></div></div>
    <div class="stat-card"><div class="label">Low Stock (≤3)</div><div class="value"><?= $lowStock ?></div></div>
</div>

<div class="grid-2">
    <div class="admin-card">
        <h3>Recent Orders</h3>
        <table class="data-table">
            <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td><a href="orders.php?view=<?= $o['id'] ?>" style="color:var(--gold-bright);"><?= clean($o['order_number']) ?></a></td>
                    <td><?= clean($o['full_name']) ?></td>
                    <td><?= format_price($o['total']) ?></td>
                    <td><span class="status-pill status-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentOrders): ?><tr><td colspan="4">No orders yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="admin-card">
        <h3>Top Selling Products</h3>
        <table class="data-table">
            <thead><tr><th>Product</th><th>Units Sold</th></tr></thead>
            <tbody>
            <?php foreach ($topProducts as $tp): ?>
                <tr><td><?= clean($tp['brand'] . ' ' . $tp['name']) ?></td><td><?= $tp['sold'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$topProducts): ?><tr><td colspan="2">No sales yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
