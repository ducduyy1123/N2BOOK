<?php
include("../ham.php");
yeu_cau_admin();
$me = id_user();
$id = so_duong($_GET['id'] ?? $_POST['id'] ?? null);
$user = $id ? $db->LayNguoiDung($id) : null;
if ($id && !$user) {
    flash('error', 'Không tìm thấy người dùng.');
    chuyen('admin/users.php');
}
$isSelf = $id === $me;

$data = [
    'ho_ten' => $user['ho_ten'] ?? '', 'email' => $user['email'] ?? '', 'so_dien_thoai' => $user['so_dien_thoai'] ?? '',
    'dia_chi' => $user['dia_chi'] ?? '', 'vai_tro' => $user['vai_tro'] ?? 'KhachHang', 'trang_thai' => $user['trang_thai'] ?? 'HoatDong',
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['ho_ten', 'email', 'so_dien_thoai', 'dia_chi'] as $f) {
        $data[$f] = trim((string)($_POST[$f] ?? ''));
    }
    if (!$isSelf) {   // không cho tự đổi quyền / tự khóa mình
        $data['vai_tro']    = ($_POST['vai_tro'] ?? '') === 'QuanTri' ? 'QuanTri' : 'KhachHang';
        $data['trang_thai'] = ($_POST['trang_thai'] ?? '') === 'BiKhoa' ? 'BiKhoa' : 'HoatDong';
    }
    $data['mat_khau'] = (string)($_POST['mat_khau'] ?? '');

    if ($data['ho_ten'] === '') {
        $error = 'Vui lòng nhập họ tên.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif ($data['so_dien_thoai'] !== '' && !preg_match('/^0\d{9,10}$/', $data['so_dien_thoai'])) {
        $error = 'Số điện thoại không hợp lệ.';
    } elseif ($db->TrungEmail($data['email'], $id)) {
        $error = 'Email đã tồn tại.';
    } elseif ($data['so_dien_thoai'] !== '' && $db->TrungSDT($data['so_dien_thoai'], $id)) {
        $error = 'Số điện thoại đã tồn tại.';
    } elseif (!$id && strlen($data['mat_khau']) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($id && $data['mat_khau'] !== '' && strlen($data['mat_khau']) < 6) {
        $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    } elseif ($id && $user['vai_tro'] === 'QuanTri' && $data['vai_tro'] !== 'QuanTri' && $db->DemQuanTri() <= 1) {
        $error = 'Không thể hạ quyền quản trị viên cuối cùng.';
    } else {
        if ($id) {
            $db->SuaNguoiDung($id, $data);
            if ($isSelf) {
                $_SESSION['hoten'] = $data['ho_ten'];
            }
            flash('ok', 'Đã cập nhật người dùng.');
        } else {
            $db->ThemNguoiDung($data);
            flash('ok', 'Đã thêm người dùng.');
        }
        chuyen('admin/users.php');
    }
}

dau_admin($id ? 'Sửa người dùng' : 'Thêm người dùng', 'users', ['UserMana.css']);
?>
<div class="user-card">
  <h1 class="page-title"><?= $id ? 'SỬA NGƯỜI DÙNG #' . $id : 'THÊM NGƯỜI DÙNG' ?></h1>
  <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

  <form class="admin-form" method="POST" action="<?= url('admin/user-form.php' . ($id ? '?id=' . $id : '')) ?>">
    <?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
    <label>Họ tên *<input type="text" name="ho_ten" required value="<?= e($data['ho_ten']) ?>"></label>
    <label>Email *<input type="email" name="email" required value="<?= e($data['email']) ?>"></label>
    <label>Số điện thoại<input type="text" name="so_dien_thoai" value="<?= e($data['so_dien_thoai']) ?>"></label>
    <label><?= $id ? 'Mật khẩu mới (để trống nếu không đổi)' : 'Mật khẩu *' ?><input type="password" name="mat_khau" <?= $id ? '' : 'required' ?> minlength="6"></label>
    <label>Vai trò
      <select name="vai_tro" <?= $isSelf ? 'disabled' : '' ?>>
        <option value="KhachHang" <?= $data['vai_tro'] === 'KhachHang' ? 'selected' : '' ?>>Khách hàng</option>
        <option value="QuanTri" <?= $data['vai_tro'] === 'QuanTri' ? 'selected' : '' ?>>Quản trị</option>
      </select>
    </label>
    <label>Trạng thái
      <select name="trang_thai" <?= $isSelf ? 'disabled' : '' ?>>
        <option value="HoatDong" <?= $data['trang_thai'] === 'HoatDong' ? 'selected' : '' ?>>Hoạt động</option>
        <option value="BiKhoa" <?= $data['trang_thai'] === 'BiKhoa' ? 'selected' : '' ?>>Bị khóa</option>
      </select>
    </label>
    <label class="full">Địa chỉ<input type="text" name="dia_chi" value="<?= e($data['dia_chi']) ?>"></label>
    <div class="full form-actions">
      <button class="btn-green" type="submit">Lưu</button>
      <a class="btn-secondary" href="<?= url('admin/users.php') ?>">Hủy</a>
    </div>
  </form>
</div>
<?php cuoi_admin();
