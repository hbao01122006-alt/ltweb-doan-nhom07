<?php

namespace App\Support;

use App\Models\DatPhong;

final class MomoQr
{
    public static function path(): string
    {
        // Tests use a non-payment fixture, never the private recipient QR.
        return app()->environment('testing')
            ? base_path('tests/Fixtures/momo-qr-test.webp')
            : storage_path('app/private/momo-qr.webp');
    }

    public static function manualAllowed(): bool
    {
        return app()->environment(['local', 'testing'])
            || (app()->environment('production') && config('homestay.momo_qr.allow_public') === true
                && str_starts_with((string) config('app.url'), 'https://'));
    }

    public static function available(): bool
    {
        return self::manualAllowed() && (bool) config('homestay.momo_qr.enabled')
            && is_file(self::path()) && is_readable(self::path());
    }

    public static function canShow(DatPhong $don): bool
    {
        if (!self::available()) return false;
        if ($don->trang_thai === 'cho_coc') {
            return $don->phuong_thuc_coc === 'momo_qr' && $don->tien_coc > 0
                && $don->created_at->copy()->addMinutes((int) config('homestay.het_han_coc_phut'))->isFuture();
        }
        return $don->trang_thai === 'da_nhan_phong' && $don->tienConLai() > 0
            && !$don->thanhToanConLai()->exists();
    }
}
