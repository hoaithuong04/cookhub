<?php
$user = current_user();
if (!$user) {
    redirect('index.php?page=login');
    exit;
}

// Lấy danh mục cho select
$cat_stmt   = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title']        ?? '');
    $short_desc   = trim($_POST['short_desc']   ?? '');
    $category_id  = (int)($_POST['category_id'] ?? 0);
    $time         = (int)($_POST['time_minutes'] ?? 0);
    $difficulty   = $_POST['difficulty']        ?? 'Dễ';
    $cover_image  = trim($_POST['cover_image']  ?? '');
    $ingredients  = trim($_POST['ingredients']  ?? '');
    $instructions = trim($_POST['instructions'] ?? '');

    // Checkbox cam kết tuân thủ quy định
    $agree_rules = isset($_POST['agree_rules']);

    // ===== VALIDATE CƠ BẢN =====
    if ($title === '' || $short_desc === '' || $ingredients === '' || $instructions === '') {
        $errors[] = "Vui lòng nhập đầy đủ tiêu đề, mô tả, nguyên liệu và cách làm.";
    }

    if ($category_id <= 0) {
        $errors[] = "Vui lòng chọn danh mục.";
    }

    if ($time <= 0) {
        $errors[] = "Vui lòng nhập thời gian nấu (phút).";
    }

    // Bắt buộc tick cam kết
    if (!$agree_rules) {
        $errors[] = "Bạn cần cam kết nội dung không vi phạm quy định trước khi đăng.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO recipes
                (user_id, category_id, title, short_desc, ingredients, instructions,
                 time_minutes, difficulty, cover_image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user['id'],
            $category_id,
            $title,
            $short_desc,
            $ingredients,
            $instructions,
            $time,
            $difficulty,
            $cover_image
        ]);

        $newId = $pdo->lastInsertId();
        redirect("index.php?page=recipe&id=" . $newId);
    }
}
?>

<h2>Đăng công thức mới</h2>

<?php if ($errors): ?>
    <ul class="alert error">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" class="form-recipe">
    <label>Tiêu đề món ăn</label>
    <input type="text" name="title"
           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">

    <label>Mô tả ngắn</label>
    <input type="text" name="short_desc"
           value="<?= htmlspecialchars($_POST['short_desc'] ?? '') ?>">

    <label>Danh mục</label>
    <select name="category_id">
        <option value="0">-- Chọn danh mục --</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>"
                <?= (($_POST['category_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Thời gian nấu (phút)</label>
    <input type="number" name="time_minutes" min="1"
           value="<?= htmlspecialchars($_POST['time_minutes'] ?? 30) ?>">

    <label>Độ khó</label>
    <select name="difficulty">
        <option value="Dễ"         <?= (($_POST['difficulty'] ?? '') == 'Dễ') ? 'selected' : '' ?>>Dễ</option>
        <option value="Trung bình" <?= (($_POST['difficulty'] ?? '') == 'Trung bình') ? 'selected' : '' ?>>Trung bình</option>
        <option value="Khó"        <?= (($_POST['difficulty'] ?? '') == 'Khó') ? 'selected' : '' ?>>Khó</option>
    </select>

    <label>Link hình ảnh (URL)</label>
    <input type="text" name="cover_image"
           placeholder="Dán link ảnh (pexels, unsplash...)"
           value="<?= htmlspecialchars($_POST['cover_image'] ?? '') ?>">

    <label>Nguyên liệu</label>
    <textarea name="ingredients" rows="5"><?= htmlspecialchars($_POST['ingredients'] ?? '') ?></textarea>

    <label>Các bước thực hiện</label>
    <textarea name="instructions" rows="8"><?= htmlspecialchars($_POST['instructions'] ?? '') ?></textarea>

    <!-- QUY ĐỊNH & CAM KẾT NỘI DUNG -->
    <div class="rules-card">
        <strong>Quy định đăng nội dung</strong>
        <ul class="rules-list">
            <li>Không đăng nội dung xuyên tạc, kích động, chống phá Nhà nước, vi phạm pháp luật.</li>
            <li>Không đăng nội dung khiêu dâm, bạo lực, thù hằn, phân biệt chủng tộc, tôn giáo.</li>
            <li>Không spam, quảng cáo trá hình, link độc hại hoặc nội dung không liên quan đến nấu ăn.</li>
            <li>Không sử dụng hình ảnh, nội dung vi phạm bản quyền của bên thứ ba.</li>
            <li>
                Nếu Ban quản trị phát hiện nội dung vi phạm, CookHub có quyền xoá công thức
                và <b>khóa hoặc xoá tài khoản</b> của bạn mà không cần thông báo trước.
            </li>
        </ul>

        <label class="rules-agree">
            <input type="checkbox" name="agree_rules"
                   <?= isset($_POST['agree_rules']) ? 'checked' : '' ?>>
            <span>Tôi chịu trách nhiệm về nội dung đăng tải và cam kết tuân thủ các quy định trên.</span>
        </label>
    </div>

    <button type="submit" class="btn btn-primary btn-submit-recipe">Đăng công thức</button>
</form>
