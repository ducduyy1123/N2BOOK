<?php
/*
 * ham.php - ĐẶT Ở ĐẦU MỌI TRANG (include "ham.php"):
 *   cấu hình, bật session, nạp dbcon, tạo $db, và các hàm dùng chung (đăng nhập, định dạng, khung trang...)
 */
session_start();
ob_start();
include(__DIR__ . "/dbcon.php");

// ================= CẤU HÌNH =================
define('FREESHIP_FROM', 150000);   // đơn từ số tiền này trở lên được miễn phí vận chuyển
define('SHIPPING_FEE', 15000);     // phí vận chuyển khi chưa đủ điều kiện miễn phí
define('DEBUG', true);             // true: hiện lỗi chi tiết (khi nộp bài/đưa lên host thật nên đặt false)

// true  = DEMO: bấm "Tôi đã thanh toán" thì đơn sang "Đã thanh toán" ngay (giả lập)
// false = THẬT: đơn vẫn "Chờ xử lý", admin đối chiếu tiền rồi tự đổi trạng thái
define('PAYMENT_DEMO', true);
define('BANK_CODE', 'VCB');            // mã ngân hàng theo VietQR
define('BANK_NAME', 'Vietcombank');
define('BANK_ACCOUNT', '0123456789');  // ĐỔI thành tài khoản thật của shop
define('BANK_OWNER', 'CONG TY N2BOOK');
define('EWALLET_NAME', 'MoMo');
define('EWALLET_NUMBER', '0988888888');
define('EWALLET_OWNER', 'N2BOOK');
define('KHOA_COOKIE', 'doi-chuoi-bi-mat-nay-truoc-khi-nop-bai');   // dùng cho chức năng "Ghi nhớ đăng nhập"

define('TRANGTHAI_DON', array(
    'ChoXuLy' => 'Chờ xử lý', 'DaThanhToan' => 'Đã thanh toán', 'DangGiao' => 'Đang giao',
    'DaGiao' => 'Đã giao', 'DaHuy' => 'Đã hủy'));
define('CSS_TRANGTHAI', array(
    'ChoXuLy' => 'adm-status-pending', 'DaThanhToan' => 'adm-status-in-stock', 'DangGiao' => 'adm-status-shipping',
    'DaGiao' => 'adm-status-in-stock', 'DaHuy' => 'st-cancel'));
define('PHUONGTHUC', array(
    'COD' => 'Thanh toán khi nhận hàng (COD)', 'ChuyenKhoan' => 'Chuyển khoản ngân hàng', 'ViDienTu' => 'Ví điện tử'));
define('LOAI_VOUCHER', array(
    'SoTien' => 'Giảm số tiền', 'PhanTram' => 'Giảm theo %', 'FreeShip' => 'Miễn phí vận chuyển'));

if (DEBUG) { error_reporting(E_ALL); ini_set('display_errors', '1'); }

// Đường dẫn gốc của web (vd: /n2book/) - đúng dù trang nằm ở thư mục gốc hay admin/
$thu_muc = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (substr($thu_muc, -6) === '/admin') $thu_muc = substr($thu_muc, 0, -6);
define('BASE_URL', rtrim($thu_muc, '/') . '/');
define('ROOT_PATH', __DIR__);

$db = new dbcon;      // đối tượng dùng để truy vấn database ở mọi trang

// ================= HÀM CHUNG =================
// Duyệt recordset đưa vào mảng (để dùng foreach / count)
function ra_mang($kq) {
    return $kq->fetch_all(MYSQLI_ASSOC);
}

// In dữ liệu ra HTML an toàn (chống XSS)
function e($s) {
    return htmlspecialchars((string)($s === null ? '' : $s), ENT_QUOTES, 'UTF-8');
}

function tien($so) {
    return number_format((float)$so, 0, ',', '.') . ' đ';
}

function url($duong_dan = '') {
    return BASE_URL . ltrim($duong_dan, '/');
}

function chuyen($duong_dan) {
    header('Location: ' . url($duong_dan));
    exit;
}

// Chỉ cho chuyển về đường dẫn nội bộ (chặn chuyển hướng ra trang lạ)
function trang_an_toan($next, $mac_dinh = 'index.php') {
    $next = trim((string)$next);
    if ($next === '' || preg_match('~^(?:[a-z]+:)?//~i', $next) || strpos($next, '..') !== false || $next[0] === '/') {
        return $mac_dinh;
    }
    return $next;
}

// Ảnh bìa sách; không có file thì dùng ảnh mặc định
function anh_sach($ten) {
    $ten = basename(trim((string)$ten));
    if ($ten !== '' && is_file(ROOT_PATH . '/assets/images/' . $ten)) return url('assets/images/' . $ten);
    if ($ten !== '' && is_file(ROOT_PATH . '/uploads/' . $ten)) return url('uploads/' . $ten);
    return url('assets/images/default-book.svg');
}

// Ảnh đại diện nếu file có thật, ngược lại trả null (giao diện hiện chữ cái đầu)
function anh_avatar($ten) {
    $ten = basename(trim((string)$ten));
    if ($ten === '') return null;
    if (is_file(ROOT_PATH . '/uploads/' . $ten)) return url('uploads/' . $ten);
    if (is_file(ROOT_PATH . '/assets/images/' . $ten)) return url('assets/images/' . $ten);
    return null;
}

function ngay($chuoi, $dinh_dang = 'd/m/Y H:i') {
    return $chuoi ? date($dinh_dang, strtotime($chuoi)) : '';
}

// Ép về số nguyên dương, sai thì trả null
function so_duong($v) {
    $x = filter_var($v, FILTER_VALIDATE_INT);
    return ($x === false || $x < 1) ? null : $x;
}

// Tải ảnh lên thư mục uploads/. Trả về tên file, hoặc null nếu không chọn file. Sai định dạng -> ném Exception
function tai_anh($file, $tien_to = 'book') {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        throw new Exception('Ảnh tải lên lỗi hoặc lớn hơn 2MB.');
    }
    $cho_phep = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');
    $loai = mime_content_type($file['tmp_name']);          // loại file THẬT (không tin đuôi file)
    if (!isset($cho_phep[$loai])) throw new Exception('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
    $ten = $tien_to . '_' . bin2hex(random_bytes(6)) . '.' . $cho_phep[$loai];
    if (!move_uploaded_file($file['tmp_name'], ROOT_PATH . '/uploads/' . $ten)) throw new Exception('Không lưu được file ảnh.');
    return $ten;
}

// Thông báo hiện 1 lần: flash('ok','Đã lưu') để đặt; flash('ok') để lấy ra
function flash($loai, $noidung = null) {
    if ($noidung !== null) { $_SESSION['flash'][$loai] = $noidung; return null; }
    $m = isset($_SESSION['flash'][$loai]) ? $_SESSION['flash'][$loai] : null;
    unset($_SESSION['flash'][$loai]);
    return $m;
}

// ================= ĐĂNG NHẬP / PHÂN QUYỀN (dùng $_SESSION['id'], ['hoten'], ['vaitro'], ['avatar']) =================
function da_dang_nhap() { return isset($_SESSION['id']); }
function id_user()      { return isset($_SESSION['id']) ? (int)$_SESSION['id'] : null; }
function ten_user()     { return isset($_SESSION['hoten']) ? $_SESSION['hoten'] : ''; }
function la_admin()     { return isset($_SESSION['vaitro']) && $_SESSION['vaitro'] === 'QuanTri'; }

// Lưu thông tin user vào session sau khi đăng nhập đúng
function luu_dang_nhap($u) {
    session_regenerate_id(true);
    $_SESSION['id']     = (int)$u['nguoidung_id'];
    $_SESSION['hoten']  = $u['ho_ten'];
    $_SESSION['vaitro'] = $u['vai_tro'];
    $_SESSION['avatar'] = isset($u['anh_dai_dien']) ? $u['anh_dai_dien'] : null;
}

function dang_xuat() {
    $_SESSION = array();
    setcookie('nho', '', time() - 3600, '/');
    session_destroy();
}

// "Ghi nhớ đăng nhập": cookie = id + mã băm (gồm mật khẩu đã mã hóa) nên không thể giả mạo; đổi mật khẩu thì cookie cũ hết hiệu lực
function ma_cookie($u) {
    return hash('sha256', $u['nguoidung_id'] . '|' . $u['mat_khau'] . '|' . KHOA_COOKIE);
}
function nho_dang_nhap($u) {
    setcookie('nho', $u['nguoidung_id'] . ':' . ma_cookie($u), time() + 60 * 60 * 24 * 7, '/');
}
function khoi_phuc_dang_nhap() {
    global $db;
    if (isset($_SESSION['id']) || !isset($_COOKIE['nho'])) return;
    $p = explode(':', $_COOKIE['nho']);
    if (count($p) != 2) return;
    $u = $db->LayNguoiDung((int)$p[0]);
    if ($u && $u['trang_thai'] === 'HoatDong' && hash_equals(ma_cookie($u), $p[1])) luu_dang_nhap($u);
}
khoi_phuc_dang_nhap();

// Trang cần đăng nhập: chưa đăng nhập thì chuyển sang login.php và nhớ trang cũ
function yeu_cau_dang_nhap() {
    if (!da_dang_nhap()) {
        $next = ltrim(substr($_SERVER['REQUEST_URI'], strlen(BASE_URL)), '/');
        chuyen('login.php?next=' . rawurlencode($next));
    }
}

// Trang admin: phải là tài khoản QuanTri
function yeu_cau_admin() {
    yeu_cau_dang_nhap();
    if (!la_admin()) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập khu vực quản trị. <a href="' . url('index.php') . '">Về trang chủ</a>');
    }
}

// ================= TÍNH TIỀN / ĐƠN HÀNG =================
function tam_tinh($ds) {                      // tiền hàng của giỏ
    $tong = 0;
    foreach ($ds as $it) { $tong += $it['gia_ban'] * $it['so_luong']; }
    return $tong;
}
function phi_ship($tam_tinh) {
    return ($tam_tinh <= 0 || $tam_tinh >= FREESHIP_FROM) ? 0 : SHIPPING_FEE;
}
function khach_tra($don) {                    // khách phải trả = tiền hàng + ship - giảm giá
    return (float)$don['tong_tien'] + (float)$don['phi_vanchuyen'] - (float)$don['giam_gia'];
}
function khach_huy_duoc($don) {               // khách chỉ tự hủy khi đơn chưa giao cho vận chuyển
    return in_array($don['trangthai_donhang'], array('ChoXuLy', 'DaThanhToan'));
}
function can_tt_online($don) {                // đơn chưa trả tiền và không phải COD
    return $don['trangthai_donhang'] === 'ChoXuLy' && $don['phuongthuc_thanhtoan'] !== 'COD';
}
function chuan_ma($ma) {                      // mã voucher: bỏ khoảng trắng, in hoa
    return strtoupper(preg_replace('/\s+/', '', $ma));
}
function nhan_voucher($v) {
    if ($v['loai'] === 'PhanTram') return '-' . (int)$v['gia_tri'] . '%';
    if ($v['loai'] === 'FreeShip') return 'Freeship';
    return '-' . number_format($v['gia_tri'] / 1000, 0, ',', '.') . 'K';
}

// ================= KHUNG TRANG (thay cho việc chép lại <head>, header, footer ở mỗi trang) =================
function dau_trang($tieu_de, $css = array(), $lop_body = '') {
    echo "<!DOCTYPE html>\n<html lang=\"vi\">\n<head>\n";
    echo '<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
    echo '<title>' . e($tieu_de) . ' - N2BOOK</title>' . "\n";
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">' . "\n";
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">' . "\n";
    foreach ($css as $f) {
        echo '<link rel="stylesheet" href="' . url('assets/css/' . $f) . '">' . "\n";
    }
    echo '<link rel="stylesheet" href="' . url('assets/css/n2book-extra.css') . '">' . "\n";
    echo '</head>' . "\n" . '<body' . ($lop_body ? ' class="' . e($lop_body) . '"' : '') . ">\n";
}

function cuoi_trang() {
    echo "\n</body>\n</html>";
}

function hien_thong_bao() {
    $loai_css = array('ok' => 'flash-ok', 'error' => 'flash-error');
    foreach ($loai_css as $loai => $css) {
        $m = flash($loai);
        if ($m) echo '<div class="container"><div class="flash ' . $css . '">' . e($m) . '</div></div>';
    }
}

function header_khach() {
    global $db;
    include ROOT_PATH . '/includes/header_user.php';
    hien_thong_bao();
}

function footer_khach() {
    include ROOT_PATH . '/includes/footer_user.php';
}

// Mở khung trang admin: head + thanh tiêu đề + sidebar + mở <main>
function dau_admin($tieu_de, $muc_dang_chon, $css = array()) {
    global $db;
    dau_trang($tieu_de . ' - Admin', array_merge(array('header_admin.css'), $css), 'is-admin');
    include ROOT_PATH . '/includes/header_admin.php';
    echo '<div class="main-layout container">';
    $active = $muc_dang_chon;               // sidebar dùng biến này để tô sáng mục đang chọn
    include ROOT_PATH . '/includes/sidebar_admin.php';
    echo '<main class="content-area">';
    hien_thong_bao();
}

function cuoi_admin() {
    echo '</main></div>';
    cuoi_trang();
}

// In dãy số trang: Trang: 1 2 3 ... (trang hiện hành tô đỏ). $file = tên trang, $dc = phần địa chỉ giữ lại (&q=...)
function in_phan_trang($tst, $page, $file, $dc = '') {
    if ($tst <= 1) return;
    echo "Trang: ";
    for ($i = 1; $i <= $tst; $i++) {
        if ($i == $page)
            echo "<span style='font-size:20px;color:red;font-weight:bold;'>" . $i . "</span> &nbsp;";
        else
            echo "<a href='" . $file . "?page=$i$dc'>$i</a> &nbsp;";
    }
}

// ================= VẼ BIỂU ĐỒ ĐƯỜNG SVG (trang báo cáo) =================
// Làm tròn đỉnh trục Y cho đẹp (chia 5 khoảng)
function lam_tron_truc($max, $so_nguyen, $toi_thieu) {
    $max = max($max, $toi_thieu);
    $tho = $max / 5;
    $bac = pow(10, floor(log10($tho)));
    $buoc = ceil($tho / $bac) * $bac;
    if ($so_nguyen) $buoc = max(1, ceil($buoc));
    return $buoc * 5;
}

// Tạo đường cong + vùng tô cho SVG viewBox 1000x300. Trả về array(đường, vùng tô)
function ve_duong($gia_tri, $max) {
    $n = count($gia_tri);
    if ($n == 0) return array('M0 285 L1000 285', 'M0 285 L1000 285 L1000 300 L0 300 Z');
    $diem = array();
    foreach (array_values($gia_tri) as $i => $v) {
        $x = $n > 1 ? $i * 1000 / ($n - 1) : 0;
        $y = 285 - ($v / $max) * 255;
        $diem[] = array(round($x, 1), round($y, 1));
    }
    $duong = 'M' . $diem[0][0] . ' ' . $diem[0][1];
    for ($i = 1; $i < $n; $i++) {
        $giua = round(($diem[$i - 1][0] + $diem[$i][0]) / 2, 1);
        $duong .= " C$giua {$diem[$i - 1][1]} $giua {$diem[$i][1]} {$diem[$i][0]} {$diem[$i][1]}";
    }
    return array($duong, $duong . ' L1000 300 L0 300 Z');
}

function tien_gon($so) {                      // 125000000 -> 125M
    if ($so >= 1000000) return rtrim(rtrim(number_format($so / 1000000, 1, '.', ''), '0'), '.') . 'M';
    return number_format($so, 0, ',', '.') . 'đ';
}

function nhan_so_truc($so, $la_tien) {
    if (!$la_tien) return (string)(int)round($so);
    if ($so >= 1000000) return rtrim(rtrim(number_format($so / 1000000, 1, '.', ''), '0'), '.') . 'M';
    if ($so >= 1000) return rtrim(rtrim(number_format($so / 1000, 1, '.', ''), '0'), '.') . 'K';
    return (string)(int)round($so);
}

function nhan_y($max, $la_tien) {
    $html = '';
    for ($k = 5; $k >= 0; $k--) $html .= '<span>' . nhan_so_truc($max / 5 * $k, $la_tien) . '</span>';
    return $html;
}

function nhan_x($nhan, $buoc) {
    $buoc = max(1, $buoc);
    $html = '';
    foreach (array_values($nhan) as $i => $l) $html .= '<span>' . ($i % $buoc === 0 ? e($l) : '') . '</span>';
    return $html;
}

function phan_tram_doi($hien_tai, $truoc) {   // % thay đổi so với kỳ trước; null nếu kỳ trước = 0
    return $truoc > 0 ? round(($hien_tai - $truoc) / $truoc * 100, 1) : null;
}

function hien_phan_tram($p) {
    if ($p === null) return '<span>chưa có dữ liệu tháng trước</span>';
    $tang = $p >= 0;
    return '<div class="increase" style="' . ($tang ? '' : 'color:#d93025') . '"><i class="fa-solid fa-arrow-' . ($tang ? 'up' : 'down') . '"></i> '
        . abs($p) . '% <span>so với tháng trước</span></div>';
}
