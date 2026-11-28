<?php
// Thanh toán: giỏ hàng thật + voucher + thông tin nhận hàng -> tạo đơn trong DB
include("ham.php");
yeu_cau_dang_nhap();

$userId = id_user();
$items = ra_mang($db->ListGioHang($userId));
if (!$items) {
    flash('error', 'Giỏ hàng đang trống.');
    chuyen('cart.php');
}
$user = $db->LayNguoiDung($userId);

$subtotal = tam_tinh($items);
$shipping = phi_ship($subtotal);

$form = [
    'ten'        => $user['ho_ten'] ?? '',
    'sdt'        => $user['so_dien_thoai'] ?? '',
    'diachi'     => $user['dia_chi'] ?? '',
    'phuongthuc' => 'COD',
];
$error = '';
$voucherError = '';
$voucherInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['ten']        = trim((string)($_POST['ten'] ?? ''));
    $form['sdt']        = trim((string)($_POST['sdt'] ?? ''));
    $form['diachi']     = trim((string)($_POST['diachi'] ?? ''));
    $form['phuongthuc'] = (string)($_POST['payment'] ?? 'COD');
    $voucherInput       = trim((string)($_POST['voucher_code'] ?? ''));
    $action             = (string)($_POST['action'] ?? 'place');

    if ($action === 'apply_voucher') {
        $res = $db->KiemTraVoucher($voucherInput, $userId, $subtotal, $shipping);
        if ($res['ok']) {
            $_SESSION['voucher_code'] = chuan_ma($voucherInput);
            $voucherInput = '';
        } else {
            $voucherError = $res['msg'];
        }
    } elseif ($action === 'remove_voucher') {
        unset($_SESSION['voucher_code']);
    } else {
        // Đặt hàng
        if ($form['ten'] === '' || $form['diachi'] === '') {
            $error = 'Vui lòng nhập họ tên và địa chỉ nhận hàng.';
        } elseif (!preg_match('/^0\d{9,10}$/', $form['sdt'])) {
            $error = 'Số điện thoại không hợp lệ (bắt đầu bằng 0, gồm 10-11 số).';
        } elseif (!isset(PHUONGTHUC[$form['phuongthuc']])) {
            $error = 'Phương thức thanh toán không hợp lệ.';
        } else {
            try {
                $orderId = $db->DatHang($userId, $form, $items, ($_SESSION['voucher_code'] ?? null));
                unset($_SESSION['voucher_code']);
                // COD: xong luôn. Chuyển khoản / ví: sang trang hướng dẫn thanh toán.
                chuyen($form['phuongthuc'] === 'COD'
                    ? 'order-success.php?id=' . $orderId
                    : 'payment.php?id=' . $orderId);
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        }
    }
}

// Voucher đang áp dụng (kiểm tra lại mỗi lần hiển thị vì giỏ có thể đã đổi)
$discount = 0;
$appliedCode = ($_SESSION['voucher_code'] ?? null);
if ($appliedCode) {
    $res = $db->KiemTraVoucher($appliedCode, $userId, $subtotal, $shipping);
    if ($res['ok']) {
        $discount = $res['discount'];
    } else {
        unset($_SESSION['voucher_code']);
        $appliedCode = null;
        $voucherError = $voucherError ?: $res['msg'];
    }
}
$total = max(0, $subtotal + $shipping - $discount);

dau_trang('Thanh toán', ['orderfinal.css', 'header_user.css']);
header_khach();
?>
<main class="container">
  <div class="breadcrumb">
    <i class="fa-solid fa-house"></i> <a href="<?= url('index.php') ?>">Trang chủ</a>
    <i class="fa-solid fa-chevron-right"></i> <a href="<?= url('cart.php') ?>">Giỏ hàng</a>
    <i class="fa-solid fa-chevron-right"></i> <strong>Thanh toán</strong>
  </div>

  <div class="page-title">
    <i class="fa-solid fa-credit-card"></i>
    <div><h1>Thanh toán đơn hàng</h1><p>Kiểm tra thông tin và xác nhận thanh toán</p></div>
  </div>

  <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" action="<?= url('checkout.php') ?>">
    <!-- nút mặc định khi nhấn Enter: đặt hàng -->
    <button type="submit" name="action" value="place" hidden aria-hidden="true" tabindex="-1"></button>

    <div class="checkout-layout">
      <section class="left-content">
        <div class="card">
          <div class="card-title">
            <i class="fa-solid fa-file-invoice"></i>
            <div><h2>Thông tin đơn hàng</h2><p>Danh sách sản phẩm trong đơn hàng</p></div>
          </div>
          <div class="order-table">
            <div class="table-header">
              <span class="product-column">Sản phẩm</span><span>Số lượng</span><span>Đơn giá</span>
            </div>
            <?php foreach ($items as $it): ?>
              <div class="product-row">
                <div class="product">
                  <img src="<?= anh_sach($it['hinh_anh']) ?>" alt="" style="width:48px;height:66px;object-fit:cover;border-radius:6px;">
                  <div>
                    <h3><?= e($it['ten_sanpham']) ?></h3>
                    <p><?= e($it['tac_gia'] ?? '') ?></p>
                  </div>
                </div>
                <span class="quantity"><?= (int)$it['so_luong'] ?></span>
                <strong><?= tien($it['gia_ban'] * $it['so_luong']) ?></strong>
              </div>
            <?php endforeach; ?>
            <div class="order-total"><span>Tạm tính</span><strong><?= tien($subtotal) ?></strong></div>
          </div>
        </div>

        <div class="card">
          <div class="card-title">
            <i class="fa-solid fa-user"></i>
            <div><h2>Thông tin khách hàng</h2><p>Nhập thông tin nhận hàng</p></div>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label for="ten">Họ tên</label>
              <input id="ten" type="text" name="ten" required value="<?= e($form['ten']) ?>" placeholder="Nhập họ và tên">
            </div>
            <div class="form-group">
              <label for="sdt">Số điện thoại</label>
              <input id="sdt" type="text" name="sdt" required value="<?= e($form['sdt']) ?>" placeholder="Nhập số điện thoại">
            </div>
            <div class="form-group full">
              <label for="diachi">Địa chỉ</label>
              <input id="diachi" type="text" name="diachi" required value="<?= e($form['diachi']) ?>" placeholder="Nhập địa chỉ nhận hàng">
            </div>
          </div>
        </div>
      </section>

      <aside class="right-content">
        <div class="card payment-card">
          <div class="card-title">
            <i class="fa-solid fa-ticket"></i>
            <div><h2>Mã giảm giá</h2><p>Nhập voucher nếu có</p></div>
          </div>

          <?php if ($appliedCode): ?>
            <div class="voucher-applied">
              <span><i class="fa-solid fa-circle-check"></i> Đã áp dụng <strong><?= e($appliedCode) ?></strong> (−<?= tien($discount) ?>)</span>
              <button class="link-button voucher-remove" type="submit" name="action" value="remove_voucher">Bỏ mã</button>
            </div>
          <?php else: ?>
            <div class="voucher-row">
              <input id="voucher_code" type="text" name="voucher_code" value="<?= e($voucherInput) ?>" placeholder="VD: N2BOOK10K" autocomplete="off">
              <button class="voucher-apply" type="submit" name="action" value="apply_voucher">Áp dụng</button>
            </div>
          <?php endif; ?>
          <?php if ($voucherError): ?><p class="voucher-error"><?= e($voucherError) ?></p><?php endif; ?>
        </div>

        <div class="card payment-card">
          <div class="card-title">
            <i class="fa-solid fa-wallet"></i>
            <div><h2>Phương thức thanh toán</h2><p>Chọn phương thức thanh toán</p></div>
          </div>

          <?php
          $methods = array(
              'COD'         => array('fa-money-bill-wave',  'COD',      'Thanh toán khi nhận hàng'),
              'ChuyenKhoan' => array('fa-building-columns', 'Banking',  'Chuyển khoản ngân hàng'),
              'ViDienTu'    => array('fa-wallet',           'E-Wallet', 'Ví điện tử'),
          );
          foreach ($methods as $val => $m): list($icon, $name, $desc) = $m; ?>
            <label class="payment-option">
              <input type="radio" name="payment" value="<?= $val ?>" <?= $form['phuongthuc'] === $val ? 'checked' : '' ?>>
              <div class="payment-icon"><i class="fa-solid <?= $icon ?>"></i></div>
              <div class="payment-info"><strong><?= $name ?></strong><span><?= $desc ?></span></div>
            </label>
          <?php endforeach; ?>

          <div class="summary">
            <div class="summary-row"><span>Tạm tính</span><strong><?= tien($subtotal) ?></strong></div>
            <div class="summary-row"><span>Phí vận chuyển</span><strong class="free"><?= $shipping == 0 ? 'Miễn phí' : tien($shipping) ?></strong></div>
            <?php if ($discount > 0): ?>
              <div class="summary-row"><span>Giảm giá (<?= e($appliedCode) ?>)</span><strong class="free">−<?= tien($discount) ?></strong></div>
            <?php endif; ?>
            <div class="summary-line"></div>
            <div class="summary-total"><span>Tổng tiền</span><strong><?= tien($total) ?></strong></div>
          </div>

          <button class="confirm-button" type="submit" name="action" value="place"><i class="fa-solid fa-check"></i> Xác nhận đặt hàng</button>
        </div>
      </aside>
    </div>
  </form>
</main>
<script>
// Nhấn Enter trong ô voucher = bấm "Áp dụng" (thay vì đặt hàng)
var vc = document.getElementById('voucher_code');
if (vc) {
  vc.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); document.querySelector('.voucher-apply').click(); }
  });
}
</script>
<?php footer_khach();
cuoi_trang();
