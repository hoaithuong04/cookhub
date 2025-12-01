<?php
$currentUser = current_user();
if (!$currentUser || $currentUser['role'] !== 'admin') {
    redirect('index.php');
    exit;
}

// Thống kê nhanh
$userCount    = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$recipeCount  = (int)$pdo->query("SELECT COUNT(*) FROM recipes")->fetchColumn();
$commentCount = (int)$pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
?>

<div class="admin-page">
    <h2>Khu vực quản trị</h2>
    <p class="admin-subtitle">
        Xin chào, <?= htmlspecialchars($currentUser['name']) ?>. Đây là bảng điều khiển dành cho admin.
    </p>

    <div class="admin-grid">
        <div class="admin-card">
            <h3>Người dùng</h3>
            <p class="admin-number"><?= $userCount ?></p>
            <p class="admin-label">tài khoản đã đăng ký</p>
            <a href="index.php?page=admin_users" class="btn btn-primary admin-btn">Quản lý user</a>
        </div>

        <div class="admin-card">
            <h3>Công thức</h3>
            <p class="admin-number"><?= $recipeCount ?></p>
            <p class="admin-label">công thức hiện có</p>
            <a href="index.php?page=admin_recipes" class="btn admin-btn">Quản lý công thức</a>
        </div>

        <div class="admin-card">
            <h3>Bình luận</h3>
            <p class="admin-number"><?= $commentCount ?></p>
            <p class="admin-label">bình luận của người dùng</p>
        </div>
    </div>
</div>
