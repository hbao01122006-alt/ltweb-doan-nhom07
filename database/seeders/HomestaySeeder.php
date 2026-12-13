<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HomestaySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Refuse unsafe production seeding before inserting any rows.
        $passwords = array_fill(0, 4, 'MatKhau@123');
        if (app()->environment('production')) {
            $passwords = array_values(config('homestay.demo_passwords'));
            if (count($passwords) !== 4 || count(array_unique($passwords)) !== 4 || array_filter($passwords, fn ($p) => !is_string($p) || strlen($p) < 14 || $p === 'MatKhau@123')) {
                throw new \RuntimeException('Set four distinct DEMO_*_PASSWORD values (at least 14 characters) in the server .env before seeding.');
            }
            if (DB::table('users')->exists() || DB::table('phong')->exists()) {
                throw new \RuntimeException('Production sample seeder is for an empty database only. Existing data was not modified.');
            }
        }

        // 1. Tài khoản thử cho đủ các vai trò
        $users = [
            ['ho_ten' => 'Chủ nhà Sóng & Phố', 'email' => 'chunha@homestay.test', 'so_dien_thoai' => '0000000001', 'password' => Hash::make($passwords[0]), 'vai_tro' => 'quan_tri', 'created_at' => $now, 'updated_at' => $now],
            ['ho_ten' => 'Lễ tân Đà Nẵng', 'email' => 'letan@homestay.test', 'so_dien_thoai' => '0000000002', 'password' => Hash::make($passwords[1]), 'vai_tro' => 'le_tan', 'created_at' => $now, 'updated_at' => $now],
            ['ho_ten' => 'Nguyễn Minh Anh', 'email' => 'khach1@homestay.test', 'so_dien_thoai' => '0000000003', 'password' => Hash::make($passwords[2]), 'vai_tro' => 'khach_hang', 'created_at' => $now, 'updated_at' => $now],
            ['ho_ten' => 'Trần Hoàng Duy', 'email' => 'khach2@homestay.test', 'so_dien_thoai' => '0000000004', 'password' => Hash::make($passwords[3]), 'vai_tro' => 'khach_hang', 'created_at' => $now, 'updated_at' => $now],
        ];
        DB::table('users')->insert($users);

        // 2. Loại phòng
        $loaiIds = [];
        foreach (['Studio', 'Bungalow', 'Biệt thự mini', 'Phòng Gia đình'] as $slugIdx => $ten) {
            $loaiIds[] = DB::table('loai_phong')->insertGetId([
                'ten' => $ten,
                'slug' => 'loai-' . ($slugIdx + 1),
                'mo_ta' => "Hạng phòng {$ten} chuẩn nghỉ dưỡng Đà Nẵng – Hội An.",
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 3. Tiện nghi (n-n)
        $tienNghiNames = [
            'Wi-Fi tốc độ cao', 'Hồ bơi sân vườn', 'Bếp riêng', 'Ban công view đẹp',
            'Điều hòa 2 chiều', 'Bãi đỗ xe miễn phí', 'Máy giặt', 'Xe đạp miễn phí',
            'Bồn tắm gỗ', 'Khu vực BBQ',
        ];
        $tnIds = [];
        foreach ($tienNghiNames as $ten) {
            $tnIds[] = DB::table('tien_nghi')->insertGetId([
                'ten' => $ten, 'bieu_tuong' => 'check-circle', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 4. 32 phòng homestay thực thể chính (>= 30 dòng theo yêu cầu Mục 3 dòng 11)
        // Tên, khu vực, địa chỉ, tọa độ và mô tả lấy từ database/seeders/data/phong_mau.php:
        // mỗi khu có đủ 4 hạng phòng, tên khớp khu + hạng, tọa độ nằm sâu trong đất liền (không rơi xuống biển).
        $phongMau = require __DIR__ . '/data/phong_mau.php';

        for ($i = 1; $i <= 32; $i++) {
            $mau = $phongMau[$i];
            $loaiId = $loaiIds[($i - 1) % count($loaiIds)];
            $maxGuests = [2, 2, 4, 6][($i - 1) % 4];
            $basePrice = [690000, 890000, 1250000, 1650000][($i - 1) % 4] + (($i % 3) * 50000);

            $phongId = DB::table('phong')->insertGetId([
                'loai_phong_id' => $loaiId,
                'ma_phong' => $mau['ma_phong'],
                'ten_phong' => $mau['ten_phong'],
                'khu_vuc' => $mau['khu_vuc'],
                'dia_chi' => $mau['dia_chi'],
                'vi_do' => $mau['vi_do'],
                'kinh_do' => $mau['kinh_do'],
                'so_khach_toi_da' => $maxGuests,
                'gia_co_ban' => $basePrice,
                'he_so_cuoi_tuan' => 1.25,
                'mo_ta' => $mau['mo_ta'],
                'dang_mo_ban' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Gắn 4-6 tiện nghi cho mỗi phòng
            $selectedTn = array_slice($tnIds, 0, 4 + ($i % 4));
            foreach ($selectedTn as $tnId) {
                DB::table('phong_tien_nghi')->insert(['phong_id' => $phongId, 'tien_nghi_id' => $tnId]);
            }
        }

        // 5. Giá ngày lễ & mã giảm giá dài ngày
        DB::table('gia_dac_biet')->insert([
            ['phong_id' => null, 'ngay' => '2026-12-24', 'ten_dip' => 'Đêm Giáng sinh', 'he_so' => 1.50, 'gia_co_dinh' => null, 'created_at' => $now, 'updated_at' => $now],
            ['phong_id' => null, 'ngay' => '2026-12-25', 'ten_dip' => 'Lễ Giáng sinh', 'he_so' => 1.50, 'gia_co_dinh' => null, 'created_at' => $now, 'updated_at' => $now],
            ['phong_id' => null, 'ngay' => '2026-12-31', 'ten_dip' => 'Giao thừa Tết Dương lịch', 'he_so' => 1.80, 'gia_co_dinh' => null, 'created_at' => $now, 'updated_at' => $now],
            ['phong_id' => null, 'ngay' => '2027-01-01', 'ten_dip' => 'Tết Dương lịch', 'he_so' => 1.50, 'gia_co_dinh' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('ma_giam_gia')->insert([
            ['ma' => 'DAINGAY10', 'mo_ta' => 'Giảm 10% cho kỳ lưu trú từ 3 đêm', 'phan_tram_giam' => 10, 'so_dem_toi_thieu' => 3, 'bat_dau' => '2026-11-01', 'ket_thuc' => '2027-06-30', 'so_luot_toi_da' => 200, 'da_dung' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['ma' => 'TUANLE15', 'mo_ta' => 'Giảm 15% cho kỳ lưu trú từ 7 đêm', 'phan_tram_giam' => 15, 'so_dem_toi_thieu' => 7, 'bat_dau' => '2026-11-01', 'ket_thuc' => '2027-06-30', 'so_luot_toi_da' => 100, 'da_dung' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 5b. Đơn mẫu đủ các trạng thái (dữ liệu mô phỏng) để thử lễ tân, đánh giá, thống kê
        $this->donMau($now);

        // 6. Lịch đóng phòng sửa chữa mẫu
        DB::table('dong_phong')->insert([
            'phong_id' => 3, 'tu_ngay' => now()->addDays(2)->toDateString(), 'den_ngay' => now()->addDays(4)->toDateString(),
            'ly_do' => 'Bảo trì hệ thống điều hòa & sơn gỗ ban công', 'nguoi_tao_id' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /**
     * @param \Illuminate\Support\Carbon $now
     */
    private function donMau($now): void
    {
        $pricing = app(\App\Services\PricingService::class);
        $homNay = $now->copy();

        // [phòng, ngày nhận (offset), số đêm, trạng thái, khách (user id), mã giảm giá id|null, phương thức cọc]
        $mau = [
            [1, -20, 3, 'da_tra_phong',  3, null, 'vnpay_qr'],  // khách 1 đã ở xong → thử đánh giá
            [2, -12, 2, 'da_tra_phong',  4, null, 'vnpay_qr'],
            [5, -45, 4, 'da_tra_phong',  3, null, 'vnpay_qr'],  // tháng trước → thống kê nhiều tháng
            [6,   0, 2, 'da_xac_nhan',   3, null, 'vnpay_qr'],  // nhận phòng hôm nay → lễ tân bấm check-in
            [7,  -1, 2, 'da_nhan_phong', 4, null, 'tai_quay'],  // đang ở, trả phòng ngày mai
            [8,   7, 3, 'da_xac_nhan',   3, 1,    'vnpay_qr'],  // dùng mã DAINGAY10
            [9,  10, 2, 'cho_coc',       4, null, 'tai_quay'],  // chờ lễ tân xác nhận cọc tại quầy
            [10, 15, 2, 'da_huy',        3, null, 'vnpay_qr'],
        ];

        foreach ($mau as $i => [$phongId, $off, $dem, $trangThai, $userId, $maId, $pt]) {
            $nhan = $homNay->copy()->addDays($off)->toDateString();
            $tra  = $homNay->copy()->addDays($off + $dem)->toDateString();
            $phong = \App\Models\Phong::find($phongId);
            $gia = $pricing->tinhGiaTungDem($phong, $nhan, $tra);

            $tienGiam = $maId ? (int) round($gia['tam_tinh'] * 0.10) : 0;
            $tong = $gia['tam_tinh'] - $tienGiam;
            $donId = DB::table('dat_phong')->insertGetId([
                'ma_don' => sprintf('DPMAU-%03d', $i + 1),
                'nguoi_dung_id' => $userId,
                'ma_giam_gia_id' => $maId,
                'ten_khach' => $userId === 3 ? 'Nguyễn Minh Anh' : 'Trần Hoàng Duy',
                'sdt_khach' => $userId === 3 ? '0000000003' : '0000000004',
                'so_khach' => 2,
                'tam_tinh' => $gia['tam_tinh'], 'tien_giam' => $tienGiam, 'tong_tien' => $tong,
                'tien_coc' => (int) round($tong * 0.30),
                'tien_hoan_coc' => 0,
                'phuong_thuc_coc' => $pt,
                'trang_thai' => $trangThai,
                'ly_do_huy' => $trangThai === 'da_huy' ? 'Khách đổi kế hoạch' : null,
                'huy_luc' => $trangThai === 'da_huy' ? $now : null,
                'created_at' => $trangThai === 'cho_coc' ? $now : $homNay->copy()->addDays(min($off, 0) - 3), 'updated_at' => $now,
            ]);
            DB::table('chi_tiet_dat_phong')->insert([
                'dat_phong_id' => $donId, 'phong_id' => $phongId,
                'ngay_nhan' => $nhan, 'ngay_tra' => $tra, 'so_dem' => $gia['so_dem'],
                'gia_tung_dem' => json_encode($gia['gia_tung_dem'], JSON_UNESCAPED_UNICODE),
                'thanh_tien' => $gia['tam_tinh'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Nhận xét minh họa, chỉ tạo cho đơn mẫu đã trả phòng khi khởi tạo CSDL mẫu.
        foreach ([
            ['DPMAU-001', 1, 3, 5, 'Phòng sạch sẽ, chủ nhà thân thiện, gần biển.'],
            ['DPMAU-002', 2, 4, 4, 'Không gian yên tĩnh, phòng tiện nghi.'],
            ['DPMAU-003', 5, 3, 3, 'Phòng phù hợp nhu cầu lưu trú ngắn ngày.'],
        ] as [$code, $roomId, $userId, $stars, $comment]) {
            DB::table('danh_gia')->insert([
                'dat_phong_id' => DB::table('dat_phong')->where('ma_don', $code)->value('id'),
                'phong_id' => $roomId, 'nguoi_dung_id' => $userId, 'so_sao' => $stars,
                'nhan_xet' => '[Dữ liệu mẫu] ' . $comment,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
