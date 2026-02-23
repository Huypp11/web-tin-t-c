
# 📰 WEBSITE TIN TỨC 24H

## 🎯 Giới thiệu
Website tin tức đầy đủ chức năng với thiết kế hiện đại, phân quyền Admin/User, được xây dựng bằng PHP, CSS và MySQL.

## ✨ Tính năng chính

### 👨‍💼 ADMIN
- ✅ Thêm, sửa, xóa tin tức
- ✅ Tìm kiếm & lọc tin tức
- ✅ Quản lý danh mục
- ✅ Dashboard thống kê
- ✅ Phân quyền người dùng

### 👤 USER  
- ✅ Đọc tin tức
- ✅ Tìm kiếm tin tức
- ✅ Lọc theo danh mục
- ✅ Xem tin liên quan
- ❌ KHÔNG được thêm/sửa/xóa tin

## 🚀 Cài đặt nhanh

### Yêu cầu
- XAMPP (PHP 7.4+, MySQL)
- Trình duyệt web

### Các bước
1. **Cài XAMPP** từ https://www.apachefriends.org/
2. **Khởi động** Apache và MySQL trong XAMPP
3. **Copy** tất cả file vào `C:\xampp\htdocs\news_website\`
4. **Tạo database**:
   - Vào http://localhost/phpmyadmin
   - Tạo database tên: `news_website`
   - Import file `news_website.sql`
5. **Truy cập**: http://localhost/news_website

## 🔐 Tài khoản demo

### Admin
```
Username: admin
Password: 123456
```

### User
```
Username: user1
Password: 123456
```

## 📁 Cấu trúc thư mục
```
news_website/
├── admin/              # Trang quản trị
│   ├── dashboard.php   # Trang chủ admin
│   ├── news-list.php   # Danh sách tin
│   ├── news-create.php # Thêm tin
│   └── news-edit.php   # Sửa tin
├── assets/             # CSS, JS, hình ảnh
│   └── css/
│       ├── style.css   # CSS chính
│       └── admin.css   # CSS admin
├── config/             # Cấu hình
│   ├── database.php    # Kết nối DB
│   └── functions.php   # Hàm tiện ích
├── uploads/            # Upload files
├── index.php           # Trang chủ
├── login.php           # Đăng nhập
├── register.php        # Đăng ký
├── news-detail.php     # Chi tiết tin
├── logout.php          # Đăng xuất
└── news_website.sql    # Database
```

## 🎨 Thiết kế

- **Font chữ**: Archivo (primary), Crimson Pro (secondary)
- **Màu sắc**: 
  - Primary: #0A2540 (xanh đậm)
  - Secondary: #FF6B35 (cam)
  - Accent: #F7931E (vàng cam)
- **Responsive**: Tương thích mọi thiết bị
- **Modern UI**: Thiết kế hiện đại, trực quan

## 📖 Hướng dẫn chi tiết

Xem file **`HUONG_DAN_CAI_DAT.md`** để biết hướng dẫn đầy đủ về:
- Cài đặt XAMPP chi tiết
- Cấu hình database
- Sử dụng các chức năng
- Giải quyết lỗi thường gặp
- Tùy chỉnh website

## 🛠️ Công nghệ sử dụng

- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3
- **Server**: Apache (XAMPP)

## 🔒 Bảo mật

- Mã hóa mật khẩu (bcrypt)
- Prepared statements (chống SQL injection)
- Escape HTML (chống XSS)
- Phân quyền user/admin
- Session management

## 📊 Database

8 bảng chính:
- `users` - Người dùng
- `categories` - Danh mục  
- `news` - Tin tức
- `comments` - Bình luận

Dữ liệu mẫu:
- 3 users (1 admin, 2 users)
- 8 categories
- 8 tin tức
- 5 comments

## 💡 Ghi chú

- Website demo cho mục đích học tập
- Nên đổi password admin sau khi cài
- Backup database thường xuyên
- Cần cấu hình bảo mật thêm cho production


=======
# web-tin-t-c

