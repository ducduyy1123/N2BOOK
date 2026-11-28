<?php
// Thêm / sửa sách: product-form.php (thêm)  |  product-form.php?id=3 (sửa)
include("../ham.php");
yeu_cau_admin();
$categories = ra_mang($db->ListDanhMuc());
$id = so_duong($_GET['id'] ?? $_POST['id'] ?? null);
$book = $id ? $db->LaySanPham($id) : null;
if ($id && !$book) { //truyền id mà kh thấy 
    flash('error', 'Không tìm thấy sách cần sửa.');
    chuyen('admin/products.php');
}

$fields = ['ten_sanpham', 'danhmuc_id', 'gia_ban', 'soluong_ton', 'mo_ta_ngan', 'hinh_anh', 'tac_gia', 'nha_xuat_ban',
           'nam_xuat_ban', 'so_trang', 'ngon_ngu', 'trong_luong', 'dinh_dang', 'mo_ta_chi_tiet'];
$data = [];
foreach ($fields as $f) {
    $data[$f] = $book[$f] ?? ''; //đang sửa lấy gtri đó
}
if ($book) {
    $data['gia_ban'] = (int)$book['gia_ban']; // đổi về số nguyên
} else {
    $data['ngon_ngu'] = 'Tiếng Việt';
    $data['dinh_dang'] = 'BiaMem';
    $data['soluong_ton'] = 0;
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $f) {
        $data[$f] = trim((string)($_POST[$f] ?? ''));
    }
    //kiểm tra gia_ban và soluong_ton có phải là số nguyên không âm
    $gia   = filter_var($data['gia_ban'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $stock = filter_var($data['soluong_ton'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    if ($data['ten_sanpham'] === '') {
        $error = 'Vui lòng nhập tên sách.';
    } elseif ($gia === false) {
        $error = 'Giá bán phải là số nguyên không âm.';
    } elseif ($stock === false) {
        $error = 'Số lượng tồn phải là số nguyên không âm.';
    } else {
        try {
            $uploaded = tai_anh($_FILES['anh_upload'] ?? []); 
            if ($uploaded !== null) {
                $data['hinh_anh'] = $uploaded;
            }
            $data['gia_ban'] = $gia;
            $data['soluong_ton'] = $stock;
            foreach (['nam_xuat_ban', 'so_trang', 'trong_luong'] as $f) {
                $data[$f] = $data[$f] === '' ? null : (int)$data[$f];
            }
            if ($id) {
                $db->SuaSanPham($id, $data);
                flash('ok', 'Đã cập nhật sách.');
            } else {
                $db->ThemSanPham($data);
                flash('ok', 'Đã thêm sách mới.');
            }
            chuyen('admin/products.php');
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

dau_admin($id ? 'Sửa sách' : 'Thêm sách', 'products', ['CRUD.css']);
?>
<div class="crud-card">
  <div class="crud-header"><h1 class="page-title"><?= $id ? 'Sửa sách #' . $id : 'Thêm sách mới' ?></h1></div>
  <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

  <form class="admin-form" method="POST" enctype="multipart/form-data" action="<?= url('admin/product-form.php' . ($id ? '?id=' . $id : '')) ?>">
    <?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

    <label class="full">Tên sách *<input type="text" name="ten_sanpham" required maxlength="255" value="<?= e($data['ten_sanpham']) ?>"></label>
    <label>Danh mục
      <select name="danhmuc_id">
        <option value="">-- Chưa phân loại --</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['danhmuc_id'] ?>" <?= (string)$data['danhmuc_id'] === (string)$c['danhmuc_id'] ? 'selected' : '' ?>><?= e($c['ten_danhmuc']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Tác giả<input type="text" name="tac_gia" maxlength="255" value="<?= e($data['tac_gia']) ?>"></label>
    <label>Giá bán (đ) *<input type="number" name="gia_ban" min="0" required value="<?= e($data['gia_ban']) ?>"></label>
    <label>Số lượng tồn *<input type="number" name="soluong_ton" min="0" required value="<?= e($data['soluong_ton']) ?>"></label>
    <label>Nhà xuất bản<input type="text" name="nha_xuat_ban" value="<?= e($data['nha_xuat_ban']) ?>"></label>
    <label>Năm xuất bản<input type="number" name="nam_xuat_ban" min="1000" max="2100" value="<?= e($data['nam_xuat_ban']) ?>"></label>
    <label>Số trang<input type="number" name="so_trang" min="1" value="<?= e($data['so_trang']) ?>"></label>
    <label>Ngôn ngữ<input type="text" name="ngon_ngu" value="<?= e($data['ngon_ngu']) ?>"></label>
    <label>Trọng lượng (g)<input type="number" name="trong_luong" min="1" value="<?= e($data['trong_luong']) ?>"></label>
    <label>Định dạng
      <select name="dinh_dang">
        <option value="BiaMem" <?= $data['dinh_dang'] === 'BiaMem' ? 'selected' : '' ?>>Bìa mềm</option>
        <option value="BiaCung" <?= $data['dinh_dang'] === 'BiaCung' ? 'selected' : '' ?>>Bìa cứng</option>
      </select>
    </label>
    <label class="full">Mô tả ngắn<input type="text" name="mo_ta_ngan" value="<?= e($data['mo_ta_ngan']) ?>"></label>
    <label class="full">Mô tả chi tiết<textarea name="mo_ta_chi_tiet"><?= e($data['mo_ta_chi_tiet']) ?></textarea></label>
    <label>Tên file ảnh (trong assets/images)<input type="text" name="hinh_anh" value="<?= e($data['hinh_anh']) ?>" placeholder="vd: dacnhantam.jpg"></label>
    <label>Hoặc tải ảnh mới (JPG/PNG/WEBP, ≤ 2MB)<input type="file" name="anh_upload" accept="image/jpeg,image/png,image/webp"></label>
    <?php if ($data['hinh_anh'] !== ''): ?>
      <div class="full">Ảnh hiện tại: <img class="book-thumb-img" src="<?= anh_sach($data['hinh_anh']) ?>" alt=""></div>
    <?php endif; ?>

    <div class="full form-actions">
      <button class="btn-green" type="submit">Lưu</button>
      <a class="btn-secondary" href="<?= url('admin/products.php') ?>">Hủy</a>
    </div>
  </form>
</div>
<?php cuoi_admin();
