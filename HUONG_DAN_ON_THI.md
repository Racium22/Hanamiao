# CẨM NANG ÔN THI & BẢO VỆ ĐỒ ÁN HANAMIAO

> **Mục tiêu tài liệu này:** Giúp bạn nắm chắc toàn bộ mã nguồn dự án **Tiệm hoa Hanamiao**, hiểu rõ từng đoạn PHP / JavaScript / SQL, biết cách **tìm đúng dòng code trong 3 giây** khi thầy chỉ vào bất kỳ nút nào trên màn hình, và tự tin trả lời các câu hỏi vấn đáp.

---

## MỤC LỤC
1. [Bức tranh tổng thể & quy luật tổ chức code](#1-bức-tranh-tổng-thể--quy-luật-tổ-chức-code)
2. [Cây thư mục đầy đủ kèm chú thích](#2-cây-thư-mục-đầy-đủ-kèm-chú-thích)
3. [Phím tắt tìm code trong 3 giây (VS Code & Trình duyệt)](#3-phím-tắt-tìm-code-trong-3-giây-vs-code--trình-duyệt)
4. [Cách truy vết: Thầy chỉ trên giao diện → Tìm ngay file trong code](#4-cách-truy-vết-thầy-chỉ-trên-giao-diện--tìm-ngay-file-trong-code)
5. [Hiểu sâu 5 phần thầy chắc chắn hỏi (SQL, PHP, CRUD, JS, Bảo mật)](#5-hiểu-sâu-5-phần-thầy-chắc-chắn-hỏi-sql-php-crud-js-bảo-mật)
6. [Các kịch bản thầy hay hỏi & câu trả lời mẫu](#6-các-kịch-bản-thầy-hay-hỏi--câu-trả-lời-mẫu)
7. [Tips & Tricks thực chiến khi ngồi bảo vệ](#7-tips--tricks-thực-chiến-khi-ngồi-bảo-vệ)

---

## 1. Bức tranh tổng thể & quy luật tổ chức code

* **Công nghệ sử dụng:** **PHP thuần + MySQL (PDO) + HTML/CSS + JavaScript thuần (Vanilla JS)**.
* **Kiến trúc dự án rất gọn, chỉ có 2 khu vực tách biệt:**
  1. **Storefront (Khách hàng):** `http://localhost/Hanamiao/` → chạy qua `index.php`.
  2. **Admin (Quản trị):** `http://localhost/Hanamiao/admin/` → chạy qua `admin/index.php`.
* **Quy luật vàng của toàn bộ dự án (nhớ đúng 1 câu là hiểu 80% code):**
  > **Hiển thị** nằm trong thư mục `pages/` — **Xử lý Thêm / Sửa / Xóa / Lưu** nằm trong thư mục `actions/` — **Hàm dùng chung** nằm trong `functions/` — **Cấu hình & Bảo mật** nằm trong `config/`.

---

## 2. Cây thư mục đầy đủ kèm chú thích

```text
Hanamiao/
├── index.php                          # Bộ điều hướng trung tâm (Front-Controller) trang Khách hàng (?page=...)
│
├── config/                            # [CẤU HÌNH CỐT LÕI - BẮT BUỘC PHẢI BIẾT]
│   ├── database.php                   # Kết nối MySQL bằng PDO (getConnection), utf8mb4, tắt emulate prepares
│   ├── auth.php                       # Session, đăng nhập/đăng xuất, kiểm tra login, CSRF Token
│   └── permission.php                 # Phân quyền động RBAC 5 bảng (hasPermission, requirePermission, trả 403)
│
├── database/                          # [CƠ SỞ DỮ LIỆU]
│   ├── hanamiao_bang.sql              # Tạo CSDL hanamiao_db & cấu trúc các bảng (InnoDB, khóa ngoại)
│   └── hanamiao_du_lieu.sql           # Nạp dữ liệu mẫu (tài khoản, quyền, menu, hoa, sản phẩm, đơn hàng...)
│
├── functions/                         # [HÀM XỬ LÝ DÙNG CHUNG]
│   ├── business_functions.php         # Toàn bộ nghiệp vụ chính: giá hiệu lực, tính tồn kho BOM, tìm/lọc/phân trang SP,
│   │                                  # giỏ hàng, tra cứu đơn, thông báo, sổ địa chỉ, trừ/hoàn kho FIFO
│   ├── helpers.php                    # Hàm tiện ích: h() chống XSS, formatMoney(), formatDate(), setFlash/getFlash, upload ảnh
│   ├── menu_functions.php             # Vẽ menu đa cấp đệ quy (inMenu, layMenuCon, inTuyChonCha)
│   └── menu_access.php                # Kiểm tra quyền mở từng mục menu sidebar theo vai trò (Enable/Disable)
│
├── components/                        # [THÀNH PHẦN GIAO DIỆN DÙNG LẠI - KHÁCH HÀNG]
│   ├── header.php                     # Phần đầu trang, thanh menu đa cấp, ô tìm kiếm, icon giỏ hàng & chuông thông báo
│   ├── footer.php                     # Chân trang & nhúng file JS (sweetalert2.all.min.js, app.js)
│   ├── product_card.php               # Thẻ hiển thị 1 sản phẩm (ảnh, tên, giá, nút thêm giỏ hàng AJAX)
│   ├── left.php                       # Cột bộ lọc bên trái (loại hoa, khoảng giá, thẻ dịp lễ...)
│   └── right.php                      # Cột phụ bên phải (nếu dùng)
│
├── pages/                             # [CÁC MÀN HÌNH HIỂN THỊ - KHÁCH HÀNG (READ)]
│   ├── home.php                       # Trang chủ: Hero banner slider, danh mục, sản phẩm nổi bật
│   ├── products.php                   # Danh sách sản phẩm có tìm kiếm, lọc đa điều kiện, sắp xếp, phân trang
│   ├── flower_types.php               # Xem sản phẩm theo loại hoa nguyên liệu
│   ├── product_detail.php             # Chi tiết 1 bó hoa: ảnh, giá hiện tại, thành phần số bông (BOM), nút +/- số lượng
│   ├── cart.php                       # Giỏ hàng: danh sách SP đã chọn, cập nhật số lượng, xóa món
│   ├── checkout.php                   # Đặt hàng: form người đặt/người nhận, chọn sổ địa chỉ, chốt đơn
│   ├── order_lookup.php               # Tra cứu trạng thái đơn hàng bằng Mã đơn + SĐT (không cần đăng nhập)
│   ├── login.php                      # Màn hình đăng nhập khách hàng
│   ├── register.php                   # Màn hình đăng ký tài khoản khách hàng
│   ├── profile.php                    # Thông tin cá nhân & đổi mật khẩu khách hàng
│   ├── addresses.php                  # Sổ địa chỉ giao hàng của khách
│   ├── my_orders.php                  # Lịch sử đơn hàng của khách đã đăng nhập (xem/hủy đơn)
│   └── about.php                      # Trang giới thiệu tiệm hoa
│
├── actions/                           # [XỬ LÝ FORM POST - KHÁCH HÀNG (CREATE / UPDATE / DELETE)]
│   ├── cart_action.php                # Thêm/sửa/xóa giỏ hàng trong $_SESSION['cart'] (hỗ trợ trả JSON cho AJAX)
│   ├── order_save.php                 # Lưu đơn hàng mới (DonHang + ChiTietDonHang) trong Transaction, tự tính lại giá ở server
│   ├── customer_order_action.php      # Khách tự hủy/cập nhật đơn hàng khi còn ở trạng thái cho phép
│   ├── login_action.php               # Xử lý đăng nhập (password_verify)
│   ├── register_action.php            # Xử lý đăng ký tài khoản mới (password_hash)
│   ├── logout_action.php              # Xử lý đăng xuất khách hàng
│   ├── profile_save.php               # Cập nhật thông tin cá nhân / đổi mật khẩu
│   └── address_save.php               # Thêm / sửa / xóa / đặt mặc định sổ địa chỉ
│
├── js/                                # [JAVASCRIPT PHÍA KHÁCH HÀNG]
│   ├── app.js                         # Toàn bộ JS Storefront: Slider, AJAX giỏ hàng + giỏ bay, +/- SL, SweetAlert2, bộ lọc
│   └── vendor/
│       ├── lucide.min.js              # Thư viện icon SVG chạy offline (local)
│       └── sweetalert2.all.min.js     # Thư viện hộp thoại thông báo & xác nhận đẹp chạy offline (local)
│
├── css/                               # [CSS PHÍA KHÁCH HÀNG - TÁCH BIỆT VỚI ADMIN]
│   ├── tokens.css                     # Biến màu sắc, font, khoảng cách (CSS Variables)
│   ├── fonts.css                      # Khai báo font Inter local
│   └── style.css                      # Toàn bộ giao diện trang khách hàng & responsive mobile
│
├── images/                            # Thư mục ảnh (banner/, hoa/, sanpham/, placeholder.svg)
│
└── admin/                             # ================= [KHU VỰC QUẢN TRỊ (ADMIN)] =================
    ├── index.php                      # Bộ điều hướng trung tâm Admin: kiểm tra đăng nhập + phân quyền RBAC (403)
    ├── login.php                      # Trang đăng nhập dành riêng cho Admin/Quản lý/Nhân viên
    ├── logout.php                     # Đăng xuất khu vực quản trị
    │
    ├── components/                    # [THÀNH PHẦN GIAO DIỆN DÙNG LẠI - ADMIN]
    │   ├── header.php                 # Thanh trên cùng Admin: nút mở menu mobile, chuông thông báo, tên tài khoản
    │   ├── sidebar.php                # Menu bên trái đọc động từ bảng Menu (ẩn/khóa mục không có quyền)
    │   └── footer.php                 # Chân trang Admin & nhúng lucide.min.js, sweetalert2, admin.js
    │
    ├── pages/                         # [CÁC MÀN HÌNH HIỂN THỊ - ADMIN (READ + FORM NHẬP)]
    │   ├── dashboard.php              # Tổng quan: thống kê nhanh, đơn mới, cảnh báo hoa tồn kho thấp
    │   ├── orders.php                 # Quản lý đơn hàng: xem danh sách, chi tiết, đổi trạng thái, tạo đơn tại quầy
    │   ├── reports.php                # Báo cáo thống kê doanh thu, đơn hàng, nhập kho, hao hụt
    │   ├── product_types.php          # Danh sách & form Loại sản phẩm
    │   ├── products.php               # Danh sách & form Sản phẩm hoa
    │   ├── product_detail.php         # Quản lý tổng hợp 1 SP: thông tin, tab Thành phần bó (BOM), tab Giá bán, Thẻ
    │   ├── product_bom.php            # Quản lý định mức hoa nguyên liệu cho bó hoa (ThanhPhanBo)
    │   ├── product_prices.php         # Quản lý lịch sử giá bán theo khoảng ngày (LichSuGia)
    │   ├── tags.php                   # Quản lý thẻ dịp lễ (Sinh nhật, Khai trương, Valentine...)
    │   ├── flower_types.php           # Quản lý loại hoa nguyên liệu
    │   ├── flowers.php                # Quản lý kho hoa tươi nguyên liệu (theo dõi SoLuongTon)
    │   ├── suppliers.php              # Quản lý nhà cung cấp hoa
    │   ├── imports.php                # Lập & xem lịch sử Phiếu nhập kho (dùng dòng động JS)
    │   ├── wastage.php                # Ghi nhận & xem lịch sử Phiếu hao hụt hoa hỏng (dùng dòng động JS)
    │   ├── menus.php                  # Quản lý cây menu đa cấp động (bảng Menu)
    │   ├── users.php                  # Quản lý người dùng & gán vai trò (bảng NguoiDung)
    │   ├── permissions.php            # Ma trận phân quyền RBAC tích chọn quyền cho từng vai trò (chỉ Admin)
    │   ├── notifications.php          # Trung tâm thông báo Admin
    │   └── profile.php                # Trang cá nhân của nhân viên/admin đang đăng nhập
    │
    ├── actions/                       # [XỬ LÝ FORM POST - ADMIN (CREATE / UPDATE / DELETE / TOGGLE)]
    │   ├── order_status_save.php      # Duyệt/chuyển trạng thái/hủy đơn → tự trừ kho hoặc hoàn kho FIFO bằng Transaction
    │   ├── order_create.php           # Tạo đơn hàng trực tiếp tại quầy từ trang Admin
    │   ├── product_type_save.php      # Thêm / sửa / khóa Loại sản phẩm
    │   ├── product_save.php           # Thêm / sửa / khóa Sản phẩm (kèm upload ảnh)
    │   ├── bom_save.php               # Thêm / sửa / xóa Thành phần bó hoa (ThanhPhanBo)
    │   ├── price_save.php             # Thêm đợt giá mới (tự động đóng ngày kết thúc của giá cũ trong Transaction)
    │   ├── tag_save.php               # Thêm / sửa / xóa Thẻ dịp lễ & gắn thẻ cho sản phẩm
    │   ├── flower_type_save.php       # Thêm / sửa / khóa Loại hoa nguyên liệu
    │   ├── flower_save.php            # Thêm / sửa / khóa Hoa nguyên liệu (kèm upload ảnh)
    │   ├── supplier_save.php          # Thêm / sửa / khóa Nhà cung cấp
    │   ├── import_save.php            # Lưu Phiếu nhập + Chi tiết nhập → CỘNG tồn kho Hoa (Transaction)
    │   ├── wastage_save.php           # Lưu Phiếu hao hụt + Chi tiết → TRỪ tồn kho Hoa an toàn (Transaction)
    │   ├── menu_save.php              # Thêm / sửa / xóa / sắp xếp Menu đa cấp
    │   ├── user_save.php              # Thêm / sửa / khóa-mở tài khoản & đổi vai trò
    │   ├── permission_save.php        # Lưu ma trận phân quyền vào bảng VaiTroQuyen (Transaction, chỉ Admin)
    │   ├── notification_action.php    # Đánh dấu đã đọc thông báo
    │   └── profile_save.php           # Đổi thông tin / mật khẩu tài khoản Admin hiện tại
    │
    ├── js/
    │   └── admin.js                   # Toàn bộ JS Admin: Lucide, SweetAlert2, tìm hoa không dấu, thêm/xóa dòng động, tính tiền
    └── css/
        └── style.css                  # Toàn bộ CSS riêng của trang quản trị
```

---

## 3. Phím tắt tìm code trong 3 giây (VS Code & Trình duyệt)

Khi thầy ngồi cạnh bảo *"Mở cho thầy đoạn code xử lý nút này"*, **đừng cuộn thư mục bằng tay**, dùng đúng 5 phím tắt này:

### Trong VS Code
| Phím tắt | Tác dụng | Ví dụ dùng ngay khi thi |
| :--- | :--- | :--- |
| **`Ctrl + P`** | Mở nhanh bất kỳ file nào theo tên | Gõ `product_save` → Enter mở ngay `admin/actions/product_save.php` |
| **`Ctrl + Shift + F`** | Tìm chữ / hàm / câu SQL trên **toàn bộ dự án** | Gõ `INSERT INTO SanPham` hoặc `fetch(` hoặc `beginTransaction` |
| **`Ctrl + F`** | Tìm chữ trong file đang mở | Mở `app.js`, bấm `Ctrl+F`, gõ `ajax` để nhảy ngay tới đoạn AJAX |
| **`Ctrl + Shift + O`** | Xem danh sách tất cả **hàm (`function`)** trong file hiện tại | Mở `business_functions.php`, bấm `Ctrl+Shift+O`, gõ `Fifo` để nhảy tới hàm trừ kho |
| **`Ctrl + Click`** (vào tên hàm) | Nhảy thẳng đến nơi định nghĩa hàm đó | Giữ `Ctrl` bấm vào `hasPermission(...)` → tự nhảy sang `config/permission.php` |
| **`Ctrl + G`** | Nhảy tới đúng số dòng | Gõ `296` trong `app.js` → nhảy thẳng tới dòng AJAX giỏ hàng |

### Trên Trình duyệt (Chrome / Edge)
| Phím tắt | Tác dụng | Cách dùng khi thầy chỉ vào màn hình |
| :--- | :--- | :--- |
| **`Ctrl + Shift + C`** | Soi phần tử (Inspect Element) | Bấm vào nút/form thầy chỉ → nhìn thuộc tính `action="..."`, `name="..."`, `data-...` rồi `Ctrl+Shift+F` trong VS Code |
| **`F12` → Tab Network → Fetch/XHR** | Xem gọi AJAX thực tế | Bấm nút *"Thêm vào giỏ"* → chỉ cho thầy thấy request `POST actions/cart_action.php` và JSON trả về |

---

## 4. Cách truy vết: Thầy chỉ trên giao diện → Tìm ngay file trong code

### Công thức 3 bước tìm MỌI chức năng trong 5 giây
1. **Nhìn thanh URL:** Thấy `?page=XXX` → file **Hiển thị (Read)** chính là `pages/XXX.php` (hoặc `admin/pages/XXX.php`).
2. **Nhìn nút bấm trên màn hình (Thêm / Sửa / Xóa / Khóa):** Soi thẻ `<form action="...">` hoặc nhớ quy tắc: file **Xử lý (Create/Update/Delete)** nằm ngay trong `actions/` hoặc `admin/actions/` có tên tương ứng `*_save.php`.
3. **Nhìn hiệu ứng động (trượt, popup, tìm nhanh, không reload):** Mở `js/app.js` (nếu ở trang khách) hoặc `admin/js/admin.js` (nếu ở trang admin).

### Bảng tra cứu nhanh các chức năng CRUD (Hiển thị / Thêm / Sửa / Xóa)

#### A. Khu vực Quản trị (Admin — `admin/index.php?page=...`)

| Thầy chỉ màn hình | URL `?page=` | File Hiển thị (SELECT) | File Thêm / Sửa / Xóa (INSERT / UPDATE / DELETE) | Bảng CSDL chính |
| :--- | :--- | :--- | :--- | :--- |
| **Sản phẩm hoa** | `products` | `admin/pages/products.php` | `admin/actions/product_save.php` | `SanPham` |
| **Chi tiết SP (BOM + Giá)** | `product_detail` | `admin/pages/product_detail.php` | `bom_save.php`, `price_save.php`, `tag_save.php` | `ThanhPhanBo`, `LichSuGia`, `SanPham_TagName` |
| **Loại sản phẩm** | `product_types` | `admin/pages/product_types.php` | `admin/actions/product_type_save.php` | `LoaiSanPham` |
| **Kho hoa tươi** | `flowers` | `admin/pages/flowers.php` | `admin/actions/flower_save.php` | `Hoa` |
| **Loại hoa nguyên liệu** | `flower_types` | `admin/pages/flower_types.php` | `admin/actions/flower_type_save.php` | `LoaiHoa` |
| **Nhà cung cấp** | `suppliers` | `admin/pages/suppliers.php` | `admin/actions/supplier_save.php` | `NhaCungCap` |
| **Phiếu nhập kho** | `imports` | `admin/pages/imports.php` | `admin/actions/import_save.php` *(cộng kho)* | `PhieuNhap`, `ChiTietPhieuNhap`, `Hoa` |
| **Ghi nhận hao hụt** | `wastage` | `admin/pages/wastage.php` | `admin/actions/wastage_save.php` *(trừ kho)* | `HaoHut`, `ChiTietHaoHut`, `Hoa` |
| **Quản lý đơn hàng** | `orders` | `admin/pages/orders.php` | `order_status_save.php` *(trừ/hoàn kho)*, `order_create.php` | `DonHang`, `ChiTietDonHang`, `Hoa` |
| **Quản lý người dùng** | `users` | `admin/pages/users.php` | `admin/actions/user_save.php` | `NguoiDung` |
| **Phân quyền RBAC** | `permissions` | `admin/pages/permissions.php` | `admin/actions/permission_save.php` | `VaiTro`, `Quyen`, `VaiTroQuyen` |
| **Menu đa cấp** | `menus` | `admin/pages/menus.php` | `admin/actions/menu_save.php` | `Menu` |

#### B. Khu vực Khách hàng (Storefront — `index.php?page=...`)

| Thầy chỉ màn hình | URL `?page=` | File Hiển thị | File Xử lý POST | Ghi chú đặc biệt |
| :--- | :--- | :--- | :--- | :--- |
| **Trang chủ / Banner** | `home` | `pages/home.php` | *(không có)* | Slider chạy bằng `js/app.js` |
| **Danh sách & Lọc SP** | `products` | `pages/products.php` | *(GET filter)* | Dùng `searchProductsPaginated()` trong `business_functions.php` |
| **Chi tiết sản phẩm** | `product_detail` | `pages/product_detail.php` | `actions/cart_action.php` | Nút `+/-` và nút Thêm giỏ AJAX trong `js/app.js` |
| **Giỏ hàng** | `cart` | `pages/cart.php` | `actions/cart_action.php` | Lưu trong `$_SESSION['cart']` |
| **Đặt hàng (Checkout)** | `checkout` | `pages/checkout.php` | `actions/order_save.php` | Transaction tạo đơn + tự tính giá lại ở server |
| **Tra cứu đơn hàng** | `order_lookup` | `pages/order_lookup.php` | *(GET lookup)* | Dùng `lookupOrder()` trong `business_functions.php` |
| **Đăng nhập / Đăng ký** | `login`, `register` | `pages/login.php`, `register.php` | `login_action.php`, `register_action.php` | Dùng `password_verify()` / `password_hash()` |
| **Đơn hàng của tôi** | `my_orders` | `pages/my_orders.php` | `actions/customer_order_action.php` | Khách tự hủy/sửa khi đơn chưa xử lý |
| **Sổ địa chỉ** | `addresses` | `pages/addresses.php` | `actions/address_save.php` | Bảng `DiaChiNguoiDung` |

---

## 5. Hiểu sâu 5 phần thầy chắc chắn hỏi (SQL, PHP, CRUD, JS, Bảo mật)

### 5.1. Kết nối SQL (ở đâu? viết như thế nào?)
* **File duy nhất:** `config/database.php` — hàm `getConnection(): PDO`.
* **Điểm hay cần nói với thầy:**
  * Dùng **Singleton (`static $connection = null`)** để trong 1 lần tải trang chỉ mở đúng **1 kết nối MySQL**, không kết nối lặp lại gây nặng máy chủ.
  * Dùng **PDO** với `charset=utf8mb4` (hiển thị tiếng Việt không lỗi font).
  * Bật `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` (có lỗi SQL sẽ ném ngoại lệ để `try/catch` bắt lại, không lộ lỗi ra màn hình khách).
  * Tắt `PDO::ATTR_EMULATE_PREPARES => false` để MySQL biên dịch câu lệnh chuẩn bị thực sự → **chống SQL Injection triệt để**.

### 5.2. Khuôn mẫu chuẩn của 1 file Thêm / Sửa / Xóa (CRUD) trong dự án
Hầu hết các file `admin/actions/*_save.php` (ví dụ tiêu biểu: `admin/actions/product_save.php`) đều đi theo **đúng 6 bước này** — học thuộc 1 file là đọc hiểu được cả 15 file còn lại:
1. **Chặn truy cập trái phép:** `requireAdminLogin('../login.php')` và kiểm tra `$_SERVER['REQUEST_METHOD'] === 'POST'`.
2. **Kiểm tra CSRF Token:** `verifyCsrfToken($_POST['csrf_token'])` để chắc chắn form do chính trang mình gửi lên.
3. **Kiểm tra quyền RBAC ở server:**
   * Nếu `$action === 'toggle'` (khóa/ẩn) → `requirePermission('product.delete')`
   * Nếu `$id > 0` (sửa) → `requirePermission('product.update')`
   * Nếu `$id === 0` (thêm mới) → `requirePermission('product.create')`
4. **Lọc & Validate dữ liệu đầu vào:** `trim()`, `filter_input(..., FILTER_VALIDATE_INT)`. Nếu thiếu dữ liệu → `setFlash('error', ...)` rồi `header('Location: ...')`.
5. **Thực thi SQL bằng Prepared Statement:**
   * **Thêm (`$id === 0`):** `$stmt = $pdo->prepare('INSERT INTO ... VALUES (?, ?, ?)'); $stmt->execute([...]);`
   * **Sửa (`$id > 0`):** `$stmt = $pdo->prepare('UPDATE ... SET ... WHERE ID = ?'); $stmt->execute([...]);`
   * **Xóa mềm / Khóa (`$action === 'toggle'`):** `UPDATE ... SET TrangThai = IF(TrangThai = 1, 0, 1) WHERE ID = ?` *(Lưu ý: Dự án ưu tiên **xóa mềm — đổi `TrangThai = 0`** thay vì `DELETE` cứng để không làm hỏng khóa ngoại và giữ lại lịch sử đơn hàng cũ!)*
6. **Chuyển hướng theo mẫu PRG (Post–Redirect–Get):** Lưu thông báo vào Session bằng `setFlash('success', ...)` rồi `header('Location: ../index.php?page=...'); exit;` → Tránh lỗi bấm **F5** bị gửi lại form 2 lần.

### 5.3. Các đoạn JavaScript nổi bật nhất để khoe với thầy
1. **AJAX thêm vào giỏ hàng (`js/app.js`, dòng 296–344):**
   * Bắt sự kiện `submit` của `form[data-ajax-cart]` → `event.preventDefault()`.
   * Gửi `fetch(actionUrl, { method: 'POST', body: formData })` lên `actions/cart_action.php`.
   * Nhận JSON `{ ok: true, cart_count: ... }` → chạy hàm `animateFlyToCart()` (vẽ đường cong Bezier bằng `requestAnimationFrame`) rồi cập nhật con số trên icon giỏ hàng.
2. **Thêm/xóa dòng động & Tự tính tổng tiền (`admin/js/admin.js`, dòng 170–256):**
   * Dùng trên **Phiếu nhập kho** và **Phiếu hao hụt**.
   * Bấm nút *"Thêm dòng"* → JS nhân bản thẻ `<template data-row-template>` bằng `template.content.cloneNode(true)` chèn vào `<tbody>`.
   * Khi gõ số lượng hoặc đơn giá → sự kiện `input` gọi `recalcTotals()` tự nhân thành tiền từng dòng và cộng tổng tiền hiển thị định dạng Việt Nam (`toLocaleString('vi-VN') + ' đ'`).
3. **Tìm hoa tiếng Việt không dấu (`admin/js/admin.js`, dòng 85–166):**
   * Hàm `normalizeVi()` dùng `.normalize('NFD').replace(/[\u0300-\u036f]/g, '')` để bỏ dấu tiếng Việt → nhân viên gõ `hong do` vẫn tìm ra `Hoa hồng đỏ`.
4. **Hộp thoại xác nhận SweetAlert2 (`js/app.js` & `admin/js/admin.js`):**
   * Form nào gắn thuộc tính `data-confirm="Bạn chắc chắn..."` sẽ bị JS chặn lại, bật popup `Swal.fire(...)`, chỉ khi bấm **Đồng ý** mới gửi form.

### 5.4. Các nghiệp vụ "đắt giá" của riêng tiệm hoa Hanamiao
* **Định mức bó hoa (`ThanhPhanBo` - BOM):** 1 bó hoa gồm nhiều loại hoa nguyên liệu. Số bó tối đa bán được tính bằng `getMaxAvailableQty()` trong `functions/business_functions.php` (lấy `MIN(FLOOR(SoLuongTon / SoBong))`).
* **Trừ kho & Hoàn kho FIFO + Transaction:** Khi duyệt đơn / nhập kho / hao hụt, toàn bộ câu SQL bọc trong `$pdo->beginTransaction()` ... `$pdo->commit()` (lỗi thì `$pdo->rollBack()`). Trừ kho gọi `deductFlowerStockFifo()`, hủy đơn đã trừ thì hoàn kho bằng `restoreFlowerStockFifo()`.
* **Lịch sử giá (`LichSuGia`):** Giá sản phẩm có `NgayBatDau` – `NgayKetThuc`. Khi đặt hàng, giá tại thời điểm mua được chốt vào `ChiTietDonHang.DonGiaBan` để đổi giá sau này không ảnh hưởng đơn cũ.
* **Menu đa cấp đệ quy (`Menu`):** Dùng cột `ID_Cha` và hàm đệ quy `inMenu()` trong `functions/menu_functions.php`.

### 5.5. Tóm tắt 5 lớp bảo mật (nói ra là thầy gật gù)
1. **SQL Injection:** PDO `prepare()` + `execute()` (không nối chuỗi biến vào SQL).
2. **XSS:** Mọi biến in ra HTML đều bọc `h($var)` (`htmlspecialchars` UTF-8).
3. **CSRF:** Mọi form POST có `csrfInput()` và kiểm tra `verifyCsrfToken()`.
4. **LFI / Path Traversal:** `index.php` và `admin/index.php` chỉ cho phép các trang nằm trong mảng **Whitelist** `$pages` / `$adminPages`.
5. **Phân quyền RBAC ở Server:** `admin/index.php` và `admin/actions/*.php` đều kiểm tra `hasPermission()` / `requirePermission()` trực tiếp từ bảng `VaiTroQuyen`, trái quyền trả **HTTP 403**.

---

## 6. Các kịch bản thầy hay hỏi & câu trả lời mẫu

| # | Câu thầy hỏi | Mở file nào chỉ cho thầy | Ý chính trả lời (ngắn gọn, trúng đích) |
| :--- | :--- | :--- | :--- |
| 1 | *"Kết nối CSDL ở đâu? Tại sao dùng PDO?"* | `config/database.php` | Dùng PDO ở `getConnection()`, hỗ trợ Prepared Statement chống SQL Injection, bật Exception để bắt lỗi an toàn, và dùng `static` để tái sử dụng 1 kết nối. |
| 2 | *"Đoạn nào xử lý thêm/sửa/xóa sản phẩm?"* | `admin/actions/product_save.php` | Kiểm tra login → CSRF → phân quyền RBAC → validate → `$idSp === 0` thì `INSERT`, `$idSp > 0` thì `UPDATE`, `$action === 'toggle'` thì khóa mềm đổi `TrangThai`. Xong redirect theo mẫu PRG. |
| 3 | *"Sao xóa sản phẩm lại không dùng `DELETE FROM`?"* | `admin/actions/product_save.php` (dòng 44) | Em dùng **xóa mềm (đổi `TrangThai = 0`)** vì sản phẩm có thể đã nằm trong `ChiTietDonHang` cũ; xóa cứng sẽ vi phạm khóa ngoại hoặc làm mất lịch sử hóa đơn. |
| 4 | *"Trang khách lọc sản phẩm & phân trang chạy ở đâu?"* | `pages/products.php` + `functions/business_functions.php` | Nhận tham số lọc qua `$_GET`, truyền vào `searchProductsPaginated()` ghép điều kiện `WHERE` động kèm mảng tham số bind PDO (không nối chuỗi) và `LIMIT ... OFFSET ...`. |
| 5 | *"Nếu khách mở F12 sửa giá sản phẩm trong HTML rồi bấm đặt hàng thì sao?"* | `actions/order_save.php` (dòng 87) | Không gian lận được ạ, vì form checkout **không tin giá gửi từ trình duyệt**; file `order_save.php` tự truy vấn lại `LichSuGia` từ CSDL để tính lại tổng tiền 100% ở phía server. |
| 6 | *"Nếu nhân viên gõ thẳng link `admin/index.php?page=users` thì có vào được không?"* | `admin/index.php` (dòng 73–111) + `config/permission.php` | Không ạ. Ngoài việc ẩn/khóa menu trên sidebar, server đọc quyền từ bảng `VaiTroQuyen` qua `hasPermission()`, không có quyền sẽ trả về **HTTP 403**. |
| 7 | *"JavaScript trong bài dùng ở đâu? Có dùng AJAX không?"* | `js/app.js` (dòng 296) & `admin/js/admin.js` (dòng 170) | Có ạ: AJAX `fetch()` thêm giỏ hàng không reload trang ở `app.js`; thêm/xóa dòng động `<template>` và tự tính tiền phiếu nhập/hao hụt ở `admin.js`; ngoài ra còn Slider, tìm hoa không dấu, SweetAlert2. |
| 8 | *"Transaction dùng ở đâu và để làm gì?"* | `actions/order_save.php` hoặc `admin/actions/import_save.php` | Dùng khi 1 thao tác sửa từ 2 bảng trở lên (VD: tạo `PhieuNhap` + `ChiTietPhieuNhap` + cộng `Hoa.SoLuongTon`). Nếu bước sau lỗi thì `rollBack()` để CSDL không bị lệch dữ liệu. |

---

## 7. Tips & Tricks thực chiến khi ngồi bảo vệ

1. **Mở sẵn 6 tab vàng trong VS Code trước khi gọi lên bàn thầy:**
   * `config/database.php`
   * `config/permission.php`
   * `index.php` và `admin/index.php`
   * `admin/actions/product_save.php`
   * `js/app.js` và `admin/js/admin.js`
   * `functions/business_functions.php`
   → Thầy hỏi tới đâu, chuyển tab chỉ tới đó trong 1 giây, tạo ấn tượng cực mạnh là mình tự code và thuộc bài!
2. **Mở sẵn 2 trình duyệt (hoặc 1 tab thường + 1 tab Ẩn danh):**
   * Tab thường đăng nhập `admin` (`admin` / `admin123`).
   * Tab Ẩn danh đăng nhập `khachhang` (`khachhang` / `kh123456`) hoặc `nhanvien` (`nhanvien` / `nv123456`) để demo phân quyền 403 mà không phải đăng xuất qua lại.
3. **Bí quyết khi quên chính xác tên file:**
   * Bình tĩnh nhìn thanh URL (`?page=xxx`) → mở `pages/xxx.php` → bấm `Ctrl+F` tìm chữ `<form` → thấy `action="actions/yyy.php"` → mở ngay `yyy.php`. **Không bao giờ bị bí đường tìm!**
4. **Bí quyết đọc code giải thích cho thầy khi lỡ quên chi tiết dòng lệnh:**
   * Luôn giải thích theo trình tự **Đầu vào → Kiểm tra → Xử lý SQL → Đầu ra**:
     *"Đầu tiên đoạn này nhận dữ liệu từ `$_POST`, tiếp theo kiểm tra đăng nhập/CSRF/quyền, sau đó gọi `getConnection()` thực thi câu SQL bằng `prepare/execute`, cuối cùng lưu Flash và redirect về trang danh sách ạ."*
5. **Kiểm tra XAMPP trước khi lên bàn:**
   * Bật sẵn Apache & MySQL, mở sẵn `http://localhost/Hanamiao/`, `http://localhost/Hanamiao/admin/`, và `http://localhost/phpmyadmin` (chọn sẵn CSDL `hanamiao_db` để thầy hỏi bảng nào thì bấm cho xem ngay).

