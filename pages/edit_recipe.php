<?php
$user = current_user();
if (!$user) {
    redirect('index.php?page=login');
    exit;
}

$recipe_id = (int)($_GET['id'] ?? 0);
if ($recipe_id <= 0) {
    echo "<p>Công thức không hợp lệ.</p>";
    return;
}

// Lấy công thức hiện tại
$stmt = $pdo->prepare("SELECT * FROM recipes WHERE id = ?");
$stmt->execute([$recipe_id]);
$recipe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$recipe) {
    echo "<p>Không tìm thấy công thức.</p>";
    return;
}

// Chỉ cho admin hoặc chủ bài viết sửa
if ($user['role'] !== 'admin' && $user['id'] != $recipe['user_id']) {
    echo "<p>Bạn không có quyền sửa công thức này.</p>";
    return;
}

// Lấy danh mục
$cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title'] ?? '');
    $short_desc   = trim($_POST['short_desc'] ?? '');
    $ingredients  = trim($_POST['ingredients'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $cover_image  = trim($_POST['cover_image'] ?? '');
    $time_minutes = (int)($_POST['time_minutes'] ?? 0);
    $difficulty   = trim($_POST['difficulty'] ?? '');
    $category_id  = (int)($_POST['category_id'] ?? 0);

    if ($title === '')        $errors[] = "Tiêu đề không được bỏ trống.";
    if ($short_desc === '')   $errors[] = "Mô tả ngắn không được bỏ trống.";
    if ($ingredients === '')  $errors[] = "Nguyên liệu không được bỏ trống.";
    if ($instructions === '') $errors[] = "Cách làm không được bỏ trống.";
    if ($time_minutes <= 0)   $errors[] = "Thời gian nấu phải lớn hơn 0.";
    if ($category_id <= 0)    $errors[] = "Vui lòng chọn danh mục.";

    if (empty($errors)) {
        // KHÔNG cập nhật các cột delivery_link_* nữa
        $stmt = $pdo->prepare("
            UPDATE recipes
            SET title = ?, short_desc = ?, ingredients = ?, instructions = ?,
                cover_image = ?, time_minutes = ?, difficulty = ?, category_id = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $title,
            $short_desc,
            $ingredients,
            $instructions,
            $cover_image,
            $time_minutes,
            $difficulty,
            $category_id,
            $recipe_id
        ]);

        redirect("index.php?page=recipe&id=" . $recipe_id);
    } else {
        // ghi lại để hiển thị lại form
        $recipe['title']        = $title;
        $recipe['short_desc']   = $short_desc;
        $recipe['ingredients']  = $ingredients;
        $recipe['instructions'] = $instructions;
        $recipe['cover_image']  = $cover_image;
        $recipe['time_minutes'] = $time_minutes;
        $recipe['difficulty']   = $difficulty;
        $recipe['category_id']  = $category_id;
    }
}
?>

<h2>Sửa công thức</h2>

<?php if (!empty($errors)): ?>
    <ul class="alert error">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" class="form-recipe">
    <label>Tiêu đề</label>
    <input type="text" name="title"
           value="<?= htmlspecialchars($recipe['title'] ?? '') ?>">

    <label>Mô tả ngắn</label>
    <textarea name="short_desc" rows="2"><?= htmlspecialchars($recipe['short_desc'] ?? '') ?></textarea>

    <label>Loại món</label>
    <select name="category_id">
        <option value="0">-- Chọn loại món --</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"
                <?= (int)($recipe['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Thời gian nấu (phút)</label>
    <input type="number" name="time_minutes"
           value="<?= (int)($recipe['time_minutes'] ?? 0) ?>">

    <label>Độ khó</label>
    <select name="difficulty">
        <?php
        $difficulties = ['Dễ', 'Trung bình', 'Khó'];
        $curDiff = $recipe['difficulty'] ?? '';
        foreach ($difficulties as $diff): ?>
            <option value="<?= $diff ?>" <?= ($curDiff === $diff ? 'selected' : '') ?>>
                <?= $diff ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Link ảnh minh họa (URL)</label>
    <input type="text" name="cover_image"
           value="<?= htmlspecialchars($recipe['cover_image'] ?? '') ?>">

    <label>Nguyên liệu</label>
    <textarea name="ingredients" rows="4"><?= htmlspecialchars($recipe['ingredients'] ?? '') ?></textarea>

    <label>Cách làm</label>
    <textarea name="instructions" rows="6"><?= htmlspecialchars($recipe['instructions'] ?? '') ?></textarea>

    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
</form>
