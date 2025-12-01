<?php
require_once __DIR__ . '/../config.php';

/* =====================================================
   HÀM CHUYỂN TIẾNG VIỆT → KHÔNG DẤU
===================================================== */
function vn_no_accents($str) {
    $accents = [
        'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
        'è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ',
        'ì','í','ị','ỉ','ĩ',
        'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
        'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ',
        'ỳ','ý','ỵ','ỷ','ỹ',
        'đ',
        'À','Á','Ạ','Ả','Ã','Â','Ầ','Ấ','Ậ','Ẩ','Ẫ','Ă','Ằ','Ắ','Ặ','Ẳ','Ẵ',
        'È','É','Ẹ','Ẻ','Ẽ','Ê','Ề','Ế','Ệ','Ể','Ễ',
        'Ì','Í','Ị','Ỉ','Ĩ',
        'Ò','Ó','Ọ','Ỏ','Õ','Ô','Ồ','Ố','Ộ','Ổ','Ỗ','Ơ','Ờ','Ớ','Ợ','Ở','Ỡ',
        'Ù','Ú','Ụ','Ủ','Ũ','Ư','Ừ','Ứ','Ự','Ử','Ữ',
        'Ỳ','Ý','Ỵ','Ỷ','Ỹ',
        'Đ'
    ];
    $no_accents = [
        'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
        'e','e','e','e','e','e','e','e','e','e','e',
        'i','i','i','i','i',
        'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
        'u','u','u','u','u','u','u','u','u','u','u',
        'y','y','y','y','y',
        'd',
        'A','A','A','A','A','A','A','A','A','A','A','A','A','A','A','A','A',
        'E','E','E','E','E','E','E','E','E','E','E',
        'I','I','I','I','I',
        'O','O','O','O','O','O','O','O','O','O','O','O','O','O','O','O','O',
        'U','U','U','U','U','U','U','U','U','U','U',
        'Y','Y','Y','Y','Y',
        'D'
    ];
    return str_replace($accents, $no_accents, $str);
}

/* =====================================================
   HÀM PHỤ TRỢ
===================================================== */

// Có chứa ký tự tiếng Việt có dấu hay không
function has_vn_accent($str) {
    return preg_match(
        '/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễ'
      . 'ìíịỉĩòóọỏõôồốộổỗơờớợởỡ'
      . 'ùúụủũưừứựửữỳýỵỷỹđ'
      . 'ÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴÈÉẸẺẼÊỀẾỆỂỄ'
      . 'ÌÍỊỈĨÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠÙÚỤỦŨƯỪỨỰỬỮ'
      . 'ỲÝỴỶỸĐ]/u',
        $str
    ) === 1;
}

/**
 * Chuẩn hoá text thành mảng từ:
 *  - $removeAccents = true  → bỏ dấu rồi tách từ
 *  - $removeAccents = false → giữ nguyên dấu, chỉ đưa về chữ thường và tách từ
 */
function normalize_to_words($text, $removeAccents) {
    $text = mb_strtolower($text, 'UTF-8');
    if ($removeAccents) {
        $text = vn_no_accents($text);
        // sau khi bỏ dấu chỉ còn a-z0-9
        $text = preg_replace('/[^a-z0-9]+/u', ' ', $text);
    } else {
        // giữ nguyên dấu nhưng loại bỏ ký tự không phải chữ/số
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
    }
    $text = trim($text);
    if ($text === '') return [];
    return preg_split('/\s+/u', $text);
}

/* =====================================================
   INPUT
===================================================== */
$q_raw = $_GET['q'] ?? '';
$q     = trim($q_raw);

$cat_raw = $_GET['cat'] ?? '0';
$cat     = ctype_digit($cat_raw) ? (int)$cat_raw : 0;

/* CATEGORY LIST */
$cat_stmt   = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================================
   LẤY DỮ LIỆU TỪ SQL
   - CHỈ LỌC THEO CATEGORY Ở SQL
   - TÌM KIẾM TEXT LÀM HOÀN TOÀN Ở PHP
===================================================== */
$sql = "
    SELECT r.*, c.name AS cat_name
    FROM recipes r
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE 1=1
";
$params = [];

if ($cat > 0) {
    $sql .= " AND r.category_id = ?";
    $params[] = $cat;
}

$sql .= " ORDER BY r.created_at DESC";

$stmt  = $pdo->prepare($sql);
$stmt->execute($params);
$rows  = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================================
   LỌC THEO TỪ KHÓA Ở PHP – MATCH TỪ RIÊNG, CHỈ TRONG TITLE
===================================================== */
$recipes = [];

if ($q !== '') {
    $accentSensitive = has_vn_accent($q); // có dấu hay không

    // Nếu user gõ có dấu → tìm có dấu; không dấu → tìm trên bản bỏ dấu
    $queryWords = normalize_to_words($q, !$accentSensitive);

    if (!empty($queryWords)) {
        foreach ($rows as $r) {
            $title = $r['title'] ?? '';

            $titleWords = normalize_to_words($title, !$accentSensitive);

            // tất cả từ trong query phải xuất hiện như TỪ RIÊNG trong title
            $ok = true;
            foreach ($queryWords as $qw) {
                if (!in_array($qw, $titleWords, true)) {
                    $ok = false;
                    break;
                }
            }

            if ($ok) {
                $recipes[] = $r;
            }
        }
    }
} else {
    // không có từ khóa → chỉ lọc theo category
    $recipes = $rows;
}

?>

<h2>Kết quả tìm kiếm</h2>

<form method="get" class="search-filter-form">
    <input type="hidden" name="page" value="search">

    <input type="text"
           name="q"
           placeholder="Từ khóa..."
           value="<?= htmlspecialchars($q) ?>">

    <select name="cat">
        <option value="0">Tất cả loại món</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary">Lọc</button>
</form>

<?php if ($q === '' && $cat === 0): ?>
    <p>Nhập từ khóa hoặc chọn loại món.</p>

<?php elseif (!$recipes): ?>
    <p>Không tìm thấy món phù hợp.</p>

<?php else: ?>
    <div class="recipe-list">
        <?php foreach ($recipes as $r): ?>
            <article class="recipe-card">
                <a href="index.php?page=recipe&id=<?= $r['id'] ?>">
                    <div class="recipe-thumb">
                        <img src="<?= htmlspecialchars($r['cover_image']) ?>" alt="">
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
