<?php
// Quản lý đơn hàng: danh sách, lọc theo trạng thái, xem chi tiết, đổi trạng thái
include("../ham.php");
yeu_cau_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = so_duong($_POST['id'] ?? null);
    if (($_POST['action'] ?? '') === 'refunded') {
        flash($id && $db->DanhDauDaHoanTien($id) ? 'ok' : 'error',
            $id ? 'Đã đánh dấu hoàn tiền cho đơn hàng.' : 'Đơn hàng không hợp lệ.');
        chuyen('admin/orders.php?id=' . (int)$id);
    }
    $status = (string)($_POST['trangthai'] ?? '');
    if ($id && $db->DoiTrangThaiDon($id, $status)) {
        flash('ok', 'Đã cập nhật trạng thái đơn hàng.' . ($status === 'DaHuy' ? ' Tồn kho và lượt voucher đã được hoàn lại.' : ''));
    } else {
        flash('error', 'Không thể đổi trạng thái (đơn đã hủy hoặc trạng thái không đổi).');
    }
    chuyen('admin/orders.php?id=' . (int)$id);
}

$detailId = so_duong($_GET['id'] ?? null);
$detail = $detailId ? $db->LayDonHang($detailId) : null;

dau_admin('Quản lý đơn hàng', 'orders', ['CRUD.css']);

if ($detail):
    $items = ra_mang($db->ListChiTietDon($detailId));
?>
<div class="crud-card">
  <div class="crud-header"><h1 class="page-title">Đơn hàng <?= e($detail['ma_donhang']) ?></h1></div>
  <p><a href="<?= url('admin/orders.php') ?>">← Danh sách đơn hàng</a></p>

  <div class="order-box">
    <p><strong>Khách:</strong> <?= e($detail['ten_khachhang']) ?> · <?= e($detail['so_dien_thoai']) ?></p>
    <p><strong>Địa chỉ giao:</strong> <?= e($detail['dia_chi_giao']) ?></p>
    <?php if ($detail['trangthai_donhang'] === 'DaHuy'): ?>
      <p><strong>Đã hủy:</strong> <?= ngay($detail['ngay_huy']) ?> · <?= e($detail['ly_do_huy']) ?></p>
    <?php endif; ?>
    <p><strong>Ngày tạo:</strong> <?= ngay($detail['ngay_tao']) ?> · <strong>Thanh toán:</strong> <?= e(PHUONGTHUC[$detail['phuongthuc_thanhtoan']] ?? '') ?></p>
    <table class="simple-table">
      <thead><tr><th>Sách</th><th class="num">Đơn giá</th><th class="num">SL</th><th class="num">Thành tiền</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['ten_sanpham']) ?></td>
          <td class="num"><?= tien($it['don_gia']) ?></td>
          <td class="num"><?= (int)$it['so_luong'] ?></td>
          <td class="num"><?= tien($it['don_gia'] * $it['so_luong']) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr><td colspan="3" class="num">Tiền hàng</td><td class="num"><?= tien($detail['tong_tien']) ?></td></tr>
      <tr><td colspan="3" class="num">Phí vận chuyển</td><td class="num"><?= tien($detail['phi_vanchuyen']) ?></td></tr>
      <tr><td colspan="3" class="num">Giảm giá<?= $detail['ma_voucher'] ? ' (mã ' . e($detail['ma_voucher']) . ')' : '' ?></td><td class="num">- <?= tien($detail['giam_gia']) ?></td></tr>
      <tr><td colspan="3" class="num"><strong>Khách phải trả</strong></td><td class="num"><strong><?= tien(khach_tra($detail)) ?></strong></td></tr>
      </tbody>
    </table>
  </div>

  <?php if ((int)$detail['hoan_tien'] === 1): ?>
    <div class="form-error">
      Khách đã thanh toán trước khi hủy: cần hoàn <strong><?= tien(khach_tra($detail)) ?></strong> cho khách
      (<?= e(PHUONGTHUC[$detail['phuongthuc_thanhtoan']] ?? '') ?>, SĐT <?= e($detail['so_dien_thoai']) ?>).
      <form class="inline-form" method="POST" action="<?= url('admin/orders.php') ?>" onsubmit="return confirm('Xác nhận đã hoàn tiền cho khách?');">
        <input type="hidden" name="id" value="<?= $detailId ?>">
        <input type="hidden" name="action" value="refunded">
        <button class="btn-green" type="submit">Đánh dấu đã hoàn tiền</button>
      </form>
    </div>
  <?php elseif ((int)$detail['hoan_tien'] === 2): ?>
    <p class="flash flash-ok">Đã hoàn tiền cho khách.</p>
  <?php endif; ?>

  <form class="toolbar-form" method="POST" action="<?= url('admin/orders.php') ?>">
    <input type="hidden" name="id" value="<?= $detailId ?>">
    <strong>Trạng thái:</strong>
    <select name="trangthai" <?= $detail['trangthai_donhang'] === 'DaHuy' ? 'disabled' : '' ?>>
      <?php foreach (TRANGTHAI_DON as $key => $label): ?>
        <option value="<?= $key ?>" <?= $detail['trangthai_donhang'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($detail['trangthai_donhang'] !== 'DaHuy'): ?>
      <button class="btn-green" type="submit" onclick="return this.form.trangthai.value !== 'DaHuy' || confirm('Hủy đơn sẽ hoàn lại tồn kho và không thể khôi phục. Tiếp tục?');">Cập nhật</button>
    <?php else: ?>
      <span class="tag-muted">Đơn đã hủy - không thể thay đổi.</span>
    <?php endif; ?>
  </form>
</div>
<?php
else:
    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    
// ---------- PHÂN TRANG (như bài thầy) ----------
$sp = 10;                                   // số dòng trên 1 trang
$kq1 = $db->ListDonHang($status, $q);                             // lấy tất cả để đếm
$tsp = mysqli_num_rows($kq1);               // tổng số dòng
$tst = ceil($tsp / $sp);                    // tổng số trang
if (isset($_GET['page'])) $page = (int)$_GET['page']; else $page = 1;   // trang hiện hành
if ($page < 1) $page = 1;
if ($tst > 0 && $page > $tst) $page = $tst;
$vitri = ($page - 1) * $sp;                 // vị trí bắt đầu lấy
$dc = '';
    if ($q != '') $dc .= '&q=' . urlencode($q);
    if ($status != '') $dc .= '&status=' . urlencode($status);
$orders = ra_mang($db->ListDonHangTheoViTri($status, $q, $vitri, $sp));

?>
<div class="crud-card">
  <div class="crud-header"><h1 class="page-title">Quản Lý Đơn Hàng</h1></div>
  <form class="toolbar-form" method="GET">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Mã đơn, tên, số điện thoại...">
    <select name="status" onchange="this.form.submit()">
      <option value="">Tất cả trạng thái</option>
      <?php foreach (TRANGTHAI_DON as $key => $label): ?>
        <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn-green" type="submit">Lọc</button>
  </form>

  <div class="table-responsive">
    <table class="simple-table">
      <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th class="num">Khách trả</th><th>Thanh toán</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><strong><?= e($o['ma_donhang']) ?></strong></td>
          <td><?= e($o['ten_khachhang']) ?><br><span class="tag-muted"><?= e($o['so_dien_thoai']) ?></span></td>
          <td><?= ngay($o['ngay_tao']) ?></td>
          <td class="num"><?= tien(khach_tra($o)) ?></td>
          <td><?= e(PHUONGTHUC[$o['phuongthuc_thanhtoan']] ?? '') ?></td>
          <td><span class="status-pill <?= CSS_TRANGTHAI[$o['trangthai_donhang']] ?? '' ?>"><?= e(TRANGTHAI_DON[$o['trangthai_donhang']] ?? '') ?></span><?= (int)$o['hoan_tien'] === 1 ? '<span class="refund-flag">CẦN HOÀN TIỀN</span>' : '' ?></td>
          <td><a href="<?= url('admin/orders.php?id=' . (int)$o['donhang_id']) ?>">Chi tiết</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?><tr><td colspan="7" class="empty-state">Không có đơn hàng.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <p align="center" style="margin-top:14px;"><?php in_phan_trang($tst, $page, 'orders.php', $dc); ?></p>
</div>
<?php endif;
cuoi_admin();
