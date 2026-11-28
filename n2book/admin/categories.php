<?php
// Quản lý danh mục: thêm / sửa / xóa ngay trên 1 trang
include("../ham.php");
yeu_cau_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $id     = so_duong($_POST['id'] ?? null);

    if ($action === 'save') {
        $name = trim((string)($_POST['ten_danhmuc'] ?? ''));
        $desc = trim((string)($_POST['mo_ta'] ?? ''));
        if ($name === '') {
            flash('error', 'Tên danh mục không được để trống.');
        } elseif ($id) {
            $db->SuaDanhMuc($id, $name, $desc ?: null);
            flash('ok', 'Đã cập nhật danh mục.');
        } else {
            $db->ThemDanhMuc($name, $desc ?: null);
            flash('ok', 'Đã thêm danh mục.');
        }
    } elseif ($action === 'delete' && $id) {
        $r = $db->XoaDanhMuc($id);
        flash($r === 'deleted' ? 'ok' : 'error',
            $r === 'deleted' ? 'Đã xóa danh mục.' : ($r === 'in_use' ? 'Danh mục còn sách, không thể xóa.' : 'Không tìm thấy danh mục.'));
    }
    chuyen('admin/categories.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$list = ra_mang($db->ListDanhMucKemSoSach($q));
$editId = so_duong($_GET['edit'] ?? null);
$editing = $editId ? $db->LayDanhMuc($editId) : null;

dau_admin('Quản lý danh mục', 'categories', ['CRUD.css']);
?>
<div class="crud-card">
  <div class="crud-header"><h1 class="page-title">Quản Lý Danh Mục</h1></div>

  <form class="admin-form panel" method="POST" action="<?= url('admin/categories.php') ?>">
    <input type="hidden" name="action" value="save">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['danhmuc_id'] ?>"><?php endif; ?>
    <label>Tên danh mục *<input type="text" name="ten_danhmuc" required maxlength="255" value="<?= e($editing['ten_danhmuc'] ?? '') ?>"></label>
    <label>Mô tả<input type="text" name="mo_ta" value="<?= e($editing['mo_ta'] ?? '') ?>"></label>
    <div class="full form-actions">
      <button class="btn-green" type="submit"><?= $editing ? 'Cập nhật danh mục' : 'Thêm danh mục' ?></button>
      <?php if ($editing): ?><a class="btn-secondary" href="<?= url('admin/categories.php') ?>">Hủy sửa</a><?php endif; ?>
    </div>
  </form>

  <form class="toolbar-form" method="GET">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Tìm danh mục...">
    <button class="btn-secondary" type="submit">Tìm</button>
  </form>

  <div class="table-responsive">
    <table class="crud-table">
      <thead><tr><th class="col-id">ID</th><th>Tên danh mục</th><th>Mô tả</th><th>Số sách</th><th class="col-action">Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($list as $c): ?>
        <tr>
          <td class="col-id"><?= (int)$c['danhmuc_id'] ?></td>
          <td><strong><?= e($c['ten_danhmuc']) ?></strong></td>
          <td><?= e($c['mo_ta']) ?></td>
          <td><?= (int)$c['so_sach'] ?></td>
          <td class="col-action">
            <a class="btn-action btn-edit" href="<?= url('admin/categories.php?edit=' . (int)$c['danhmuc_id']) ?>" style="text-decoration:none;"><i class="fa-regular fa-pen-to-square"></i> Sửa</a>
            <form class="inline-form" method="POST" onsubmit="return confirm('Xóa danh mục này?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$c['danhmuc_id'] ?>">
              <button class="btn-action btn-delete" type="submit"><i class="fa-regular fa-trash-can"></i> Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="5" class="empty-state">Chưa có danh mục.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php cuoi_admin();
