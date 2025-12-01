<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // Kiểm tra input cơ bản
    if ($email === '' || $pass === '') {
        $errors[] = "Vui lòng nhập đầy đủ email và mật khẩu.";
    } else {
        // Lấy user theo email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Sai email hoặc mật khẩu
        if (!$user || !password_verify($pass, $user['password'])) {
            $errors[] = "Email hoặc mật khẩu không đúng.";
        }
        // Tài khoản đã bị khóa bởi admin
        elseif (!empty($user['is_locked']) && (int)$user['is_locked'] === 1) { // <<< ĐÃ SỬA: 'is_banned' -> 'is_locked'
            $errors[] = "Tài khoản của bạn đã bị khóa do vi phạm quy định sử dụng CookHub. "
                      . "Nếu bạn cho rằng đây là nhầm lẫn, vui lòng liên hệ admin để được hỗ trợ.";
        }
        // Đăng nhập thành công
        else {
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];

            redirect('index.php');
            exit;
        }
    }
}
?>

<div class="auth-layout">
    <div class="auth-card">
        <div class="auth-card-inner">
            <div class="auth-tabs">
                <a href="index.php?page=login" class="auth-tab active">Đăng nhập</a>
                <a href="index.php?page=register" class="auth-tab">Đăng ký</a>
            </div>

            <h2>Đăng nhập</h2>
            <p class="auth-subtitle">
                Chào mừng quay lại CookHub. Hãy vào bếp cùng mọi người nhé!
            </p>

            <?php if (!empty($errors)): ?>
                <ul class="alert error">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" class="form-auth">
                <div>
                    <label>Email</label>
                    <input type="email" name="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div>
                    <label>Mật khẩu</label>
                    <input type="password" name="password">
                </div>

                <button type="submit" class="btn btn-primary">Đăng nhập</button>

                <p class="auth-extra">
                    Chưa có tài khoản?
                    <a href="index.php?page=register">Đăng ký ngay</a>
                </p>
            </form>
        </div>
    </div>
</div>