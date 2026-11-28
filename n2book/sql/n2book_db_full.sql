-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- N2BOOK: FILE DB ĐẦY ĐỦ (đã gồm voucher, hủy đơn/hoàn tiền, ngay_tao, ảnh bìa khớp) - import để tạo mới hoàn toàn
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

CREATE DATABASE IF NOT EXISTS `n2book_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `n2book_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `n2book_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `chitiet_donhang`
--

CREATE TABLE `chitiet_donhang` (
  `chitiet_donhang_id` int(11) NOT NULL,
  `donhang_id` int(11) NOT NULL,
  `sanpham_id` int(11) NOT NULL,
  `so_luong` int(11) NOT NULL,
  `don_gia` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitiet_donhang`
--

INSERT INTO `chitiet_donhang` (`chitiet_donhang_id`, `donhang_id`, `sanpham_id`, `so_luong`, `don_gia`) VALUES
(1, 1, 1, 2, 110000.00),
(2, 1, 2, 1, 110000.00),
(3, 2, 3, 1, 250000.00),
(4, 3, 4, 3, 85000.00),
(5, 3, 5, 1, 150000.00);

-- --------------------------------------------------------

--
-- Table structure for table `chitiet_giohang`
--

CREATE TABLE `chitiet_giohang` (
  `chitiet_giohang_id` int(11) NOT NULL,
  `giohang_id` int(11) NOT NULL,
  `sanpham_id` int(11) NOT NULL,
  `so_luong` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitiet_giohang`
--

INSERT INTO `chitiet_giohang` (`chitiet_giohang_id`, `giohang_id`, `sanpham_id`, `so_luong`) VALUES
(1, 1, 1, 2),
(2, 1, 2, 1),
(3, 2, 3, 1);

-- --------------------------------------------------------

--
-- Table structure for table `chitiet_sanpham`
--

CREATE TABLE `chitiet_sanpham` (
  `chitiet_sanpham_id` int(11) NOT NULL,
  `sanpham_id` int(11) NOT NULL,
  `ten_sanpham` varchar(255) NOT NULL,
  `tac_gia` varchar(255) DEFAULT NULL,
  `nha_xuat_ban` varchar(255) DEFAULT NULL,
  `nam_xuat_ban` int(11) DEFAULT NULL,
  `so_trang` int(11) DEFAULT NULL,
  `ngon_ngu` varchar(50) DEFAULT NULL,
  `trong_luong` int(11) DEFAULT NULL,
  `dinh_dang` enum('BiaMem','BiaCung') DEFAULT 'BiaMem',
  `mo_ta_chi_tiet` text DEFAULT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitiet_sanpham`
--

INSERT INTO `chitiet_sanpham` (`chitiet_sanpham_id`, `sanpham_id`, `ten_sanpham`, `tac_gia`, `nha_xuat_ban`, `nam_xuat_ban`, `so_trang`, `ngon_ngu`, `trong_luong`, `dinh_dang`, `mo_ta_chi_tiet`, `hinh_anh`) VALUES
(1, 1, 'Đắc Nhân Tâm', 'Dale Carnegie', 'NXB Tổng Hợp TP.HCM', 2021, 320, 'Tiếng Việt', 350, 'BiaMem', 'Đắc Nhân Tâm đưa ra những lời khuyên về cách ứng xử và giao tiếp để đạt thành công.', NULL),
(2, 2, 'Nhà Giả Kim', 'Paulo Coelho', 'NXB Hội Nhà Văn', 2020, 225, 'Tiếng Việt', 250, 'BiaMem', 'Tất cả những trải nghiệm giúp Santiago nhận ra ý nghĩa sâu sắc của cuộc đời.', NULL),
(3, 3, 'Tuổi Trẻ Đáng Giá Bao Nhiêu', 'Rosie Nguyễn', 'NXB Hội Nhà Văn', 2018, 292, 'Tiếng Việt', 300, 'BiaMem', 'Sách gồm 5 phần: Tự học, Học gì, Làm gì, Đi đâu và Đam đam.', NULL),
(4, 4, 'Tư Duy Nhanh Và Chậm', 'Daniel Kahneman', 'NXB Thế Giới', 2019, 612, 'Tiếng Việt', 650, 'BiaCung', 'Tổng hợp nghiên cứu giúp chúng ta hiểu về hai hệ thống tư duy.', NULL),
(5, 5, 'Cây Cam Ngọt Của Tôi', 'José Mauro de Vasconcelos', 'NXB Hội Nhà Văn', 2020, 244, 'Tiếng Việt', 280, 'BiaMem', 'Mẫu chuyện đậm chất văn học Brazil về tình yêu thương và trưởng thành.', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `danhgia`
--

CREATE TABLE `danhgia` (
  `danhgia_id` int(11) NOT NULL,
  `sanpham_id` int(11) NOT NULL,
  `nguoidung_id` int(11) NOT NULL,
  `so_sao` tinyint(4) DEFAULT NULL CHECK (`so_sao` between 1 and 5),
  `noi_dung` text DEFAULT NULL,
  `ngay_danhgia` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `danhgia`
--

INSERT INTO `danhgia` (`danhgia_id`, `sanpham_id`, `nguoidung_id`, `so_sao`, `noi_dung`, `ngay_danhgia`) VALUES
(1, 1, 1, 5, 'Sách đóng gói cẩn thận, bìa đẹp và giao hàng rất nhanh!', '2026-09-11 10:30:00'),
(2, 2, 2, 4, 'Nội dung sách bổ ích nhưng góc bìa hơi nhăn nhẹ.', '2026-09-12 14:15:00'),
(3, 3, 1, 5, 'Tác giả viết rất dễ hiểu, xứng đáng 5 sao.', '2026-09-15 09:00:00'),
(4, 4, 2, 3, 'Chất lượng giấy trung bình, kiến thức ở mức tạm ổn.', '2026-09-20 16:45:00'),
(5, 5, 1, 5, 'Sách chuẩn như mô tả, shop tư vấn nhiệt tình.', '2026-09-25 11:20:00');

-- --------------------------------------------------------

--
-- Table structure for table `danhmuc`
--

CREATE TABLE `danhmuc` (
  `danhmuc_id` int(11) NOT NULL,
  `ten_danhmuc` varchar(255) NOT NULL,
  `mo_ta` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `danhmuc`
--

INSERT INTO `danhmuc` (`danhmuc_id`, `ten_danhmuc`, `mo_ta`) VALUES
(1, 'Sách Kinh Tế', 'Sách về quản trị, tài chính, đầu tư và khởi nghiệp'),
(2, 'Sách Văn Học', 'Tiểu thuyết, truyện ngắn, thơ ca trong và ngoài nước'),
(3, 'Sách Kỹ Năng', 'Phát triển bản thân, giao tiếp và quản lý thời gian');

-- --------------------------------------------------------

--
-- Table structure for table `donhang`
--

CREATE TABLE `donhang` (
  `donhang_id` int(11) NOT NULL,
  `nguoidung_id` int(11) DEFAULT NULL,
  `ma_donhang` varchar(50) NOT NULL,
  `ten_khachhang` varchar(255) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `dia_chi_giao` text NOT NULL,
  `tong_tien` decimal(12,2) NOT NULL,
  `phi_vanchuyen` decimal(12,2) DEFAULT 0.00,
  `phuongthuc_thanhtoan` enum('COD','ChuyenKhoan','ViDienTu') DEFAULT 'COD',
  `trangthai_donhang` enum('ChoXuLy','DaThanhToan','DangGiao','DaGiao','DaHuy') DEFAULT 'ChoXuLy',
  `ngay_tao` datetime DEFAULT current_timestamp(),
  `giam_gia` decimal(12,2) NOT NULL DEFAULT 0.00,
  `voucher_id` int(11) DEFAULT NULL,
  `ma_voucher` varchar(50) DEFAULT NULL,
  `ly_do_huy` varchar(255) DEFAULT NULL,
  `ngay_huy` datetime DEFAULT NULL,
  `hoan_tien` tinyint(4) NOT NULL DEFAULT 0 COMMENT '0: không | 1: cần hoàn tiền | 2: đã hoàn tiền'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donhang`
--

INSERT INTO `donhang` (`donhang_id`, `nguoidung_id`, `ma_donhang`, `ten_khachhang`, `so_dien_thoai`, `dia_chi_giao`, `tong_tien`, `phi_vanchuyen`, `phuongthuc_thanhtoan`, `trangthai_donhang`, `ngay_tao`, `giam_gia`) VALUES
(1, 1, 'DH202601', 'Nguyễn Văn A', '0901234567', '123 Đường Lê Lợi, Q.1, TP.HCM', 330000.00, 0.00, 'COD', 'DangGiao', '2026-09-10 08:30:00', 0.00),
(2, 2, 'DH202602', 'Trần Thị B', '0912345678', '456 Đường Nguyễn Huệ, Q.1, TP.HCM', 250000.00, 15000.00, 'ChuyenKhoan', 'DaThanhToan', '2026-09-11 14:20:00', 0.00),
(3, 1, 'DH202603', 'Nguyễn Văn A', '0901234567', '123 Đường Lê Lợi, Q.1, TP.HCM', 405000.00, 0.00, 'ViDienTu', 'ChoXuLy', '2026-09-12 19:10:00', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `giohang`
--

CREATE TABLE `giohang` (
  `giohang_id` int(11) NOT NULL,
  `nguoidung_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `giohang`
--

INSERT INTO `giohang` (`giohang_id`, `nguoidung_id`) VALUES
(1, 1),
(2, 2);

-- --------------------------------------------------------

--
-- Table structure for table `nguoidung`
--

CREATE TABLE `nguoidung` (
  `nguoidung_id` int(11) NOT NULL,
  `ho_ten` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `anh_dai_dien` varchar(255) DEFAULT NULL,
  `dia_chi` text DEFAULT NULL,
  `vai_tro` enum('QuanTri','KhachHang') DEFAULT 'KhachHang',
  `trang_thai` enum('HoatDong','BiKhoa') DEFAULT 'HoatDong',
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nguoidung`
--

INSERT INTO `nguoidung` (`nguoidung_id`, `ho_ten`, `email`, `so_dien_thoai`, `mat_khau`, `anh_dai_dien`, `dia_chi`, `vai_tro`, `trang_thai`, `ngay_tao`) VALUES
(1, 'Nguyễn Văn A', 'nguyenvana@gmail.com', '0901234567', '123456', 'avatar1.png', '123 Đường Lê Lợi, Q.1, TP.HCM', 'KhachHang', 'HoatDong', '2026-09-01 08:00:00'),
(2, 'Trần Thị B', 'tranthib@gmail.com', '0912345678', '123456', 'avatar2.png', '456 Đường Nguyễn Huệ, Q.1, TP.HCM', 'KhachHang', 'HoatDong', '2026-09-01 09:00:00'),
(3, 'N2BOOK Admin', 'admin@n2book.com', '0988888888', 'admin123', 'admin.png', 'Hệ thống N2BOOK', 'QuanTri', 'HoatDong', '2026-09-01 08:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `sanpham`
--

CREATE TABLE `sanpham` (
  `sanpham_id` int(11) NOT NULL,
  `danhmuc_id` int(11) DEFAULT NULL,
  `ten_sanpham` varchar(255) NOT NULL,
  `gia_ban` decimal(12,2) NOT NULL,
  `soluong_ton` int(11) DEFAULT 0,
  `mo_ta_ngan` text DEFAULT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL,
  `trang_thai` enum('ConHang','HetHang') DEFAULT 'ConHang'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sanpham`
--

INSERT INTO `sanpham` (`sanpham_id`, `danhmuc_id`, `ten_sanpham`, `gia_ban`, `soluong_ton`, `mo_ta_ngan`, `hinh_anh`, `trang_thai`) VALUES
(1, 1, 'Đắc Nhân Tâm', 110000.00, 50, 'Sách kỹ năng sống và giao tiếp kinh điển', 'dacnhantam.jpg', 'ConHang'),
(2, 1, 'Nhà Giả Kim', 110000.00, 30, 'Hành trình theo đuổi ước mơ của Santiago', 'nhagiakim.jpg', 'ConHang'),
(3, 2, 'Tuổi Trẻ Đáng Giá Bao Nhiêu', 250000.00, 20, 'Cuốn sách truyền cảm hứng cho giới trẻ', 'tuoitredanggiabaonhieu.jpg', 'ConHang'),
(4, 3, 'Tư Duy Nhanh Và Chậm', 85000.00, 0, 'Phân tích cách con người suy nghĩ và đưa ra quyết định', NULL, 'HetHang'),
(5, 2, 'Cây Cam Ngọt Của Tôi', 150000.00, 15, 'Câu chuyện cảm động về cậu bé Zezé', 'caycamngotcuatoi.jpg', 'ConHang');

--
-- Table structure for table `voucher` (mã giảm giá)
--

CREATE TABLE `voucher` (
  `voucher_id` int(11) NOT NULL AUTO_INCREMENT,
  `ma_voucher` varchar(50) NOT NULL,
  `mo_ta` varchar(255) DEFAULT NULL,
  `loai` enum('SoTien','PhanTram','FreeShip') NOT NULL DEFAULT 'SoTien',
  `gia_tri` decimal(12,2) NOT NULL DEFAULT 0.00,
  `giam_toi_da` decimal(12,2) DEFAULT NULL,
  `don_toi_thieu` decimal(12,2) NOT NULL DEFAULT 0.00,
  `so_luong` int(11) DEFAULT NULL,
  `da_dung` int(11) NOT NULL DEFAULT 0,
  `gioi_han_moi_nguoi` int(11) NOT NULL DEFAULT 1,
  `ngay_bat_dau` datetime DEFAULT NULL,
  `ngay_het_han` datetime DEFAULT NULL,
  `trang_thai` enum('HoatDong','Tat') NOT NULL DEFAULT 'HoatDong',
  PRIMARY KEY (`voucher_id`),
  UNIQUE KEY `ma_voucher` (`ma_voucher`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `voucher` (`ma_voucher`,`mo_ta`,`loai`,`gia_tri`,`giam_toi_da`,`don_toi_thieu`,`so_luong`,`gioi_han_moi_nguoi`,`ngay_het_han`) VALUES
('N2BOOK10K',   'Giảm 10.000đ cho mọi đơn',                       'SoTien',   10000, NULL,  0,      NULL, 1, '2027-12-31 23:59:59'),
('FREESHIP150K','Miễn phí vận chuyển cho đơn từ 50.000đ',         'FreeShip', 0,     NULL,  50000,  NULL, 1, '2027-12-31 23:59:59'),
('FLASH2026',   'Giảm 20% (tối đa 50.000đ) cho đơn từ 100.000đ',  'PhanTram', 20,    50000, 100000, 100,  1, '2027-12-31 23:59:59'),
('BOOKSET50K',  'Giảm 50.000đ cho đơn từ 300.000đ',               'SoTien',   50000, NULL,  300000, NULL, 1, '2027-12-31 23:59:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `chitiet_donhang`
--
ALTER TABLE `chitiet_donhang`
  ADD PRIMARY KEY (`chitiet_donhang_id`),
  ADD KEY `donhang_id` (`donhang_id`),
  ADD KEY `sanpham_id` (`sanpham_id`);

--
-- Indexes for table `chitiet_giohang`
--
ALTER TABLE `chitiet_giohang`
  ADD PRIMARY KEY (`chitiet_giohang_id`),
  ADD KEY `giohang_id` (`giohang_id`),
  ADD KEY `sanpham_id` (`sanpham_id`);

--
-- Indexes for table `chitiet_sanpham`
--
ALTER TABLE `chitiet_sanpham`
  ADD PRIMARY KEY (`chitiet_sanpham_id`),
  ADD UNIQUE KEY `uq_chitiet_sanpham` (`sanpham_id`);

--
-- Indexes for table `danhgia`
--
ALTER TABLE `danhgia`
  ADD PRIMARY KEY (`danhgia_id`),
  ADD UNIQUE KEY `uq_danhgia_nguoi_sach` (`sanpham_id`,`nguoidung_id`),
  ADD KEY `nguoidung_id` (`nguoidung_id`);

--
-- Indexes for table `danhmuc`
--
ALTER TABLE `danhmuc`
  ADD PRIMARY KEY (`danhmuc_id`);

--
-- Indexes for table `donhang`
--
ALTER TABLE `donhang`
  ADD PRIMARY KEY (`donhang_id`),
  ADD UNIQUE KEY `ma_donhang` (`ma_donhang`),
  ADD KEY `nguoidung_id` (`nguoidung_id`),
  ADD KEY `idx_donhang_ngay_tao` (`ngay_tao`),
  ADD KEY `idx_donhang_trangthai` (`trangthai_donhang`),
  ADD KEY `idx_donhang_voucher` (`voucher_id`);

--
-- Indexes for table `giohang`
--
ALTER TABLE `giohang`
  ADD PRIMARY KEY (`giohang_id`),
  ADD KEY `nguoidung_id` (`nguoidung_id`);

--
-- Indexes for table `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD PRIMARY KEY (`nguoidung_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uq_nguoidung_sdt` (`so_dien_thoai`);

--
-- Indexes for table `sanpham`
--
ALTER TABLE `sanpham`
  ADD PRIMARY KEY (`sanpham_id`),
  ADD KEY `danhmuc_id` (`danhmuc_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `chitiet_donhang`
--
ALTER TABLE `chitiet_donhang`
  MODIFY `chitiet_donhang_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `chitiet_giohang`
--
ALTER TABLE `chitiet_giohang`
  MODIFY `chitiet_giohang_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `chitiet_sanpham`
--
ALTER TABLE `chitiet_sanpham`
  MODIFY `chitiet_sanpham_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `danhgia`
--
ALTER TABLE `danhgia`
  MODIFY `danhgia_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `danhmuc`
--
ALTER TABLE `danhmuc`
  MODIFY `danhmuc_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `donhang`
--
ALTER TABLE `donhang`
  MODIFY `donhang_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `giohang`
--
ALTER TABLE `giohang`
  MODIFY `giohang_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `nguoidung`
--
ALTER TABLE `nguoidung`
  MODIFY `nguoidung_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sanpham`
--
ALTER TABLE `sanpham`
  MODIFY `sanpham_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chitiet_donhang`
--
ALTER TABLE `chitiet_donhang`
  ADD CONSTRAINT `chitiet_donhang_ibfk_1` FOREIGN KEY (`donhang_id`) REFERENCES `donhang` (`donhang_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chitiet_donhang_ibfk_2` FOREIGN KEY (`sanpham_id`) REFERENCES `sanpham` (`sanpham_id`) ON DELETE CASCADE;

--
-- Constraints for table `chitiet_giohang`
--
ALTER TABLE `chitiet_giohang`
  ADD CONSTRAINT `chitiet_giohang_ibfk_1` FOREIGN KEY (`giohang_id`) REFERENCES `giohang` (`giohang_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chitiet_giohang_ibfk_2` FOREIGN KEY (`sanpham_id`) REFERENCES `sanpham` (`sanpham_id`) ON DELETE CASCADE;

--
-- Constraints for table `chitiet_sanpham`
--
ALTER TABLE `chitiet_sanpham`
  ADD CONSTRAINT `chitiet_sanpham_ibfk_1` FOREIGN KEY (`sanpham_id`) REFERENCES `sanpham` (`sanpham_id`) ON DELETE CASCADE;

--
-- Constraints for table `danhgia`
--
ALTER TABLE `danhgia`
  ADD CONSTRAINT `danhgia_ibfk_1` FOREIGN KEY (`sanpham_id`) REFERENCES `sanpham` (`sanpham_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `danhgia_ibfk_2` FOREIGN KEY (`nguoidung_id`) REFERENCES `nguoidung` (`nguoidung_id`) ON DELETE CASCADE;

--
-- Constraints for table `donhang`
--
ALTER TABLE `donhang`
  ADD CONSTRAINT `donhang_ibfk_1` FOREIGN KEY (`nguoidung_id`) REFERENCES `nguoidung` (`nguoidung_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_donhang_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `voucher` (`voucher_id`) ON DELETE SET NULL;

--
-- Constraints for table `giohang`
--
ALTER TABLE `giohang`
  ADD CONSTRAINT `giohang_ibfk_1` FOREIGN KEY (`nguoidung_id`) REFERENCES `nguoidung` (`nguoidung_id`) ON DELETE CASCADE;

--
-- Constraints for table `sanpham`
--
ALTER TABLE `sanpham`
  ADD CONSTRAINT `sanpham_ibfk_1` FOREIGN KEY (`danhmuc_id`) REFERENCES `danhmuc` (`danhmuc_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
