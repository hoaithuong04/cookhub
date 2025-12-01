<?php
$user = current_user();
?>

<h2>Công thức bạn đã yêu thích</h2>

<?php if (!$user): ?>
    <p>
        Bạn cần <a href="index.php?page=login">đăng nhập</a> để xem danh sách công thức yêu thích.
    </p>
    <?php return; ?>
<?php endif; ?>

<?php
$user_id = $user['id'];

$stmt = $pdo->prepare("
    SELECT r.*
    FROM favorites f
    JOIN recipes r ON f.recipe_id = r.id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$user_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if (!$recipes): ?>
    <p>Bạn chưa lưu công thức nào.</p>
<?php else: ?>
    <div class="recipe-list">
        <?php foreach ($recipes as $r): ?>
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
                    </div>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
