<?php
// Gộp "danh-sach.php" + "tim-kiem.php": danh sách sách theo danh mục, từ khóa, khoảng giá
include("ham.php");

$q    = trim((string)($_GET['q'] ?? ''));
$cat  = so_duong($_GET['category'] ?? null);
$min  = (isset($_GET['min']) && $_GET['min'] !== '' && ctype_digit((string)$_GET['min'])) ? (int)$_GET['min'] : null;
$max  = (isset($_GET['max']) && $_GET['max'] !== '' && ctype_digit((string)$_GET['max'])) ? (int)$_GET['max'] : null;

$loc = array('keyword' => $q, 'category' => $cat, 'min' => $min, 'max' => $max);
$categories = ra_mang($db->ListDanhMuc());

// ---------- PHÂN TRANG ----------
// Số sản phẩm trên 1 trang do bạn quy định
$sp = 10;

// Tính tổng sản phẩm:
$kq1 = $db->ListSanPham($loc);
$tsp = mysqli_num_rows($kq1);

// Tính tổng số trang: (ceil: hàm làm tròn lên)
$tst = ceil($tsp / $sp);

// Tính page hiện hành:
if (isset($_GET['page'])) $page = (int)$_GET['page']; else $page = 1;
if ($page < 1) $page = 1;
if ($tst > 0 && $page > $tst) $page = $tst;

// Tính vị trí lấy sản phẩm:
$vitri = ($page - 1) * $sp;

// Phần địa chỉ (?q=...&category=...) giữ lại khi bấm sang trang khác
$dc = '';
if ($q != '') $dc .= '&q=' . urlencode($q);
if ($cat !== null) $dc .= '&category=' . $cat;
if ($min !== null) $dc .= '&min=' . $min;
if ($max !== null) $dc .= '&max=' . $max;

$title = $q !== '' ? 'Kết quả tìm kiếm cho: "' . $q . '"' : 'DANH MỤC SÁCH N2BOOK';
dau_trang('Danh sách sách', ['style.css', 'danh-sach.css', 'tim-kiem.css', 'header_user.css']);
header_khach();
?>
<main class="container" style="padding-top:25px;">
  <h2 class="page-title"><?= e($title) ?></h2>

  <div class="category-filter-bar">
    <a href="<?= url('products.php') ?>" class="category-tab <?= $cat === null ? 'active' : '' ?>">Tất cả</a>
    <?php foreach ($categories as $c): ?>
      <a href="<?= url('products.php?category=' . (int)$c['danhmuc_id']) ?>"
         class="category-tab <?= $cat === (int)$c['danhmuc_id'] ? 'active' : '' ?>"><?= e($c['ten_danhmuc']) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="search-layout">
    <aside class="search-sidebar">
      <h3 class="sidebar-title">Bộ Lọc Tìm Kiếm</h3>
      <form action="<?= url('products.php') ?>" method="GET">
        <div class="filter-group">
          <label for="q" class="filter-label">Từ khóa:</label>
          <input id="q" type="text" name="q" class="filter-input" value="<?= e($q) ?>" placeholder="Tên sách, tác giả">
        </div>
        <div class="filter-group">
          <label for="category" class="filter-label">Danh mục:</label>
          <select id="category" name="category" class="filter-select">
            <option value="">-- Tất cả --</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['danhmuc_id'] ?>" <?= $cat === (int)$c['danhmuc_id'] ? 'selected' : '' ?>><?= e($c['ten_danhmuc']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label class="filter-label">Khoảng giá (VNĐ):</label>
          <div class="filter-input-row">
            <input type="number" name="min" min="0" placeholder="Từ" class="filter-input" value="<?= e($min) ?>">
            <input type="number" name="max" min="0" placeholder="Đến" class="filter-input" value="<?= e($max) ?>">
          </div>
        </div>
        <button type="submit" class="btn-apply-filter">Áp dụng lọc</button>
      </form>
    </aside>

    <section class="search-main">
      <p class="search-meta-info">Tìm thấy <strong><?= $tsp ?></strong> sản phẩm phù hợp.</p>
      <div class="product-grid">
        <?php
        // Lấy sản phẩm theo vị trí: truyền vào vị trí và số lượng sản phẩm trong 1 trang
        $kq2 = $db->ListSanPhamTheoViTri($loc, $vitri, $sp);
        while ($row = $kq2->fetch_assoc())
        {
        ?>
          <div class="product-card">
            <div>
              <a href="<?= url('product-detail.php?id=' . (int)$row['sanpham_id']) ?>">
                <img src="<?= anh_sach($row['hinh_anh']) ?>" class="product-image" alt="<?= e($row['ten_sanpham']) ?>">
              </a>
              <span class="product-category-tag"><?= e($row['ten_danhmuc'] ?? 'Chưa phân loại') ?></span>
              <h3 class="product-title"><?= e($row['ten_sanpham']) ?></h3>
              <p class="product-price"><?= tien($row['gia_ban']) ?></p>
              <?php if ($row['trang_thai'] !== 'ConHang'): ?><p class="out-of-stock">Hết hàng</p><?php endif; ?>
            </div>
            <a href="<?= url('product-detail.php?id=' . (int)$row['sanpham_id']) ?>" class="btn-view-detail">Xem Chi Tiết</a>
          </div>
        <?php
        }
        ?>
      </div>
      <?php if ($tsp == 0): ?><p class="empty-state">Không tìm thấy sách phù hợp.</p><?php endif; ?>

      <p align="center" class="phan-trang">Trang: <?php
        for ($i = 1; $i <= $tst; $i++)
        {
            if ($i == $page)
                echo "<span style='font-size:20px;color:red; font-weight:bold;'>" . $i . "</span> &nbsp;";
            else
                echo "<a href='products.php?page=$i$dc'>$i</a> &nbsp;";
        }
      ?></p>
    </section>
  </div>
</main>
<?php footer_khach();
cuoi_trang();
