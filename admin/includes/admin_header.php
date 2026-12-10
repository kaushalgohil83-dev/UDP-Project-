<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? clean($page_title) . ' — Admin' : 'Admin' ?> — LUXEWATCH</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="icon" href="data:,">
<script>window.CSRF_TOKEN = "<?= csrf_token() ?>";</script>
</head>
<body>
<div class="admin-body">
    <aside class="admin-sidebar">
        <a href="index.php" class="logo">LUXE<span>WATCH</span></a>
        <a href="index.php" class="<?= $current==='index.php'?'active':'' ?>">Dashboard</a>
        <a href="products.php" class="<?= in_array($current,['products.php','product_edit.php'])?'active':'' ?>">Products</a>
        <a href="orders.php" class="<?= $current==='orders.php'?'active':'' ?>">Orders</a>
        <a href="users.php" class="<?= $current==='users.php'?'active':'' ?>">Users</a>
        <a href="coupons.php" class="<?= $current==='coupons.php'?'active':'' ?>">Coupons</a>
        <a href="analytics.php" class="<?= $current==='analytics.php'?'active':'' ?>">Analytics</a>
        <hr class="hairline" style="margin:16px 26px;">
        <a href="../index.php">View Site</a>
        <a href="logout.php">Log Out</a>
    </aside>
    <main class="admin-main">
