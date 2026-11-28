<?php
// Xử lý mọi thao tác giỏ hàng (thêm / tăng / giảm / xóa) - chỉ nhận POST
include("ham.php");
//Chặn truy cập trực tiếp bằng URL (GET). Chỉ cho phép xử lý khi dữ liệu được gửi qua form POST, nếu không sẽ đá về cart.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chuyen('cart.php');
}
//đường dẫn trang cần quay lại sau khi xử lý xong và chống lỗ hổng open redirect
$redirect = trang_an_toan($_POST['redirect'] ?? '', 'cart.php'); 
if (!da_dang_nhap()) {
    flash('error', 'Vui lòng đăng nhập để sử dụng giỏ hàng.');
    chuyen('login.php?next=' . rawurlencode($redirect));
}
$userId = id_user();
$action = (string)($_POST['action'] ?? ''); //Lấy hành động người dùng muốn thực hiện

switch ($action) {
    case 'add': //thêm sách
        $pid = so_duong($_POST['sanpham_id'] ?? null);
        $qty = so_duong($_POST['so_luong'] ?? 1) ?? 1; //ràng buộc ít nhất là 1
        if ($pid === null) { //mã sp
            flash('error', 'Sản phẩm không hợp lệ.');
            break;
        }
        $res = $db->ThemGioHang($userId, $pid, $qty);
        flash($res['ok'] ? 'ok' : 'error', $res['msg']);
        break;

    case 'inc': //tăng
    case 'dec': //giảm
        $item = so_duong($_POST['item_id'] ?? null);
        if ($item !== null) {
            $cur = $db->LaySoLuongGio($userId, $item);
            $db->DatSoLuongGio($userId, $item, $action === 'inc' ? $cur + 1 : $cur - 1);
        }
        break;

    case 'remove':
        $item = so_duong($_POST['item_id'] ?? null);
        if ($item !== null) {
            $db->XoaGioHang($userId, $item);
            flash('ok', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        }
        break;
}

chuyen($redirect);
