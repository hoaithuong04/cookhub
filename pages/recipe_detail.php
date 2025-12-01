<?php 
$id = (int)($_GET['id'] ?? 0);

/* ========== LẤY THÔNG TIN CÔNG THỨC ========== */
$stmt = $pdo->prepare("
    SELECT r.*, c.name AS cat_name, u.name AS author_name
    FROM recipes r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.id = ?
");
$stmt->execute([$id]);
$recipe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$recipe) {
    echo "<p>Không tìm thấy công thức.</p>";
    return;
}

$currentUser = current_user();

/* Chuẩn hóa nguyên liệu & cách làm (steps / instructions) */
$ingredientsText  = trim($recipe['ingredients'] ?? '');

/* Luôn ưu tiên steps (chi tiết) */
$instructionsText = trim($recipe['steps'] ?? '');

/* Nếu steps rỗng thì mới dùng instructions */
if ($instructionsText === '' && !empty($recipe['instructions'])) {
    $instructionsText = trim($recipe['instructions']);
}

/* Tách nguyên liệu thành từng dòng để làm checklist */
$ingredientLines = [];
if ($ingredientsText !== '') {
    $ingredientLines = array_filter(
        preg_split('/\r\n|\r|\n/', $ingredientsText),
        fn($line) => trim($line) !== ''
    );
}

/* ========== XỬ LÝ CHẤM SAO (RATING) ========== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rating_value'])) {
    if ($currentUser) {
        $ratingValue = (int)$_POST['rating_value'];
        if ($ratingValue < 1) $ratingValue = 1;
        if ($ratingValue > 5) $ratingValue = 5;

        $rStmt = $pdo->prepare("
            INSERT INTO ratings (recipe_id, user_id, rating)
            VALUES (:recipe_id, :user_id, :rating)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating),
                                    updated_at = CURRENT_TIMESTAMP
        ");
        $rStmt->execute([
            ':recipe_id' => $id,
            ':user_id'   => $currentUser['id'],
            ':rating'    => $ratingValue,
        ]);
    }
    redirect("index.php?page=recipe&id=" . $id);
}

/* ========== XỬ LÝ GỬI BÌNH LUẬN ========== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_content'])) {
    if ($currentUser) {
        $content = trim($_POST['comment_content']);
        if ($content !== '') {
            $cIns = $pdo->prepare("
                INSERT INTO comments (recipe_id, user_id, content, created_at)
                VALUES (:recipe_id, :user_id, :content, NOW())
            ");
            $cIns->execute([
                ':recipe_id' => $id,
                ':user_id'   => $currentUser['id'],
                ':content'   => $content,
            ]);
        }
    }
    redirect("index.php?page=recipe&id=" . $id . "#comments");
}

/* ========== LẤY BÌNH LUẬN ========== */
$cstmt = $pdo->prepare("
    SELECT c.*, u.name AS user_name
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.recipe_id = ?
    ORDER BY c.created_at DESC
");
$cstmt->execute([$id]);
$comments = $cstmt->fetchAll(PDO::FETCH_ASSOC);

/* ========== YÊU THÍCH ========== */
$fav_stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE recipe_id = ?");
$fav_stmt->execute([$id]);
$fav_count = (int)$fav_stmt->fetchColumn();

$is_favorited = false;
if ($currentUser) {
    $fstmt = $pdo->prepare("SELECT 1 FROM favorites WHERE recipe_id = ? AND user_id = ?");
    $fstmt->execute([$id, $currentUser['id']]);
    $is_favorited = (bool)$fstmt->fetchColumn();
}

/* ========== THỐNG KÊ RATING ========== */
$rating_stmt = $pdo->prepare("
    SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_rating
    FROM ratings
    WHERE recipe_id = ?
");
$rating_stmt->execute([$id]);
$ratingStats = $rating_stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'avg_rating'   => null,
    'total_rating' => 0
];

$avg_rating   = $ratingStats['avg_rating'] !== null ? (float)$ratingStats['avg_rating'] : null;
$total_rating = (int)$ratingStats['total_rating'];
$has_rating   = $total_rating > 0;

/* ========== RATING CỦA USER ========== */
$user_rating = null;
if ($currentUser) {
    $urStmt = $pdo->prepare("
        SELECT rating
        FROM ratings
        WHERE recipe_id = ? AND user_id = ?
    ");
    $urStmt->execute([$id, $currentUser['id']]);
    $user_rating = $urStmt->fetchColumn();
}

/* ========== QUYỀN SỬA / XÓA ========== */
$can_edit = $currentUser &&
    ($currentUser['role'] === 'admin' || $currentUser['id'] == $recipe['user_id']);
?>

<div class="recipe-detail">

    <!-- HEADER -->
    <div class="recipe-header">
        <div class="recipe-header-left">
            <h1 class="recipe-title"><?= htmlspecialchars($recipe['title']) ?></h1>

            <div class="recipe-badges">
                <span class="badge-chip"><?= htmlspecialchars($recipe['cat_name'] ?? 'Khác') ?></span>
                <?php if (!empty($recipe['time_minutes'])): ?>
                    <span class="badge-chip">⏱ <?= (int)$recipe['time_minutes'] ?> phút</span>
                <?php endif; ?>
                <?php if (!empty($recipe['difficulty'])): ?>
                    <span class="badge-chip">🔥 <?= htmlspecialchars($recipe['difficulty']) ?></span>
                <?php endif; ?>
            </div>

            <div class="recipe-author-line">
                Đăng bởi: <?= htmlspecialchars($recipe['author_name'] ?? 'Ẩn danh') ?>
            </div>
        </div>

        <?php if ($can_edit): ?>
        <div class="recipe-header-right">
            <div class="recipe-actions">
                <a class="btn btn-edit" href="index.php?page=edit_recipe&id=<?= $recipe['id'] ?>">
                    ✏️ Sửa
                </a>
                <form method="post" action="delete_recipe.php"
                      onsubmit="return confirm('Xóa công thức này?');">
                    <input type="hidden" name="recipe_id" value="<?= $recipe['id'] ?>">
                    <button type="submit" class="btn btn-danger">🗑 Xóa</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- RATING -->
    <div class="rating-box">
        <div class="rating-summary">
            <?php if ($has_rating): ?>
                <div class="rating-score-wrap">
                    <span class="rating-score"><?= number_format($avg_rating, 1, ',', '.') ?></span>
                    <span class="rating-outof">/ 5</span>
                </div>
                <div class="rating-subline"><?= $total_rating ?> đánh giá</div>
            <?php else: ?>
                <div class="rating-none">Chưa có đánh giá</div>
            <?php endif; ?>
        </div>

        <div class="rating-user">
            <?php if ($currentUser): ?>
                <form method="post" class="rating-form">
                    <span class="rating-label">Đánh giá của bạn</span>
                    <div class="rating-stars">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" id="star<?= $i ?>" name="rating_value" value="<?= $i ?>"
                            <?= ($user_rating == $i) ? 'checked' : '' ?>
                            onchange="this.form.submit();">
                        <label for="star<?= $i ?>">★</label>
                        <?php endfor; ?>
                    </div>
                </form>
            <?php else: ?>
                <div class="rating-login-hint">
                    Đăng nhập để đánh giá món ăn này.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ẢNH -->
    <?php if (!empty($recipe['cover_image'])): ?>
    <div class="recipe-image-wrap">
        <img class="recipe-detail-img" src="<?= htmlspecialchars($recipe['cover_image']) ?>" alt="">
    </div>
    <?php endif; ?>

    <!-- NỘI DUNG CHÍNH -->
    <div class="recipe-layout">

        <?php if (!empty($recipe['short_desc'])): ?>
        <section class="recipe-panel">
            <h2 class="recipe-section-title">Giới thiệu món</h2>
            <p class="recipe-section-text"><?= nl2br(htmlspecialchars($recipe['short_desc'])) ?></p>
        </section>
        <?php endif; ?>

        <div class="recipe-main-grid">
            <!-- NGUYÊN LIỆU -->
            <section class="recipe-panel">
                <h2 class="recipe-section-title">Nguyên liệu</h2>

                <?php if (!empty($ingredientLines)): ?>
                <ul class="ingredient-checklist">
                    <?php foreach ($ingredientLines as $line): ?>
                    <li>
                        <label>
                            <input type="checkbox" class="ingredient-check">
                            <span><?= htmlspecialchars($line) ?></span>
                        </label>
                    </li>
                    <?php endforeach; ?>
                </ul>

                <button id="buyMissingBtn" class="btn-buy-missing">🛒 Mua nguyên liệu còn thiếu</button>
                <?php else: ?>
                <p><?= nl2br(htmlspecialchars($ingredientsText)) ?></p>
                <?php endif; ?>

            </section>

            <!-- CÁCH LÀM + VOICE MICRO -->
            <section class="recipe-panel">
                <h2 class="recipe-section-title">Cách làm</h2>

                <div class="recipe-section-text">
                    <?= nl2br(htmlspecialchars($instructionsText)) ?>
                </div>

                <!-- VOICE COOK – MICRO NÚT NHỎ GỌN -->
                <div class="voice-mini">
                    <button id="vcToggle" class="voice-mini-btn" type="button">
                        <span class="voice-mini-icon">🎙</span>
                        <span class="voice-mini-label">Voice Cooking</span>
                        <span class="voice-mini-dot" id="vcDot"></span>
                    </button>
                    <span class="voice-mini-status" id="vcStatus">
                    </span>
                </div>
            </section>
        </div>
    </div>

    <!-- YÊU THÍCH -->
    <div class="fav-section">
        <form action="toggle_favorite.php" method="post">
            <input type="hidden" name="recipe_id" value="<?= $recipe['id'] ?>">
            <button type="submit" class="btn btn-primary">
                <?= $is_favorited ? "★ Đã yêu thích" : "☆ Yêu thích" ?>
            </button>
            <span><?= $fav_count ?> người yêu thích</span>
        </form>
    </div>

    <!-- BÌNH LUẬN – Ở DƯỚI CÙNG, LAYOUT GIỐNG PANEL -->
    <section class="recipe-panel comment-panel" id="comments">
        <h2 class="recipe-section-title">Bình luận</h2>

        <?php if ($currentUser): ?>
        <form method="post" class="comment-form">
            <textarea name="comment_content" rows="4" placeholder="Nội dung bình luận..."></textarea>
            <button class="btn-comment-send">Gửi</button>
        </form>
        <?php else: ?>
        <p class="comment-login-hint">Đăng nhập để viết bình luận.</p>
        <?php endif; ?>

        <div class="comment-list">
            <?php foreach ($comments as $c): ?>
            <div class="comment-item">
                <div class="comment-header">
                    <strong><?= htmlspecialchars($c['user_name']) ?></strong>
                    <span><?= htmlspecialchars($c['created_at']) ?></span>
                </div>
                <p class="comment-content"><?= nl2br(htmlspecialchars($c['content'])) ?></p>
            </div>
            <?php endforeach; ?>
            <?php if (empty($comments)): ?>
                <p class="comment-empty">Chưa có bình luận nào. Hãy là người đầu tiên!</p>
            <?php endif; ?>
        </div>
    </section>

</div>

<!-- ===================== JS VOICE MODE – MICRO ===================== -->
<script>
const vcSteps = <?= json_encode(array_values(
    array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $instructionsText)))
)) ?>;

const synth = window.speechSynthesis;
const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

let recognizer = null;
let vcIndex = 0;
let vcActive = false;

const vcToggle = document.getElementById("vcToggle");
const vcStatus = document.getElementById("vcStatus");
const vcDot    = document.getElementById("vcDot");

function speak(text) {
    const u = new SpeechSynthesisUtterance(text);
    u.lang = "vi-VN";
    synth.speak(u);
}

function readStep() {
    if (vcIndex >= vcSteps.length) {
        speak("Bạn đã hoàn thành món ăn!");
        stopVC();
        return;
    }
    speak("Bước " + (vcIndex + 1) + ": " + vcSteps[vcIndex]);
}

function startRecognition() {
    if (!SpeechRecognition) return;

    recognizer = new SpeechRecognition();
    recognizer.lang = "vi-VN";
    recognizer.continuous = true;

    recognizer.onresult = (e) => {
        const text = e.results[e.results.length - 1][0].transcript.toLowerCase();

        if (text.includes("tiếp theo")) {
            vcIndex++;
            readStep();
        }
        if (text.includes("lùi lại") || text.includes("bước trước")) {
            vcIndex = Math.max(vcIndex - 1, 0);
            readStep();
        }
        if (text.includes("đọc lại")) {
            readStep();
        }
        if (text.includes("dừng lại") || text.includes("stop")) {
            stopVC();
        }
    };

    recognizer.start();
}

function startVC() {
    if (!vcSteps.length) {
        if (vcStatus) vcStatus.textContent = "Không có bước nào để đọc.";
        return;
    }

    vcActive = true;
    vcIndex  = 0;

    if (vcToggle) vcToggle.classList.add("is-active");
    if (vcStatus) vcStatus.textContent = "Đang đọc từng bước... nói “Dừng lại” để dừng.";

    speak("Bắt đầu hướng dẫn nấu ăn.");
    setTimeout(() => {
        readStep();
        startRecognition();
    }, 600);
}

function stopVC() {
    vcActive = false;

    if (recognizer) recognizer.stop();
    synth.cancel();

    if (vcToggle) vcToggle.classList.remove("is-active");
    if (vcStatus) vcStatus.textContent = "Đã dừng. Nhấn để nghe lại.";
}

if (vcToggle) {
    vcToggle.addEventListener("click", () => {
        if (vcActive) {
            stopVC();
        } else {
            startVC();
        }
    });
}
</script>

<!-- ===================== CSS CHO VOICE MICRO (INLINE RIÊNG) ===================== -->
<style>
.voice-mini {
    margin-top: 12px;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Nút micro nhỏ gọn */
.voice-mini-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 999px;
    border: none;
    cursor: pointer;
    font-size: 0.9rem;
    font-weight: 600;
    background: linear-gradient(135deg, #ff7b54, #ff996e);
    color: #fff;
    box-shadow: 0 4px 12px rgba(255,123,84,0.45);
    transition: 0.15s ease;
}

.voice-mini-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(255,123,84,0.55);
}

/* Trạng thái đang chạy */
.voice-mini-btn.is-active {
    background: linear-gradient(135deg, #22c55e, #16a34a);
    box-shadow: 0 6px 18px rgba(34,197,94,0.55);
}

.voice-mini-icon {
    font-size: 1.1rem;
}

/* chấm trạng thái */
.voice-mini-dot {
    width: 9px;
    height: 9px;
    border-radius: 999px;
    background: #d4d4d8;
}

.voice-mini-btn.is-active .voice-mini-dot {
    background: #22c55e;
    animation: vc-pulse 1.1s infinite;
}

/* Text trạng thái nhỏ */
.voice-mini-status {
    font-size: 0.8rem;
    color: #666;
}

/* Animation chớp chớp */
@keyframes vc-pulse {
    0%   { transform: scale(.8);  opacity: .6; }
    50%  { transform: scale(1.15); opacity: 1; }
    100% { transform: scale(.8);  opacity: .6; }
}
</style>
