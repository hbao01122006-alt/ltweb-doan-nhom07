<?php

namespace App\Services;

use App\Models\DatPhong;

class IcalService
{
    public function taoNoiDungIcs(DatPhong $don): string
    {
        $ct = $don->chiTiet()->with('phong')->firstOrFail();
        $dtStart = str_replace('-', '', $ct->ngay_nhan) . 'T140000';
        $dtEnd   = str_replace('-', '', $ct->ngay_tra) . 'T120000';
        $stamp   = gmdate('Ymd\THis\Z');

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//SongVaPhoHomestay//LTW06//VI',
            'BEGIN:VEVENT',
            "UID:{$don->ma_don}@homestay.vn",
            "DTSTAMP:{$stamp}",
            "DTSTART;TZID=Asia/Ho_Chi_Minh:{$dtStart}",
            "DTEND;TZID=Asia/Ho_Chi_Minh:{$dtEnd}",
            "SUMMARY:Lưu trú {$ct->phong->ten_phong} ({$don->ma_don})",
            "LOCATION:{$ct->phong->dia_chi}",
            "DESCRIPTION:Số đêm: {$ct->so_dem} | Tổng tiền: " . number_format($don->tong_tien) . " VND",
            'END:VEVENT',
            'END:VCALENDAR',
        ]);
    }
}
