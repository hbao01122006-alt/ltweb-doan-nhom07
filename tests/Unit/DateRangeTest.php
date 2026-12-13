<?php

namespace Tests\Unit;

use App\Support\DateRange;
use PHPUnit\Framework\TestCase;

class DateRangeTest extends TestCase
{
    public function test_khoang_ke_nhau_khong_trung(): void
    {
        // Khách cũ trả 10/12 sáng, khách mới nhận 10/12 chiều → hợp lệ
        $this->assertFalse(DateRange::overlaps('2026-12-08', '2026-12-10', '2026-12-10', '2026-12-12'));
        $this->assertFalse(DateRange::overlaps('2026-12-10', '2026-12-12', '2026-12-08', '2026-12-10'));
    }

    public function test_giao_nhau_mot_dem_la_trung(): void
    {
        $this->assertTrue(DateRange::overlaps('2026-12-08', '2026-12-11', '2026-12-10', '2026-12-12'));
    }

    public function test_bao_tron_va_nam_trong_deu_trung(): void
    {
        $this->assertTrue(DateRange::overlaps('2026-12-01', '2026-12-31', '2026-12-10', '2026-12-12'));
        $this->assertTrue(DateRange::overlaps('2026-12-10', '2026-12-12', '2026-12-01', '2026-12-31'));
    }

    public function test_so_dem_qua_nam_moi(): void
    {
        $this->assertSame(5, DateRange::nights('2026-12-28', '2027-01-02'));
        $this->assertSame(3, DateRange::overlapNights('2026-12-29', '2027-01-03', '2026-12-01', '2027-01-01'));
        $this->assertSame(0, DateRange::overlapNights('2026-11-01', '2026-11-05', '2026-12-01', '2027-01-01'));
    }

    public function test_moi_ngay_trong_khoang_nua_mo(): void
    {
        $this->assertSame(['2026-12-30', '2026-12-31', '2027-01-01'], iterator_to_array(DateRange::eachDate('2026-12-30', '2027-01-02'), false));
    }
}
