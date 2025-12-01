<?php
// Giả sử config.php đã được include từ index.php nên ở đây dùng luôn $pdo, current_user()

$currentUser = current_user();
if (!$currentUser) {
    redirect('index.php?page=login');
    exit;
}

$userId = $currentUser['id'];

// ========== THỐNG KÊ ==========

// Số công thức đã đăng
$stmt = $pdo->prepare("SELECT COUNT(*) FROM recipes WHERE user_id = ?");
$stmt->execute([$userId]);
$recipe_count = (int)$stmt->fetchColumn();

// Số công thức đã yêu thích
$stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
$stmt->execute([$userId]);
$fav_count = (int)$stmt->fetchColumn();

// ========== DANH SÁCH CÔNG THỨC CỦA TÔI ==========
$my_stmt = $pdo->prepare("
    SELECT r.*, c.name AS cat_name
    FROM recipes r
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$my_stmt->execute([$userId]);
$my_recipes = $my_stmt->fetchAll(PDO::FETCH_ASSOC);

// ========== DANH SÁCH CÔNG THỨC YÊU THÍCH ==========
$fav_stmt = $pdo->prepare("
    SELECT r.*, c.name AS cat_name
    FROM favorites f
    JOIN recipes r ON f.recipe_id = r.id
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE f.user_id = ?
    ORDER BY r.created_at DESC
");
$fav_stmt->execute([$userId]);
$fav_recipes = $fav_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="profile-page">
    <!-- HEADER HỒ SƠ -->
    <div class="profile-header">
        <div class="profile-avatar">
            <?= strtoupper(mb_substr($currentUser['name'], 0, 1, 'UTF-8')) ?>
        </div>
        <div class="profile-info">
            <h2><?= htmlspecialchars($currentUser['name']) ?></h2>
            <p><?= htmlspecialchars($currentUser['email']) ?></p>

            <div class="profile-stats">
                <span><?= $recipe_count ?> công thức đã đăng</span>
                <span><?= $fav_count ?> công thức đã thích</span>
            </div>

            <!-- NÚT CHỈNH SỬA HỒ SƠ -->
            <div style="margin-top:8px;">
                <a href="index.php?page=edit_profile" class="btn btn-edit">
                    ✏️ Chỉnh sửa hồ sơ
                </a>
            </div>
        </div>
    </div>

    <!-- CÔNG THỨC CỦA TÔI -->
    <div class="profile-section">
        <h3>Công thức của tôi</h3>
        <?php if (!$my_recipes): ?>
            <p>
                Bạn chưa đăng công thức nào.
                <a href="index.php?page=new_recipe">Đăng công thức đầu tiên</a> nhé!
            </p>
        <?php else: ?>
            <div class="recipe-list">
                <?php foreach ($my_recipes as $r): ?>
                    <article class="recipe-card">
                        <a href="index.php?page=recipe&id=<?= $r['id'] ?>">
                            <div class="recipe-thumb">
                                <?php if (!empty($r['cover_image'])): ?>
                                    <img src="<?= htmlspecialchars($r['cover_image']) ?>" alt="">
                                <?php else: ?>
                                    <div class="recipe-thumb-placeholder">No image</div>
                                <?php endif; ?>
                            </div>
                            <div class="recipe-body">
                                <h3><?= htmlspecialchars($r['title']) ?></h3>
                                <p><?= htmlspecialchars($r['short_desc']) ?></p>
                                <small>
                                    <?= htmlspecialchars($r['cat_name'] ?? 'Khác') ?> ·
                                    <?= (int)$r['time_minutes'] ?> phút ·
                                    <?= htmlspecialchars($r['difficulty']) ?>
                                </small>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- CÔNG THỨC ĐÃ YÊU THÍCH -->
    <div class="profile-section">
        <h3>Công thức đã yêu thích</h3>
        <?php if (!$fav_recipes): ?>
            <p>Chưa có công thức nào trong danh sách yêu thích.</p>
        <?php else: ?>
            <div class="recipe-list">
                <?php foreach ($fav_recipes as $r): ?>
                    <article class="recipe-card">
                        <a href="index.php?page=recipe&id=<?= $r['id'] ?>">
                            <div class="recipe-thumb">
                                <?php if (!empty($r['cover_image'])): ?>
                                    <img src="<?= htmlspecialchars($r['cover_image']) ?>" alt="">
                                <?php else: ?>
                                    <div class="recipe-thumb-placeholder">No image</div>
                                <?php endif; ?>
                            </div>
                            <div class="recipe-body">
                                <h3><?= htmlspecialchars($r['title']) ?></h3>
                                <p><?= htmlspecialchars($r['short_desc']) ?></p>
                                <small>
                                    <?= htmlspecialchars($r['cat_name'] ?? 'Khác') ?> ·
                                    <?= (int)$r['time_minutes'] ?> phút ·
                                    <?= htmlspecialchars($r['difficulty']) ?>
                                </small>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
