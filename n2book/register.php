<?php
include("ham.php");
if (da_dang_nhap()) {
    chuyen('index.php');
}

$form = ['fullname' => '', 'email' => '', 'phone' => ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['fullname'] = trim((string)($_POST['fullname'] ?? ''));
    $form['email']    = trim((string)($_POST['email'] ?? ''));
    $form['phone']    = trim((string)($_POST['phone'] ?? ''));
    $password         = (string)($_POST['password'] ?? '');
    $confirm          = (string)($_POST['confirm_password'] ?? '');
    if ($form['fullname'] === '') {
        $error = 'Vui lòng nhập họ tên.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif (!preg_match('/^0\d{9,10}$/', $form['phone'])) {
        $error = 'Số điện thoại không hợp lệ (bắt đầu bằng 0, gồm 10-11 số).';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } elseif ($db->TrungEmail($form['email'])) {
        $error = 'Email này đã được đăng ký.';
    } elseif ($db->TrungSDT($form['phone'])) {
        $error = 'Số điện thoại này đã được đăng ký.';
    } else {
        $id = $db->ThemNguoiDung([
            'ho_ten' => $form['fullname'], 'email' => $form['email'],
            'so_dien_thoai' => $form['phone'], 'mat_khau' => $password,
        ]);
        luu_dang_nhap($db->LayNguoiDung($id));
        flash('ok', 'Đăng ký thành công! Chào mừng bạn đến với N2BOOK.');
        chuyen('index.php');
    }
}

dau_trang('Đăng ký tài khoản', ['dangnhap.css', 'header_user.css'], 'bg-gray-page');
header_khach();
?>
<main class="auth-container">
  <div class="auth-box auth-box-wide">
    <h2 class="auth-title">ĐĂNG KÝ TÀI KHOẢN</h2>
    <p class="auth-subtitle">Tạo tài khoản để mua sách tại N2BOOK</p>

    <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

    <form action="<?= url('register.php') ?>" method="POST" class="auth-form">
      <div class="form-group">
        <label for="fullname">Họ tên *</label>
        <input type="text" id="fullname" name="fullname" placeholder="Nguyễn Văn A" required value="<?= e($form['fullname']) ?>">
      </div>
      <div class="form-group">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" placeholder="example@gmail.com" required value="<?= e($form['email']) ?>">
      </div>
      <div class="form-group">
        <label for="phone">Số điện thoại *</label>
        <input type="tel" id="phone" name="phone" placeholder="090xxxxxxx" required value="<?= e($form['phone']) ?>">
      </div>
      <div class="form-group">
        <label for="reg-password">Mật khẩu *</label>
        <input type="password" id="reg-password" name="password" placeholder="Ít nhất 6 ký tự" required minlength="6">
      </div>
      <div class="form-group">
        <label for="confirm-password">Xác nhận mật khẩu *</label>
        <input type="password" id="confirm-password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>
      </div>
      <button type="submit" class="btn-submit">ĐĂNG KÝ TÀI KHOẢN</button>
    </form>

    <p class="auth-footer-text">Đã có tài khoản N2BOOK? <a href="<?= url('login.php') ?>">Đăng nhập ngay</a></p>
  </div>
</main>
<?php footer_khach();
cuoi_trang();
