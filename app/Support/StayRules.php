<?php

namespace App\Support;

use Illuminate\Contracts\Validation\Validator;

/**
 * Quy tắc ngày lưu trú dùng chung cho: trang tìm phòng, trang chi tiết, API và form đặt phòng.
 * Nhận ≥ hôm nay · trả > nhận · tối đa 30 đêm (đề LTW06). Phía trình duyệt kiểm tra lại bằng JS (public/js/stay-dates.js).
 */
final class StayRules
{
    public static function rules(): array
    {
        return [
            'ngay_nhan' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'ngay_tra'  => ['required', 'date_format:Y-m-d', 'after:ngay_nhan'],
        ];
    }

    /** Thêm lỗi nếu vượt số đêm tối đa. Gọi trong $validator->after(...). */
    public static function kiemTraSoDem(Validator $v, array $data): void
    {
        if ($v->errors()->has('ngay_nhan') || $v->errors()->has('ngay_tra')) {
            return;
        }
        if (empty($data['ngay_nhan']) || empty($data['ngay_tra'])) {
            return;
        }
        $max = (int) config('homestay.toi_da_dem', 30);
        if (DateRange::nights($data['ngay_nhan'], $data['ngay_tra']) > $max) {
            $v->errors()->add('ngay_tra', "Kỳ lưu trú tối đa {$max} đêm cho mỗi đơn đặt phòng.");
        }
    }

    /** Mặc định khi người dùng chưa chọn ngày. */
    public static function macDinh(): array
    {
        return [
            'ngay_nhan' => now()->addDays(2)->toDateString(),
            'ngay_tra'  => now()->addDays(5)->toDateString(),
        ];
    }
}
