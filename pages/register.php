<?php
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $pass === '') {
        $errors[] = "Vui lòng nhập đầy đủ thông tin.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email đã được sử dụng.";
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
            $stmt->execute([$name, $email, $hash]);
            echo '<ul class="alert success"><li>Đăng ký thành công. <a href="index.php?page=login">Đăng nhập ngay</a></li></ul>';
        }
    }
}
?>

<div class="auth-layout">
    <div class="auth-card">
        <div class="auth-card-inner">
            <div class="auth-tabs">
                <a href="index.php?page=login" class="auth-tab">Đăng nhập</a>
                <a href="index.php?page=register" class="auth-tab active">Đăng ký</a>
            </div>

            <h2>Đăng ký</h2>
            <p class="auth-subtitle">
                Tạo tài khoản để lưu công thức yêu thích và chia sẻ món ăn của bạn.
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
                    <label>Họ tên</label>
                    <input type="text" name="name"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>

                <div>
                    <label>Email</label>
                    <input type="email" name="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div>
                    <label>Mật khẩu</label>
                    <input type="password" name="password">
                </div>

                <button type="submit" class="btn btn-primary">Đăng ký</button>

                <p class="auth-extra">
                    Đã có tài khoản?
                    <a href="index.php?page=login">Đăng nhập</a>
                </p>
            </form>
        </div>
    </div>
</div>
