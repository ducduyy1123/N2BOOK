<?php
include("ham.php");

$next = trang_an_toan($_GET['next'] ?? $_POST['next'] ?? '', '');
if (da_dang_nhap()) {
    chuyen($next !== '' ? $next : (la_admin() ? 'admin/dashboard.php' : 'index.php'));
}

dau_trang('Đăng nhập', ['dangnhap.css', 'header_user.css'], 'bg-gray-page');
header_khach();
?>
<main class="auth-container">
  <div class="auth-box">
    <div class="auth-tabs">
      <a href="<?= url('login.php') ?>" class="tab-item active">ĐĂNG NHẬP</a>
      <a href="<?= url('register.php') ?>" class="tab-item">ĐĂNG KÝ</a>
    </div>

    <form id="formlogin" name="formlogin" action="<?= url('process.php') ?>" method="POST" class="auth-form">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="form-group">
        <label for="username">Email / Số điện thoại *</label>
        <input type="text" id="username" name="username" placeholder="nhapemail@domain.com" required>
      </div>
      <div class="form-group">
        <label for="login-password">Mật khẩu *</label>
        <input type="password" id="login-password" name="password" placeholder="••••••••••••" required>
      </div>
      <p><label><input type="checkbox" name="rem" id="rem"> Ghi nhớ đăng nhập (7 ngày)</label></p>
      <button type="submit" name="login" class="btn-submit">ĐĂNG NHẬP</button>
    </form>

    <p class="auth-footer-text">Chưa có tài khoản N2BOOK? <a href="<?= url('register.php') ?>">Đăng ký ngay</a></p>
  </div>
</main>
<?php footer_khach();
cuoi_trang();
