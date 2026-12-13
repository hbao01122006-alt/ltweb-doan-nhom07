<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sửa vị trí 32 phòng mẫu (HS01–HS32) cho CSDL đã được seed bằng bản cũ.
 *
 * Bản cũ đặt tọa độ sát mép biển (cộng thêm "nhiễu" về phía đông nên nhiều ghim rơi xuống biển),
 * một số khu nằm trong rừng Sơn Trà hoặc xa trung tâm, và tên phòng không khớp khu vực
 * (ví dụ "Sơn Trà Pine" ở Cửa Đại). Dữ liệu mới nằm ở database/seeders/data/phong_mau.php.
 *
 * Chỉ cập nhật phòng CÒN NGUYÊN giá trị seed cũ (tên, địa chỉ, tọa độ); phòng chủ nhà đã tự chỉnh thì giữ nguyên.
 * CSDL mới seed bằng bản này đã có dữ liệu đúng nên migration không đổi gì.
 */
return new class extends Migration {
    public function up(): void
    {
        $moi = require database_path('seeders/data/phong_mau.php');

        $cu = [
            ['Phước Mỹ, Sơn Trà, Đà Nẵng', 16.0600, 108.2460],
            ['Mỹ An, Ngũ Hành Sơn, Đà Nẵng', 16.0480, 108.2490],
            ['Thọ Quang, Bán đảo Sơn Trà, Đà Nẵng', 16.1050, 108.2580],
            ['Hòa Hiệp Bắc, Liên Chiểu, Đà Nẵng', 16.1450, 108.1320],
            ['Cẩm Châu, Hội An', 15.8840, 108.3480],
            ['Cẩm An (Biển An Bàng), Hội An', 15.9130, 108.3410],
            ['Cửa Đại, Hội An', 15.8990, 108.3660],
            ['Cẩm Phô, Phố Cổ Hội An', 15.8780, 108.3240],
        ];
        $tienTo = ['Villa Hoa Giấy', 'Bungalow Gió Biển', 'Nhà Gỗ Sườn Đồi', 'Lodge Kính Mây', 'Phố Hội Garden', 'An Bàng Retreat', 'Sơn Trà Pine', 'Cửa Đại Breeze'];

        for ($i = 1; $i <= 32; $i++) {
            $loc = $cu[($i - 1) % 8];
            $phong = DB::table('phong')->where('ma_phong', sprintf('HS%02d', $i))->first();
            if (!$phong) {
                continue;
            }

            $conNguyenBanCu = $phong->ten_phong === $tienTo[($i - 1) % 8] . ' #' . $i
                && $phong->dia_chi === $loc[0]
                && abs((float) $phong->vi_do - ($loc[1] + (($i % 5) * 0.0012))) < 0.00005
                && abs((float) $phong->kinh_do - ($loc[2] + (($i % 4) * 0.0011))) < 0.00005;

            if ($conNguyenBanCu) {
                $m = $moi[$i];
                DB::table('phong')->where('id', $phong->id)->update([
                    'ten_phong' => $m['ten_phong'], 'khu_vuc' => $m['khu_vuc'], 'dia_chi' => $m['dia_chi'],
                    'vi_do' => $m['vi_do'], 'kinh_do' => $m['kinh_do'], 'mo_ta' => $m['mo_ta'], 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Không hoàn nguyên: dữ liệu vị trí cũ là dữ liệu sai.
    }
};
