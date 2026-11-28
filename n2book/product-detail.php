<?php
// Chi tiết sách + đánh giá + nút thêm giỏ (thay cho chi-tiet.php / detail.php)
include("ham.php");

$id = so_duong($_GET['id'] ?? $_POST['id'] ?? null);
if ($id === null) {
    http_response_code(400);
    exit('Mã sách không hợp lệ. <a href="products.php">Quay lại danh sách</a>.');
}
$book = $db->LaySanPham($id);
if (!$book) {
    http_response_code(404);
    exit('Không tìm thấy sách này. <a href="products.php">Quay lại danh sách</a>.');
}

// Gửi đánh giá (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    yeu_cau_dang_nhap();
    $stars   = filter_var($_POST['so_sao'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    $content = trim((string)($_POST['noi_dung'] ?? ''));
    if ($stars === false || $stars === null) {
        flash('error', 'Vui lòng chọn số sao từ 1 đến 5.');
    } else {
        $db->LuuDanhGia(id_user(), $id, $stars, mb_substr($content, 0, 1000));
        flash('ok', 'Cảm ơn bạn đã đánh giá!');
    }
    chuyen('product-detail.php?id=' . $id . '#reviews');
}

$reviews = ra_mang($db->ListDanhGia($id));
$summary = $db->TongKetDanhGia($id);
$related = ra_mang($db->ListSachCungDanhMuc($id, $book['danhmuc_id'] ? (int)$book['danhmuc_id'] : null));
$inStock = $book['trang_thai'] === 'ConHang' && (int)$book['soluong_ton'] > 0;

dau_trang($book['ten_sanpham'], ['style.css', 'danh-sach.css', 'chi-tiet.css', 'header_user.css']);
header_khach();
?>
<main class="container">
  <div class="product-detail-card">
    <div class="detail-image-box">
      <img src="<?= anh_sach($book['hinh_anh']) ?>" class="detail-image" alt="<?= e($book['ten_sanpham']) ?>">
    </div>
    <div class="detail-content">
      <span class="detail-category-badge"><?= e($book['ten_danhmuc'] ?? 'Chưa phân loại') ?></span>
      <h1 class="detail-title"><?= e($book['ten_sanpham']) ?></h1>
      <p>
        <span class="stars"><?= str_repeat('★', (int)round($summary['avg'])) . str_repeat('☆', 5 - (int)round($summary['avg'])) ?></span>
        <small><?= $summary['avg'] ?>/5 (<?= $summary['total'] ?> đánh giá)</small>
      </p>
      <p class="detail-price"><?= tien($book['gia_ban']) ?></p>
      <p class="detail-stock">Tồn kho: <strong><?= (int)$book['soluong_ton'] ?> cuốn</strong></p>

      <ul class="detail-meta">
        <?php if ($book['tac_gia']): ?><li><strong>Tác giả:</strong> <?= e($book['tac_gia']) ?></li><?php endif; ?>
        <?php if ($book['nha_xuat_ban']): ?><li><strong>Nhà xuất bản:</strong> <?= e($book['nha_xuat_ban']) ?></li><?php endif; ?>
        <?php if ($book['nam_xuat_ban']): ?><li><strong>Năm xuất bản:</strong> <?= (int)$book['nam_xuat_ban'] ?></li><?php endif; ?>
        <?php if ($book['so_trang']): ?><li><strong>Số trang:</strong> <?= (int)$book['so_trang'] ?></li><?php endif; ?>
        <?php if ($book['ngon_ngu']): ?><li><strong>Ngôn ngữ:</strong> <?= e($book['ngon_ngu']) ?></li><?php endif; ?>
        <?php if ($book['dinh_dang']): ?><li><strong>Định dạng:</strong> <?= $book['dinh_dang'] === 'BiaCung' ? 'Bìa cứng' : 'Bìa mềm' ?></li><?php endif; ?>
        <?php if ($book['trong_luong']): ?><li><strong>Trọng lượng:</strong> <?= (int)$book['trong_luong'] ?> g</li><?php endif; ?>
      </ul>

      <div class="detail-desc-box">
        <?= nl2br(e($book['mo_ta_chi_tiet'] ?: ($book['mo_ta_ngan'] ?: 'Đang cập nhật mô tả sách.'))) ?>
      </div>

      <form class="add-to-cart-form" action="<?= url('cart-action.php') ?>" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="sanpham_id" value="<?= $id ?>">
        <input type="hidden" name="redirect" value="cart.php">
        <label for="so-luong" style="font-weight:600;">Số lượng:</label>
        <input id="so-luong" name="so_luong" type="number" value="1" min="1" max="<?= max(1, (int)$book['soluong_ton']) ?>" class="quantity-input" <?= $inStock ? '' : 'disabled' ?>>
        <button type="submit" class="btn-add-cart" <?= $inStock ? '' : 'disabled' ?>><?= $inStock ? 'Thêm Vào Giỏ Hàng' : 'Hết hàng' ?></button>
      </form>
      <p style="margin-top:12px;"><a href="<?= url('products.php') ?>">← Quay lại danh mục sách</a></p>
    </div>
  </div>

  <section class="review-section" id="reviews">
    <h2 class="page-title">Đánh giá của khách hàng</h2>
    <?php foreach ($reviews as $r): ?>
      <div class="review-card">
        <strong><?= e($r['ho_ten']) ?></strong>
        <span class="stars"><?= str_repeat('★', (int)$r['so_sao']) . str_repeat('☆', 5 - (int)$r['so_sao']) ?></span>
        <small><?= ngay($r['ngay_danhgia']) ?></small>
        <p><?= nl2br(e($r['noi_dung'])) ?></p>
      </div>
    <?php endforeach; ?>
    <?php if (!$reviews): ?><p class="empty-state">Chưa có đánh giá nào cho cuốn sách này.</p><?php endif; ?>

    <?php if (da_dang_nhap()): ?>
      <form class="review-form" method="POST" action="<?= url('product-detail.php?id=' . $id) ?>">
        <strong>Viết đánh giá của bạn</strong>
        <label>Số sao
          <select name="so_sao" required>
            <option value="">-- Chọn --</option>
            <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> sao</option><?php endfor; ?>
          </select>
        </label>
        <label>Nội dung
          <textarea name="noi_dung" rows="3" maxlength="1000" placeholder="Chia sẻ cảm nhận của bạn..."></textarea>
        </label>
        <button class="btn-green" type="submit">Gửi đánh giá</button>
      </form>
    <?php else: ?>
      <p><a href="<?= url('login.php?next=' . rawurlencode('product-detail.php?id=' . $id)) ?>">Đăng nhập</a> để viết đánh giá.</p>
    <?php endif; ?>
  </section>

  <?php if ($related): ?>
    <h2 class="page-title">Sách cùng danh mục</h2>
    <div class="product-grid">
      <?php foreach ($related as $row): ?>
        <div class="product-card">
          <div>
            <img src="<?= anh_sach($row['hinh_anh']) ?>" class="product-image" alt="<?= e($row['ten_sanpham']) ?>">
            <h3 class="product-title"><?= e($row['ten_sanpham']) ?></h3>
            <p class="product-price"><?= tien($row['gia_ban']) ?></p>
          </div>
          <a href="<?= url('product-detail.php?id=' . (int)$row['sanpham_id']) ?>" class="btn-view-detail">Xem Chi Tiết</a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php footer_khach();
cuoi_trang();
