# Hướng dẫn quản lý source code phòng khám

Tài liệu này dùng khi có yêu cầu như: đổi giao diện, ẩn/xóa một nút, sửa một chức năng, thêm tính năng hoặc xóa một màn hình.

## 1. Bản đồ tổng quan source code

```mermaid
flowchart TD
    U[Người dùng / trình duyệt] --> V[resources/views/*.blade.php]
    V --> R[routes/web.php hoặc routes/api.php]
    R --> M[Middleware: auth, role, throttle]
    M --> C[app/Http/Controllers]
    C --> Q[Form Request: app/Http/Requests]
    C --> S[app/Services]
    S --> MD[app/Models]
    MD --> DB[(database: migrations + SQLite)]
    S --> N[Notifications / Mail]
    S --> A[AuditLog / phân quyền]
    C --> RES[Http/Resources cho API]
    RES --> API[JSON API response]
    V --> JS[resources/js + Alpine]
    V --> CSS[resources/css + Tailwind]
    C --> T[tests/Feature và tests/Unit]
    S --> T
```

### Quy tắc quan trọng

- Giao diện không phải toàn bộ chức năng. Một nút trong Blade thường gọi một `route`, route gọi `Controller`, controller gọi `Service`, service thay đổi `Model` và database.
- Không xóa file Blade ngay khi thấy màn hình không còn cần. Phải kiểm tra route, link điều hướng, form action, JavaScript, test và dữ liệu liên quan.
- Nghiệp vụ chính nên nằm trong `app/Services`; controller chủ yếu nhận request, gọi service và trả response.
- Mọi thay đổi liên quan quyền truy cập phải kiểm tra `auth`, `role:*`, policy và các route tương ứng.

## 2. Cấu trúc thư mục hiện tại

| Vị trí | Vai trò | Khi nào cần xem |
|---|---|---|
| `routes/web.php` | URL web, tên route, controller, middleware | Mọi thay đổi màn hình hoặc thao tác form |
| `routes/api.php` | API lấy dữ liệu / hồ sơ tư vấn | Thay đổi dữ liệu động hoặc tích hợp frontend |
| `resources/views/public` | Trang khách chưa đăng nhập | Home, dịch vụ, chuyên viên, đăng nhập, đặt lịch |
| `resources/views/customer` | Màn hình khách hàng | Hồ sơ, lịch hẹn, lịch sử tư vấn, đánh giá |
| `resources/views/specialist` | Màn hình chuyên viên | Lịch làm việc, ca tư vấn, ghi chú |
| `resources/views/staff` | Màn hình nhân viên | Check-in, điều phối lịch, phòng, thanh toán |
| `resources/views/admin` | Màn hình quản trị | Người dùng, dịch vụ, báo cáo, cài đặt |
| `resources/views/components` | Blade component dùng lại | Nút, modal, thẻ trạng thái, card |
| `resources/views/layouts` | Khung trang và navigation | Header, sidebar, menu theo vai trò |
| `app/Http/Controllers` | Điểm vào của request | Tìm hành động xử lý từ route |
| `app/Services` | Nghiệp vụ chính | Khi thay đổi trạng thái, lịch, thanh toán, thông báo |
| `app/Models` | Quan hệ và dữ liệu database | Khi thêm trường, quan hệ hoặc query |
| `app/Http/Requests` | Validate dữ liệu đầu vào | Khi thêm/sửa form hoặc API input |
| `database/migrations` | Lịch sử schema database | Khi thay đổi dữ liệu lưu trữ |
| `tests/Feature` | Kiểm thử luồng người dùng/API | Sau mỗi thay đổi chức năng |
| `tests/Unit` | Kiểm thử lớp nhỏ, service/helper | Khi thay đổi logic độc lập |
| `resources/js`, `resources/css` | Tương tác frontend và style | Khi giao diện có Alpine, JS hoặc CSS riêng |

## 3. Quy trình xử lý mọi yêu cầu thay đổi

### Bước 1: Viết lại yêu cầu thành phạm vi cụ thể

Xác định đủ 5 ý:

1. Vai trò nào bị ảnh hưởng: public, customer, specialist, staff hay admin?
2. Màn hình nào, URL nào, hoặc thao tác nào bị ảnh hưởng?
3. Chỉ đổi giao diện hay đổi cả nghiệp vụ/dữ liệu?
4. Có cần giữ URL cũ, redirect, quyền truy cập và dữ liệu cũ không?
5. Tiêu chí hoàn thành và trường hợp lỗi là gì?

Ví dụ: “Xóa nút Hủy lịch ở khách hàng” chưa đủ rõ. Cần xác định có xóa luôn route hủy lịch không, khách có còn được hủy bằng URL cũ không, nhân viên/admin có còn hủy được không, và trạng thái lịch hẹn nào được phép hủy.

### Bước 2: Tìm màn hình từ URL hoặc tên hiển thị

```powershell
rg -n "chuỗi hiển thị|route\('tên-route'\)|action=|href=" resources routes app tests
```

Sau đó mở theo thứ tự:

`resources/views/...` → `routes/web.php` → controller method → service method → model/migration → test.

Nếu không biết URL, tìm text của nút hoặc tiêu đề trên giao diện. Nếu không biết text, tìm tên route trong `routes/web.php` và xem route đó trả về view nào.

### Bước 3: Lập bản đồ ảnh hưởng trước khi sửa

| Hạng mục | Câu hỏi cần trả lời |
|---|---|
| View | File Blade nào hiển thị màn hình/nút? Có include component nào không? |
| Route | Route GET/POST/PUT/DELETE nào liên quan? Có alias tiếng Việt không? |
| Quyền | Middleware, role hoặc policy nào bảo vệ? |
| Controller | Method nào nhận request? Có redirect hoặc session flash không? |
| Validation | Form Request hoặc validation inline nào? |
| Service | Nghiệp vụ nào được gọi? Có side effect không? |
| Database | Bảng, cột, foreign key, trạng thái nào bị dùng? |
| Tích hợp | Có email, notification, thanh toán, webhook, audit log không? |
| Frontend | Có Alpine state, JavaScript, modal, CSS hoặc Vite asset không? |
| Test | Test nào chứng minh hành vi hiện tại? |

### Bước 4: Chọn loại thay đổi

| Loại yêu cầu | Thường sửa | Không được quên |
|---|---|---|
| Đổi chữ/màu/khoảng cách | Blade, component, CSS | Kiểm tra desktop/mobile và các role dùng chung component |
| Ẩn một nút nhưng giữ chức năng | Blade/component | Quyền backend vẫn phải đúng; ẩn UI không phải bảo mật |
| Xóa hẳn thao tác | Blade + route + controller/service nếu không còn dùng | Test URL trực tiếp, quyền khác, link cũ, side effect |
| Sửa quy tắc nghiệp vụ | Service + test, có thể controller/request | Trạng thái, transaction, audit, notification |
| Thêm trường dữ liệu | Migration + model + request + view + test | Backward compatibility và dữ liệu hiện có |
| Thêm màn hình | Route + controller + view + service/test | Middleware, navigation, empty/error/loading state |
| Sửa API | Route API + controller/resource + test | JSON contract: `success`, `data`, `error` nếu endpoint dùng chuẩn API |

### Bước 5: Sửa theo thứ tự an toàn

1. Sửa hoặc thêm test mô tả hành vi mong muốn.
2. Sửa validation và nghiệp vụ ở service nếu có thay đổi logic.
3. Sửa controller/route và quyền truy cập.
4. Sửa Blade/component/JS/CSS.
5. Nếu đổi dữ liệu, tạo migration mới; không sửa migration đã chạy trên môi trường dùng chung.
6. Chạy formatter, test hẹp trước rồi mới chạy test rộng.

## 4. Cách truy ngược một chức năng cụ thể

### Ví dụ: “Sửa thao tác hủy lịch của khách hàng”

```text
resources/views/customer/appointment-detail.blade.php
  -> route('customer.appointments.cancel', $id)
  -> routes/web.php: POST /customer/appointments/{id}/cancel
  -> CustomerController::cancelAppointment()
  -> AppointmentWorkflowService / Appointment model
  -> appointments.status + appointment_status_histories
  -> notification / audit log / email nếu có
  -> tests/Feature/AppointmentScheduleTest.php hoặc các test customer flow
```

Không chỉ sửa nút trong view. Cần kiểm tra cả việc gọi trực tiếp POST, quyền sở hữu lịch hẹn, trạng thái hợp lệ, thông báo, audit và test.

### Ví dụ: “Xóa một trang admin dịch vụ”

```text
resources/views/admin/services.blade.php
  -> admin.services route
  -> AdminController::services()
  -> Service model / ServiceCategory model
  -> admin navigation trong layouts/admin.blade.php
  -> routes tạo/sửa dịch vụ còn lại
  -> tests/Feature/AdminScreensTest.php, AdminFlowTest.php
```

Nếu chỉ xóa view mà route vẫn tồn tại, người dùng sẽ gặp lỗi 500 hoặc view không tồn tại. Nếu xóa cả service, phải kiểm tra trang public, booking, specialist và báo cáo có còn dùng dịch vụ đó không.

## 5. Checklist riêng cho thao tác xóa

Trước khi xóa bất kỳ màn hình, nút, route, service hoặc bảng nào, phải trả lời “có/không” cho tất cả câu sau:

- Có route nào trỏ tới file hoặc method này không?
- Có route alias hoặc URL tiếng Việt trỏ cùng chức năng không?
- Có layout, menu, component hoặc view khác include/link tới nó không?
- Có controller, service, model, notification, mail hoặc command gọi nó không?
- Có API hoặc JavaScript gọi endpoint này không?
- Có role khác vẫn cần chức năng này không?
- Có dữ liệu cũ hoặc foreign key phụ thuộc không?
- Có test nào sẽ cần xóa hoặc cập nhật không?
- URL cũ có cần redirect hoặc trả lỗi có chủ đích không?
- Có cần migration để giữ dữ liệu, thay vì xóa vật lý không?

Sau khi xóa, tìm lại tên file, route name, method name và URL bằng `rg`; không được còn tham chiếu ngoài các tài liệu lịch sử.

## 6. Quy tắc quyết định nhanh

```text
Yêu cầu thay đổi
      |
      v
Chỉ thay đổi hình thức?
  | Có -----------------> Sửa Blade/component/CSS/JS + kiểm tra giao diện
  |
  Không
  v
Có thay đổi nghiệp vụ hoặc trạng thái?
  | Có -----------------> Sửa Service + test + kiểm tra quyền/side effect
  |
  Không
  v
Có thay đổi dữ liệu lưu trữ?
  | Có -----------------> Migration mới + Model/Request/View + test
  |
  Không
  v
Có thay đổi endpoint hoặc quyền?
  | Có -----------------> Route/Middleware/Policy/API contract + test trực tiếp URL
```

## 7. Kiểm thử và kiểm tra sau thay đổi

Chạy từ hẹp đến rộng:

```powershell
# Xem route liên quan
php artisan route:list --except-vendor

# Chạy một file test liên quan
php artisan test --compact tests/Feature/BookingFlowTest.php

# Chạy toàn bộ test khi thay đổi nghiệp vụ dùng chung
php artisan test --compact

# Format PHP sau khi sửa PHP
vendor/bin/pint --dirty --format agent

# Build frontend sau khi sửa JS/CSS hoặc gặp lỗi Vite manifest
npm run build
```

Kiểm tra thủ công tối thiểu:

- Đăng nhập đúng vai trò và thử màn hình thay đổi.
- Thử truy cập URL trực tiếp khi chưa đăng nhập và bằng vai trò không hợp lệ.
- Thử dữ liệu hợp lệ, rỗng, sai và trạng thái biên.
- Kiểm tra desktop/mobile nếu sửa giao diện.
- Kiểm tra log, notification/email, thanh toán và audit nếu chức năng có side effect.

## 8. Mẫu ghi nhận một thay đổi

```text
Yêu cầu:
Vai trò ảnh hưởng:
Màn hình / URL:
Route name:
View / component:
Controller:
Service / nghiệp vụ:
Model / bảng dữ liệu:
Middleware / policy:
Tích hợp phụ:
Test cần chạy hoặc cập nhật:
Rủi ro khi xóa/sửa:
Kết quả kiểm tra:
```

## 9. Quy ước làm việc đề xuất

- Mỗi yêu cầu nên có một commit nhỏ, mô tả đúng mục đích; tránh gom đổi giao diện, đổi database và refactor không liên quan vào cùng commit.
- Không sửa trực tiếp database production bằng tay; dùng migration và backup/quy trình triển khai phù hợp.
- Không coi việc ẩn nút là phân quyền. Backend luôn phải tự kiểm tra đăng nhập, role và quyền sở hữu dữ liệu.
- Không xóa dữ liệu chỉ vì xóa màn hình. Xác định rõ dữ liệu có cần lưu cho lịch sử, báo cáo, audit hoặc pháp lý không.
- Khi chưa chắc một file có còn được dùng, dùng tìm kiếm tham chiếu và route list trước; không đoán dựa trên tên file.
