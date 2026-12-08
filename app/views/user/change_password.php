<?php include 'app/views/layouts/header.php'; ?>

<style>
    .password-section {
        min-height: 75vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
        background: #f8f9fa;
    }
    .password-card {
        background: #fff;
        width: 100%;
        max-width: 480px;
        padding: 40px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    }
    .password-card h2 {
        font-weight: 800;
        margin-bottom: 24px;
        color: #333;
        text-align: center;
    }
    .form-group { margin-bottom: 18px; }
    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        color: #555;
    }
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1.5px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.95rem;
    }
    .form-control:focus {
        border-color: #d32f2f;
        outline: none;
    }
    .btn-submit {
        width: 100%;
        padding: 14px;
        background: #333;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-weight: 700;
        cursor: pointer;
        margin-top: 8px;
    }
    .btn-submit:hover { background: #000; }
    .alert {
        padding: 12px 14px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 0.9rem;
        border-left: 4px solid;
    }
    .alert-success { background: #e6f4ea; color: #1e7e34; border-color: #1e7e34; }
    .alert-error { background: #fdf2f2; color: #9b1c1c; border-color: #9b1c1c; }
</style>

<div class="password-section">
    <div class="password-card">
        <h2><i class="fas fa-key" style="color: #d32f2f; margin-right: 8px;"></i>Đổi mật khẩu</h2>

        <?php if (!empty($data['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($data['success']) ?></div>
        <?php endif; ?>

        <?php if (!empty($data['error'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
        <?php endif; ?>

        <form action="/shop_giay/user/changePassword" method="POST">
            <div class="form-group">
                <label class="form-label" for="current_password">Mật khẩu hiện tại *</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="new_password">Mật khẩu mới (ít nhất 6 ký tự) *</label>
                <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm_password">Xác nhận mật khẩu mới *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
            </div>
            <button type="submit" class="btn-submit">Cập nhật mật khẩu</button>
        </form>
    </div>
</div>

<?php include 'app/views/layouts/footer.php'; ?>

