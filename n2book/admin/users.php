<?php
// Quản lý người dùng (thay UserManagement.php): tìm kiếm, lọc, khóa/mở khóa, xóa
include("../ham.php");
yeu_cau_admin();
$me = id_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = so_duong($_POST['id'] ?? null);
    $action = (string)($_POST['action'] ?? '');
    $target = $id ? $db->LayNguoiDung($id) : null;

    if (!$target) {
        flash('error', 'Không tìm thấy người dùng.');
    } elseif ($id === $me) {
        flash('error', 'Bạn không thể khóa hoặc xóa chính tài khoản đang đăng nhập.');
    } elseif ($action === 'delete') {
        if ($target['vai_tro'] === 'QuanTri' && $db->DemQuanTri() <= 1) {
            flash('error', 'Không thể xóa quản trị viên cuối cùng.');
        } else {
            $db->XoaNguoiDung($id);
            flash('ok', 'Đã xóa người dùng.');
        }
    } elseif ($action === 'toggle') {
        $new = $target['trang_thai'] === 'HoatDong' ? 'BiKhoa' : 'HoatDong';
        $db->SuaNguoiDung($id, [
            'ho_ten' => $target['ho_ten'], 'email' => $target['email'], 'so_dien_thoai' => $target['so_dien_thoai'],
            'dia_chi' => $target['dia_chi'], 'vai_tro' => $target['vai_tro'], 'trang_thai' => $new,
        ]);
        flash('ok', $new === 'BiKhoa' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.');
    }
    chuyen('admin/users.php');
}

$q      = trim((string)($_GET['q'] ?? ''));
$role   = (string)($_GET['role'] ?? '');
$status = (string)($_GET['status'] ?? '');

// ---------- PHÂN TRANG (như bài thầy) ----------
$sp = 10;                                   // số dòng trên 1 trang
$kq1 = $db->ListNguoiDung($q, $role, $status);                             // lấy tất cả để đếm
$tsp = mysqli_num_rows($kq1);               // tổng số dòng
$tst = ceil($tsp / $sp);                    // tổng số trang
if (isset($_GET['page'])) $page = (int)$_GET['page']; else $page = 1;   // trang hiện hành
if ($page < 1) $page = 1;
if ($tst > 0 && $page > $tst) $page = $tst;
$vitri = ($page - 1) * $sp;                 // vị trí bắt đầu lấy
$dc = '';
if ($q != '') $dc .= '&q=' . urlencode($q);
if ($role != '') $dc .= '&role=' . urlencode($role);
if ($status != '') $dc .= '&status=' . urlencode($status);
$users = ra_mang($db->ListNguoiDungTheoViTri($q, $role, $status, $vitri, $sp));


dau_admin('Quản lý người dùng', 'users', ['UserMana.css']);
?>
<div class="user-card">
  <h1 class="page-title">QUẢN LÝ NGƯỜI DÙNG</h1>

  <form class="filter-section" method="GET">
    <div class="search-box-wrap">
      <div class="search-input-group">
        <i class="fa-solid fa-magnifying-glass search-icon"></i>
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Tìm tên, email, số điện thoại...">
      </div>
      <button class="btn-search" type="submit">Search</button>
    </div>
    <div class="filter-controls">
      <div class="filter-group">
        <label>Role:</label>
        <select class="filter-select" name="role" onchange="this.form.submit()">
          <option value="">All</option>
          <option value="QuanTri" <?= $role === 'QuanTri' ? 'selected' : '' ?>>Admin</option>
          <option value="KhachHang" <?= $role === 'KhachHang' ? 'selected' : '' ?>>User</option>
        </select>
      </div>
      <div class="filter-group">
        <label>Status:</label>
        <select class="filter-select" name="status" onchange="this.form.submit()">
          <option value="">All</option>
          <option value="HoatDong" <?= $status === 'HoatDong' ? 'selected' : '' ?>>Active</option>
          <option value="BiKhoa" <?= $status === 'BiKhoa' ? 'selected' : '' ?>>Blocked</option>
        </select>
      </div>
    </div>
    <div class="action-top">
      <a class="btn-add-user" href="<?= url('admin/user-form.php') ?>" style="text-decoration:none;"><i class="fa-solid fa-plus"></i> Thêm người dùng</a>
    </div>
  </form>

  <div class="table-responsive">
    <table class="user-table">
      <thead>
        <tr><th class="col-id">ID</th><th class="col-avatar">Avatar</th><th class="col-name">Họ tên</th><th class="col-email">Email</th><th class="col-role">Role</th><th>Trạng thái</th><th class="col-action">Action</th></tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): $isMe = ((int)$u['nguoidung_id'] === $me); ?>
        <tr>
          <td class="col-id"><?= (int)$u['nguoidung_id'] ?></td>
          <td class="col-avatar"><div class="user-avatar avatar-purple"><i class="fa-solid fa-user"></i></div></td>
          <td class="col-name"><?= e($u['ho_ten']) ?><?= $isMe ? ' <span class="tag-muted">(bạn)</span>' : '' ?></td>
          <td class="col-email"><?= e($u['email']) ?></td>
          <td class="col-role"><span class="role-badge <?= $u['vai_tro'] === 'QuanTri' ? 'role-admin' : 'role-user' ?>"><?= $u['vai_tro'] === 'QuanTri' ? 'Admin' : 'User' ?></span></td>
          <td><?= $u['trang_thai'] === 'HoatDong' ? 'Hoạt động' : '<span class="out-of-stock">Bị khóa</span>' ?></td>
          <td class="col-action">
            <a class="btn-action btn-edit" title="Sửa" href="<?= url('admin/user-form.php?id=' . (int)$u['nguoidung_id']) ?>" style="text-decoration:none;"><i class="fa-regular fa-pen-to-square"></i></a>
            <?php if (!$isMe): ?>
              <form class="inline-form" method="POST">
                <input type="hidden" name="id" value="<?= (int)$u['nguoidung_id'] ?>">
                <button class="btn-action btn-edit" type="submit" name="action" value="toggle" title="<?= $u['trang_thai'] === 'HoatDong' ? 'Khóa' : 'Mở khóa' ?>">
                  <i class="fa-solid <?= $u['trang_thai'] === 'HoatDong' ? 'fa-lock' : 'fa-lock-open' ?>"></i>
                </button>
                <button class="btn-action btn-delete" type="submit" name="action" value="delete" title="Xóa" onclick="return confirm('Xóa người dùng này? Giỏ hàng và đánh giá của họ cũng sẽ bị xóa.');">
                  <i class="fa-regular fa-trash-can"></i>
                </button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$users): ?><tr><td colspan="7" class="empty-state">Không có người dùng phù hợp.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <p align="center" style="margin-top:14px;"><?php in_phan_trang($tst, $page, 'users.php', $dc); ?></p>
</div>
<?php cuoi_admin();
