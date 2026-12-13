<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class HuyDonQuaHanCoc extends Command
{
    protected $signature = 'homestay:het-han-coc';
    protected $description = 'Tự hủy các đơn "chờ cọc" quá hạn để trả phòng về kho';

    public function handle(BookingService $bookingService): int
    {
        $so = $bookingService->huyDonQuaHanCoc();
        $this->info("Đã hủy {$so} đơn quá hạn cọc.");
        return self::SUCCESS;
    }
}
