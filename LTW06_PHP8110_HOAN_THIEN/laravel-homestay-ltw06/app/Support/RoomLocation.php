<?php

namespace App\Support;

/**
 * Kiểm tra tọa độ phòng có hợp lý không: phải nhập đủ cả vĩ độ lẫn kinh độ (hoặc bỏ trống cả hai)
 * và nằm trong vùng phục vụ của khu vực đã chọn (config/homestay.php → khu_vuc).
 */
class RoomLocation
{
    /**
     * @return array<string,string> lỗi theo trường (rỗng nếu hợp lệ)
     */
    public static function errors(?string $khuVuc, mixed $viDo, mixed $kinhDo): array
    {
        $coViDo = $viDo !== null && $viDo !== '';
        $coKinhDo = $kinhDo !== null && $kinhDo !== '';

        if (!$coViDo && !$coKinhDo) {
            return []; // không đặt ghim trên bản đồ
        }
        if ($coViDo !== $coKinhDo) {
            return [$coViDo ? 'kinh_do' : 'vi_do' => 'Cần nhập cả vĩ độ và kinh độ, hoặc để trống cả hai.'];
        }
        if (!is_numeric($viDo) || !is_numeric($kinhDo)) {
            return []; // rule 'numeric' của form đã báo lỗi
        }

        $vung = config("homestay.khu_vuc.{$khuVuc}");
        if (!$vung) {
            return [];
        }

        [$viMin, $viMax] = $vung['vi_do'];
        [$kinhMin, $kinhMax] = $vung['kinh_do'];
        $viDo = (float) $viDo;
        $kinhDo = (float) $kinhDo;

        if ($viDo < $viMin || $viDo > $viMax || $kinhDo < $kinhMin || $kinhDo > $kinhMax) {
            return ['vi_do' => sprintf(
                'Tọa độ nằm ngoài khu vực %s (vĩ độ %.2f–%.2f, kinh độ %.2f–%.2f). Hãy kiểm tra lại, tránh đảo vĩ độ/kinh độ.',
                $khuVuc, $viMin, $viMax, $kinhMin, $kinhMax
            )];
        }

        return [];
    }
}
