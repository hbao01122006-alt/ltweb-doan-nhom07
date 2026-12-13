
## Website triển khai

- Tên website: Sóng & Phố Homestay
- Đề tài: LTW06 – Đặt phòng homestay theo khoảng ngày
- Nhóm thực hiện: Nhóm 07
- Hosting: Alwaysdata
- URL HTTPS: https://songvapho.alwaysdata.net/
- Framework: Laravel 10# LTW06 - Sóng & Phố Homestay

## Thông tin đồ án

- Nhóm: W07
- Đề tài: Đặt phòng homestay theo khoảng ngày
- Framework: Laravel 10.50.5
- PHP: 8.1.10+
- Database: MySQL / MariaDB
- Giao diện: Blade, Bootstrap 5, JavaScript

## Phân công dự kiến

| Thành viên | Chức năng |
|---|---|
| Hoàng Gia Bảo - Nhóm trưởng | Laravel, tài khoản, phân quyền, bảo mật, tích hợp |
| Trần Hồ Trung Hậu | Tìm kiếm phòng, bộ lọc, bản đồ |
| Lê Công Huy | Đặt phòng, tính giá, chống đặt trùng |
| Phạm Hồng Phong | Thanh toán, REST API, iCal |
| Nguyễn Hữu Tài | Quản trị, lễ tân, đánh giá, thống kê |

## Quản lý Git

- main: Nhánh chính.
- btn7: Phiên bản bài tập nhóm 7.
- feature/laravel: Nền tảng Laravel và tích hợp.
- feature/auth-security: Tài khoản và bảo mật.
- feature/room-search-leaflet: Tìm kiếm phòng.
- feature/booking-transaction: Đặt phòng.
- feature/payment-api-ical: Thanh toán và API.
- feature/admin-reception-statistics: Quản trị.

## Cài đặt sau khi tích hợp đầy đủ

1. composer install
2. Sao chép .env.example thành .env.
3. Cấu hình MySQL và tạo CSDL riêng.
4. php artisan key:generate
5. php artisan migrate --seed
6. php artisan storage:link
7. php artisan serve

## Tài khoản thử local

- chunha@homestay.test
- letan@homestay.test
- khach1@homestay.test
- khach2@homestay.test

Mật khẩu mẫu local: MatKhau@123
Không sử dụng mật khẩu mẫu trên hosting công khai.

## Tiến độ

Đang tích hợp mã nguồn từ các phân hệ.
Chưa xác nhận kiểm thử toàn bộ hệ thống.
URL triển khai HTTPS: Chưa cập nhật.
Video demo: Chưa cập nhật.

Laravel 10 đã hết hỗ trợ bảo mật, cần đánh giá nâng cấp.
Không commit .env, vendor, khóa API và QR cá nhân.

## Cap nhat bao mat - 13/12/2026

- Cap nhat xu ly AJAX cho thong bao ho tro.
- Cap nhat phien ban JavaScript cua giao dien chung.
- Khong commit .env, vendor, QR ca nhan, log va khoa VNPay.
- Cai dat thu vien bang composer install.
- Cau hinh thong tin thanh toan rieng tren hosting.
- Can kiem thu PHP 8.1 va MySQL truoc khi trien khai.
- Chua xac nhan giao dich VNPay/IPN thuc te.

- 

## Bảng chức năng – URL – Thành viên phụ trách

| STT | Chức năng | Phương thức và URL | Thành viên phụ trách |
|---|---|---|---|
| 1 | Đăng ký, đăng nhập | `GET, POST /dang-ky`, `/dang-nhap` | Hoàng Gia Bảo |
| 2 | Đăng xuất | `POST /dang-xuat` | Hoàng Gia Bảo |
| 3 | Hồ sơ, đổi mật khẩu | `GET, PATCH /tai-khoan`, `PUT /tai-khoan/mat-khau` | Hoàng Gia Bảo |
| 4 | Quên mật khẩu | `GET, POST /quen-mat-khau` | Hoàng Gia Bảo |
| 5 | Danh sách, tìm kiếm, lọc và phân trang phòng | `GET /` | Trần Hồ Trung Hậu |
| 6 | Chi tiết phòng và bản đồ Leaflet | `GET /phong/{phong}` | Trần Hồ Trung Hậu |
| 7 | Lưu phòng yêu thích | `GET /phong-da-luu`, `POST /phong-da-luu/{phong}` | Trần Hồ Trung Hậu |
| 8 | Đặt phòng, tính giá từng đêm, đặt cọc 30% và chống đặt trùng | `POST /dat-phong` | Lê Công Huy |
| 9 | Danh sách và chi tiết đơn đặt phòng | `GET /don-cua-toi`, `/don-cua-toi/{datPhong}` | Lê Công Huy |
| 10 | Hủy đặt phòng | `POST /dat-phong/{datPhong}/huy` | Lê Công Huy |
| 11 | Thanh toán VNPay Sandbox | `POST /thanh-toan/{datPhong}/vnpay` | Phạm Hồng Phong |
| 12 | Xử lý kết quả thanh toán VNPay | `GET /thanh-toan/vnpay-return`, `/thanh-toan/vnpay-ipn` | Phạm Hồng Phong |
| 13 | MoMo QR theo cấu hình hệ thống | `GET /thanh-toan/{datPhong}/momo-qr` | Phạm Hồng Phong |
| 14 | Xuất lịch đặt phòng iCal | `GET /dat-phong/{datPhong}/ical` | Phạm Hồng Phong |
| 15 | REST API danh sách và chi tiết phòng | `GET /api/v1/phong`, `/api/v1/phong/{phong}` | Phạm Hồng Phong |
| 16 | REST API đăng nhập và đặt phòng | `POST /api/v1/dang-nhap`, `/api/v1/dat-phong` | Phạm Hồng Phong |
| 17 | Đối soát thanh toán | `GET /quan-tri/doi-soat-thanh-toan` | Phạm Hồng Phong |
| 18 | Quầy lễ tân | `GET /le-tan` | Nguyễn Hữu Tài |
| 19 | Xác nhận cọc, nhận phòng, trả phòng | `PATCH /le-tan/don/{datPhong}/trang-thai` | Nguyễn Hữu Tài |
| 20 | Thu tiền còn lại | `POST /le-tan/don/{datPhong}/thu-phan-con-lai` | Nguyễn Hữu Tài |
| 21 | Thống kê doanh thu và công suất phòng | `GET /quan-tri` | Nguyễn Hữu Tài |
| 22 | Xuất báo cáo doanh thu | `GET /quan-tri/bao-cao-doanh-thu` | Nguyễn Hữu Tài |
| 23 | Quản lý phòng | `GET /quan-tri/phong` | Nguyễn Hữu Tài |
| 24 | Quản lý loại phòng | `GET /quan-tri/loai-phong` | Nguyễn Hữu Tài |
| 25 | Quản lý tiện nghi | `GET /quan-tri/tien-nghi` | Nguyễn Hữu Tài |
| 26 | Quản lý lịch phòng và đóng phòng | `GET /quan-tri/lich`, `POST /quan-tri/dong-phong` | Nguyễn Hữu Tài |
| 27 | Quản lý giá đặc biệt | `GET, POST /quan-tri/gia-dac-biet` | Nguyễn Hữu Tài |
| 28 | Đánh giá sau khi trả phòng | `POST /dat-phong/{datPhong}/danh-gia` | Nguyễn Hữu Tài |
| 29 | Kiểm duyệt đánh giá | `GET /quan-tri/danh-gia` | Nguyễn Hữu Tài |
| 30 | Nhật ký quản trị | `GET /quan-tri/nhat-ky` | Nguyễn Hữu Tài |
| 31 | Quản lý tài khoản người dùng | `GET /quan-tri/tai-khoan` | Nguyễn Hữu Tài, Hoàng Gia Bảo |
| 32 | Quản lý đơn đặt phòng | `GET /quan-tri/don-hang` | Nguyễn Hữu Tài, Lê Công Huy |
| 33 | Quản lý ưu đãi, mã giảm giá | `GET /quan-tri/uu-dai` | Cả nhóm phối hợp |
| 34 | Hỗ trợ khách hàng | `GET /ho-tro`, `/quan-tri/ho-tro` | Cả nhóm phối hợp |

Các URL trên sử dụng tên miền gốc:
https://songvapho.alwaysdata.net/

Các tham số trong dấu ngoặc nhọn là mã đối tượng tương ứng. Những chức năng nghiệp vụ yêu cầu đăng nhập và phân quyền phù hợp.

Các thành viên phối hợp thực hiện route dùng chung, migration, seeder, kiểm thử, tích hợp và triển khai hệ thống.
