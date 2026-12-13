<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * Tiện ích khoảng ngày nửa mở [tu, den): ngày `den` không tính đêm
 * (khách cũ trả phòng buổi sáng, khách mới nhận phòng buổi chiều cùng ngày).
 * Ngày luôn ở dạng chuỗi 'Y-m-d' nên so sánh chuỗi cũng đúng thứ tự thời gian.
 */
final class DateRange
{
    /** Hai khoảng [a1,a2) và [b1,b2) chồng lấn khi a1 < b2 VÀ a2 > b1. */
    public static function overlaps(string $a1, string $a2, string $b1, string $b2): bool
    {
        return $a1 < $b2 && $a2 > $b1;
    }

    /** Số đêm trong [tu, den). Âm nếu den < tu. */
    public static function nights(string $tu, string $den): int
    {
        $d = (new DateTimeImmutable($tu))->diff(new DateTimeImmutable($den));
        return $d->invert ? -$d->days : $d->days;
    }

    /** Số đêm giao nhau giữa [a1,a2) và [b1,b2); 0 nếu không giao. */
    public static function overlapNights(string $a1, string $a2, string $b1, string $b2): int
    {
        $tu  = max($a1, $b1);
        $den = min($a2, $b2);
        return $tu < $den ? self::nights($tu, $den) : 0;
    }

    /** Số ngày từ $from đến $to (có dấu): dương nếu $to ở tương lai. */
    public static function daysBetween(string $from, string $to): int
    {
        return self::nights($from, $to);
    }

    /** @return \Generator<string> từng ngày 'Y-m-d' trong [tu, den) */
    public static function eachDate(string $tu, string $den): \Generator
    {
        for ($d = new DateTimeImmutable($tu), $end = new DateTimeImmutable($den); $d < $end; $d = $d->modify('+1 day')) {
            yield $d->format('Y-m-d');
        }
    }

    /** Ngày đầu tháng kế tiếp của chuỗi 'Y-m-d'. */
    public static function firstOfNextMonth(string $ngay): string
    {
        return (new DateTimeImmutable($ngay))->modify('first day of next month')->format('Y-m-01');
    }
}
