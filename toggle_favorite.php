<?php
require_once __DIR__ . '/config.php';

if (!current_user()) {
    // Chưa đăng nhập thì đẩy sang trang login
    redirect('index.php?page=login');
}

$user_id   = current_user()['id'];
$recipe_id = (int)($_POST['recipe_id'] ?? 0);

// kiểm tra đã tồn tại trong favorites chưa
$stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?");
$stmt->execute([$user_id, $recipe_id]);
$exist = $stmt->fetch(PDO::FETCH_ASSOC);

if ($exist) {
    // nếu có rồi thì xóa (bỏ yêu thích)
    $del = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
    $del->execute([$exist['id']]);
} else {
    // nếu chưa có thì thêm (yêu thích)
    $ins = $pdo->prepare("INSERT INTO favorites (user_id, recipe_id) VALUES (?, ?)");
    $ins->execute([$user_id, $recipe_id]);
}

// quay lại trang chi tiết công thức
redirect("index.php?page=recipe&id=$recipe_id");
