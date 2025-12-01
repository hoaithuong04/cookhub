<?php
require_once __DIR__ . '/../config.php';

// Đảm bảo $user luôn là mảng hoặc null
$u = current_user();
$user = is_array($u) ? $u : null; 
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>CookHub - Chia sẻ công thức nấu ăn</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css?v=10">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
</head>

<body>

<header class="header-modern">
    <div class="header-inner container">

        <div class="header-left">
            <a class="header-logo" href="index.php">🍳 CookHub</a>

            <nav class="main-nav">
                <a href="index.php">Trang chủ</a>
                <a href="index.php?page=favorites">Yêu thích</a>

                <?php if (!$user || ($user['role'] ?? '') !== 'admin'): ?>
                    <a href="index.php?page=contact">Liên hệ admin</a>
                <?php endif; ?>
            </nav>
        </div>

        <form class="header-search" action="index.php" method="get">
            <input type="hidden" name="page" value="search">
            <input
                type="text"
                name="q"
                placeholder="🔍 Tìm công thức, nguyên liệu..."
                value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            </form>

        <div class="header-right">

            <?php if ($user): ?>
                <?php if (!empty($user['role']) && $user['role'] === 'admin'): ?>
                    <a class="header-admin-btn" href="index.php?page=admin_dashboard">⚙️</a>
                <?php endif; ?>

                <a href="index.php?page=profile" class="header-user">
                    <div class="header-avatar">👩‍🍳</div>
                    <span><?= htmlspecialchars($user['name']) ?></span>
                </a>

                <a style="
                    background-color: #007bff; /* Màu xanh dương hiện đại */
                    color: white;
                    border: none;
                    border-radius: 8px; /* Bo góc nhẹ */
                    padding: 8px 15px;
                    font-weight: 600;
                    text-decoration: none;
                    transition: background-color 0.3s;
                " href="index.php?page=new_recipe">+ Đăng công thức</a>

                <a class="btn-outline" href="logout.php">Đăng xuất</a>
<?php else: ?>
                <a class="btn-outline" href="index.php?page=login">Đăng nhập</a>
                <a class="btn-outline" href="index.php?page=register">Đăng ký</a>
                <?php endif; ?>
        </div>
    </div>
</header>

<main class="container main-content">