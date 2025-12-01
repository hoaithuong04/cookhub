<?php
$currentUser = current_user();
if (!$currentUser || $currentUser['role'] !== 'admin') {
    redirect('index.php');
    exit;
}

$success = '';
$errors  = [];

// Xử lý hành động
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    // Không cho thao tác trên chính admin đang đăng nhập
    if ($userId === $currentUser['id']) {
        $errors[] = 'Không thể thao tác trên tài khoản đang đăng nhập.';
    } elseif ($userId > 0) {

        if ($action === 'make_admin') {
            $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
            $stmt->execute([$userId]);
            $success = 'Đã chuyển quyền admin cho tài khoản này.';

        } elseif ($action === 'make_user') {
            $stmt = $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?");
            $stmt->execute([$userId]);
            $success = 'Đã chuyển quyền user cho tài khoản này.';

        } elseif ($action === 'lock') {
            $stmt = $pdo->prepare("UPDATE users SET is_locked = 1 WHERE id = ?");
            $stmt->execute([$userId]);
            $success = 'Đã khóa tài khoản người dùng.';

        } elseif ($action === 'unlock') {
            $stmt = $pdo->prepare("UPDATE users SET is_locked = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            $success = 'Đã mở khóa tài khoản người dùng.';

        } elseif ($action === 'delete') {
            // Xoá dữ liệu liên quan trước rồi mới xoá user
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ?");
            $stmt->execute([$userId]);

            $stmt = $pdo->prepare("DELETE FROM comments WHERE user_id = ?");
            $stmt->execute([$userId]);

            $stmt = $pdo->prepare("DELETE FROM ratings WHERE user_id = ?");
            $stmt->execute([$userId]);

            $stmt = $pdo->prepare("DELETE FROM recipes WHERE user_id = ?");
            $stmt->execute([$userId]);

            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);

            $success = 'Đã xoá tài khoản và toàn bộ dữ liệu liên quan.';
        }
    }
}

// Lấy danh sách user
$users = $pdo->query("
    SELECT id, name, email, role, is_locked, created_at
    FROM users
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="admin-page">
    <h2>Quản lý người dùng</h2>
    <p class="admin-subtitle">
        Xem danh sách tài khoản, phân quyền admin/user, khóa/mở khóa hoặc xoá tài khoản.
    </p>

    <?php if (!empty($errors)): ?>
        <ul class="alert error">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!$users): ?>
        <p>Chưa có người dùng nào.</p>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên</th>
                        <th>Email</th>
                        <th>Quyền</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php
                            $isLocked = !empty($u['is_locked']);
                        ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="badge-chip badge-role-admin">Admin</span>
                                <?php else: ?>
                                    <span class="badge-chip badge-role-user">User</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isLocked): ?>
                                    <span class="user-status-pill user-status-locked">
                                        • Không hoạt động
                                    </span>
                                <?php else: ?>
                                    <span class="user-status-pill user-status-active">
                                        • Đang hoạt động
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($u['created_at'] ?? '') ?></td>

                            <td class="admin-actions-cell">
                                <?php if ($u['id'] !== $currentUser['id']): ?>

                                    <!-- Nâng / hạ quyền -->
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="action" value="make_admin">
                                            <button type="submit" class="btn btn-small">
                                                Nâng làm admin
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="action" value="make_user">
                                            <button type="submit" class="btn btn-small">
                                                Hạ xuống user
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Khóa / mở khóa -->
                                    <?php if ($isLocked): ?>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="action" value="unlock">
                                            <button type="submit" class="btn btn-small">
                                                Mở khóa
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" class="inline-form"
                                              onsubmit="return confirm('Khóa tài khoản này? Người dùng sẽ không đăng nhập được.');">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="action" value="lock">
                                            <button type="submit" class="btn btn-small">
                                                Khóa tài khoản
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Xóa -->
                                    <form method="post" class="inline-form"
                                          onsubmit="return confirm('Xoá vĩnh viễn tài khoản và toàn bộ dữ liệu liên quan?');">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-danger btn-small">
                                            Xoá
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="admin-self-note">Tài khoản của bạn</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
