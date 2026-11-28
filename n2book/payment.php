<?php
// Hướng dẫn thanh toán online (chuyển khoản / ví điện tử) cho đơn vừa đặt
include("ham.php");
yeu_cau_dang_nhap();

$id = so_duong($_GET['id'] ?? $_POST['id'] ?? null);
$order = $id ? $db->LayDonHang($id) : null;
if (!$order || (int)$order['nguoidung_id'] !== id_user()) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng. <a href="index.php">Về trang chủ</a>');
}
// Đơn COD / đã thanh toán / đã hủy thì không cần trang này
if (!can_tt_online($order)) {
    chuyen('order-success.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (PAYMENT_DEMO) {
        $db->DanhDauDaThanhToan($id, id_user());
        flash('ok', 'Thanh toán thành công (chế độ demo).');
    } else {
        flash('ok', 'Đã ghi nhận. Shop sẽ đối chiếu tiền và xác nhận đơn của bạn sớm nhất.');
    }
    chuyen('order-success.php?id=' . $id);
}

$amount  = khach_tra($order);
$isBank  = $order['phuongthuc_thanhtoan'] === 'ChuyenKhoan';
$qrUrl   = 'https://img.vietqr.io/image/' . rawurlencode(BANK_CODE) . '-' . rawurlencode(BANK_ACCOUNT)
         . '-compact2.png?amount=' . (int)$amount . '&addInfo=' . rawurlencode($order['ma_donhang'])
         . '&accountName=' . rawurlencode(BANK_OWNER);

dau_trang('Thanh toán đơn hàng', ['orderfinal.css', 'header_user.css']);
header_khach();
?>
<main class="container">
  <div class="card" style="margin-top:30px;">
    <div class="card-title">
      <i class="fa-solid <?= $isBank ? 'fa-building-columns' : 'fa-wallet' ?>"></i>
      <div>
        <h2><?= $isBank ? 'Chuyển khoản ngân hàng' : 'Thanh toán bằng ví ' . e(EWALLET_NAME) ?></h2>
        <p>Đơn <strong><?= e($order['ma_donhang']) ?></strong> đã được tạo, vui lòng hoàn tất thanh toán.</p>
      </div>
    </div>

    <div class="pay-grid">
      <div class="pay-info">
        <?php if ($isBank): ?>
          <p><span>Ngân hàng</span><strong><?= e(BANK_NAME) ?></strong></p>
          <p><span>Số tài khoản</span><strong><?= e(BANK_ACCOUNT) ?></strong></p>
          <p><span>Chủ tài khoản</span><strong><?= e(BANK_OWNER) ?></strong></p>
        <?php else: ?>
          <p><span>Ví</span><strong><?= e(EWALLET_NAME) ?></strong></p>
          <p><span>Số ví</span><strong><?= e(EWALLET_NUMBER) ?></strong></p>
          <p><span>Tên ví</span><strong><?= e(EWALLET_OWNER) ?></strong></p>
        <?php endif; ?>
        <p><span>Số tiền</span><strong class="pay-amount"><?= tien($amount) ?></strong></p>
        <p><span>Nội dung</span><strong><?= e($order['ma_donhang']) ?></strong></p>
        <small>Vui lòng nhập ĐÚNG nội dung chuyển khoản để shop đối chiếu đơn nhanh nhất.</small>
      </div>
      <?php if ($isBank): ?>
        <div class="pay-qr">
          <img src="<?= e($qrUrl) ?>" alt="Mã QR chuyển khoản" width="220">
          <small>Quét mã bằng app ngân hàng (cần có Internet)</small>
        </div>
      <?php endif; ?>
    </div>

    <?php if (PAYMENT_DEMO): ?>
      <p class="tag-muted">Chế độ DEMO: bấm nút bên dưới để giả lập thanh toán thành công.</p>
    <?php endif; ?>

    <form method="POST" action="<?= url('payment.php') ?>" style="margin-top:14px;">
      <input type="hidden" name="id" value="<?= $id ?>">
      <button class="btn-green" type="submit"><i class="fa-solid fa-check"></i> Tôi đã thanh toán</button>
      <a class="btn-secondary" href="<?= url('profile.php#orders') ?>">Thanh toán sau</a>
    </form>
  </div>
</main>
<?php footer_khach();
cuoi_trang();
