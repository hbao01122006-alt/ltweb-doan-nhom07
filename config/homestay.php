<?php

// Dùng config() thay vì env() trong mã ứng dụng: khi chạy `php artisan config:cache`
// trên máy chủ thật, env() ngoài thư mục config/ trả về null.
return [
    'ty_le_coc'          => 0.30,   // cọc 30 %
    'toi_da_dem'         => 30,     // tối đa 30 đêm / đơn
    'het_han_coc_phut'   => 30,     // đơn chờ cọc quá số phút này sẽ tự hủy, trả phòng về kho

    // Chính sách hủy: số ngày trước ngày nhận => % cọc được hoàn (xét từ cao xuống thấp)
    'chinh_sach_huy' => [
        7 => 100,
        3 => 50,
        0 => 0,
    ],

    // Vùng phục vụ theo khu vực: khung tọa độ [nhỏ nhất, lớn nhất] dùng để chặn tọa độ nhập sai
    // (ví dụ gõ nhầm dấu, đảo vĩ độ/kinh độ, hoặc gán phòng Hội An vào Đà Nẵng). Xem App\Support\RoomLocation.
    'khu_vuc' => [
        'Đà Nẵng' => ['vi_do' => [15.96, 16.20], 'kinh_do' => [108.00, 108.32]],
        'Hội An'  => ['vi_do' => [15.84, 15.96], 'kinh_do' => [108.28, 108.56]], // gồm cả Cù Lao Chàm
    ],

    // Bản đồ nền ở trang vị trí phòng. Mặc định dùng ô bản đồ OpenStreetMap (cần Internet khi xem).
    // Đổi sang máy chủ ô bản đồ khác bằng MAP_TILE_URL; middleware WebHeaders tự cho phép host đó trong CSP.
    'ban_do' => [
        'tile_url'    => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>'),
    ],

    'vnpay' => [
        'tmn_code'    => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'url'         => env('VNPAY_URL', 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html'),
        'return_url'  => env('VNPAY_RETURN_URL'),
        'het_han_phut' => 15,   // phiên thanh toán VNPay hết hạn sau số phút này (vnp_ExpireDate); trong thời gian đó dùng lại cùng mã giao dịch
    ],

    'demo_passwords' => [
        'admin' => env('DEMO_ADMIN_PASSWORD'),
        'reception' => env('DEMO_RECEPTION_PASSWORD'),
        'guest1' => env('DEMO_GUEST1_PASSWORD'),
        'guest2' => env('DEMO_GUEST2_PASSWORD'),
    ],

    'ai' => ['key' => env('OPENAI_API_KEY'), 'model' => env('OPENAI_MODEL', 'gpt-4o-mini')],

    // Static recipient QR. Not a merchant API or an automatic payment confirmation.
    'momo_qr' => [
        'enabled' => env('MOMO_QR_ENABLED', false),
        // Explicit opt-in for a real, manually reconciled transfer on a public HTTPS site.
        'allow_public' => env('MOMO_QR_ALLOW_PUBLIC', false),
    ],

    'vietqr' => [
        'bank_id'      => in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? env('VIETQR_BANK_ID') : null,
        'account_no'   => in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? env('VIETQR_ACCOUNT_NO') : null,
        'account_name' => in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? env('VIETQR_ACCOUNT_NAME') : null,
    ],
];
