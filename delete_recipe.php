<?php
require_once __DIR__ . '/config.php';

$user = current_user();
if (!$user) {
    redirect('index.php?page=login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
    exit;
}

$recipe_id = (int)($_POST['recipe_id'] ?? 0);
if ($recipe_id <= 0) {
    redirect('index.php');
    exit;
}

// Lấy công thức
$stmt = $pdo->prepare("SELECT * FROM recipes WHERE id = ?");
$stmt->execute([$recipe_id]);
$recipe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$recipe) {
    redirect('index.php');
    exit;
}

// Chỉ cho admin hoặc chủ bài viết xóa
if ($user['role'] !== 'admin' && $user['id'] != $recipe['user_id']) {
    redirect('index.php');
    exit;
}

// Xóa các dữ liệu liên quan (phòng khi chưa set FK CASCADE)
$pdo->prepare("DELETE FROM favorites WHERE recipe_id = ?")->execute([$recipe_id]);
$pdo->prepare("DELETE FROM comments  WHERE recipe_id = ?")->execute([$recipe_id]);
$pdo->prepare("DELETE FROM ratings   WHERE recipe_id = ?")->execute([$recipe_id]);

// Xóa công thức
$pdo->prepare("DELETE FROM recipes   WHERE id = ?")->execute([$recipe_id]);

// Nếu là người đăng thì quay về profile, còn admin về trang chủ
if ($user['id'] == $recipe['user_id']) {
    redirect('index.php?page=profile');
} else {
    redirect('index.php');
}
