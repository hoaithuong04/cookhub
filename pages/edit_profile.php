<?php
require_once __DIR__ . '/../config.php';

$user = current_user();
if (!$user) {
    redirect('index.php?page=login');
}

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    // Validate tên
    if ($name === '') {
        $errors[] = 'Tên hiển thị không được để trống.';
    }

    // Validate email đơn giản
    if ($email === '') {
        $errors[] = 'Email không được để trống.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    } else {
        // kiểm tra trùng email với user khác
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $checkStmt->execute([$email, $user['id']]);
        if ($checkStmt->fetch()) {
            $errors[] = 'Email này đã được sử dụng bởi tài khoản khác.';
        }
    }

    // Validate mật khẩu mới (nếu người dùng nhập)
    $updatePassword = false;
    if ($newPass !== '' || $confirmPass !== '') {
        if ($newPass !== $confirmPass) {
            $errors[] = 'Mật khẩu mới và xác nhận mật khẩu không trùng nhau.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } else {
            $updatePassword = true;
        }
    }

    if (empty($errors)) {
        // build query update
        if ($updatePassword) {
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $sql = "UPDATE users 
                    SET name = :name, email = :email, password = :password 
                    WHERE id = :id";
            $params = [
                ':name'     => $name,
                ':email'    => $email,
                ':password' => $hashed,
                ':id'       => $user['id'],
            ];
        } else {
            $sql = "UPDATE users 
                    SET name = :name, email = :email 
                    WHERE id = :id";
            $params = [
                ':name'  => $name,
                ':email' => $email,
                ':id'    => $user['id'],
            ];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // Cập nhật lại session hiện tại
        $_SESSION['user']['name']  = $name;
        $_SESSION['user']['email'] = $email;

        $success = 'Cập nhật hồ sơ thành công.';
        // reload lại user cho form hiển thị giá trị mới
        $user['name']  = $name;
        $user['email'] = $email;
    }
}
?>

<div class="auth-layout">
    <div class="auth-card">
        <div class="auth-card-inner">
            <div class="auth-tabs">
                <div class="auth-tab active">Chỉnh sửa hồ sơ</div>
            </div>

            <h2>Thông tin tài khoản</h2>
            <p class="auth-subtitle">
                Cập nhật tên hiển thị, email và (tuỳ chọn) đổi mật khẩu.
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

            <form method="post" class="form-auth">
                <label for="name">Tên hiển thị</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars($user['name'] ?? '') ?>"
                    required
                >

                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                    required
                >

                <hr style="margin: 8px 0 4px; border:none; border-top:1px solid #f2e2d6;">

                <small style="font-size:0.8rem; color:#777;">
                    Nếu bạn không muốn đổi mật khẩu, hãy để trống các ô dưới đây.
                </small>

                <label for="new_password">Mật khẩu mới</label>
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    placeholder="••••••••"
                >

                <label for="confirm_password">Xác nhận mật khẩu mới</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Nhập lại mật khẩu mới"
                >

                <button type="submit" class="btn btn-primary">
                    Lưu thay đổi
                </button>

                <p class="auth-extra">
                    <a href="index.php?page=profile">⬅ Quay lại hồ sơ</a>
                </p>
            </form>
        </div>
    </div>
</div>
