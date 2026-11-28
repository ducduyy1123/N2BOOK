<?php
// process.php - xử lý form ĐĂNG NHẬP và ĐĂNG XUẤT (giống bài thầy: form gửi về process.php)
include("ham.php");

// ===== Xu ly dang nhap =====
if (isset($_POST['login']))
{
    $user = trim($_POST['username']);
    $pass = $_POST['password'];
    $next = trang_an_toan(isset($_POST['next']) ? $_POST['next'] : '', '');

    $kq = $db->XuLyDangNhap($user);          // tìm user theo email / số điện thoại -> recordset
    if (mysqli_num_rows($kq) > 0)            // có user này không?
    {
        $row = $kq->fetch_assoc();
        if ($row['trang_thai'] == 'BiKhoa')
        {
            flash('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
            chuyen('login.php');
        }
        if ($db->KiemTraMatKhau($row, $pass))    // đúng mật khẩu
        {
            $row = $db->LayNguoiDung($row['nguoidung_id']);   // lấy lại (mật khẩu có thể vừa được mã hóa)
            luu_dang_nhap($row);                 // lưu vào biến session: id, hoten, vaitro
            if (isset($_POST['rem']))            // tick "Ghi nhớ đăng nhập" -> lưu cookie 7 ngày
            {
                nho_dang_nhap($row);
            }
            // Admin vào trang quản trị; khách về trang đang xem dở hoặc trang chủ
            chuyen($next != '' ? $next : (la_admin() ? 'admin/dashboard.php' : 'index.php'));
        }
    }
    flash('error', 'Email/Số điện thoại hoặc mật khẩu không đúng.');
    chuyen('login.php');
}

// ===== Xu ly dang xuat =====
if (isset($_GET['thoat']))
{
    dang_xuat();                              // xóa session + cookie
    chuyen('login.php');
}

chuyen('index.php');
