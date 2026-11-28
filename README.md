# N2BOOK – Website Bán Sách Trực Tuyến

## 1. Giới thiệu

N2BOOK là hệ thống website bán sách trực tuyến được phát triển bằng PHP và MySQL, kết hợp HTML, CSS và JavaScript.

Dự án được xây dựng nhằm mô phỏng quy trình hoạt động của một website thương mại điện tử, cho phép người dùng tìm kiếm, xem thông tin sản phẩm, quản lý giỏ hàng và thực hiện đặt hàng trực tuyến.

Hệ thống bao gồm giao diện dành cho khách hàng và khu vực quản trị, hỗ trợ quản lý các hoạt động của website.

## 2. Công nghệ sử dụng

| Công nghệ | Mục đích |
|---|---|
| PHP | Xử lý logic phía máy chủ |
| MySQL | Quản lý và lưu trữ dữ liệu |
| HTML5 | Xây dựng cấu trúc trang web |
| CSS3 | Thiết kế giao diện |
| JavaScript | Xử lý tương tác phía người dùng |
| XAMPP | Môi trường phát triển và chạy ứng dụng cục bộ |

## 3. Chức năng hệ thống

### 3.1. Chức năng khách hàng

- Đăng ký và đăng nhập tài khoản.
- Hiển thị danh sách sản phẩm.
- Xem thông tin chi tiết sản phẩm.
- Quản lý giỏ hàng.
- Thực hiện quy trình đặt hàng.
- Xử lý quy trình thanh toán.
- Quản lý thông tin hồ sơ cá nhân.
- Hiển thị kết quả đặt hàng.

### 3.2. Chức năng quản trị

Hệ thống cung cấp khu vực quản trị riêng tại thư mục `admin/`, phục vụ các nghiệp vụ quản lý và vận hành website theo những chức năng được triển khai trong dự án.

## 4. Cấu trúc thư mục

```text
N2BOOK/
│
├── n2book/
│   ├── admin/               # Khu vực quản trị
│   ├── assets/              # Tài nguyên giao diện
│   ├── includes/            # Các thành phần dùng chung
│   ├── sql/                 # Tệp cơ sở dữ liệu
│   ├── uploads/             # Tệp được tải lên
│   │
│   ├── cart-action.php      # Xử lý thao tác giỏ hàng
│   ├── cart.php             # Quản lý giỏ hàng
│   ├── checkout.php         # Xử lý đặt hàng
│   ├── dbcon.php            # Kết nối cơ sở dữ liệu
│   ├── ham.php              # Các hàm xử lý dùng chung
│   ├── index.php            # Trang chủ
│   ├── login.php            # Đăng nhập
│   ├── order-success.php    # Kết quả đặt hàng
│   ├── payment.php          # Thanh toán
│   ├── process.php          # Xử lý dữ liệu
│   ├── product-detail.php   # Chi tiết sản phẩm
│   ├── products.php         # Danh sách sản phẩm
│   ├── profile.php          # Thông tin cá nhân
│   └── register.php         # Đăng ký
│
└── README.md
```

## 5. Cài đặt và triển khai

### 5.1. Yêu cầu môi trường

- PHP.
- MySQL.
- Apache Web Server.
- XAMPP hoặc môi trường tương đương.
- Trình duyệt web.

### 5.2. Tải mã nguồn

Clone repository về máy tính:

```bash
git clone https://github.com/ducduyy1123/N2BOOK.git
```

Hoặc tải mã nguồn trực tiếp từ GitHub dưới dạng ZIP.

### 5.3. Thiết lập môi trường

Sao chép thư mục `n2book` vào thư mục `htdocs` của XAMPP.

Đường dẫn tham khảo:

```text
C:/xampp/htdocs/n2book/
```

Khởi động Apache và MySQL thông qua XAMPP Control Panel.

### 5.4. Thiết lập cơ sở dữ liệu

1. Truy cập phpMyAdmin tại `http://localhost/phpmyadmin`.
2. Tạo cơ sở dữ liệu theo tên được cấu hình trong mã nguồn.
3. Truy cập thư mục `n2book/sql/`.
4. Chọn tệp SQL tương ứng và thực hiện Import vào cơ sở dữ liệu.
5. Mở tệp `n2book/dbcon.php`.
6. Cập nhật thông tin kết nối MySQL phù hợp với môi trường đang sử dụng.

### 5.5. Khởi chạy ứng dụng

Sau khi hoàn tất cấu hình, truy cập địa chỉ:

```text
http://localhost/n2book/
```

Website được chạy trên môi trường máy chủ cục bộ.

## 6. Cơ sở dữ liệu

Các tệp liên quan đến cơ sở dữ liệu được lưu trữ trong thư mục:

```text
n2book/sql/
```

Người triển khai cần Import tệp SQL vào MySQL trước khi khởi chạy ứng dụng.

## 7. Lưu ý bảo mật

- Không công khai mật khẩu cơ sở dữ liệu hoặc thông tin xác thực cá nhân.
- Không đưa API Key và các thông tin nhạy cảm vào repository công khai.
- Sử dụng dữ liệu thử nghiệm khi trình diễn hệ thống.
- Kiểm tra quyền truy cập đối với các thư mục và tệp được tải lên.

## 8. Thông tin dự án

| Thuộc tính | Thông tin |
|---|---|
| Tên dự án | N2BOOK |
| Loại dự án | Website bán sách trực tuyến |
| Backend | PHP |
| Database | MySQL |
| Frontend | HTML, CSS, JavaScript |
| Môi trường phát triển | XAMPP |
| Source code | [GitHub Repository](https://github.com/ducduyy1123/N2BOOK) |

---

**N2BOOK – Website Bán Sách Trực Tuyến**

