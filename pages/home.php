<?php
// ====================================================
// =============== PHÂN TRANG MÓN ĂN ====================
// ====================================================
$perPage     = 10;
$currentPage = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($currentPage < 1) $currentPage = 1;

$offset = ($currentPage - 1) * $perPage;

// Tổng số món
$count_stmt   = $pdo->query("SELECT COUNT(*) FROM recipes");
$totalRecipes = (int)$count_stmt->fetchColumn();
$totalPages   = $totalRecipes > 0 ? ceil($totalRecipes / $perPage) : 1;

// Lấy danh sách món + danh mục
$recipe_stmt = $pdo->prepare("
    SELECT r.*, c.name AS cat_name 
    FROM recipes r
    LEFT JOIN categories c ON r.category_id = c.id
    ORDER BY r.created_at DESC
    LIMIT :limit OFFSET :offset
");
$recipe_stmt->bindValue(':limit',  $perPage,  PDO::PARAM_INT);
$recipe_stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
$recipe_stmt->execute();
$recipes = $recipe_stmt->fetchAll(PDO::FETCH_ASSOC);

// ====================================================
// ============ DATA CHO HERO GỢI Ý TRONG NGÀY =========
// ====================================================
$highlightRecipe = null;
$mealLabel       = 'hôm nay';

if (!empty($recipes)) {
    // random 1 món
    $highlightRecipe = $recipes[array_rand($recipes)];

    $hour = (int)date('G');
    if ($hour < 11) {
        $mealLabel = 'bữa sáng';
    } elseif ($hour < 17) {
        $mealLabel = 'bữa trưa';
    } else {
        $mealLabel = 'bữa tối';
    }
}

// chuẩn bị data cho JS xoay hero (giới hạn 5 món đầu) – KHÔNG CÒN LINK SHOPEE/GRAB
$heroItemsForJs = [];
foreach ($recipes as $r) {
    $heroItemsForJs[] = [
        'id'           => (int)$r['id'],
        'title'        => $r['title'],
        'short_desc'   => $r['short_desc'],
        'cat_name'     => $r['cat_name'],
        'time_minutes' => (int)$r['time_minutes'],
        'difficulty'   => $r['difficulty'],
        'cover_image'  => $r['cover_image'],
    ];
}
if (count($heroItemsForJs) > 5) {
    $heroItemsForJs = array_slice($heroItemsForJs, 0, 5);
}

// ====================================================
// =============== QUẢNG CÁO ============================
// ====================================================

// popup lớn
$home_modal = $pdo->query("
    SELECT * FROM ads
    WHERE is_active = 1 AND position = 'home_modal'
    ORDER BY id DESC LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

// ads trái
$home_side_left = $pdo->query("
    SELECT * FROM ads
    WHERE is_active = 1 AND position = 'home_side_left'
    ORDER BY sort_order ASC, id DESC LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

// ads phải
$home_side_right = $pdo->query("
    SELECT * FROM ads
    WHERE is_active = 1 AND position = 'home_side_right'
    ORDER BY sort_order ASC, id DESC LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

// ====================================================
// =============== DANH MỤC THỊNH HÀNH =================
// ====================================================
$hot_cats = $pdo->query("
    SELECT id, name 
    FROM categories 
    ORDER BY id ASC 
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- ====================================================
     FLOATING ADS TRÁI
==================================================== -->
<?php if ($home_side_left && !empty($home_side_left['image_url'])): ?>
<div class="ad-side ad-side-left" id="sideAdLeft">
    <button class="ad-side-close" onclick="document.getElementById('sideAdLeft').classList.add('hide')">×</button>
    <a href="<?= htmlspecialchars($home_side_left['link_url']) ?>" target="_blank" class="ad-side-inner">
        <span class="ad-side-label">Quảng cáo</span>
        <img src="<?= htmlspecialchars($home_side_left['image_url']) ?>" alt="">
        <div class="ad-side-title"><?= htmlspecialchars($home_side_left['title']) ?></div>
    </a>
</div>
<?php endif; ?>

<!-- ====================================================
     FLOATING ADS PHẢI
==================================================== -->
<?php if ($home_side_right && !empty($home_side_right['image_url'])): ?>
<div class="ad-side ad-side-right" id="sideAdRight">
    <button class="ad-side-close" onclick="document.getElementById('sideAdRight').classList.add('hide')">×</button>
    <a href="<?= htmlspecialchars($home_side_right['link_url']) ?>" target="_blank" class="ad-side-inner">
        <span class="ad-side-label">Quảng cáo</span>
        <img src="<?= htmlspecialchars($home_side_right['image_url']) ?>" alt="">
        <div class="ad-side-title"><?= htmlspecialchars($home_side_right['title']) ?></div>
    </a>
</div>
<?php endif; ?>

<main class="home-main">

    <!-- ====================================================
         DANH MỤC THỊNH HÀNH
    ==================================================== -->
    <section class="hot-cat-wrapper">
        <h3 class="hot-cat-title">Danh mục thịnh hành</h3>

        <div class="hot-cat-list">
            <?php foreach ($hot_cats as $cat): ?>
                <a href="index.php?page=search&cat=<?= $cat['id'] ?>" class="hot-cat-item">
                    <span><?= htmlspecialchars($cat['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ====================================================
         HERO – MÓN GỢI Ý TRONG NGÀY (KHÔNG CÒN NÚT ĐẶT GRAB/SHOPEE)
    ==================================================== -->
    <?php if ($highlightRecipe): ?>
        <section class="hero-suggestion">
            <div class="hero-text">
                <p class="hero-kicker">Món gợi ý cho <?= htmlspecialchars($mealLabel) ?> của bạn 🍽</p>
                <h2 class="hero-title"><?= htmlspecialchars($highlightRecipe['title']) ?></h2>
                <p class="hero-desc"><?= htmlspecialchars($highlightRecipe['short_desc']) ?></p>
                <div class="hero-meta">
                    <span><?= htmlspecialchars($highlightRecipe['cat_name'] ?? '') ?></span>
                    <span><?= (int)$highlightRecipe['time_minutes'] ?> phút</span>
                    <span><?= htmlspecialchars($highlightRecipe['difficulty']) ?></span>
                </div>
                <a href="index.php?page=recipe&id=<?= $highlightRecipe['id'] ?>" class="hero-btn">
                    Xem công thức
                </a>
            </div>
            <div class="hero-image">
                <img src="<?= htmlspecialchars($highlightRecipe['cover_image']) ?>"
                     alt="<?= htmlspecialchars($highlightRecipe['title']) ?>">
            </div>
        </section>
    <?php endif; ?>

    <!-- ====================================================
         HÀNG 2 CỘT: TỦ LẠNH ẢO + MOOD
    ==================================================== -->
    <div class="home-row">
        <!-- Card Tủ lạnh ảo -->
        <section class="home-card fridge-cta">
            <h3 class="home-card-title">Không biết nấu gì hôm nay?</h3>
            <p class="home-card-text">
                Hãy cho CookHub biết trong tủ lạnh bạn đang có gì, chúng mình sẽ gợi ý món phù hợp ✨
            </p>
            <button type="button" class="fridge-btn" id="openFridgeBtn">
                🧊 Mở tủ lạnh ảo
            </button>
        </section>

        <!-- Card Mood -->
        <section class="home-card mood-section">
            <h3 class="home-card-title">Hôm nay bạn đang mood gì?</h3>
            <p class="home-card-text">
                Chọn một mood rồi bấm “Gợi ý nhanh” để CookHub random 1 món phù hợp 🎲
            </p>

            <div class="mood-chip-list">
                <button class="mood-chip" data-mood="quick">⏱ Lười nhưng đói (≤ 20')</button>
                <button class="mood-chip" data-mood="healthy">🥗 Healthy nhẹ bụng</button>
                <button class="mood-chip" data-mood="comfort">🍲 Ấm bụng no lâu</button>
                <button class="mood-chip" data-mood="viet">🇻🇳 Đậm chất Việt</button>
            </div>

            <button type="button" class="mood-suggest-btn" id="moodSuggestBtn">
                🎲 Gợi ý nhanh một món
            </button>
        </section>
    </div>

    <!-- ====================================================
         CỘT CHÍNH – DANH SÁCH MÓN ĂN
    ==================================================== -->
    <section class="home-main-column">
        <header class="home-section-header">
            <div>
                <p class="home-section-kicker">Gợi ý cho bạn hôm nay</p>
                <h2>Công thức mới nhất</h2>
            </div>
        </header>

        <!-- Thanh lọc nhanh -->
        <div class="quick-filter-bar">
            <div class="quick-filter-group">
                <span class="quick-filter-label">Thời gian:</span>
                <button class="quick-filter-btn" data-filter-type="time" data-filter-value="all">Tất cả</button>
                <button class="quick-filter-btn" data-filter-type="time" data-filter-value="<=20">≤ 20'</button>
                <button class="quick-filter-btn" data-filter-type="time" data-filter-value="20-40">20–40'</button>
                <button class="quick-filter-btn" data-filter-type="time" data-filter-value=">40">> 40'</button>
            </div>
            <div class="quick-filter-group">
                <span class="quick-filter-label">Độ khó:</span>
                <button class="quick-filter-btn" data-filter-type="difficulty" data-filter-value="all">Tất cả</button>
                <button class="quick-filter-btn" data-filter-type="difficulty" data-filter-value="dễ">Dễ</button>
                <button class="quick-filter-btn" data-filter-type="difficulty" data-filter-value="trung bình">Trung bình</button>
                <button class="quick-filter-btn" data-filter-type="difficulty" data-filter-value="khó">Khó</button>
            </div>
        </div>

        <?php if (!$recipes): ?>
            <p>Chưa có công thức nào.</p>
        <?php else: ?>
            <div class="recipe-list">
                <?php foreach ($recipes as $r):

                    $combined        = (string)$r['ingredients'] . ' ' . (string)$r['title'];
                    $ingredientIndex = strtolower($combined);
                    $timeMinutes     = (int)$r['time_minutes'];
                    $difficulty      = strtolower($r['difficulty']);
                ?>
                    <article class="recipe-card"
                             data-ingredients="<?= htmlspecialchars($ingredientIndex) ?>"
                             data-time="<?= $timeMinutes ?>"
                             data-difficulty="<?= htmlspecialchars($difficulty) ?>">
                        <a href="index.php?page=recipe&id=<?= $r['id'] ?>">

                            <div class="recipe-thumb">
                                <img src="<?= htmlspecialchars($r['cover_image']) ?>"
                                     alt="<?= htmlspecialchars($r['title']) ?>"
                                     loading="lazy">
                            </div>

                            <div class="recipe-body">
                                <h3><?= htmlspecialchars($r['title']) ?></h3>
                                <p><?= htmlspecialchars($r['short_desc']) ?></p>

                                <div class="recipe-meta-line">
                                    <span class="meta-chip"><?= htmlspecialchars($r['cat_name']) ?></span>
                                    <span class="meta-chip"><?= $timeMinutes ?> phút</span>
                                    <span class="meta-chip"><?= htmlspecialchars($r['difficulty']) ?></span>
                                </div>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- PHÂN TRANG -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination pagination-modern" aria-label="Phân trang công thức">
                    <?php if ($currentPage > 1): ?>
                        <a class="page-link page-arrow" href="index.php?p=<?= $currentPage - 1 ?>">&laquo;</a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $currentPage - 2);
                    $end   = min($totalPages, $currentPage + 2);

                    if ($start > 1) {
                        echo '<a class="page-link" href="index.php?p=1">1</a>';
                        if ($start > 2) echo '<span class="page-ellipsis">…</span>';
                    }

                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a class="page-link <?= $i == $currentPage ? 'active' : '' ?>" href="index.php?p=<?= $i ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor;

                    if ($end < $totalPages) {
                        if ($end < $totalPages - 1) echo '<span class="page-ellipsis">…</span>';
                        echo '<a class="page-link" href="index.php?p='.$totalPages.'">'.$totalPages.'</a>';
                    }
                    ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a class="page-link page-arrow" href="index.php?p=<?= $currentPage + 1 ?>">&raquo;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

        <?php endif; ?>
    </section>

</main>

<!-- ====================================================
     MODAL TỦ LẠNH ẢO – CHỈ HIỆN KHI BẤM NÚT
==================================================== -->
<div class="fridge-modal" id="fridgeModal"
     style="display:none; position:fixed; inset:0; z-index:70; align-items:center; justify-content:center;">
    <!-- nền mờ -->
    <div class="fridge-backdrop" id="fridgeBackdrop"
         style="position:absolute; inset:0; background:rgba(0,0,0,0.45);"></div>

    <!-- hộp trắng -->
    <div class="fridge-dialog"
         style="position:relative; z-index:1; max-width:640px; width:92%;
                background:#fff; border-radius:22px; padding:18px 20px 18px;
                box-shadow:0 24px 70px rgba(0,0,0,0.45);">
        <div class="fridge-header" style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
            <h3 style="margin:0; font-size:1.1rem;">Tủ lạnh của bạn đang có gì?</h3>
            <button type="button" class="fridge-close" id="closeFridgeBtn"
                    style="border:none; background:#f4f4f5; border-radius:999px; width:28px; height:28px; cursor:pointer;">
                ×
            </button>
        </div>

        <p class="fridge-subtitle" style="margin:6px 0 12px; font-size:0.9rem; color:#555;">
            Chọn những nguyên liệu bạn đang có, CookHub sẽ gợi ý món phù hợp ✨
        </p>

        <div class="fridge-ingredients">
            <button class="ingredient-chip" data-ingredient="tra sua">🧋 Trà sữa</button>
            <button class="ingredient-chip" data-ingredient="tra xanh">🍃 Trà</button>
            <button class="ingredient-chip" data-ingredient="sua">🥛 Sữa</button>
            <button class="ingredient-chip" data-ingredient="trung">🥚 Trứng</button>
            <button class="ingredient-chip" data-ingredient="ga">🍗gà</button>
            <button class="ingredient-chip" data-ingredient="bo">🥩bò</button>
            <button class="ingredient-chip" data-ingredient="heo">🐷heo</button>
            <button class="ingredient-chip" data-ingredient="tom">🦐 Tôm</button>
            <button class="ingredient-chip" data-ingredient="ca">🐟 Cá</button>
            <button class="ingredient-chip" data-ingredient="mi">🍜 Mì</button>
            <button class="ingredient-chip" data-ingredient="com">🍚 Cơm</button>
            <button class="ingredient-chip" data-ingredient="sa">Sả</button>
            <button class="ingredient-chip" data-ingredient="pho mai">🧀 Phô mai</button>
            <button class="ingredient-chip" data-ingredient="rau">🥦 Rau</button>
            <button class="ingredient-chip" data-ingredient="ca rot">🥕 Cà rốt</button>
            <button class="ingredient-chip" data-ingredient="khoai tay">🥔 Khoai tây</button>
            <button class="ingredient-chip" data-ingredient="gao">🌾 Gạo</button>
            <button class="ingredient-chip" data-ingredient="banh mi">🍞 Bánh mì</button>
        </div>

        <div class="fridge-actions">
            <button type="button" class="btn-reset" id="resetFridgeFilter">Xóa lựa chọn</button>
            <button type="button" class="btn-apply" id="applyFridgeFilter">Gợi ý món</button>
            <button type="button" class="btn-buy" id="buyIngredientsBtn">🛒 Mua nguyên liệu</button>
        </div>

        <p class="fridge-selected" id="fridgeSelectedText">
            Chưa chọn nguyên liệu nào.
        </p>
    </div>
</div>

<!-- ====================================================
     POPUP QUẢNG CÁO LỚN
==================================================== -->
<?php if ($home_modal && !empty($home_modal['image_url'])): ?>
<div class="ad-modal-backdrop" id="adModal">
    <div class="ad-modal">
        <button class="ad-modal-close" data-ad-modal-close>×</button>

        <a href="<?= htmlspecialchars($home_modal['link_url']) ?>" target="_blank">
            <img src="<?= htmlspecialchars($home_modal['image_url']) ?>" class="ad-modal-img" alt="Quảng cáo">
        </a>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("adModal");
    if (!modal) return;

    if (!localStorage.getItem("cookhub_ad_modal_closed")) {
        setTimeout(() => modal.classList.add("show"), 600);
    }

    modal.querySelector("[data-ad-modal-close]").onclick = () => {
        modal.classList.remove("show");
        localStorage.setItem("cookhub_ad_modal_closed", "1");
    };

    modal.onclick = e => {
        if (e.target === modal) {
            modal.classList.remove("show");
            localStorage.setItem("cookhub_ad_modal_closed", "1");
        }
    };
});
</script>
<?php endif; ?>

<!-- ====================================================
     SCRIPT HERO TỰ ĐỔI 5S (KHÔNG CÒN XỬ LÝ DELIVERY)
==================================================== -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const heroData = <?= json_encode($heroItemsForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?> || [];

    if (!heroData.length) return;

    const heroSection = document.querySelector('.hero-suggestion');
    if (!heroSection) return;

    const kickerEl  = heroSection.querySelector('.hero-kicker');
    const titleEl   = heroSection.querySelector('.hero-title');
    const descEl    = heroSection.querySelector('.hero-desc');
    const metaSpans = heroSection.querySelectorAll('.hero-meta span');
    const btnEl     = heroSection.querySelector('.hero-btn');
    const imgEl     = heroSection.querySelector('.hero-image img');

    function mealLabelByTime () {
        const hour = new Date().getHours();
        if (hour < 11) return 'bữa sáng';
        if (hour < 17) return 'bữa trưa';
        return 'bữa tối';
    }

    function renderHero(item) {
        if (!item) return;

        if (kickerEl) {
            kickerEl.textContent = 'Món gợi ý cho ' + mealLabelByTime() + ' của bạn 🍽';
        }
        if (titleEl)   titleEl.textContent   = item.title || '';
        if (descEl)    descEl.textContent    = item.short_desc || '';
        if (metaSpans[0]) metaSpans[0].textContent = item.cat_name || '';
        if (metaSpans[1]) metaSpans[1].textContent = (item.time_minutes || 0) + ' phút';
        if (metaSpans[2]) metaSpans[2].textContent = item.difficulty || '';
        if (btnEl)     btnEl.href            = 'index.php?page=recipe&id=' + item.id;
        if (imgEl)     imgEl.src             = item.cover_image || '';
    }

    let currentIndex = 0;
    renderHero(heroData[currentIndex]);

    function switchHero() {
        if (!heroData.length) return;
        currentIndex = (currentIndex + 1) % heroData.length;

        heroSection.classList.add('hero-changing');
        setTimeout(function () {
            renderHero(heroData[currentIndex]);
            heroSection.classList.remove('hero-changing');
        }, 200);
    }

    setInterval(switchHero, 5000);
});
</script>

<!-- ====================================================
     SCRIPT TỦ LẠNH + MOOD + LỌC NHANH + BÁCH HOÁ XANH
==================================================== -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const openBtn     = document.getElementById('openFridgeBtn');
    const closeBtn    = document.getElementById('closeFridgeBtn');
    const backdrop    = document.getElementById('fridgeBackdrop');
    const modal       = document.getElementById('fridgeModal');
    const chips       = document.querySelectorAll('.ingredient-chip');
    const applyBtn    = document.getElementById('applyFridgeFilter');
    const resetBtn    = document.getElementById('resetFridgeFilter');
    const buyBtn      = document.getElementById('buyIngredientsBtn');
    const selectedTxt = document.getElementById('fridgeSelectedText');

    const recipeCards = document.querySelectorAll('.recipe-card');
    const noResultId  = 'no-fridge-result';

    // Mood
    const moodChips   = document.querySelectorAll('.mood-chip');
    const moodBtn     = document.getElementById('moodSuggestBtn');
    let   selectedMood = null;

    // Lọc nhanh
    const quickFilterBtns = document.querySelectorAll('.quick-filter-btn');
    let activeTimeFilter = 'all';
    let activeDiffFilter = 'all';

    let selectedIngredients = new Set();

    function openModal()  {
        if (modal) {
            modal.style.display = 'flex';
        }
    }
    function closeModal() {
        if (modal) {
            modal.style.display = 'none';
        }
    }

    if (openBtn)  openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);

    // Bỏ dấu tiếng Việt
    function normalizeVN(str) {
        return (str || '')
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "");
    }

    function toTokens(str) {
        return normalizeVN(str)
            .replace(/[^a-z0-9\s]/g, ' ')
            .split(/\s+/)
            .filter(Boolean);
    }

    function matchIngredient(ingStrRaw, keyRaw) {
        const tokens = toTokens(ingStrRaw);
        const key    = (keyRaw || '').toLowerCase();
        const has = word => tokens.includes(word);

        switch (key) {
            case 'tra sua':
                return has('tra') && has('sua');
            case 'tra xanh':
                return has('tra');
            case 'sua':
                return has('sua');
            case 'trung':
                return has('trung');
            case 'thit ga': {
                const hasGa   = has('ga');
                const hasMeat = hasGa && (has('canh') || has('uc') || has('dui') || has('thit'));
                const hasEgg  = has('trung') && hasGa;
                if (hasMeat) return true;
                if (hasEgg && !hasMeat) return false;
                return hasGa;
            }
            case 'thit bo':
                return has('thit') && has('bo');
            case 'thit heo':
                return has('thit') && (has('heo') || has('lon'));
            case 'tom':
                return has('tom');

            case 'ca': {
                const raw = (ingStrRaw || '').toLowerCase();
                const hasFishWord =
                    raw.includes(' cá ')   ||
                    raw.startsWith('cá ')  ||
                    raw.includes("\ncá ")  ||
                    raw.includes('- cá ')  ||
                    raw.includes('• cá ');

                const hasFishName =
                    raw.includes('cá hồi') ||
                    raw.includes('cá lóc') ||
                    raw.includes('cá basa') ||
                    raw.includes('cá thu') ||
                    raw.includes('cá ngừ') ||
                    raw.includes('cá trê');

                return hasFishWord || hasFishName;
            }

            case 'mi':
                return has('mi');
            case 'com':
                return has('com');
            case 'sa':
                return has('sa');
            case 'pho mai':
                return (has('pho') && has('mai')) || has('phomai');
            case 'rau':
                return has('rau') || has('xalach') || has('salad');
            case 'ca rot':
                return has('ca') && has('rot');
            case 'khoai tay':
                return has('khoai') && has('tay');
            case 'gao':
                return has('gao');
            case 'banh mi':
                return has('banh') && has('mi');
            default:
                return has(key);
        }
    }

    function updateSelectedText() {
        if (selectedIngredients.size === 0) {
            selectedTxt.textContent = 'Chưa chọn nguyên liệu nào.';
        } else {
            const labels = [];
            chips.forEach(chip => {
                const key = (chip.dataset.ingredient || '').trim();
                if (selectedIngredients.has(key)) {
                    labels.push(chip.textContent.trim());
                }
            });
            selectedTxt.textContent = 'Đang lọc theo: ' + labels.join(', ');
        }
    }

    // chọn / bỏ chọn nguyên liệu
    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            const key = (chip.dataset.ingredient || '').trim();
            if (!key) return;

            if (chip.classList.contains('active')) {
                chip.classList.remove('active');
                selectedIngredients.delete(key);
            } else {
                chip.classList.add('active');
                selectedIngredients.add(key);
            }
            updateSelectedText();
        });
    });

    // reset tủ lạnh
    function resetFilter() {
        selectedIngredients.clear();
        chips.forEach(chip => chip.classList.remove('active'));
        updateSelectedText();

        recipeCards.forEach(card => card.style.display = '');
        const oldMsg = document.getElementById(noResultId);
        if (oldMsg) oldMsg.remove();
    }

    if (resetBtn) resetBtn.addEventListener('click', resetFilter);

        // GỢI Ý MÓN: CHUYỂN THẲNG SANG TRANG SEARCH
    if (applyBtn) {
        applyBtn.addEventListener('click', function () {
            // Lấy danh sách tên nguyên liệu tiếng Việt (bỏ emoji ở đầu)
            const labels = [];
            chips.forEach(chip => {
                const key = (chip.dataset.ingredient || '').trim();
                if (!key || !selectedIngredients.has(key)) return;

                const raw   = chip.textContent.trim();      // ví dụ: "🧋 Trà sữa"
                const parts = raw.split(' ');               // ["🧋", "Trà", "sữa"]
                if (parts.length > 1) {
                    labels.push(parts.slice(1).join(' '));  // "Trà sữa"
                } else {
                    labels.push(raw);
                }
            });

            if (!labels.length) {
                alert('Bạn hãy chọn ít nhất 1 nguyên liệu trước khi gợi ý món nhé!');
                return;
            }

            // Ghép thành chuỗi tìm kiếm, VD: "Thịt gà Bơ Rau xanh"
            const keyword = labels.join(' ');

            // Chuyển sang trang search, truyền q + from_fridge=1
            const url = 'index.php?page=search&q='
                        + encodeURIComponent(keyword)
                        + '&from_fridge=1';

            window.location.href = url;
        });
    }


    // ========== LIÊN KẾT BÁCH HÓA XANH (MUA NGUYÊN LIỆU) ==========
    function openBuyLinks() {
        const selected = Array.from(selectedIngredients);
        if (selected.length === 0) {
            alert('Bạn hãy chọn ít nhất 1 nguyên liệu trước khi mua nhé!');
            return;
        }
        const keyword = selected.join(' ');
        const bhxUrl = 'https://www.bachhoaxanh.com/tim-kiem?key=' + encodeURIComponent(keyword);
        window.open(bhxUrl, '_blank');
    }

    if (buyBtn) {
        buyBtn.addEventListener('click', openBuyLinks);
    }

    // ========== LỌC NHANH THEO THỜI GIAN & ĐỘ KHÓ ==========
    function applyQuickFilter() {
        let visibleCount = 0;

        recipeCards.forEach(card => {
            const time  = parseInt(card.dataset.time || '0', 10);
            const diff  = (card.dataset.difficulty || '').toLowerCase();

            let okTime = true;
            if (activeTimeFilter === '<=20') {
                okTime = time > 0 && time <= 20;
            } else if (activeTimeFilter === '20-40') {
                okTime = time >= 20 && time <= 40;
            } else if (activeTimeFilter === '>40') {
                okTime = time > 40;
            }

            let okDiff = true;
            if (activeDiffFilter !== 'all') {
                okDiff = diff === activeDiffFilter;
            }

            if (okTime && okDiff) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const msg = document.getElementById(noResultId);
        if (msg) {
            if (visibleCount === 0) {
                msg.textContent = 'Không có món nào khớp với bộ lọc hiện tại 😥';
            } else if (!msg.textContent.includes('tủ lạnh')) {
                msg.textContent = '';
            }
        }
    }

    quickFilterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const type  = btn.dataset.filterType;
            const value = btn.dataset.filterValue;

            if (type === 'time') {
                activeTimeFilter = value;
            } else if (type === 'difficulty') {
                activeDiffFilter = value;
            }

            quickFilterBtns.forEach(b => {
                if (b.dataset.filterType === type) {
                    b.classList.remove('active');
                }
            });
            btn.classList.add('active');

            applyQuickFilter();
        });
    });

    // ========== MOOD – RANDOM GỢI Ý 1 MÓN ==========
    function cardsForMood(mood) {
        const list = Array.from(recipeCards);
        if (!mood) return list;

        return list.filter(card => {
            const time  = parseInt(card.dataset.time || '0', 10);
            const text  = (card.dataset.ingredients || '').toLowerCase();

            switch (mood) {
                case 'quick':
                    return time > 0 && time <= 20;
                case 'healthy':
                    return text.includes('salad') ||
                           text.includes('healthy') ||
                           text.includes('rau') ||
                           text.includes('rau xanh') ||
                           text.includes('áp chảo');
                case 'comfort':
                    return time >= 30 && (text.includes('súp') ||
                                          text.includes('canh') ||
                                          text.includes('khoai') ||
                                          text.includes('nướng'));
                case 'viet':
                    return text.includes('phở') ||
                           text.includes('pho') ||
                           text.includes('bún') ||
                           text.includes('bun') ||
                           text.includes('cơm') ||
                           text.includes('com');
                default:
                    return true;
            }
        });
    }

    function highlightCard(card) {
        if (!card) return;
        document.querySelectorAll('.recipe-card-highlight').forEach(c => {
            c.classList.remove('recipe-card-highlight');
        });
        card.classList.add('recipe-card-highlight');
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });

        setTimeout(() => {
            card.classList.remove('recipe-card-highlight');
        }, 4000);
    }

    moodChips.forEach(chip => {
        chip.addEventListener('click', () => {
            const mood = chip.dataset.mood;
            if (!mood) return;

            if (chip.classList.contains('active')) {
                chip.classList.remove('active');
                selectedMood = null;
            } else {
                moodChips.forEach(c => c.classList.remove('active'));
                chip.classList.add('active');
                selectedMood = mood;
            }
        });
    });

    if (moodBtn) {
        moodBtn.addEventListener('click', () => {
            const list = cardsForMood(selectedMood);
            if (!list.length) {
                alert('Hiện chưa có món nào phù hợp với mood này 😥');
                return;
            }
            const randomIndex = Math.floor(Math.random() * list.length);
            const chosen = list[randomIndex];
            highlightCard(chosen);
        });
    }
});
</script>
