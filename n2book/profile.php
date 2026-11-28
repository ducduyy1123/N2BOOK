<?php
// Hồ sơ cá nhân: thông tin, đổi mật khẩu, lịch sử đơn hàng (thay cho user.php)
include("ham.php");
yeu_cau_dang_nhap();
$uid  = id_user();
$user = $db->LayNguoiDung($uid);
if (!$user) {            // tài khoản đã bị xóa
    dang_xuat();
    chuyen('login.php');
}

$errors = ['profile' => '', 'password' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $name  = trim((string)($_POST['fullname'] ?? '')); //trim cắt bỏ khoảng trắng 2 đầu
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $addr  = trim((string)($_POST['address'] ?? ''));
        if ($name === '') {
            $errors['profile'] = 'Họ tên không được để trống.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { //ktra cấu trúc email
            $errors['profile'] = 'Email không hợp lệ.';
        } elseif ($phone !== '' && !preg_match('/^0\d{9,10}$/', $phone)) { //preg ktra có đúng chuỗi dk k
            $errors['profile'] = 'Số điện thoại không hợp lệ.';
        } elseif ($db->TrungEmail($email, $uid)) {
            $errors['profile'] = 'Email đã được dùng bởi tài khoản khác.';
        } elseif ($phone !== '' && $db->TrungSDT($phone, $uid)) {
            $errors['profile'] = 'Số điện thoại đã được dùng bởi tài khoản khác.';
        } else {
            $db->SuaHoSo($uid, $name, $email, $phone, $addr);
            $_SESSION['hoten'] = $name;
            flash('ok', 'Đã cập nhật thông tin cá nhân.');
            chuyen('profile.php');
        }
        $user = array_merge($user, ['ho_ten' => $name, 'email' => $email, 'so_dien_thoai' => $phone, 'dia_chi' => $addr]); //giữ lại dữ liệu vừa nhập nếu có lỗi
    }

    if ($action === 'update_avatar') {
        try {
            $file = tai_anh($_FILES['avatar'] ?? [], 'avatar');
            if ($file === null) {
                flash('error', 'Vui lòng chọn một ảnh.');
            } else {
                $db->DoiAnhDaiDien($uid, $file);
                $_SESSION['avatar'] = $file;
                flash('ok', 'Đã cập nhật ảnh đại diện.');
            }
        } catch (Exception $e) {
            flash('error', $e->getMessage());
        }
        chuyen('profile.php');
    }
//hủy đơn
    if ($action === 'cancel_order') {
        $oid = so_duong($_POST['order_id'] ?? null);
        $reason = trim((string)($_POST['reason'] ?? ''));
        if ($oid === null) {
            flash('error', 'Đơn hàng không hợp lệ.');
        } else {
            $res = $db->KhachHuyDon($oid, $uid, $reason);
            flash($res['ok'] ? 'ok' : 'error', $res['msg']);
        }
        chuyen('profile.php#orders');
    }
//đổi mk
    if ($action === 'change_password') {
        $old = (string)($_POST['old_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $cf  = (string)($_POST['confirm_password'] ?? '');
        if (!$db->KiemTraMatKhau($user, $old)) {
            $errors['password'] = 'Mật khẩu hiện tại không đúng.';
        } elseif (strlen($new) < 6) {
            $errors['password'] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($new !== $cf) {
            $errors['password'] = 'Mật khẩu xác nhận không khớp.';
        } else {
            $db->DoiMatKhau($uid, $new);
            flash('ok', 'Đã đổi mật khẩu.');
            chuyen('profile.php');
        }
    }
}

$orders = ra_mang($db->ListDonCuaKhach($uid));
$initials = mb_strtoupper(mb_substr($user['ho_ten'], 0, 1, 'UTF-8'), 'UTF-8');

dau_trang('Hồ sơ cá nhân', ['user.css', 'header_user.css']);
header_khach();
?>
<div class="breadcrumb-bar container">
  <a href="<?= url('index.php') ?>"><i class="fa-solid fa-house"></i> Trang chủ</a>
  <span class="separator">&gt;</span>
  <span class="current">Tài khoản cá nhân</span>
</div>

<div class="main-layout container">
  <aside class="sidebar">
    <h2 class="sidebar-title">QUẢN LÝ TÀI KHOẢN</h2>
    <div class="sidebar-user-card">
      <?php $avatarUrl = anh_avatar($user['anh_dai_dien']); ?>
      <div class="avatar-circle"><?php if ($avatarUrl): ?><img src="<?= e($avatarUrl) ?>" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"><?php else: ?><?= e($initials) ?><?php endif; ?></div>
      <form method="POST" enctype="multipart/form-data" action="<?= url('profile.php') ?>" class="avatar-form">
        <input type="hidden" name="action" value="update_avatar">
        <label class="avatar-pick">Đổi ảnh<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()" hidden></label>
      </form>
      <h3 class="user-fullname"><?= e($user['ho_ten']) ?></h3>
      <p class="user-membership"><?= $user['vai_tro'] === 'QuanTri' ? 'Quản trị viên' : 'Khách hàng' ?></p>
    </div>
    <nav class="sidebar-nav">
      <a href="#profile-info" class="nav-link active"><i class="fa-regular fa-user nav-icon"></i><span>Thông tin cá nhân</span><i class="fa-solid fa-chevron-right chevron"></i></a>
      <a href="#orders" class="nav-link"><i class="fa-solid fa-box-archive nav-icon"></i><span>Đơn hàng mua sách</span><i class="fa-solid fa-chevron-right chevron"></i></a>
      <a href="#change-password" class="nav-link"><i class="fa-solid fa-lock nav-icon"></i><span>Đổi mật khẩu</span><i class="fa-solid fa-chevron-right chevron"></i></a>
      <?php if (la_admin()): ?>
        <a href="<?= url('admin/dashboard.php') ?>" class="nav-link"><i class="fa-solid fa-gauge nav-icon"></i><span>Trang quản trị</span></a>
      <?php endif; ?>
      <a href="<?= url('process.php?thoat=1') ?>" class="nav-link logout-link"><i class="fa-solid fa-arrow-right-from-bracket nav-icon"></i><span>Đăng xuất</span></a>
    </nav>
  </aside>

  <main class="content-area">
    <section class="card-box" id="profile-info">
      <div class="card-header">
        <div class="header-icon-box"><i class="fa-regular fa-user"></i></div>
        <div class="header-text"><span class="sub-title">HỒ SƠ CỦA BẠN</span><h2 class="main-title">Thông Tin Cá Nhân</h2></div>
      </div>
      <?php if ($errors['profile']): ?><div class="form-error"><?= e($errors['profile']) ?></div><?php endif; ?>
      <form class="profile-form" method="POST" action="<?= url('profile.php') ?>">
        <input type="hidden" name="action" value="update_profile">
        <div class="form-group"><label for="fullname">Họ và tên</label><input type="text" id="fullname" name="fullname" required value="<?= e($user['ho_ten']) ?>"></div>
        <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" required value="<?= e($user['email']) ?>"></div>
        <div class="form-group"><label for="phone">Số điện thoại</label><input type="text" id="phone" name="phone" value="<?= e($user['so_dien_thoai']) ?>"></div>
        <div class="form-group"><label for="address">Địa chỉ nhận hàng mặc định</label><input type="text" id="address" name="address" value="<?= e($user['dia_chi']) ?>"></div>
        <button type="submit" class="btn-submit"><i class="fa-regular fa-pen-to-square"></i> Cập nhật thông tin</button>
      </form>
    </section>

    <section class="card-box" id="orders">
      <div class="card-header">
        <div class="header-icon-box"><i class="fa-solid fa-box-archive"></i></div>
        <div class="header-text"><span class="sub-title">LỊCH SỬ MUA HÀNG</span><h2 class="main-title">Đơn Hàng Của Tôi</h2></div>
      </div>
      <?php foreach ($orders as $o): ?>
        <div class="order-box">
          <h4>
            <?= e($o['ma_donhang']) ?>
            <span class="status-pill <?= CSS_TRANGTHAI[$o['trangthai_donhang']] ?? '' ?>"><?= e(TRANGTHAI_DON[$o['trangthai_donhang']] ?? '') ?></span>
          </h4>
          <small><?= ngay($o['ngay_tao']) ?> · <?= e(PHUONGTHUC[$o['phuongthuc_thanhtoan']] ?? '') ?></small>
          <table>
            <?php foreach (ra_mang($db->ListChiTietDon((int)$o['donhang_id'])) as $it): ?>
              <tr>
                <td><?= e($it['ten_sanpham']) ?></td>
                <td>x<?= (int)$it['so_luong'] ?></td>
                <td style="text-align:right;"><?= tien($it['don_gia'] * $it['so_luong']) ?></td>
              </tr>
            <?php endforeach; ?>
          </table>
          <?php if ((float)$o['giam_gia'] > 0): ?>
            <p style="text-align:right;margin-top:6px;"><small>Đã giảm <?= tien($o['giam_gia']) ?><?= $o['ma_voucher'] ? ' (mã ' . e($o['ma_voucher']) . ')' : '' ?></small></p>
          <?php endif; ?>
          <p style="text-align:right;margin-top:6px;"><strong>Tổng thanh toán: <?= tien(khach_tra($o)) ?></strong></p>
          <?php $order = $o; include ROOT_PATH . '/includes/order_actions.php'; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$orders): ?><p class="empty-state">Bạn chưa có đơn hàng nào. <a href="<?= url('products.php') ?>">Mua sắm ngay</a></p><?php endif; ?>
    </section>

    <section class="card-box" id="change-password">
      <div class="card-header">
        <div class="header-icon-box"><i class="fa-solid fa-lock"></i></div>
        <div class="header-text"><span class="sub-title">BẢO MẬT</span><h2 class="main-title">Đổi Mật Khẩu</h2></div>
      </div>
      <?php if ($errors['password']): ?><div class="form-error"><?= e($errors['password']) ?></div><?php endif; ?>
      <form class="profile-form" method="POST" action="<?= url('profile.php#change-password') ?>">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group"><label for="old_password">Mật khẩu hiện tại</label><input type="password" id="old_password" name="old_password" required></div>
        <div class="form-group"><label for="new_password">Mật khẩu mới</label><input type="password" id="new_password" name="new_password" required minlength="6"></div>
        <div class="form-group"><label for="confirm_password">Xác nhận mật khẩu mới</label><input type="password" id="confirm_password" name="confirm_password" required></div>
        <button type="submit" class="btn-submit"><i class="fa-solid fa-key"></i> Đổi mật khẩu</button>
      </form>
    </section>
  </main>
</div>
<?php footer_khach();
cuoi_trang();
