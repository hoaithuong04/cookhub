<?php
require_once __DIR__ . '/config.php';

$page = $_GET['page'] ?? 'home';

// ===== CHẶN QUYỀN TRUY CẬP TRANG ADMIN =====
$adminPages = ['admin_dashboard', 'admin_users', 'admin_recipes'];

if (in_array($page, $adminPages, true)) {
    $user = current_user();

    // Không đăng nhập hoặc không phải admin thì đá về trang chủ (hoặc login)
    if (!$user || (($user['role'] ?? '') !== 'admin')) {
        redirect('index.php'); // hoặc redirect('index.php?page=login');
        exit;
    }
}
// ==========================================

include __DIR__ . '/partials/header.php';

switch ($page) {
    case 'login':
        include __DIR__ . '/pages/login.php';
        break;

    case 'register':
        include __DIR__ . '/pages/register.php';
        break;

    case 'recipe':
        include __DIR__ . '/pages/recipe_detail.php';
        break;

    case 'new_recipe':
        include __DIR__ . '/pages/new_recipe.php';
        break;

    case 'edit_recipe':
        include __DIR__ . '/pages/edit_recipe.php';
        break;

    case 'favorites':
        include __DIR__ . '/pages/favorites.php';
        break;

    // các trang admin – đã được chặn quyền phía trên
    case 'admin_dashboard':
        include __DIR__ . '/pages/admin/dashboard.php';
        break;

    case 'admin_users':
        include __DIR__ . '/pages/admin/users.php';
        break;

    case 'admin_recipes':
        include __DIR__ . '/pages/admin/recipes.php';
        break;

    case 'search':
        include __DIR__ . '/pages/search.php';
        break;

    case 'profile':
        include __DIR__ . '/pages/profile.php';
        break;

    case 'edit_profile':
        include __DIR__ . '/pages/edit_profile.php';
        break;
    case 'contact':
    include __DIR__ . '/pages/contact.php';
    break;
    
    default:
        include __DIR__ . '/pages/home.php';
        break;

}

include __DIR__ . '/partials/footer.php';
