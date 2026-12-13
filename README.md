# LTW06 - Sóng & Phố Homestay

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
