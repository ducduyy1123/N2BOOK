<?php
/*
 * dbcon.php - class kết nối và truy vấn database (kiểu bài thầy HTS: class dbcon + mysqli)
 *  - Hàm  List...  : trả về recordset ($kq) -> trang duyệt bằng  while ($row = $kq->fetch_assoc())
 *  - Hàm  Lay...   : trả về 1 dòng (mảng) hoặc null
 *  - Hàm  Dem...   : trả về 1 con số
 *  - SQL được ghép chuỗi, nhưng mọi dữ liệu người dùng nhập đều đi qua  chuoi() (real_escape_string)  hoặc ép (int)
 *    -> chống SQL Injection.
 */
class dbcon {
    public $host   = "localhost";
    public $user   = "root";
    public $pass   = "";
    public $dbname = "n2book_db";
    private $db;

    // biểu thức SQL dùng lại nhiều lần
    private $tien_don     = "(o.tong_tien + o.phi_vanchuyen - o.giam_gia)";   // số tiền khách phải trả
    private $tt_doanh_thu = "('DaThanhToan','DangGiao','DaGiao')";            // đơn được tính doanh thu
    private $ds_sach      = "SELECT s.*, d.ten_danhmuc, ct.tac_gia
                             FROM sanpham s
                             LEFT JOIN danhmuc d ON d.danhmuc_id = s.danhmuc_id
                             LEFT JOIN chitiet_sanpham ct ON ct.sanpham_id = s.sanpham_id";

    function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // lỗi SQL -> báo lỗi rõ ràng
        try {
            $this->db = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
            $this->db->set_charset("utf8mb4");
        } catch (Exception $e) {
            exit("Không kết nối được database: " . $e->getMessage());
        }
    }

    // ================= HÀM DÙNG CHUNG (private) =================
    private function esc($s)        { return $this->db->real_escape_string((string)$s); }
    private function chuoi($s)      { return "'" . $this->esc($s) . "'"; }                      // 'abc' đã làm sạch
    private function chuoi_null($s) { return ($s === null || $s === '') ? "NULL" : $this->chuoi($s); }
    private function so($s)         { return (string)(float)$s; }                                // số thập phân an toàn
    private function so_null($s)    { return ($s === null || $s === '') ? "NULL" : (string)(int)$s; }

    private function kq($sql)       { return $this->db->query($sql); }                           // trả về recordset
    private function mot($sql)      { $kq = $this->db->query($sql); $r = $kq->fetch_assoc(); return $r ? $r : null; }
    private function gia_tri($sql)  { $kq = $this->db->query($sql); $r = $kq->fetch_row(); return $r ? $r[0] : null; }
    private function chay($sql)     { $this->db->query($sql); return $this->db->affected_rows; } // INSERT/UPDATE/DELETE
    private function id_moi()       { return $this->db->insert_id; }
    private function mang($kq)      { return $kq->fetch_all(MYSQLI_ASSOC); }                      // recordset -> mảng

    // ================= DANH MỤC =================
    function ListDanhMuc() {
        return $this->kq("SELECT danhmuc_id, ten_danhmuc, mo_ta FROM danhmuc ORDER BY danhmuc_id");
    }

    function ListDanhMucKemSoSach($tukhoa = '') {
        $sql = "SELECT d.danhmuc_id, d.ten_danhmuc, d.mo_ta, COUNT(s.sanpham_id) AS so_sach
                FROM danhmuc d LEFT JOIN sanpham s ON s.danhmuc_id = d.danhmuc_id";
        if ($tukhoa !== '') {
            $sql .= " WHERE d.ten_danhmuc LIKE " . $this->chuoi('%' . $tukhoa . '%');
        }
        $sql .= " GROUP BY d.danhmuc_id, d.ten_danhmuc, d.mo_ta ORDER BY d.danhmuc_id";
        return $this->kq($sql);
    }

    function LayDanhMuc($id) {
        return $this->mot("SELECT * FROM danhmuc WHERE danhmuc_id = " . (int)$id);
    }

    function ThemDanhMuc($ten, $mota) {
        $this->chay("INSERT INTO danhmuc (ten_danhmuc, mo_ta) VALUES (" . $this->chuoi($ten) . ", " . $this->chuoi_null($mota) . ")");
        return $this->id_moi();
    }

    function SuaDanhMuc($id, $ten, $mota) {
        $this->chay("UPDATE danhmuc SET ten_danhmuc = " . $this->chuoi($ten) . ", mo_ta = " . $this->chuoi_null($mota) . " WHERE danhmuc_id = " . (int)$id);
    }

    // Không xóa danh mục còn sách. Trả về 'deleted' | 'in_use' | 'missing'
    function XoaDanhMuc($id) {
        if (!$this->LayDanhMuc($id)) return 'missing';
        $n = (int)$this->gia_tri("SELECT COUNT(*) FROM sanpham WHERE danhmuc_id = " . (int)$id);
        if ($n > 0) return 'in_use';
        $this->chay("DELETE FROM danhmuc WHERE danhmuc_id = " . (int)$id);
        return 'deleted';
    }

    // ================= SẢN PHẨM =================
    function ListSachMoi($sl = 8) {
        return $this->kq($this->ds_sach . " ORDER BY s.sanpham_id DESC LIMIT " . max(1, (int)$sl));
    }

    // Câu SQL tìm kiếm dùng chung. $f: keyword, category, min, max
    private function sql_sanpham($f) {
        $sql = $this->ds_sach . " WHERE 1 = 1";
        if (!empty($f['keyword'])) {
            $kw = $this->chuoi('%' . $f['keyword'] . '%');
            $sql .= " AND (s.ten_sanpham LIKE $kw OR ct.tac_gia LIKE $kw)";
        }
        if (!empty($f['category'])) $sql .= " AND s.danhmuc_id = " . (int)$f['category'];
        if (isset($f['min']) && $f['min'] !== null) $sql .= " AND s.gia_ban >= " . (int)$f['min'];
        if (isset($f['max']) && $f['max'] !== null) $sql .= " AND s.gia_ban <= " . (int)$f['max'];
        return $sql . " ORDER BY s.sanpham_id ASC";
    }

    // Lấy TẤT CẢ sách phù hợp (dùng để đếm tổng số sản phẩm khi phân trang)
    function ListSanPham($f = array()) {
        return $this->kq($this->sql_sanpham($f));
    }

    // Lấy sách theo VỊ TRÍ: $vitri = bắt đầu từ dòng nào, $sp = lấy bao nhiêu sách (dùng cho phân trang)
    function ListSanPhamTheoViTri($f, $vitri, $sp) {
        return $this->kq($this->sql_sanpham($f) . " LIMIT " . (int)$vitri . "," . (int)$sp);
    }

    function LaySanPham($id) {
        return $this->mot("SELECT s.*, d.ten_danhmuc,
                    ct.tac_gia, ct.nha_xuat_ban, ct.nam_xuat_ban, ct.so_trang, ct.ngon_ngu,
                    ct.trong_luong, ct.dinh_dang, ct.mo_ta_chi_tiet
             FROM sanpham s
             LEFT JOIN danhmuc d ON d.danhmuc_id = s.danhmuc_id
             LEFT JOIN chitiet_sanpham ct ON ct.sanpham_id = s.sanpham_id
             WHERE s.sanpham_id = " . (int)$id);
    }

    function ListSachCungDanhMuc($id, $danhmuc_id, $sl = 4) {
        if (!$danhmuc_id) return $this->kq($this->ds_sach . " WHERE 1 = 0");
        return $this->kq($this->ds_sach . " WHERE s.danhmuc_id = " . (int)$danhmuc_id .
            " AND s.sanpham_id <> " . (int)$id . " ORDER BY s.sanpham_id DESC LIMIT " . max(1, (int)$sl));
    }

    function DemSanPham() {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM sanpham");
    }

    function DemSanPhamConHang() {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM sanpham WHERE soluong_ton > 0 AND trang_thai = 'ConHang'");
    }

    // Phần chung của INSERT/UPDATE bảng sanpham. Trạng thái Còn/Hết hàng TỰ SUY RA từ tồn kho.
    private function sanpham_set_sql($d) {
        $ton = (int)$d['soluong_ton'];
        return "danhmuc_id = " . (empty($d['danhmuc_id']) ? "NULL" : (int)$d['danhmuc_id']) .
               ", ten_sanpham = " . $this->chuoi($d['ten_sanpham']) .
               ", gia_ban = " . $this->so($d['gia_ban']) .
               ", soluong_ton = " . $ton .
               ", mo_ta_ngan = " . $this->chuoi_null($d['mo_ta_ngan']) .
               ", hinh_anh = " . $this->chuoi_null($d['hinh_anh']) .
               ", trang_thai = " . ($ton > 0 ? "'ConHang'" : "'HetHang'");
    }

    // Phần chung của INSERT/UPDATE bảng chitiet_sanpham
    private function chitiet_set_sql($d) {
        return "ten_sanpham = " . $this->chuoi($d['ten_sanpham']) .
               ", tac_gia = " . $this->chuoi_null($d['tac_gia']) .
               ", nha_xuat_ban = " . $this->chuoi_null($d['nha_xuat_ban']) .
               ", nam_xuat_ban = " . $this->so_null($d['nam_xuat_ban']) .
               ", so_trang = " . $this->so_null($d['so_trang']) .
               ", ngon_ngu = " . $this->chuoi_null($d['ngon_ngu']) .
               ", trong_luong = " . $this->so_null($d['trong_luong']) .
               ", dinh_dang = " . (($d['dinh_dang'] ?? '') === 'BiaCung' ? "'BiaCung'" : "'BiaMem'") .
               ", mo_ta_chi_tiet = " . $this->chuoi_null($d['mo_ta_chi_tiet']);
    }

    // Thêm sách = ghi 2 bảng; dùng transaction để lỗi giữa chừng thì hủy cả hai
    function ThemSanPham($d) {
        $this->db->begin_transaction();
        try {
            $this->chay("INSERT INTO sanpham SET " . $this->sanpham_set_sql($d));
            $id = $this->id_moi();
            $this->chay("INSERT INTO chitiet_sanpham SET sanpham_id = $id, " . $this->chitiet_set_sql($d));
            $this->db->commit();
            return $id;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    function SuaSanPham($id, $d) {
        $id = (int)$id;
        $this->db->begin_transaction();
        try {
            $this->chay("UPDATE sanpham SET " . $this->sanpham_set_sql($d) . " WHERE sanpham_id = $id");
            $co = (int)$this->gia_tri("SELECT COUNT(*) FROM chitiet_sanpham WHERE sanpham_id = $id");
            if ($co > 0) {
                $this->chay("UPDATE chitiet_sanpham SET " . $this->chitiet_set_sql($d) . " WHERE sanpham_id = $id");
            } else {
                $this->chay("INSERT INTO chitiet_sanpham SET sanpham_id = $id, " . $this->chitiet_set_sql($d));
            }
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Không xóa sách đã nằm trong đơn hàng (xóa sẽ làm mất lịch sử đơn). 'deleted' | 'has_orders' | 'missing'
    function XoaSanPham($id) {
        $id = (int)$id;
        if (!$this->mot("SELECT sanpham_id FROM sanpham WHERE sanpham_id = $id")) return 'missing';
        $n = (int)$this->gia_tri("SELECT COUNT(*) FROM chitiet_donhang WHERE sanpham_id = $id");
        if ($n > 0) return 'has_orders';
        $this->chay("DELETE FROM sanpham WHERE sanpham_id = $id");
        return 'deleted';
    }

    // ================= NGƯỜI DÙNG =================
    function LayNguoiDung($id) {
        return $this->mot("SELECT * FROM nguoidung WHERE nguoidung_id = " . (int)$id);
    }

    // ĐĂNG NHẬP bước 1 (giống bài thầy): tìm user theo email HOẶC số điện thoại -> trả về recordset
    function XuLyDangNhap($tendn) {
        $l = $this->chuoi($tendn);
        return $this->kq("SELECT * FROM nguoidung WHERE email = $l OR so_dien_thoai = $l LIMIT 1");
    }

    // ĐĂNG NHẬP bước 2: kiểm tra mật khẩu. DB mẫu lưu chữ thường ('123456') -> nếu đúng thì tự đổi sang password_hash.
    function KiemTraMatKhau($user, $matkhau) {
        $luu = (string)$user['mat_khau'];
        $info = password_get_info($luu);
        if (!empty($info['algo'])) {                       // đã là dạng hash
            return password_verify($matkhau, $luu);
        }
        if ($luu === $matkhau) {                           // mật khẩu chữ thường (dữ liệu cũ)
            $this->DoiMatKhau((int)$user['nguoidung_id'], $matkhau);
            return true;
        }
        return false;
    }

    function TrungEmail($email, $except_id = null) {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM nguoidung WHERE email = " . $this->chuoi($email) .
            " AND nguoidung_id <> " . (int)$except_id) > 0;
    }

    function TrungSDT($sdt, $except_id = null) {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM nguoidung WHERE so_dien_thoai = " . $this->chuoi($sdt) .
            " AND nguoidung_id <> " . (int)$except_id) > 0;
    }

    function ThemNguoiDung($d) {
        $vaitro = (($d['vai_tro'] ?? '') === 'QuanTri') ? 'QuanTri' : 'KhachHang';
        $tt     = (($d['trang_thai'] ?? '') === 'BiKhoa') ? 'BiKhoa' : 'HoatDong';
        $this->chay("INSERT INTO nguoidung (ho_ten, email, so_dien_thoai, mat_khau, dia_chi, vai_tro, trang_thai) VALUES (" .
            $this->chuoi($d['ho_ten']) . ", " . $this->chuoi($d['email']) . ", " . $this->chuoi_null($d['so_dien_thoai'] ?? '') . ", " .
            $this->chuoi(password_hash($d['mat_khau'], PASSWORD_DEFAULT)) . ", " . $this->chuoi_null($d['dia_chi'] ?? '') . ", " .
            "'$vaitro', '$tt')");
        return $this->id_moi();
    }

    function SuaHoSo($id, $ten, $email, $sdt, $diachi) {
        $this->chay("UPDATE nguoidung SET ho_ten = " . $this->chuoi($ten) . ", email = " . $this->chuoi($email) .
            ", so_dien_thoai = " . $this->chuoi_null($sdt) . ", dia_chi = " . $this->chuoi_null($diachi) .
            " WHERE nguoidung_id = " . (int)$id);
    }

    function DoiAnhDaiDien($id, $file) {
        $this->chay("UPDATE nguoidung SET anh_dai_dien = " . $this->chuoi($file) . " WHERE nguoidung_id = " . (int)$id);
    }

    function DoiMatKhau($id, $matkhau_moi) {
        $this->chay("UPDATE nguoidung SET mat_khau = " . $this->chuoi(password_hash($matkhau_moi, PASSWORD_DEFAULT)) .
            " WHERE nguoidung_id = " . (int)$id);
    }

    // Câu SQL lọc người dùng dùng chung
    private function sql_nguoidung($tukhoa, $vaitro, $trangthai) {
        $sql = "SELECT * FROM nguoidung WHERE 1 = 1";
        if ($tukhoa !== '') {
            $k = $this->chuoi('%' . $tukhoa . '%');
            $sql .= " AND (ho_ten LIKE $k OR email LIKE $k OR so_dien_thoai LIKE $k)";
        }
        if ($vaitro === 'QuanTri' || $vaitro === 'KhachHang') $sql .= " AND vai_tro = '$vaitro'";
        if ($trangthai === 'HoatDong' || $trangthai === 'BiKhoa') $sql .= " AND trang_thai = '$trangthai'";
        return $sql . " ORDER BY nguoidung_id";
    }

    function ListNguoiDung($tukhoa = '', $vaitro = '', $trangthai = '') {
        return $this->kq($this->sql_nguoidung($tukhoa, $vaitro, $trangthai));
    }

    function ListNguoiDungTheoViTri($tukhoa, $vaitro, $trangthai, $vitri, $sp) {
        return $this->kq($this->sql_nguoidung($tukhoa, $vaitro, $trangthai) . " LIMIT " . (int)$vitri . "," . (int)$sp);
    }

    function SuaNguoiDung($id, $d) {
        $this->chay("UPDATE nguoidung SET ho_ten = " . $this->chuoi($d['ho_ten']) . ", email = " . $this->chuoi($d['email']) .
            ", so_dien_thoai = " . $this->chuoi_null($d['so_dien_thoai']) . ", dia_chi = " . $this->chuoi_null($d['dia_chi']) .
            ", vai_tro = " . ($d['vai_tro'] === 'QuanTri' ? "'QuanTri'" : "'KhachHang'") .
            ", trang_thai = " . ($d['trang_thai'] === 'BiKhoa' ? "'BiKhoa'" : "'HoatDong'") .
            " WHERE nguoidung_id = " . (int)$id);
        if (!empty($d['mat_khau'])) {                      // chỉ đổi mật khẩu khi có nhập
            $this->DoiMatKhau($id, $d['mat_khau']);
        }
    }

    function XoaNguoiDung($id) {
        $this->chay("DELETE FROM nguoidung WHERE nguoidung_id = " . (int)$id);
    }

    function DemKhachHang() {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM nguoidung WHERE vai_tro = 'KhachHang'");
    }

    function DemQuanTri() {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM nguoidung WHERE vai_tro = 'QuanTri'");
    }

    // ================= GIỎ HÀNG =================
    // Lấy id giỏ của user; chưa có thì tạo
    private function lay_id_gio($user_id) {
        $id = $this->gia_tri("SELECT giohang_id FROM giohang WHERE nguoidung_id = " . (int)$user_id);
        if ($id) return (int)$id;
        $this->chay("INSERT INTO giohang (nguoidung_id) VALUES (" . (int)$user_id . ")");
        return $this->id_moi();
    }

    function ListGioHang($user_id) {
        return $this->kq("SELECT c.chitiet_giohang_id, c.sanpham_id, c.so_luong,
                    s.ten_sanpham, s.gia_ban, s.hinh_anh, s.soluong_ton, s.trang_thai, ct.tac_gia
             FROM chitiet_giohang c
             JOIN giohang g ON g.giohang_id = c.giohang_id
             JOIN sanpham s ON s.sanpham_id = c.sanpham_id
             LEFT JOIN chitiet_sanpham ct ON ct.sanpham_id = s.sanpham_id
             WHERE g.nguoidung_id = " . (int)$user_id . " ORDER BY c.chitiet_giohang_id");
    }

    // Tổng số cuốn trong giỏ (hiện ở biểu tượng giỏ)
    function DemGioHang($user_id) {
        return (int)$this->gia_tri("SELECT COALESCE(SUM(c.so_luong), 0) FROM chitiet_giohang c
             JOIN giohang g ON g.giohang_id = c.giohang_id WHERE g.nguoidung_id = " . (int)$user_id);
    }

    // Trả về array('ok' => true/false, 'msg' => 'thông báo')
    function ThemGioHang($user_id, $sanpham_id, $so_luong = 1) {
        $so_luong = max(1, (int)$so_luong);
        $sanpham_id = (int)$sanpham_id;
        $p = $this->mot("SELECT soluong_ton, trang_thai FROM sanpham WHERE sanpham_id = $sanpham_id");
        if (!$p) return array('ok' => false, 'msg' => 'Sản phẩm không tồn tại.');
        $ton = (int)$p['soluong_ton'];
        if ($p['trang_thai'] !== 'ConHang' || $ton <= 0) return array('ok' => false, 'msg' => 'Sách này hiện đã hết hàng.');

        $gio = $this->lay_id_gio($user_id);
        $dong = $this->mot("SELECT chitiet_giohang_id, so_luong FROM chitiet_giohang WHERE giohang_id = $gio AND sanpham_id = $sanpham_id");
        if ($dong) {                                       // đã có trong giỏ -> cộng dồn, không vượt tồn kho
            $moi = min($ton, (int)$dong['so_luong'] + $so_luong);
            $this->chay("UPDATE chitiet_giohang SET so_luong = $moi WHERE chitiet_giohang_id = " . (int)$dong['chitiet_giohang_id']);
        } else {
            $this->chay("INSERT INTO chitiet_giohang (giohang_id, sanpham_id, so_luong) VALUES ($gio, $sanpham_id, " . min($ton, $so_luong) . ")");
        }
        return array('ok' => true, 'msg' => 'Đã thêm vào giỏ hàng.');
    }

    // Đặt số lượng cho 1 dòng giỏ (chỉ dòng của chính user). so_luong < 1 => xóa dòng
    function DatSoLuongGio($user_id, $item_id, $so_luong) {
        $dong = $this->mot("SELECT c.chitiet_giohang_id, s.soluong_ton
             FROM chitiet_giohang c
             JOIN giohang g ON g.giohang_id = c.giohang_id
             JOIN sanpham s ON s.sanpham_id = c.sanpham_id
             WHERE c.chitiet_giohang_id = " . (int)$item_id . " AND g.nguoidung_id = " . (int)$user_id);
        if (!$dong) return;
        if ($so_luong < 1) { $this->XoaGioHang($user_id, $item_id); return; }
        $so_luong = min((int)$so_luong, max(1, (int)$dong['soluong_ton']));
        $this->chay("UPDATE chitiet_giohang SET so_luong = $so_luong WHERE chitiet_giohang_id = " . (int)$item_id);
    }

    function LaySoLuongGio($user_id, $item_id) {
        return (int)$this->gia_tri("SELECT c.so_luong FROM chitiet_giohang c JOIN giohang g ON g.giohang_id = c.giohang_id
             WHERE c.chitiet_giohang_id = " . (int)$item_id . " AND g.nguoidung_id = " . (int)$user_id);
    }

    function XoaGioHang($user_id, $item_id) {
        $this->chay("DELETE c FROM chitiet_giohang c JOIN giohang g ON g.giohang_id = c.giohang_id
             WHERE c.chitiet_giohang_id = " . (int)$item_id . " AND g.nguoidung_id = " . (int)$user_id);
    }

    // ================= ĐÁNH GIÁ =================
    function ListDanhGia($sanpham_id) {
        return $this->kq("SELECT d.*, u.ho_ten FROM danhgia d JOIN nguoidung u ON u.nguoidung_id = d.nguoidung_id
             WHERE d.sanpham_id = " . (int)$sanpham_id . " ORDER BY d.ngay_danhgia DESC");
    }

    // Trả về array('avg' => điểm trung bình, 'total' => số lượt)
    function TongKetDanhGia($sanpham_id) {
        $r = $this->mot("SELECT COALESCE(AVG(so_sao), 0) AS avg_star, COUNT(*) AS total FROM danhgia WHERE sanpham_id = " . (int)$sanpham_id);
        return array('avg' => round((float)$r['avg_star'], 1), 'total' => (int)$r['total']);
    }

    // Mỗi người chỉ có 1 đánh giá cho 1 sách: có rồi thì cập nhật
    function LuuDanhGia($user_id, $sanpham_id, $so_sao, $noi_dung) {
        $u = (int)$user_id; $p = (int)$sanpham_id;
        $id = $this->gia_tri("SELECT danhgia_id FROM danhgia WHERE sanpham_id = $p AND nguoidung_id = $u");
        if ($id) {
            $this->chay("UPDATE danhgia SET so_sao = " . (int)$so_sao . ", noi_dung = " . $this->chuoi($noi_dung) . ", ngay_danhgia = NOW() WHERE danhgia_id = " . (int)$id);
        } else {
            $this->chay("INSERT INTO danhgia (sanpham_id, nguoidung_id, so_sao, noi_dung) VALUES ($p, $u, " . (int)$so_sao . ", " . $this->chuoi($noi_dung) . ")");
        }
    }

    // ================= ĐƠN HÀNG =================
    // Đơn đã được khách trả tiền trước khi hủy => phải hoàn tiền
    private function da_tra_tien($don) {
        $st = $don['trangthai_donhang'];
        if ($st === 'DaThanhToan') return true;
        return ($st === 'DangGiao' || $st === 'DaGiao') && $don['phuongthuc_thanhtoan'] !== 'COD';
    }

    /*
     * ĐẶT HÀNG từ giỏ: kiểm tra tồn kho + voucher, ghi donhang + chitiet_donhang, trừ kho, xóa giỏ.
     * Tất cả nằm trong 1 transaction: lỗi giữa chừng thì rollback, không để dữ liệu dở dang.
     * $info: ten, sdt, diachi, phuongthuc.  $items: mảng các dòng giỏ.  Trả về id đơn mới.
     */
    function DatHang($user_id, $info, $items, $ma_voucher = null) {
        if (!$items) throw new RuntimeException('Giỏ hàng đang trống.');
        $pt = array_key_exists($info['phuongthuc'], PHUONGTHUC) ? $info['phuongthuc'] : 'COD';
        $user_id = (int)$user_id;

        $this->db->begin_transaction();
        try {
            // 1) kiểm tra tồn kho từng sách (khóa dòng bằng FOR UPDATE)
            $dong = array();
            $tam_tinh = 0;
            foreach ($items as $it) {
                $p = $this->mot("SELECT ten_sanpham, gia_ban, soluong_ton FROM sanpham WHERE sanpham_id = " . (int)$it['sanpham_id'] . " FOR UPDATE");
                if (!$p || (int)$p['soluong_ton'] < (int)$it['so_luong']) {
                    $con = $p ? (int)$p['soluong_ton'] : 0;
                    throw new RuntimeException('Sách "' . ($p ? $p['ten_sanpham'] : 'đã xóa') . '" chỉ còn ' . $con . ' cuốn, vui lòng cập nhật giỏ hàng.');
                }
                $dong[] = array('id' => (int)$it['sanpham_id'], 'sl' => (int)$it['so_luong'], 'gia' => $p['gia_ban']);
                $tam_tinh += $p['gia_ban'] * $it['so_luong'];
            }
            $ship = phi_ship($tam_tinh);

            // 2) voucher: kiểm tra lại lúc đặt hàng
            $giam = 0; $voucher_id = "NULL"; $ma_dung = "NULL";
            if ($ma_voucher !== null && trim($ma_voucher) !== '') {
                $res = $this->KiemTraVoucher($ma_voucher, $user_id, $tam_tinh, $ship, true);
                if (!$res['ok']) throw new RuntimeException($res['msg']);
                $giam       = $res['discount'];
                $voucher_id = (int)$res['voucher']['voucher_id'];
                $ma_dung    = $this->chuoi($res['voucher']['ma_voucher']);
                $this->chay("UPDATE voucher SET da_dung = da_dung + 1 WHERE voucher_id = $voucher_id");
            }

            // 3) ghi đơn hàng
            $this->chay("INSERT INTO donhang SET nguoidung_id = $user_id" .
                ", ma_donhang = " . $this->chuoi('DH' . date('ymdHis') . mt_rand(10, 99)) .
                ", ten_khachhang = " . $this->chuoi($info['ten']) .
                ", so_dien_thoai = " . $this->chuoi($info['sdt']) .
                ", dia_chi_giao = " . $this->chuoi($info['diachi']) .
                ", tong_tien = " . $this->so($tam_tinh) .
                ", phi_vanchuyen = " . $this->so($ship) .
                ", phuongthuc_thanhtoan = " . $this->chuoi($pt) .
                ", trangthai_donhang = 'ChoXuLy'" .
                ", giam_gia = " . $this->so($giam) .
                ", voucher_id = $voucher_id, ma_voucher = $ma_dung");
            $don_id = $this->id_moi();

            // 4) ghi chi tiết đơn + trừ tồn kho
            foreach ($dong as $d) {
                $this->chay("INSERT INTO chitiet_donhang (donhang_id, sanpham_id, so_luong, don_gia) VALUES ($don_id, " . $d['id'] . ", " . $d['sl'] . ", " . $this->so($d['gia']) . ")");
                $this->chay("UPDATE sanpham SET soluong_ton = soluong_ton - " . $d['sl'] . " WHERE sanpham_id = " . $d['id']);
                $this->chay("UPDATE sanpham SET trang_thai = IF(soluong_ton <= 0, 'HetHang', 'ConHang') WHERE sanpham_id = " . $d['id']);
            }

            // 5) xóa giỏ hàng của user
            $this->chay("DELETE c FROM chitiet_giohang c JOIN giohang g ON g.giohang_id = c.giohang_id WHERE g.nguoidung_id = $user_id");

            $this->db->commit();
            return $don_id;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    function LayDonHang($id) {
        return $this->mot("SELECT * FROM donhang WHERE donhang_id = " . (int)$id);
    }

    function ListChiTietDon($donhang_id) {
        return $this->kq("SELECT c.*, s.ten_sanpham, s.hinh_anh, ct.tac_gia
             FROM chitiet_donhang c
             JOIN sanpham s ON s.sanpham_id = c.sanpham_id
             LEFT JOIN chitiet_sanpham ct ON ct.sanpham_id = s.sanpham_id
             WHERE c.donhang_id = " . (int)$donhang_id . " ORDER BY c.chitiet_donhang_id");
    }

    function ListDonCuaKhach($user_id) {
        return $this->kq("SELECT * FROM donhang WHERE nguoidung_id = " . (int)$user_id . " ORDER BY ngay_tao DESC");
    }

    // Câu SQL lọc đơn hàng (admin) dùng chung
    private function sql_donhang($trangthai, $tukhoa) {
        $sql = "SELECT * FROM donhang WHERE 1 = 1";
        if (array_key_exists($trangthai, TRANGTHAI_DON)) $sql .= " AND trangthai_donhang = " . $this->chuoi($trangthai);
        if ($tukhoa !== '') {
            $k = $this->chuoi('%' . $tukhoa . '%');
            $sql .= " AND (ma_donhang LIKE $k OR ten_khachhang LIKE $k OR so_dien_thoai LIKE $k)";
        }
        return $sql . " ORDER BY ngay_tao DESC";
    }

    function ListDonHang($trangthai = '', $tukhoa = '') {
        return $this->kq($this->sql_donhang($trangthai, $tukhoa));
    }

    function ListDonHangTheoViTri($trangthai, $tukhoa, $vitri, $sp) {
        return $this->kq($this->sql_donhang($trangthai, $tukhoa) . " LIMIT " . (int)$vitri . "," . (int)$sp);
    }

    // Hủy đơn (PHẢI gọi trong transaction): hoàn kho, trả lượt voucher, ghi lý do/ngày hủy, đánh dấu cần hoàn tiền
    private function huy_don($don, $lydo) {
        $id = (int)$don['donhang_id'];
        foreach ($this->mang($this->ListChiTietDon($id)) as $ct) {
            $this->chay("UPDATE sanpham SET soluong_ton = soluong_ton + " . (int)$ct['so_luong'] . " WHERE sanpham_id = " . (int)$ct['sanpham_id']);
            $this->chay("UPDATE sanpham SET trang_thai = IF(soluong_ton <= 0, 'HetHang', 'ConHang') WHERE sanpham_id = " . (int)$ct['sanpham_id']);
        }
        if (!empty($don['voucher_id'])) {
            $this->chay("UPDATE voucher SET da_dung = GREATEST(da_dung - 1, 0) WHERE voucher_id = " . (int)$don['voucher_id']);
        }
        $this->chay("UPDATE donhang SET trangthai_donhang = 'DaHuy', ly_do_huy = " . $this->chuoi(mb_substr($lydo, 0, 255)) .
            ", ngay_huy = NOW(), hoan_tien = " . ($this->da_tra_tien($don) ? 1 : 0) . " WHERE donhang_id = $id");
    }

    // KHÁCH tự hủy đơn của mình. Trả về array('ok' => ..., 'msg' => ...)
    function KhachHuyDon($don_id, $user_id, $lydo) {
        $this->db->begin_transaction();
        try {
            $don = $this->mot("SELECT * FROM donhang WHERE donhang_id = " . (int)$don_id . " AND nguoidung_id = " . (int)$user_id . " FOR UPDATE");
            if (!$don) {
                $this->db->rollback();
                return array('ok' => false, 'msg' => 'Không tìm thấy đơn hàng.');
            }
            if (!khach_huy_duoc($don)) {
                $this->db->rollback();
                $vi_sao = ($don['trangthai_donhang'] === 'DaHuy') ? 'Đơn hàng đã được hủy trước đó.'
                        : 'Đơn hàng đã giao cho đơn vị vận chuyển nên không thể hủy. Vui lòng liên hệ shop.';
                return array('ok' => false, 'msg' => $vi_sao);
            }
            $hoan = $this->da_tra_tien($don);
            $this->huy_don($don, $lydo !== '' ? 'Khách hủy: ' . $lydo : 'Khách hủy đơn');
            $this->db->commit();
            return array('ok' => true, 'msg' => 'Đã hủy đơn ' . $don['ma_donhang'] . '.' .
                ($hoan ? ' Shop sẽ hoàn lại tiền cho bạn (thường trong 1-3 ngày làm việc).' : ''));
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Khách bấm "Tôi đã thanh toán" (chuyển khoản / ví): chỉ ChoXuLy -> DaThanhToan
    function DanhDauDaThanhToan($don_id, $user_id) {
        return $this->chay("UPDATE donhang SET trangthai_donhang = 'DaThanhToan'
             WHERE donhang_id = " . (int)$don_id . " AND nguoidung_id = " . (int)$user_id .
             " AND trangthai_donhang = 'ChoXuLy' AND phuongthuc_thanhtoan <> 'COD'") > 0;
    }

    // Admin: đánh dấu đã hoàn tiền cho đơn hủy
    function DanhDauDaHoanTien($don_id) {
        return $this->chay("UPDATE donhang SET hoan_tien = 2 WHERE donhang_id = " . (int)$don_id . " AND hoan_tien = 1") > 0;
    }

    function DemDonCanHoan() {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM donhang WHERE hoan_tien = 1");
    }

    // Admin đổi trạng thái. Đơn đã hủy là trạng thái cuối. Hủy đơn => hoàn kho + trả voucher.
    function DoiTrangThaiDon($id, $moi) {
        if (!array_key_exists($moi, TRANGTHAI_DON)) return false;
        $this->db->begin_transaction();
        try {
            $don = $this->mot("SELECT * FROM donhang WHERE donhang_id = " . (int)$id . " FOR UPDATE");
            if (!$don || $don['trangthai_donhang'] === 'DaHuy' || $don['trangthai_donhang'] === $moi) {
                $this->db->rollback();
                return false;
            }
            if ($moi === 'DaHuy') {
                $this->huy_don($don, 'Shop hủy đơn');
            } else {
                $this->chay("UPDATE donhang SET trangthai_donhang = " . $this->chuoi($moi) . " WHERE donhang_id = " . (int)$id);
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    function ListDonMoi($sl = 5) {
        return $this->kq("SELECT * FROM donhang ORDER BY ngay_tao DESC LIMIT " . max(1, (int)$sl));
    }

    function DemDonHang() {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM donhang");
    }

    function DemDonTheoTrangThai($trangthai) {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM donhang WHERE trangthai_donhang = " . $this->chuoi($trangthai));
    }

    function TongDoanhThu() {
        return (float)$this->gia_tri("SELECT COALESCE(SUM{$this->tien_don}, 0) FROM donhang o WHERE o.trangthai_donhang IN {$this->tt_doanh_thu}");
    }

    function DoanhThuThang($ym) {
        return (float)$this->gia_tri("SELECT COALESCE(SUM{$this->tien_don}, 0) FROM donhang o
             WHERE o.trangthai_donhang IN {$this->tt_doanh_thu} AND DATE_FORMAT(o.ngay_tao, '%Y-%m') = " . $this->chuoi($ym));
    }

    // Doanh thu N tháng gần nhất; tháng không có đơn vẫn có dòng = 0. Trả về mảng các dòng: label, revenue, orders
    function DoanhThuTheoThang($so_thang = 6) {
        $so_thang = max(1, (int)$so_thang);
        $tu = date('Y-m-01', strtotime('-' . ($so_thang - 1) . ' months'));
        $kq = $this->kq("SELECT DATE_FORMAT(o.ngay_tao, '%Y-%m') AS ym, SUM{$this->tien_don} AS revenue, COUNT(*) AS orders
             FROM donhang o WHERE o.trangthai_donhang IN {$this->tt_doanh_thu} AND o.ngay_tao >= " . $this->chuoi($tu) . " GROUP BY ym");
        $theo_thang = array();
        while ($r = $kq->fetch_assoc()) {
            $theo_thang[$r['ym']] = $r;
        }
        $kqua = array();
        for ($i = $so_thang - 1; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime(date('Y-m-01') . ' -' . $i . ' months'));
            $kqua[] = array(
                'ym'      => $ym,
                'label'   => 'T' . (int)substr($ym, 5, 2),
                'revenue' => isset($theo_thang[$ym]) ? (float)$theo_thang[$ym]['revenue'] : 0,
                'orders'  => isset($theo_thang[$ym]) ? (int)$theo_thang[$ym]['orders'] : 0,
            );
        }
        return $kqua;
    }

    function ListSachBanChay($sl = 5) {
        return $this->kq("SELECT s.sanpham_id, s.ten_sanpham, SUM(c.so_luong) AS da_ban, SUM(c.so_luong * c.don_gia) AS doanh_thu
             FROM chitiet_donhang c
             JOIN donhang o ON o.donhang_id = c.donhang_id
             JOIN sanpham s ON s.sanpham_id = c.sanpham_id
             WHERE o.trangthai_donhang <> 'DaHuy'
             GROUP BY s.sanpham_id, s.ten_sanpham
             ORDER BY da_ban DESC LIMIT " . max(1, (int)$sl));
    }

    function ListDiemDanhGia() {
        return $this->kq("SELECT s.ten_sanpham, ROUND(AVG(d.so_sao), 1) AS diem, COUNT(*) AS luot
             FROM danhgia d JOIN sanpham s ON s.sanpham_id = d.sanpham_id
             GROUP BY s.sanpham_id, s.ten_sanpham ORDER BY diem DESC, luot DESC");
    }

    // ================= VOUCHER =================
    function LayVoucher($id) {
        return $this->mot("SELECT * FROM voucher WHERE voucher_id = " . (int)$id);
    }

    private function lay_voucher_theo_ma($ma, $khoa = false) {
        return $this->mot("SELECT * FROM voucher WHERE ma_voucher = " . $this->chuoi(chuan_ma($ma)) . ($khoa ? " FOR UPDATE" : ""));
    }

    private function loi_voucher($msg) {
        return array('ok' => false, 'msg' => $msg, 'discount' => 0, 'voucher' => null);
    }

    /*
     * Kiểm tra mã voucher có dùng được cho đơn này không và tính số tiền giảm.
     * Trả về array('ok', 'msg', 'discount', 'voucher')
     */
    function KiemTraVoucher($ma, $user_id, $tam_tinh, $ship, $khoa = false) {
        if (trim($ma) === '') return $this->loi_voucher('Vui lòng nhập mã giảm giá.');
        $v = $this->lay_voucher_theo_ma($ma, $khoa);
        if (!$v || $v['trang_thai'] !== 'HoatDong') return $this->loi_voucher('Mã giảm giá không tồn tại hoặc đã bị tắt.');
        $bay_gio = time();
        if ($v['ngay_bat_dau'] && strtotime($v['ngay_bat_dau']) > $bay_gio) return $this->loi_voucher('Mã giảm giá chưa đến thời gian áp dụng.');
        if ($v['ngay_het_han'] && strtotime($v['ngay_het_han']) < $bay_gio) return $this->loi_voucher('Mã giảm giá đã hết hạn.');
        if ($v['so_luong'] !== null && (int)$v['da_dung'] >= (int)$v['so_luong']) return $this->loi_voucher('Mã giảm giá đã hết lượt sử dụng.');
        if ($tam_tinh < (float)$v['don_toi_thieu']) return $this->loi_voucher('Đơn hàng cần tối thiểu ' . tien($v['don_toi_thieu']) . ' để dùng mã này.');

        $da_dung = (int)$this->gia_tri("SELECT COUNT(*) FROM donhang WHERE voucher_id = " . (int)$v['voucher_id'] .
            " AND nguoidung_id = " . (int)$user_id . " AND trangthai_donhang <> 'DaHuy'");
        if ($da_dung >= (int)$v['gioi_han_moi_nguoi']) return $this->loi_voucher('Bạn đã dùng hết số lượt cho mã này.');

        if ($v['loai'] === 'FreeShip') {
            $giam = $ship;
            if ($giam <= 0) return $this->loi_voucher('Đơn của bạn đã được miễn phí vận chuyển, không cần dùng mã này.');
        } elseif ($v['loai'] === 'PhanTram') {
            $giam = floor($tam_tinh * (float)$v['gia_tri'] / 100);
            if ($v['giam_toi_da'] !== null) $giam = min($giam, (float)$v['giam_toi_da']);
        } else {
            $giam = (float)$v['gia_tri'];
        }
        $giam = max(0, min($giam, $tam_tinh + $ship));
        return array('ok' => true, 'msg' => 'Đã áp dụng mã ' . $v['ma_voucher'] . '.', 'discount' => $giam, 'voucher' => $v);
    }

    // Mã đang chạy, hiện ở trang chủ
    function ListVoucherDangChay($sl = 4) {
        return $this->kq("SELECT * FROM voucher
             WHERE trang_thai = 'HoatDong'
               AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= NOW())
               AND (ngay_het_han IS NULL OR ngay_het_han >= NOW())
               AND (so_luong IS NULL OR da_dung < so_luong)
             ORDER BY voucher_id LIMIT " . max(1, (int)$sl));
    }

    function ListVoucher() {
        return $this->kq("SELECT * FROM voucher ORDER BY voucher_id DESC");
    }

    // Phần chung của INSERT/UPDATE bảng voucher
    private function voucher_set_sql($d) {
        $loai = array_key_exists($d['loai'], LOAI_VOUCHER) ? $d['loai'] : 'SoTien';
        return "ma_voucher = " . $this->chuoi(chuan_ma($d['ma_voucher'])) .
               ", mo_ta = " . $this->chuoi_null($d['mo_ta']) .
               ", loai = " . $this->chuoi($loai) .
               ", gia_tri = " . ($loai === 'FreeShip' ? "0" : $this->so($d['gia_tri'])) .
               ", giam_toi_da = " . (($d['giam_toi_da'] === '' || $d['giam_toi_da'] === null) ? "NULL" : $this->so($d['giam_toi_da'])) .
               ", don_toi_thieu = " . (($d['don_toi_thieu'] === '' || $d['don_toi_thieu'] === null) ? "0" : $this->so($d['don_toi_thieu'])) .
               ", so_luong = " . $this->so_null($d['so_luong']) .
               ", gioi_han_moi_nguoi = " . max(1, (int)$d['gioi_han_moi_nguoi']) .
               ", ngay_bat_dau = " . $this->chuoi_null($d['ngay_bat_dau']) .
               ", ngay_het_han = " . $this->chuoi_null($d['ngay_het_han']) .
               ", trang_thai = " . ($d['trang_thai'] === 'Tat' ? "'Tat'" : "'HoatDong'");
    }

    function ThemVoucher($d) {
        $this->chay("INSERT INTO voucher SET " . $this->voucher_set_sql($d));
        return $this->id_moi();
    }

    function SuaVoucher($id, $d) {
        $this->chay("UPDATE voucher SET " . $this->voucher_set_sql($d) . " WHERE voucher_id = " . (int)$id);
    }

    function TrungMaVoucher($ma, $except_id = null) {
        return (int)$this->gia_tri("SELECT COUNT(*) FROM voucher WHERE ma_voucher = " . $this->chuoi(chuan_ma($ma)) .
            " AND voucher_id <> " . (int)$except_id) > 0;
    }

    function DoiTrangThaiVoucher($id, $trangthai) {
        $this->chay("UPDATE voucher SET trang_thai = " . ($trangthai === 'Tat' ? "'Tat'" : "'HoatDong'") . " WHERE voucher_id = " . (int)$id);
    }

    // Voucher đã có người dùng thì không xóa (chỉ tắt) để giữ lịch sử. 'deleted' | 'used' | 'missing'
    function XoaVoucher($id) {
        $v = $this->LayVoucher($id);
        if (!$v) return 'missing';
        $n = (int)$this->gia_tri("SELECT COUNT(*) FROM donhang WHERE voucher_id = " . (int)$id);
        if ($n > 0 || (int)$v['da_dung'] > 0) return 'used';
        $this->chay("DELETE FROM voucher WHERE voucher_id = " . (int)$id);
        return 'deleted';
    }

    // ================= BÁO CÁO =================
    // đổi 1 dòng thống kê sang số
    private function ep_so($x) {
        return array('total' => (float)$x['total'], 'cur' => (float)$x['cur'], 'prev' => (float)$x['prev']);
    }

    // 3 thẻ thống kê: khách hàng / đơn hàng / doanh thu (tổng, tháng này, tháng trước)
    function ThongKeTongQuan() {
        $thang_nay = date('Y-m-01');
        $thang_truoc = date('Y-m-01', strtotime('first day of last month'));
        $a = $this->chuoi($thang_nay);
        $b = $this->chuoi($thang_truoc);

        $u = $this->mot("SELECT COUNT(*) AS total, COALESCE(SUM(ngay_tao >= $a), 0) AS cur,
                    COALESCE(SUM(ngay_tao >= $b AND ngay_tao < $a), 0) AS prev
             FROM nguoidung WHERE vai_tro = 'KhachHang'");
        $o = $this->mot("SELECT COUNT(*) AS total, COALESCE(SUM(ngay_tao >= $a), 0) AS cur,
                    COALESCE(SUM(ngay_tao >= $b AND ngay_tao < $a), 0) AS prev
             FROM donhang");
        $r = $this->mot("SELECT COALESCE(SUM{$this->tien_don}, 0) AS total,
                    COALESCE(SUM(CASE WHEN o.ngay_tao >= $a THEN {$this->tien_don} ELSE 0 END), 0) AS cur,
                    COALESCE(SUM(CASE WHEN o.ngay_tao >= $b AND o.ngay_tao < $a THEN {$this->tien_don} ELSE 0 END), 0) AS prev
             FROM donhang o WHERE o.trangthai_donhang IN {$this->tt_doanh_thu}");
        return array('users' => $this->ep_so($u), 'orders' => $this->ep_so($o), 'revenue' => $this->ep_so($r));
    }

    // Doanh thu + số đơn theo từng ngày trong $so_ngay ngày gần nhất (ngày không có đơn = 0)
    function ThongKeTheoNgay($so_ngay) {
        $so_ngay = max(1, (int)$so_ngay);
        $tu = date('Y-m-d', strtotime('-' . ($so_ngay - 1) . ' days'));
        $kq = $this->kq("SELECT DATE(o.ngay_tao) AS d, COUNT(*) AS cnt,
                    SUM(CASE WHEN o.trangthai_donhang IN {$this->tt_doanh_thu} THEN {$this->tien_don} ELSE 0 END) AS rev
             FROM donhang o WHERE o.ngay_tao >= " . $this->chuoi($tu . ' 00:00:00') . " GROUP BY DATE(o.ngay_tao)");
        $theo_ngay = array();
        while ($r = $kq->fetch_assoc()) {
            $theo_ngay[$r['d']] = $r;
        }
        $nhan = array(); $doanhthu = array(); $sodon = array();
        for ($i = $so_ngay - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime('-' . $i . ' days'));
            $nhan[]     = date('d/m', strtotime($d));
            $doanhthu[] = isset($theo_ngay[$d]) ? (float)$theo_ngay[$d]['rev'] : 0;
            $sodon[]    = isset($theo_ngay[$d]) ? (int)$theo_ngay[$d]['cnt'] : 0;
        }
        return array('labels' => $nhan, 'revenue' => $doanhthu, 'orders' => $sodon);
    }
}
