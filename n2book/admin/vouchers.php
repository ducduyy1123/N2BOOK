<?php
// Quản lý voucher: danh sách + thêm/sửa (cùng 1 trang) + bật/tắt + xóa
include("../ham.php");
yeu_cau_admin();

$fields = ['ma_voucher', 'mo_ta', 'loai', 'gia_tri', 'giam_toi_da', 'don_toi_thieu', 'so_luong',
           'gioi_han_moi_nguoi', 'ngay_bat_dau', 'ngay_het_han', 'trang_thai'];
$editId  = so_duong($_GET['edit'] ?? $_POST['id'] ?? null);
$editing = $editId ? $db->LayVoucher($editId) : null;
$data = [];
foreach ($fields as $f) {
    $data[$f] = $editing[$f] ?? '';
}
if (!$editing) {
    $data['loai'] = 'SoTien';
    $data['trang_thai'] = 'HoatDong';
    $data['gioi_han_moi_nguoi'] = 1;
    $data['don_toi_thieu'] = 0;
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'save');
    $id = so_duong($_POST['id'] ?? null);

    if ($action === 'toggle' && $id && ($v = $db->LayVoucher($id))) {
        $db->DoiTrangThaiVoucher($id, $v['trang_thai'] === 'HoatDong' ? 'Tat' : 'HoatDong');
        flash('ok', 'Đã đổi trạng thái voucher.');
        chuyen('admin/vouchers.php');
    }
    if ($action === 'delete' && $id) {
        $r = $db->XoaVoucher($id);
        flash($r === 'deleted' ? 'ok' : 'error',
            $r === 'deleted' ? 'Đã xóa voucher.' : ($r === 'used' ? 'Voucher đã có người sử dụng, không thể xóa. Hãy bấm "Tắt" để ngừng áp dụng.' : 'Không tìm thấy voucher.'));
        chuyen('admin/vouchers.php');
    }

    // lưu (thêm / sửa)
    foreach ($fields as $f) {
        $data[$f] = trim((string)($_POST[$f] ?? ''));
    }
    $data['ma_voucher'] = chuan_ma($data['ma_voucher']);
    $type = array_key_exists($data['loai'], LOAI_VOUCHER) ? $data['loai'] : 'SoTien';
    $value = $data['gia_tri'] === '' ? 0 : (float)$data['gia_tri'];

    // datetime-local gửi "2026-12-31T23:59" -> đổi thành "2026-12-31 23:59:00"
    foreach (['ngay_bat_dau', 'ngay_het_han'] as $f) {
        if ($data[$f] !== '') {
            $t = strtotime($data[$f]);
            $data[$f] = $t ? date('Y-m-d H:i:s', $t) : '';
        }
    }

    if (!preg_match('/^[A-Z0-9_-]{3,50}$/', $data['ma_voucher'])) {
        $error = 'Mã voucher chỉ gồm chữ không dấu, số, "-" hoặc "_" (3-50 ký tự).';
    } elseif ($db->TrungMaVoucher($data['ma_voucher'], $id)) {
        $error = 'Mã voucher này đã tồn tại.';
    } elseif ($type === 'PhanTram' && ($value <= 0 || $value > 100)) {
        $error = 'Voucher phần trăm phải có giá trị từ 1 đến 100.';
    } elseif ($type === 'SoTien' && $value <= 0) {
        $error = 'Số tiền giảm phải lớn hơn 0.';
    } elseif ($data['ngay_bat_dau'] !== '' && $data['ngay_het_han'] !== '' && strtotime($data['ngay_het_han']) < strtotime($data['ngay_bat_dau'])) {
        $error = 'Ngày hết hạn phải sau ngày bắt đầu.';
    } else {
        $data['loai'] = $type;
        $data['gia_tri'] = $value;
        if ($id) {
            $db->SuaVoucher($id, $data);
            flash('ok', 'Đã cập nhật voucher.');
        } else {
            $db->ThemVoucher($data);
            flash('ok', 'Đã thêm voucher.');
        }
        chuyen('admin/vouchers.php');
    }
    // lỗi -> hiển thị lại form với dữ liệu vừa nhập
    $editing = $id ? $db->LayVoucher($id) : null;
}

$list = ra_mang($db->ListVoucher());
// đổi ngày giờ trong DB sang định dạng của ô <input type="datetime-local">
function dt_local($v) {
    return $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
}

dau_admin('Quản lý voucher', 'vouchers', ['CRUD.css']);
?>
<div class="crud-card">
  <div class="crud-header"><h1 class="page-title">Quản Lý Voucher</h1></div>
  <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

  <form class="admin-form panel" method="POST" action="<?= url('admin/vouchers.php' . ($editing ? '?edit=' . (int)$editing['voucher_id'] : '')) ?>">
    <input type="hidden" name="action" value="save">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['voucher_id'] ?>"><?php endif; ?>
    <h3 class="full"><?= $editing ? 'Sửa voucher #' . (int)$editing['voucher_id'] : 'Thêm voucher mới' ?></h3>

    <label>Mã voucher *<input type="text" name="ma_voucher" required maxlength="50" style="text-transform:uppercase" value="<?= e($data['ma_voucher']) ?>"></label>
    <label>Loại
      <select name="loai">
        <?php foreach (LOAI_VOUCHER as $k => $label): ?>
          <option value="<?= $k ?>" <?= $data['loai'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Giá trị (đ hoặc %; bỏ qua nếu Freeship)<input type="number" name="gia_tri" min="0" step="1" value="<?= e($data['gia_tri'] === '' ? '' : (float)$data['gia_tri']) ?>"></label>
    <label>Giảm tối đa (đ, chỉ cho loại %)<input type="number" name="giam_toi_da" min="0" step="1" value="<?= e($data['giam_toi_da'] === '' || $data['giam_toi_da'] === null ? '' : (float)$data['giam_toi_da']) ?>"></label>
    <label>Đơn tối thiểu (đ)<input type="number" name="don_toi_thieu" min="0" step="1" value="<?= e($data['don_toi_thieu'] === '' ? 0 : (float)$data['don_toi_thieu']) ?>"></label>
    <label>Tổng số lượt dùng (trống = không giới hạn)<input type="number" name="so_luong" min="1" value="<?= e($data['so_luong']) ?>"></label>
    <label>Mỗi khách dùng tối đa (lần)<input type="number" name="gioi_han_moi_nguoi" min="1" value="<?= e($data['gioi_han_moi_nguoi']) ?>"></label>
    <label>Trạng thái
      <select name="trang_thai">
        <option value="HoatDong" <?= $data['trang_thai'] === 'HoatDong' ? 'selected' : '' ?>>Hoạt động</option>
        <option value="Tat" <?= $data['trang_thai'] === 'Tat' ? 'selected' : '' ?>>Tắt</option>
      </select>
    </label>
    <label>Bắt đầu<input type="datetime-local" name="ngay_bat_dau" value="<?= e(dt_local($data['ngay_bat_dau'])) ?>"></label>
    <label>Hết hạn<input type="datetime-local" name="ngay_het_han" value="<?= e(dt_local($data['ngay_het_han'])) ?>"></label>
    <label class="full">Mô tả<input type="text" name="mo_ta" maxlength="255" value="<?= e($data['mo_ta']) ?>"></label>

    <div class="full form-actions">
      <button class="btn-green" type="submit"><?= $editing ? 'Cập nhật' : 'Thêm voucher' ?></button>
      <?php if ($editing): ?><a class="btn-secondary" href="<?= url('admin/vouchers.php') ?>">Hủy sửa</a><?php endif; ?>
    </div>
  </form>

  <div class="table-responsive">
    <table class="simple-table">
      <thead><tr><th>Mã</th><th>Ưu đãi</th><th>Điều kiện</th><th>Đã dùng</th><th>Hiệu lực</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $v):
          $expired = $v['ngay_het_han'] && strtotime($v['ngay_het_han']) < time();
          $full = $v['so_luong'] !== null && (int)$v['da_dung'] >= (int)$v['so_luong'];
      ?>
        <tr>
          <td><strong><?= e($v['ma_voucher']) ?></strong><br><span class="tag-muted"><?= e($v['mo_ta']) ?></span></td>
          <td><?= e(LOAI_VOUCHER[$v['loai']] ?? '') ?> <strong><?= e(nhan_voucher($v)) ?></strong>
              <?= $v['loai'] === 'PhanTram' && $v['giam_toi_da'] !== null ? '<br><span class="tag-muted">tối đa ' . tien($v['giam_toi_da']) . '</span>' : '' ?></td>
          <td>Đơn từ <?= tien($v['don_toi_thieu']) ?><br><span class="tag-muted"><?= (int)$v['gioi_han_moi_nguoi'] ?> lần/khách</span></td>
          <td><?= (int)$v['da_dung'] ?><?= $v['so_luong'] !== null ? ' / ' . (int)$v['so_luong'] : '' ?></td>
          <td><?= $v['ngay_bat_dau'] ? ngay($v['ngay_bat_dau'], 'd/m/Y') : '—' ?> → <?= $v['ngay_het_han'] ? ngay($v['ngay_het_han'], 'd/m/Y') : '—' ?></td>
          <td>
            <?php if ($v['trang_thai'] === 'Tat'): ?><span class="out-of-stock">Tắt</span>
            <?php elseif ($expired): ?><span class="out-of-stock">Hết hạn</span>
            <?php elseif ($full): ?><span class="out-of-stock">Hết lượt</span>
            <?php else: ?><span class="badge badge-in-stock">Đang chạy</span><?php endif; ?>
          </td>
          <td>
            <a class="btn-secondary" style="padding:6px 10px;" href="<?= url('admin/vouchers.php?edit=' . (int)$v['voucher_id']) ?>">Sửa</a>
            <form class="inline-form" method="POST">
              <input type="hidden" name="id" value="<?= (int)$v['voucher_id'] ?>">
              <button class="btn-secondary" style="padding:6px 10px;" type="submit" name="action" value="toggle"><?= $v['trang_thai'] === 'HoatDong' ? 'Tắt' : 'Bật' ?></button>
              <button class="btn-danger" style="padding:6px 10px;" type="submit" name="action" value="delete" onclick="return confirm('Xóa voucher này?');">Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="7" class="empty-state">Chưa có voucher. Hãy chạy file sql/02_voucher_huy_don.sql.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php cuoi_admin();
