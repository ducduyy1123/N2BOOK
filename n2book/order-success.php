<?php
include("ham.php");
yeu_cau_dang_nhap();

$id = so_duong($_GET['id'] ?? null);
$order = $id ? $db->LayDonHang($id) : null;
// Chỉ chủ đơn mới được xem
if (!$order || (int)$order['nguoidung_id'] !== id_user()) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng. <a href="index.php">Về trang chủ</a>');
}
$items = ra_mang($db->ListChiTietDon($id));

dau_trang('Đặt hàng thành công', ['orderfinal.css', 'header_user.css']);
header_khach();
?>
<main class="container">
  <div class="card" style="margin-top:30px;">
    <div class="card-title">
      <i class="fa-solid fa-circle-check" style="color:#16a34a;"></i>
      <div><h2><?= $order['trangthai_donhang'] === 'DaHuy' ? 'Đơn hàng đã hủy' : 'Đặt hàng thành công!' ?></h2><p>Mã đơn hàng: <strong><?= e($order['ma_donhang']) ?></strong> · <?= ngay($order['ngay_tao']) ?></p></div>
    </div>
    <p><strong>Người nhận:</strong> <?= e($order['ten_khachhang']) ?> · <?= e($order['so_dien_thoai']) ?></p>
    <p><strong>Địa chỉ:</strong> <?= e($order['dia_chi_giao']) ?></p>
    <p><strong>Thanh toán:</strong> <?= e(PHUONGTHUC[$order['phuongthuc_thanhtoan']] ?? '') ?></p>
    <p><strong>Trạng thái:</strong> <?= e(TRANGTHAI_DON[$order['trangthai_donhang']] ?? '') ?></p>

    <div class="order-table" style="margin-top:14px;">
      <div class="table-header"><span class="product-column">Sản phẩm</span><span>Số lượng</span><span>Thành tiền</span></div>
      <?php foreach ($items as $it): ?>
        <div class="product-row">
          <div class="product"><div><h3><?= e($it['ten_sanpham']) ?></h3><p><?= tien($it['don_gia']) ?></p></div></div>
          <span class="quantity"><?= (int)$it['so_luong'] ?></span>
          <strong><?= tien($it['don_gia'] * $it['so_luong']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="order-total"><span>Phí vận chuyển</span><strong><?= $order['phi_vanchuyen'] > 0 ? tien($order['phi_vanchuyen']) : 'Miễn phí' ?></strong></div>
      <?php if ((float)$order['giam_gia'] > 0): ?>
        <div class="order-total"><span>Giảm giá<?= $order['ma_voucher'] ? ' (' . e($order['ma_voucher']) . ')' : '' ?></span><strong>−<?= tien($order['giam_gia']) ?></strong></div>
      <?php endif; ?>
      <div class="order-total"><span>Tổng thanh toán</span><strong><?= tien(khach_tra($order)) ?></strong></div>
    </div>

    <?php include ROOT_PATH . '/includes/order_actions.php'; ?>

    <p style="margin-top:18px;">
      <a class="btn-green" href="<?= url('profile.php#orders') ?>">Xem đơn hàng của tôi</a>
      <a class="btn-secondary" href="<?= url('products.php') ?>">Tiếp tục mua sắm</a>
    </p>
  </div>
</main>
<?php footer_khach();
cuoi_trang();
