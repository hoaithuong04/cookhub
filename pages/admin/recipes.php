<?php
$currentUser = current_user();
if (!$currentUser || $currentUser['role'] !== 'admin') {
    redirect('index.php');
    exit;
}

$success = '';
$errors  = [];

// Xử lý xoá công thức
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $recipeId = (int)($_POST['recipe_id'] ?? 0);

    if ($recipeId > 0) {
        // Xoá dữ liệu liên quan trước
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE recipe_id = ?");
        $stmt->execute([$recipeId]);

        $stmt = $pdo->prepare("DELETE FROM comments WHERE recipe_id = ?");
        $stmt->execute([$recipeId]);

        $stmt = $pdo->prepare("DELETE FROM ratings WHERE recipe_id = ?");
        $stmt->execute([$recipeId]);

        $stmt = $pdo->prepare("DELETE FROM recipes WHERE id = ?");
        $stmt->execute([$recipeId]);

        $success = 'Đã xoá công thức.';
    }
}

// Lấy danh sách tất cả công thức
$stmt = $pdo->query("
    SELECT r.*, u.name AS author_name, c.name AS cat_name
    FROM recipes r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN categories c ON r.category_id = c.id
    ORDER BY r.created_at DESC
");
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="admin-page">
    <h2>Quản lý công thức</h2>
    <p class="admin-subtitle">
        Xem tất cả công thức trên hệ thống, xem nhanh tác giả và xoá khi cần.
    </p>

    <?php if ($success): ?>
        <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!$recipes): ?>
        <p>Chưa có công thức nào.</p>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tiêu đề</th>
                        <th>Loại món</th>
                        <th>Tác giả</th>
                        <th>Thời gian nấu</th>
                        <th>Ngày tạo</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recipes as $r): ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td><?= htmlspecialchars($r['title']) ?></td>
                            <td><?= htmlspecialchars($r['cat_name'] ?? 'Khác') ?></td>
                            <td><?= htmlspecialchars($r['author_name'] ?? 'Ẩn danh') ?></td>
                            <td><?= (int)$r['time_minutes'] ?> phút</td>
                            <td><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
                            <td class="admin-actions-cell">
                                <a class="btn btn-small" href="index.php?page=recipe&id=<?= $r['id'] ?>" target="_blank">
                                    Xem
                                </a>
                                <a class="btn btn-edit btn-small" href="index.php?page=edit_recipe&id=<?= $r['id'] ?>">
                                    Sửa
                                </a>
                                <form method="post" class="inline-form" onsubmit="return confirm('Xoá công thức này?');">
                                    <input type="hidden" name="recipe_id" value="<?= $r['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-danger btn-small">
                                        Xoá
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
