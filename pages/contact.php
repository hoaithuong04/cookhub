<?php
require_once __DIR__ . '/../config.php';
$user = current_user();
?>

<div class="container">
    <div class="contact-page">

        <h2 class="contact-title">Liên hệ quản trị viên CookHub</h2>
        <p class="contact-subtitle">
            Nếu bạn gặp lỗi khi sử dụng website, có ý tưởng tính năng mới
            hoặc muốn hợp tác, hãy liên hệ với admin qua một trong các kênh dưới đây.
        </p>

        <div class="contact-grid">
            <!-- Thông tin chính -->
            <div class="contact-card">
                <h3>Thông tin liên hệ</h3>

                <div class="contact-info-row">
                    <span class="contact-label">👤 Admin:</span>
                    <span class="contact-value">Hoàng Hoài Thương</span>
                </div>

                <div class="contact-info-row">
                    <span class="contact-label">📧 Email:</span>
                    <a class="contact-link" href="mailto:thuonggdzz@gmail.com.vn">
                        hoanghoaithuong200404@gmail.com
                    </a>
                </div>

                <div class="contact-info-row">
                    <span class="contact-label">📱 Điện thoại:</span>
                    <a class="contact-link" href="tel:0902086630">
                        0902076630
                    </a>
                </div>

                <div class="contact-info-row">
                    <span class="contact-label">💬 Facebook:</span>
                    <a class="contact-link" href="https://www.facebook.com/share/17f1kp1L2n/" target="_blank">
                        https://www.facebook.com/share/17f1kp1L2n
                    </a>
                </div>

                <div class="contact-info-row">
                    <span class="contact-label">💬 Zalo:</span>
                    <span class="contact-value">0902076630</span>
                </div>

                <p class="contact-note">
                    Thời gian phản hồi: 9:00 – 21:00 mỗi ngày.
                </p>
            </div>

            <!-- Form góp ý đơn giản -->
            <div class="contact-card">
                <h3>Gửi góp ý / Báo lỗi nhanh</h3>
                <p class="contact-subtext">
                    Hãy mô tả ngắn gọn vấn đề hoặc góp ý của bạn. Admin sẽ xem và phản hồi sớm nhất.
                </p>

                <form class="contact-form"
                      action="mailto:hoanghoaithuong200404@gmail.com"
                      method="post"
                      enctype="text/plain">
                    <label>
                        Tiêu đề
                        <input type="text" name="subject" placeholder="Ví dụ: Lỗi khi đăng công thức mới">
                    </label>

                    <label>
                        Nội dung
                        <textarea name="body" rows="5"
                                  placeholder="Mô tả lỗi, đường dẫn trang, ảnh chụp màn hình (nếu có)..."></textarea>
                    </label>

                    <button type="submit" class="btn btn-primary">
                        Gửi email cho admin
                    </button>

                    <p class="contact-form-hint">
                        (Form này sẽ mở ứng dụng email trên máy bạn với nội dung đã điền sẵn.)
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>
