<?php
include("ham.php");
yeu_cau_dang_nhap();

$items    = ra_mang($db->ListGioHang(id_user())); //2 table gio hang va chi tiet gio hang
$subtotal = tam_tinh($items);
$shipping = phi_ship($subtotal);

dau_trang('Giỏ hàng', ['cart.css', 'header_user.css']);
header_khach();
?>
<!--thanh điều hướng-->
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
  <div class="container">
    <a href="<?= url('index.php') ?>"><i class="fa-solid fa-house"></i> Trang chủ</a>
    <span class="separator">&gt;</span> <!--&gt là '>'-->
    <span class="current">Giỏ hàng của bạn</span>
  </div>
</nav>

<main class="cart-page container">
  <h1 class="page-title"><i class="fa-solid fa-cart-shopping"></i> Giỏ Hàng Chi Tiết</h1>

  <div class="cart-layout">
    <section class="cart-left">
      <table class="cart-table">
        <thead>
          <tr>
            <th class="col-product">Sản phẩm</th>
            <th class="col-price">Đơn giá</th>
            <th class="col-quantity">Số lượng</th>
            <th class="col-total">Thành tiền</th>
            <th class="col-action"></th>
          </tr>
        </thead>
        <tbody>
         
        <?php if ($items): ?>
          <?php foreach ($items as $sp): ?> //gán vào $sp
            <tr>
              <td class="col-product">
                <div class="product-info">
                  <img src="<?= anh_sach($sp['hinh_anh']) ?>" alt="" style="width:56px;height:76px;object-fit:cover;border-radius:6px;">
                  <div class="product-details">
                    <h3 class="product-title">
                      <a href="<?= url('product-detail.php?id=' . (int)$sp['sanpham_id']) ?>" style="color:inherit;text-decoration:none;"><?= e($sp['ten_sanpham']) ?></a>
                    </h3>
                    <span class="product-author">Tác giả: <?= e($sp['tac_gia'] ?? 'Đang cập nhật') ?></span>
                    <?php if ((int)$sp['so_luong'] > (int)$sp['soluong_ton']): ?> //ktra tồn kho
                      <br><small class="out-of-stock">Chỉ còn <?= (int)$sp['soluong_ton'] ?> cuốn</small>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td class="col-price"><?= tien($sp['gia_ban']) ?></td>
              <td class="col-quantity"> 
                <form class="qty-form" action="<?= url('cart-action.php') ?>" method="POST">
                  <input type="hidden" name="item_id" value="<?= (int)$sp['chitiet_giohang_id'] ?>">
                  <button class="qty-btn" type="submit" name="action" value="dec" aria-label="Giảm">−</button>
                  <input type="number" value="<?= (int)$sp['so_luong'] ?>" min="1" readonly>
                  <button class="qty-btn" type="submit" name="action" value="inc" aria-label="Tăng">+</button>
                </form>
              </td>
              <td class="col-total"><?= tien($sp['gia_ban'] * $sp['so_luong']) ?></td>
              <td class="col-action">
                <form action="<?= url('cart-action.php') ?>" method="POST" 
                      onsubmit="return confirm('Xóa sản phẩm này khỏi giỏ?');">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="item_id" value="<?= (int)$sp['chitiet_giohang_id'] ?>">
                  <button type="submit" class="btn-remove" title="Xóa" aria-label="Xóa sản phẩm"><i class="fa-regular fa-trash-can"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="5" class="empty-state">Giỏ hàng của bạn đang trống!</td></tr>
        <?php endif; ?>
        </tbody>
      </table>

      <div class="cart-actions-left">
        <a href="<?= url('products.php') ?>" class="btn-continue"><i class="fa-solid fa-arrow-left"></i> Tiếp tục mua hàng</a>
      </div>
    </section>

    <aside class="cart-right">
      <div class="summary-card">
        <h2 class="summary-title">Tóm Tắt Đơn Hàng</h2>
        <div class="summary-row"><span>Tạm tính</span><span class="amount"><?= tien($subtotal) ?></span></div>
        <div class="summary-row">
          <span>Phí vận chuyển</span>
          <!--Nếu giỏ hàng trống (tiền hàng bằng 0), tiền ship hiển thị là 0 đ hoặc bằng mức freeship-->
          <span class="amount"><?= $subtotal <= 0 ? '0 đ' : ($shipping == 0 ? 'Miễn phí' : tien($shipping)) ?></span>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-row total-row"><span>Tổng tiền</span><span class="total-amount"><?= tien($subtotal + $shipping) ?></span></div>

        <?php if ($items): ?> <!--nếu có sp-->
          <a class="btn-checkout" href="<?= url('checkout.php') ?>" style="display:block;text-align:center;text-decoration:none;">Thanh toán <i class="fa-solid fa-arrow-right"></i></a>
        <?php else: ?>
          <button class="btn-checkout" type="button" disabled>Thanh toán <i class="fa-solid fa-arrow-right"></i></button>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</main>
<?php footer_khach();
cuoi_trang();
