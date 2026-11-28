<?php
// danh sách + tìm kiếm + xóa
include("../ham.php");
yeu_cau_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = so_duong($_POST['id'] ?? null);
    if (($_POST['action'] ?? '') === 'delete' && $id !== null) {
        $result = $db->XoaSanPham($id); //xóa sách có mã $id, lưu kết quả trả về vào biến $result
        if ($result === 'deleted') {
            flash('ok', 'Đã xóa sách.');
        } elseif ($result === 'has_orders') { // sách đã từng đặt
            flash('error', 'Sách này đã nằm trong đơn hàng nên không thể xóa (sẽ mất lịch sử đơn). Hãy sửa tồn kho về 0 để chuyển sang "Hết hàng".');
        } else {
            flash('error', 'Không tìm thấy sách.');
        }
    }
    chuyen('admin/products.php');
}

$q = trim((string)($_GET['q'] ?? ''));

// ---------- PHÂN TRANG ----------
$sp = 10;                                         // sản phẩm mỗi trang
$kq1 = $db->ListSanPham(array('keyword' => $q)); // truy vấn toàn bộ sp khớp từ khóa
$tsp = mysqli_num_rows($kq1);                   // tổng số dòng
$tst = ceil($tsp / $sp);                       // tổng số trang
if (isset($_GET['page'])) $page = (int)$_GET['page']; else $page = 1;   // lấy số trang hiện tại / isset:ktra trên URl
if ($page < 1) $page = 1; //chặn < 1
if ($tst > 0 && $page > $tst) $page = $tst; // chặn vượt quá trang cuối
$vitri = ($page - 1) * $sp;                 // vị trí bắt đầu lấy
$dc = ($q != '') ? '&q=' . urlencode($q) : ''; //điều_kiện ? giá_trị_đúng : giá_trị_sai
$items = ra_mang($db->ListSanPhamTheoViTri(array('keyword' => $q), $vitri, $sp));


dau_admin('Quản lý sản phẩm', 'products', ['CRUD.css']);
?>
<div class="crud-card">
  <div class="crud-header"><h1 class="page-title">Quản Lý Sản Phẩm</h1></div>

  <div class="crud-toolbar">
    <a class="btn-add" href="<?= url('admin/product-form.php') ?>" style="text-decoration:none;"><i class="fa-solid fa-plus"></i> Thêm sản phẩm</a>
    <form class="search-box" method="GET">
      <i class="fa-solid fa-magnifying-glass search-icon"></i>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Tìm tên sách, tác giả...">
    </form>
  </div>

  <div class="table-responsive"> <!--bảng danh sách sp-->
    <table class="crud-table">
      <thead>
        <tr>
          <th class="col-id">STT</th><th class="col-name">Tên sản phẩm</th><th>Danh mục</th>
          <th class="col-price">Giá</th><th class="col-qty">SL</th><th class="col-status">Trạng thái</th>
          <th class="col-action">Thao tác</th>
        </tr>
      </thead>
      <tbody>
      <?php $stt = $vitri + 1; foreach ($items as $s): ?>
        <tr>
          <td class="col-id"><?= $stt++ ?></td>
          <td class="col-name">
            <div class="product-name-wrap">
              <img class="book-thumb-img" src="<?= anh_sach($s['hinh_anh']) ?>" alt="">
              <span><?= e($s['ten_sanpham']) ?><br><span class="tag-muted"><?= e($s['tac_gia'] ?? '') ?></span></span>
            </div>
          </td>
          <td><?= e($s['ten_danhmuc'] ?? 'Chưa phân loại') ?></td>
          <td class="col-price"><?= tien($s['gia_ban']) ?></td>
          <td class="col-qty"><?= (int)$s['soluong_ton'] ?></td>
          <td class="col-status">
            <?php if ($s['trang_thai'] === 'ConHang'): ?><span class="badge badge-in-stock">Còn hàng</span>
            <?php else: ?><span class="badge badge-out-of-stock">Hết hàng</span><?php endif; ?>
          </td>
          <td class="col-action"> <!--sửa và xóa-->
            <a class="btn-action btn-edit" href="<?= url('admin/product-form.php?id=' . (int)$s['sanpham_id']) ?>" style="text-decoration:none;"><i class="fa-regular fa-pen-to-square"></i> Sửa</a>
            <form class="inline-form" method="POST" onsubmit="return confirm('Xác nhận xóa sách này?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$s['sanpham_id'] ?>">
              <button class="btn-action btn-delete" type="submit"><i class="fa-regular fa-trash-can"></i> Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="7" class="empty-state">Không có sản phẩm phù hợp.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="crud-pagination"><span class="pagination-info">Tổng cộng <?= $tsp ?> sản phẩm</span></div>
  <p align="center"><?php in_phan_trang($tst, $page, 'products.php', $dc); ?></p> <<!--algin căn chỉnh-->
</div>
<?php cuoi_admin();
