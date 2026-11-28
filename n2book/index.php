<?php
include("ham.php");

$categories = ra_mang($db->ListDanhMuc());
$featured   = ra_mang($db->ListSachMoi(8));
$vouchers   = ra_mang($db->ListVoucherDangChay(4));

dau_trang('Nhà Sách Trực Tuyến', ['home.css', 'header_user.css']);
header_khach();
?>
  <!-- Menu danh mục: lấy động từ bảng danhmuc -->
  <nav class="main-nav">
    <div class="container">
      <ul>
        <li class="category-dropdown"><a href="<?= url('products.php') ?>">☰ DANH MỤC SẢN PHẨM</a></li>
        <li><a href="<?= url('index.php') ?>" class="active">Trang chủ</a></li>
        <?php foreach ($categories as $c): ?>
          <li><a href="<?= url('products.php?category=' . (int)$c['danhmuc_id']) ?>"><?= e($c['ten_danhmuc']) ?></a></li>
        <?php endforeach; ?>
        <li><a href="<?= url('products.php') ?>" class="highlight">🔥 TẤT CẢ SÁCH</a></li>
      </ul>
    </div>
  </nav>

  <section class="hero-section container">
    <div class="hero-main">
      <h2>HỘI SÁCH ONLINE N2BOOK 2026</h2>
      <p>MIỄN PHÍ VẬN CHUYỂN CHO ĐƠN TỪ <?= number_format(FREESHIP_FROM, 0, ',', '.') ?>Đ</p>
      <a href="<?= url('products.php') ?>" class="btn-primary">MUA NGAY</a>
    </div>
    <div class="hero-sub">
      <div class="sub-banner banner-1">
        <h3>SÁCH MỚI PHÁT HÀNH</h3>
        <p>Cập nhật liên tục mỗi ngày</p>
      </div>
      <div class="sub-banner banner-2">
        <h3>MIỄN PHÍ VẬN CHUYỂN</h3>
        <p>Áp dụng cho đơn từ <?= number_format(FREESHIP_FROM / 1000, 0) ?>K</p>
      </div>
    </div>
  </section>

  <?php if ($vouchers): ?>
  <section class="vouchers-section container">
    <?php foreach ($vouchers as $v): ?>
      <div class="voucher-card" title="<?= e($v['mo_ta']) ?>">MÃ: <strong><?= e($v['ma_voucher']) ?></strong> (<?= e(nhan_voucher($v)) ?>)</div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <section class="products-section container">
    <div class="section-header-red">
      <h2>🔥 SÁCH NỔI BẬT</h2>
    </div>
    <div class="product-grid">
      <?php if ($featured): ?>
        <?php foreach ($featured as $sp): ?>
          <article class="product-card">
            <div class="product-img">
              <a href="<?= url('product-detail.php?id=' . (int)$sp['sanpham_id']) ?>">
                <img src="<?= anh_sach($sp['hinh_anh']) ?>" alt="<?= e($sp['ten_sanpham']) ?>">
              </a>
            </div>
            <h3 class="product-name">
              <a href="<?= url('product-detail.php?id=' . (int)$sp['sanpham_id']) ?>" style="text-decoration:none;color:inherit;">
                <?= e($sp['ten_sanpham']) ?>
              </a>
            </h3>
            <p class="product-author"><?= e($sp['tac_gia'] ?? 'Đang cập nhật') ?></p>
            <p class="product-price"><?= tien($sp['gia_ban']) ?></p>

            <?php if ($sp['trang_thai'] === 'ConHang' && (int)$sp['soluong_ton'] > 0): ?>
              <form action="<?= url('cart-action.php') ?>" method="POST">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="sanpham_id" value="<?= (int)$sp['sanpham_id'] ?>">
                <input type="hidden" name="so_luong" value="1">
                <input type="hidden" name="redirect" value="index.php">
                <button type="submit" class="btn-add-cart">Thêm vào giỏ</button>
              </form>
            <?php else: ?>
              <p class="out-of-stock">Hết hàng</p>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <p>Hiện chưa có sản phẩm nào.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="about-section container">
    <h2>GIỚI THIỆU VỀ NHÀ SÁCH TRỰC TUYẾN N2BOOK.COM</h2>
    <p>N2BOOK.com là hệ thống nhà sách trực tuyến, cung cấp sách văn học, kinh tế, tâm lý kỹ năng cùng nhiều đầu sách khác.
      Cam kết mang đến trải nghiệm mua sắm tiện lợi, giao hàng nhanh chóng và bọc sách cẩn thận.</p>
  </section>
<?php footer_khach();
cuoi_trang();
