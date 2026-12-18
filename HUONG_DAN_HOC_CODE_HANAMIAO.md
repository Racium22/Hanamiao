# Cẩm Nang Học Lập Trình Web Từ Số 0 Qua Dự Án Hanamiao

> Tài liệu này dành riêng cho **người mới bắt đầu chưa biết gì về code**, giúp bạn hiểu bản chất lập trình web (**HTML, CSS, JS, PHP, MySQL**) thông qua chính các tệp mã nguồn có thật trong dự án **Tiệm hoa Hanamiao**, kèm theo bộ **Tips & Tricks** thực chiến để tự đọc, tự sửa và giải thích dự án một cách tự tin.

---

## Mục Lục

1. [Chương 1: Một trang web hoạt động như thế nào?](#chương-1-một-trang-web-hoạt-động-như-thế-nào)
2. [Chương 2: Nhập môn PHP qua chính code Hanamiao](#chương-2-nhập-môn-php-qua-chính-code-hanamiao)
3. [Chương 3: Bản đồ đi lại trong dự án Hanamiao](#chương-3-bản-đồ-đi-lại-trong-dự-án-hanamiao)
4. [Chương 4: Hiểu Cơ Sở Dữ Liệu (MySQL) & PDO không còn đáng sợ](#chương-4-hiểu-cơ-sở-dữ-liệu-mysql--pdo-không-còn-đáng-sợ)
5. [Chương 5: Mổ xẻ chi tiết 2 luồng chạy thật từ đầu đến cuối](#chương-5-mổ-xẻ-chi-tiết-2-luồng-chạy-thật-từ-đầu-đến-cuối)
6. [Chương 6: Giải mã các đoạn code "lạ" về Bảo mật & Phân quyền](#chương-6-giải-mã-các-đoạn-code-lạ-về-bảo-mật--phân-quyền)
7. [Chương 7: Bộ Tips & Tricks thực chiến cho người mới](#chương-7-bộ-tips--tricks-thực-chiến-cho-người-mới)

---

## Chương 1: Một trang web hoạt động như thế nào?

Hãy tưởng tượng website **Hanamiao** giống như một **tiệm hoa ngoài đời thật**:

| Thành phần trong web | Công nghệ dùng trong Hanamiao | Ví dụ ngoài đời thật |
| :--- | :--- | :--- |
| **Giao diện (Frontend)** | **HTML** (khung xương), **CSS** (trang trí, màu sắc), **JavaScript** (hiệu ứng bấm nút, popup) | Mặt tiền tiệm hoa, kệ trưng bày, bảng giá, nút chuông gọi nhân viên |
| **Bộ não xử lý (Backend)** | **PHP** (chạy trên máy chủ **Apache** của XAMPP) | Nhân viên bán hàng & quản lý: nghe yêu cầu khách, kiểm tra kho, tính tiền, ghi hóa đơn |
| **Kho lưu trữ (Database)** | **MySQL / MariaDB** (`hanamiao_db`) | Cuốn sổ cái & kho hàng ghi lại mọi loại hoa, công thức bó, giá bán, đơn hàng, tài khoản |

### Điều gì xảy ra khi bạn gõ `http://localhost/Hanamiao/index.php?page=products`?

```mermaid
flowchart LR
    A["Trình duyệt (Chrome/Edge)"] -->|"1. Gửi yêu cầu GET (?page=products)"| B["Apache + PHP (index.php)"]
    B -->|"2. Gọi SQL lấy danh sách hoa"| C["MySQL (hanamiao_db)"]
    C -->|"3. Trả về bảng dữ liệu"| B
    B -->|"4. Lắp dữ liệu vào HTML rồi gửi trả"| A
```

1. Trình duyệt **không hiểu PHP và không được chạm trực tiếp vào MySQL**.
2. Máy chủ **Apache** chạy mã **PHP** trước → PHP hỏi **MySQL** lấy dữ liệu → PHP "in" dữ liệu đó thành một trang **HTML + CSS + JS** hoàn chỉnh → gửi về cho trình duyệt hiển thị.
3. Vì vậy, khi bạn nhấn `Chuột phải → Xem nguồn trang (View Page Source)` trên trình duyệt, bạn sẽ **không bao giờ thấy code PHP**, chỉ thấy kết quả HTML mà PHP đã tạo ra.

---

## Chương 2: Nhập môn PHP qua chính code Hanamiao

Bạn chỉ cần nắm **7 khái niệm cốt lõi** dưới đây là đọc hiểu được 80% code trong dự án:

### 2.1. Thẻ mở PHP & chế độ kiểm tra kiểu chặt
Mọi file `.php` trong dự án đều bắt đầu bằng 2 dòng này:
```php
<?php
declare(strict_types=1);
```
- `<?php`: Báo cho máy chủ biết "từ đây trở đi là code PHP".
- `declare(strict_types=1);`: Bật chế độ kiểm soát kiểu dữ liệu nghiêm ngặt (ví dụ: hàm yêu cầu số nguyên `int` thì không được truyền bừa chuỗi `string` vào). **Quy tắc sống còn:** Dòng này phải luôn đứng ngay sau `<?php`, không được có ký tự hay khoảng trắng nào trước `<?php`.

### 2.2. Biến (Variable) & Kiểu dữ liệu
Biến là "chiếc hộp" có nhãn để cất dữ liệu tạm thời trong RAM. Trong PHP, tên biến **luôn bắt đầu bằng dấu `$`**:
```php
$tenHoa = 'Hoa Hồng Đỏ'; // string (chuỗi chữ)
$soLuong = 10;           // int (số nguyên)
$giaBan = 350000.0;      // float (số thực)
$dangBan = true;         // bool (đúng/sai: true hoặc false)
$danhSach = ['Hồng', 'Tulip', 'Baby']; // array (mảng - danh sách nhiều phần tử)
```

Trong Hanamiao, bạn sẽ gặp rất nhiều **Mảng kết hợp (Associative Array)** — tức là danh sách mà mỗi phần tử có tên gọi (`key => value`), giống như 1 dòng trong Excel:
```php
$product = [
    'ID_SP'      => 1,
    'TenSanPham' => 'Bó Hoa Hồng Đỏ',
    'GiaBan'     => 450000,
];
// Muốn lấy tên sản phẩm ra dùng:
echo $product['TenSanPham']; // In ra: Bó Hoa Hồng Đỏ
```

### 2.3. Điều kiện `if / elseif / else` và `match`
Dùng để máy tính rẽ nhánh quyết định. Ví dụ trong `config/auth.php`:
```php
if (!isLoggedIn()) {          // Dấu ! nghĩa là "KHÔNG" -> Nếu CHƯA đăng nhập
    header('Location: login.php'); // Chuyển hướng sang trang đăng nhập
    exit;                     // Dừng chạy ngay lập tức
}
```
Hoặc dùng `match` (phiên bản gọn đẹp của `switch` trong PHP 8) như trong `functions/helpers.php`:
```php
return match ($status) {
    'ChoXacNhan'  => ['label' => 'Chờ xác nhận',  'class' => 'badge-warning'],
    'DangChuanBi' => ['label' => 'Đang chuẩn bị', 'class' => 'badge-primary'],
    'HoanThanh'   => ['label' => 'Hoàn thành',    'class' => 'badge-success'],
    default       => ['label' => $status,         'class' => 'badge-neutral'],
};
```

### 2.4. Vòng lặp `foreach`
Khi MySQL trả về danh sách 20 sản phẩm (`$products`), bạn không viết 20 đoạn HTML giống nhau, mà dùng `foreach` để lặp từng sản phẩm:
```php
foreach ($products as $product) {
    // Mỗi vòng lặp, $product đại diện cho 1 sản phẩm trong danh sách
    echo h($product['TenSanPham']);
}
```

### 2.5. Hàm (`function`) và `require_once`
- **Hàm (`function`)** là việc đóng gói 1 đoạn code hay dùng lại và đặt tên cho nó. Ví dụ trong `functions/helpers.php`:
  ```php
  function formatMoney(float|int|string|null $amount): string
  {
      if ($amount === null || $amount === '') {
          return 'Liên hệ';
      }
      return number_format((float)$amount, 0, ',', '.') . ' đ';
  }
  ```
  Từ đó về sau, ở bất kỳ trang nào muốn hiện giá tiền đẹp, chỉ cần gọi `formatMoney(450000)` → kết quả `450.000 đ`.
- **`require_once __DIR__ . '/config/database.php';`**: Có nghĩa là "nhúng file `database.php` vào đây (chỉ nhúng đúng 1 lần để tránh lỗi khai báo trùng)". Biến `__DIR__` là đường dẫn thư mục chứa chính file hiện tại.

### 2.6. Năm biến "siêu toàn cục" (Superglobals) cực quan trọng trong web
PHP tạo sẵn cho bạn 5 mảng đặc biệt để nhận dữ liệu từ trình duyệt:

| Biến PHP | Ý nghĩa & Cách dùng trong Hanamiao |
| :--- | :--- |
| `$_GET` | Lấy tham số nằm trên thanh địa chỉ URL (sau dấu `?`). Ví dụ URL `index.php?page=products&lsp=2` thì `$_GET['page']` là `'products'`, `$_GET['lsp']` là `'2'`. |
| `$_POST` | Lấy dữ liệu người dùng nhập trong `<form method="post">` (tên, SĐT, mật khẩu, sản phẩm...). Dữ liệu gửi ngầm, không lộ trên URL. |
| `$_SESSION` | "Chiếc túi nhớ" lưu trên máy chủ dành riêng cho từng trình duyệt đang mở. Hanamiao dùng `$_SESSION['auth_user']` để nhớ ai đang đăng nhập, `$_SESSION['cart']` để nhớ giỏ hàng, `$_SESSION['flash']` để hiện thông báo 1 lần. |
| `$_FILES` | Chứa tệp ảnh người dùng tải lên từ ô `<input type="file">`. |
| `$_SERVER` | Thông tin về yêu cầu HTTP, hay dùng nhất là `$_SERVER['REQUEST_METHOD']` để kiểm tra xem người dùng đang gửi `POST` hay mở `GET`. |

### 2.7. Toán tử `??` (Null Coalescing) — Gặp ở mọi file!
Bạn sẽ thấy dòng này xuất hiện dày đặc:
```php
$page = $_GET['page'] ?? 'home';
```
Đọc bằng tiếng Việt là: **"Nếu `$_GET['page']` có tồn tại thì lấy giá trị của nó, còn nếu không có thì lấy mặc định là `'home'`"**.

---

## Chương 3: Bản đồ đi lại trong dự án Hanamiao

Dự án được chia thành **2 khu vực tách biệt** nhưng có cấu trúc giống hệt nhau:
- **Khu Khách hàng (Storefront):** Nằm ngay thư mục gốc `Hanamiao/` (`http://localhost/Hanamiao/`).
- **Khu Quản trị (Admin):** Nằm trong thư mục `Hanamiao/admin/` (`http://localhost/Hanamiao/admin/`).

### Bảng "Muốn sửa gì — Mở thư mục nào?"

| Bạn muốn làm gì? | Mở thư mục / file này |
| :--- | :--- |
| Xem trang nào được phép truy cập & quyền truy cập | `index.php` (khách) hoặc `admin/index.php` (admin) |
| Đổi tên database, user/password MySQL | `config/database.php` |
| Sửa logic đăng nhập, session, CSRF | `config/auth.php` |
| Sửa logic kiểm tra quyền RBAC | `config/permission.php` |
| Sửa giao diện thanh menu trên cùng / chân trang / sidebar | `components/` (khách) hoặc `admin/components/` (admin) |
| Sửa giao diện & dữ liệu hiển thị của 1 trang cụ thể | `pages/<tên_trang>.php` hoặc `admin/pages/<tên_trang>.php` |
| Sửa logic khi bấm nút **Lưu / Xóa / Đặt hàng / Duyệt đơn** | `actions/*.php` hoặc `admin/actions/*.php` |
| Sửa hàm tính giá, tính tồn kho, lọc sản phẩm, FIFO dùng chung | `functions/business_functions.php` |
| Đổi màu sắc, font chữ, bố cục giao diện | `css/tokens.css`, `css/style.css` (khách) hoặc `admin/css/style.css` (admin) |
| Sửa hiệu ứng popup, thêm dòng động trên form | `js/app.js` (khách) hoặc `admin/js/admin.js` (admin) |

### Hiểu 2 quy tắc vàng của kiến trúc Hanamiao
1. **Front-Controller (`index.php`):** Bạn không bao giờ gõ trực tiếp `.../pages/products.php`. Bạn luôn đi qua cổng chính `index.php?page=products`. Cổng chính sẽ nạp sẵn kết nối CSDL `$pdo`, kiểm tra đăng nhập, vẽ Header + Footer, rồi nhúng `pages/products.php` vào giữa.
2. **Mô hình PRG (Post – Redirect – Get):**
   - Khi bạn bấm nút trên form (gửi `POST`), form gửi sang `actions/ten_file.php`.
   - File `actions/` chỉ làm việc ngầm (kiểm tra → lưu CSDL → ghi thông báo `setFlash()`), **không in ra HTML**, rồi lập tức điều hướng (`header('Location: ...')`) quay lại trang `GET`.
   - *Lợi ích:* Sau khi đặt hàng xong, nếu khách bấm F5 tải lại trang, đơn hàng sẽ **không bị đặt trùng 2 lần**.

---

## Chương 4: Hiểu Cơ Sở Dữ Liệu (MySQL) & PDO không còn đáng sợ

### 4.1. Bảng, Khóa chính, Khóa ngoại là gì?
Hãy nghĩ **Cơ sở dữ liệu (`hanamiao_db`)** là một file Excel có **21 sheet (gọi là 21 bảng)**:
- **Khóa chính (`PRIMARY KEY`):** Cột mã định danh duy nhất không bao giờ trùng, ví dụ `ID_SP` (mã sản phẩm), `ID_DH` (mã đơn hàng).
- **Khóa ngoại (`FOREIGN KEY`):** Cột dùng để nối 2 bảng với nhau.
  - Ví dụ: Bảng `SanPham` có cột `ID_LSP` trỏ sang bảng `LoaiSanPham` → biết bó hoa này thuộc loại "Bó hoa" hay "Giỏ hoa".
  - Bảng `ThanhPhanBo` có 2 khóa ngoại `ID_SP` và `ID_H` → biết **1 bó hoa gồm những hoa nguyên liệu nào và bao nhiêu bông**.

```text
NhaCungCap ──▶ PhieuNhap ──▶ ChiTietPhieuNhap ──(+)──▶ Hoa.SoLuongTon (Tồn kho bông)
NguoiDung  ──▶ HaoHut    ──▶ ChiTietHaoHut    ──(-)──▶ Hoa.SoLuongTon
                                                            ▲
SanPham ◀── LichSuGia (Giá theo ngày)                       │ (-) khi duyệt đơn
   │                                                        │
   ├──▶ ThanhPhanBo (Công thức: 1 bó cần mấy bông) ─────────┘
   └──▶ ChiTietDonHang ◀── DonHang
```

### 4.2. 4 câu lệnh SQL cơ bản (CRUD)
Mọi ứng dụng web thực chất đều xoay quanh 4 chữ **C-R-U-D**:
- **C — Create (`INSERT INTO`):** Thêm dòng mới (tạo đơn hàng, thêm sản phẩm, lập phiếu nhập).
- **R — Read (`SELECT ... FROM ... WHERE ...`):** Đọc/lọc dữ liệu (xem danh sách hoa, xem chi tiết đơn).
- **U — Update (`UPDATE ... SET ... WHERE ...`):** Sửa dữ liệu đang có (cập nhật trạng thái đơn, cộng/trừ `SoLuongTon`).
- **D — Delete (`DELETE FROM ... WHERE ...`):** Xóa dòng dữ liệu (xóa thành phần bó hoa, xóa quyền cũ).

### 4.3. Cách PHP nói chuyện với MySQL bằng PDO (3 bước chuẩn)
Trong toàn bộ dự án, PHP không bao giờ nối thẳng biến người dùng vào chuỗi SQL (vì rất dễ bị hacker tấn công **SQL Injection**). Thay vào đó, luôn dùng **3 bước Prepared Statement**:

```php
// Bước 1: Mở kết nối duy nhất (Singleton) từ config/database.php
$pdo = getConnection();

// Bước 2: Chuẩn bị câu SQL, chỗ nào cần điền biến thì đặt dấu ?
$stmt = $pdo->prepare('SELECT TenSanPham, MoTa FROM SanPham WHERE ID_SP = ?');

// Bước 3: Truyền giá trị thật thay vào dấu ? rồi thực thi
$stmt->execute([$idSP]);

// Bước 4: Lấy kết quả ra
$product = $stmt->fetch();    // Lấy 1 dòng duy nhất
// Hoặc $list = $stmt->fetchAll(); // Lấy nhiều dòng
// Hoặc $count = $stmt->fetchColumn(); // Lấy đúng 1 ô giá trị (ví dụ COUNT(*))
```

### 4.4. Transaction & `FOR UPDATE` — Bí kíp giữ dữ liệu không bao giờ sai lệch
Giả sử khi duyệt 1 đơn hàng, code phải làm 3 việc liên tiếp:
1. Trừ tồn kho hoa hồng.
2. Trừ tồn kho hoa baby.
3. Đổi trạng thái đơn thành `DangChuanBi`.

Điều gì xảy ra nếu bước 1 chạy xong, sang bước 2 thì hoa baby không đủ hoặc mất điện? Nếu không có **Transaction**, hoa hồng bị trừ oan còn đơn thì chưa duyệt!
Vì vậy Hanamiao bọc nhóm lệnh quan trọng trong **Transaction**:
```php
$pdo->beginTransaction(); // Bắt đầu giao dịch: "hoặc thành công TẤT CẢ, hoặc hủy TẤT CẢ"
try {
    // Khóa dòng dữ liệu bằng FOR UPDATE để 2 nhân viên không duyệt trùng 1 đơn cùng lúc
    $stmt = $pdo->prepare('SELECT ID_DH, TrangThaiDon FROM DonHang WHERE ID_DH = ? FOR UPDATE');
    ...
    $pdo->commit();       // Mọi thứ ổn -> Lưu vĩnh viễn vào CSDL!
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // Có lỗi -> Hoàn tác toàn bộ như chưa từng xảy ra!
    }
}
```

---

## Chương 5: Mổ xẻ chi tiết 2 luồng chạy thật từ đầu đến cuối

### Luồng 1 (Đọc dữ liệu — GET): Khách mở trang Danh sách sản phẩm
URL: `http://localhost/Hanamiao/index.php?page=products&q=hong&sort=price_asc`

1. **`index.php`**:
   - Nạp `config/*` và `functions/*`, khởi tạo session.
   - Đọc `$_GET['page']` được `'products'`, kiểm tra thấy có trong mảng `$pages` → hợp lệ!
   - Gọi `$pdo = getConnection()` để mở kết nối CSDL, tải thanh menu và danh sách loại sản phẩm.
   - Nhúng `components/header.php`, rồi nhúng `pages/products.php`.
2. **`pages/products.php` (nửa trên — PHP)**:
   - Đọc từ khóa `$keyword = $_GET['q']` (`'hong'`) và kiểu sắp xếp `$sort = $_GET['sort']` (`'price_asc'`).
   - Kiểm tra `$sort` có nằm trong danh sách cho phép không (chống truyền bậy).
   - Gọi hàm `searchProductsWithMeta($pdo, [...])` trong `functions/business_functions.php`.
3. **`functions/business_functions.php`**:
   - Hàm `buildProductFilterConditions()` ghép mệnh đề `WHERE sp.TenSanPham LIKE ?` với tham số `'%hong%'`.
   - Chạy SQL lấy sản phẩm, đồng thời dùng truy vấn con lấy **Giá bán hiệu lực hôm nay** (`LichSuGia`) và **Số bó tối đa có thể làm** (`ThanhPhanBo` + `Hoa.SoLuongTon`).
   - Trả mảng `$products` về cho `pages/products.php`.
4. **`pages/products.php` (nửa dưới — HTML)**:
   - Dùng `foreach ($products as $product)` gọi `components/product_card.php` để vẽ từng thẻ bó hoa ra màn hình.

### Luồng 2 (Ghi dữ liệu — POST): Khách đặt hàng → Admin duyệt đơn
1. **Khách điền form ở `pages/checkout.php`** rồi bấm **Đặt hàng** → Trình duyệt gửi `POST` tới `actions/order_save.php`.
2. **`actions/order_save.php`**:
   - Kiểm tra đúng là `POST` và kiểm tra mã chống giả mạo `verifyCsrfToken()`.
   - Kiểm tra định dạng họ tên, SĐT (9–11 số bắt đầu bằng `0`), địa chỉ, ngày giao không ở quá khứ.
   - Mở `beginTransaction()`, tự gọi `getCartDetailedItems()` để **tính lại toàn bộ giá và tổng tiền từ CSDL** (không bao giờ tin giá gửi từ trình duyệt!).
   - Nếu giao ngay trong hôm nay mà kho không đủ hoa → `rollBack()` và báo khách chọn từ ngày mai.
   - `INSERT INTO DonHang` → lấy mã đơn mới bằng `$pdo->lastInsertId()` → lặp `INSERT INTO ChiTietDonHang`.
   - `commit()`, xóa `$_SESSION['cart']`, gọi `setFlash('success', ...)` rồi chuyển hướng sang trang tra cứu đơn.
3. **Nhân viên vào `admin/index.php?page=orders`** bấm nút **Xác nhận & Chuẩn bị** → gửi `POST` tới `admin/actions/order_status_save.php`:
   - Kiểm tra `requireAdminLogin()` và `requirePermission('order.update')`.
   - Mở Transaction + `FOR UPDATE` kiểm tra State Machine (`ChoXacNhan → DangChuanBi`).
   - Tính tổng bông hoa cần dùng theo `ThanhPhanBo`, khóa từng dòng `Hoa` kiểm tra đủ tồn kho → trừ `Hoa.SoLuongTon` + trừ lô FIFO (`deductFlowerStockFifo`).
   - Cập nhật `TrangThaiDon = 'DangChuanBi'`, `commit()` và quay lại trang chi tiết đơn.

---

## Chương 6: Giải mã các đoạn code "lạ" về Bảo mật & Phân quyền

Khi đọc code, bạn sẽ hay thấy 4 hàm lạ mắt này — đừng hoang mang, chúng đều để bảo vệ web:

1. **`echo h($tenSanPham);`** (trong `functions/helpers.php`):
   - `h()` viết tắt của `htmlspecialchars()`. Nếu ai đó cố tình đặt tên sản phẩm là `<script>alert('hack')</script>`, hàm `h()` sẽ biến dấu `<` thành `&lt;` để trình duyệt chỉ in ra chữ bình thường chứ **không chạy mã độc (chống XSS)**.
2. **`<?php echo csrfInput(); ?>`** trong `<form>` và **`verifyCsrfToken($_POST['csrf_token'])`** trong `actions/`:
   - Mỗi phiên làm việc có 1 "mật mã bí mật" 64 ký tự. Form nào gửi lên mà thiếu hoặc sai mật mã này sẽ bị từ chối ngay (**chống CSRF** — chống trang web lạ lén gửi yêu cầu thay mặt người dùng).
3. **`password_hash()` và `password_verify()`** (trong `register_action.php`, `login_action.php`):
   - Mật khẩu không bao giờ lưu dạng chữ rõ (`admin123`) trong CSDL mà được băm thành chuỗi mã hóa 1 chiều. Khi đăng nhập, PHP dùng `password_verify()` để đối chiếu an toàn.
4. **Hệ thống phân quyền RBAC 5 bảng (`config/permission.php`)**:
   - Thay vì viết cứng "nếu là nhân viên thì cấm trang này", quyền được lưu trong bảng `VaiTroQuyen` (ví dụ `nhanvien` có `order.view`, `order.update` nhưng không có `product.delete`).
   - Mọi trang và mọi file `admin/actions/` đều gọi `hasPermission('tên.quyền')` hoặc `requirePermission('tên.quyền')`. Chỉ cần Admin tích/bỏ tích ở trang **Phân quyền vai trò** là toàn hệ thống thay đổi quyền ngay lập tức mà **không cần sửa 1 dòng code nào**.

---

## Chương 7: Bộ Tips & Tricks thực chiến cho người mới

### Tip 1: Công thức 10 giây tìm đúng file cần sửa
Bạn đang mở một màn hình trên trình duyệt và muốn sửa nó? Đừng đi mò từng thư mục!
1. **Nhìn thanh địa chỉ URL:** Thấy `?page=abc` → Mở ngay `pages/abc.php` (hoặc `admin/pages/abc.php`).
2. **Muốn biết nút bấm chạy đi đâu:** Mở file `pages/abc.php` đó, nhấn `Ctrl + F` tìm chữ `action=` → Bạn sẽ thấy ngay đường dẫn file xử lý (ví dụ `actions/order_save.php`).
3. **Muốn biết 1 hàm được viết ở đâu:** Giữ phím `Ctrl` và bấm chuột trái vào tên hàm trong VS Code/IDE (Go to Definition), hoặc dùng `Ctrl + Shift + F` tìm `function tenHam`.

### Tip 2: Cách tự sửa code & Debug (tìm lỗi) an toàn
- **Kiểm tra lỗi cú pháp trước khi mở trình duyệt:** Mở Terminal tại thư mục dự án và chạy:
  ```powershell
  D:\Xam\php\php.exe -l pages\products.php
  ```
  Nếu hiện `No syntax errors detected` là code không bị thiếu dấu `;` hay thiếu ngoặc `{}`.
- **Cách "soi" xem biến đang chứa gì (Debug nhanh):**
  - Nếu đang ở trang HTML (`pages/`): tạm chèn 2 dòng này để in cấu trúc biến ra màn hình rồi xóa đi sau khi xem xong:
    ```php
    echo '<pre>'; var_dump($products); echo '</pre>'; exit;
    ```
  - Nếu đang ở file xử lý `actions/` (có redirect nên không kịp thấy màn hình): ghi vào log bằng `error_log(print_r($_POST, true));` rồi mở file `D:\Xam\apache\logs\error.log` để xem.

### Tip 3: 7 lỗi kinh điển người mới hay gặp trong XAMPP & cách sửa trong 30 giây

| Lỗi gặp phải | Nguyên nhân | Cách khắc phục ngay |
| :--- | :--- | :--- |
| Mở trang thấy nguyên văn code `<?php ...` | Mở file bằng cách click đúp (`file:///...`) | Phải mở qua địa chỉ `http://localhost/Hanamiao/` khi đã bấm Start **Apache** trong XAMPP. |
| `strict_types must be the very first statement` | Có khoảng trắng/dòng trống trước `<?php`, hoặc lưu file dạng UTF-8 có BOM | Xóa sạch ký tự trước `<?php`, lưu lại dạng **UTF-8 (không BOM)**. |
| `Cannot modify header information - headers already sent` | Đã lỡ `echo` chữ/HTML ra màn hình trước khi gọi `header('Location: ...')` hoặc `session_start()` | Đảm bảo không có `echo` hay khoảng trắng thừa trước `header()`. |
| `Access denied` hoặc `Unknown database 'hanamiao_db'` | Chưa bật MySQL, sai mật khẩu, hoặc chưa import SQL | Bật MySQL trong XAMPP, vào `http://localhost/phpmyadmin`, tạo/import `database/hanamiao_bang.sql` → `database/hanamiao_du_lieu.sql`, kiểm tra lại `config/database.php`. |
| Bấm submit form bị báo *"Phiên biểu mẫu không hợp lệ"* | Quên đặt `<?php echo csrfInput(); ?>` bên trong thẻ `<form>` | Thêm `<?php echo csrfInput(); ?>` ngay dưới thẻ mở `<form method="post">`. |
| Sửa file CSS nhưng tải lại trang không thấy đổi màu | Trình duyệt đang lưu bản CSS cũ (cache) | Nhấn **`Ctrl + F5`** (Hard Reload) để ép trình duyệt tải lại CSS mới. |
| Ảnh mới thêm không hiện, chỉ hiện ảnh xám `placeholder.svg` | Đường dẫn lưu trong CSDL không khớp tên file thật trong thư mục `images/` | Kiểm tra đường dẫn tương đối kiểu `images/sanpham/ten-anh.jpg` (chú ý chữ hoa/thường và đúng tên tệp). |

### Tip 4: Lộ trình tự luyện 7 ngày ngay trên dự án Hanamiao
Học code nhanh nhất là **đụng tay sửa nhỏ rồi xem kết quả ngay**:
- **Ngày 1 (HTML/CSS):** Mở `css/tokens.css`, thử đổi mã màu chủ đạo `--color-primary`, nhấn `Ctrl + F5` xem toàn web đổi màu.
- **Ngày 2 (Đọc View PHP):** Mở `pages/about.php` và `components/footer.php`, thử sửa thông tin tiệm hoa, số hotline.
- **Ngày 3 (Biến `$_GET` & Lọc):** Đọc `pages/products.php` từ dòng 1 đến dòng 60 để hiểu cách nhận bộ lọc từ URL.
- **Ngày 4 (SQL & phpMyAdmin):** Mở `http://localhost/phpmyadmin`, chọn `hanamiao_db`, bấm tab **SQL** và tự gõ thử câu `SELECT * FROM SanPham;` hoặc `SELECT * FROM Hoa WHERE SoLuongTon < 50;`.
- **Ngày 5 (Form & PRG):** Đọc `actions/cart_action.php` (ngắn và dễ hiểu) để thấy cách thêm/xóa giỏ hàng trong `$_SESSION['cart']`.
- **Ngày 6 (Transaction):** Đọc `admin/actions/import_save.php` — file rất chuẩn mực để hiểu `beginTransaction()`, `FOR UPDATE`, `INSERT` cha–con và `UPDATE` cộng tồn kho.
- **Ngày 7 (Thử thách nhỏ):** Tự thêm 1 cột ghi chú hoặc 1 mức lọc giá mới (ví dụ "Dưới 300k") vào `pages/products.php` và `functions/business_functions.php`.

### Tip 5: Mẹo trình bày khi vấn đáp / thuyết trình đồ án
Khi được hỏi *"Dự án này làm như thế nào?"*, hãy trả lời gọn theo **4 ý ghi điểm tuyệt đối**:
1. **Kiến trúc:** PHP thuần + MySQL (PDO), tách 2 phân hệ độc lập Storefront và Admin, định tuyến bằng Front-Controller + Whitelist và xử lý form theo PRG.
2. **Điểm mạnh nghiệp vụ:** Quản lý hoa tươi theo định mức thành phần bó (`ThanhPhanBo`), tính tự động số bó khả dụng từ kho nguyên liệu, quản lý giá theo thời gian (`LichSuGia`), trừ/hoàn kho theo State Machine và lô nhập FIFO.
3. **Toàn vẹn dữ liệu:** Mọi thao tác cộng/trừ tồn kho đều bọc trong **PDO Transaction** kết hợp khóa dòng **`SELECT ... FOR UPDATE`** để tránh sai lệch khi nhiều người thao tác đồng thời.
4. **Bảo mật & Phân quyền:** Đủ bộ chống SQL Injection (PDO Prepared Statements), XSS (`h()`), CSRF Token, và phân quyền động **RBAC 5 bảng** đọc trực tiếp từ CSDL.
