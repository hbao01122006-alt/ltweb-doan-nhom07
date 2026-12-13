<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Đối soát thanh toán VNPay: đánh dấu khoản tiền đã nhận nhưng cần hoàn lại cho khách
 * (thanh toán trùng cho cùng một đơn, hoặc tiền về sau khi đơn đã hủy/hết hạn) và theo dõi việc hoàn tiền.
 * Hoàn tiền thực hiện qua cổng VNPay (merchant portal), chủ nhà ghi nhận đã hoàn ở trang "Đối soát thanh toán".
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('giao_dich_thanh_toan', function (Blueprint $table) {
            $table->boolean('can_hoan_tien')->default(false)->after('thanh_toan_luc')->index();
            $table->string('ly_do_can_hoan', 190)->nullable()->after('can_hoan_tien');
            $table->timestamp('da_hoan_tien_luc')->nullable()->after('ly_do_can_hoan');
            $table->string('ghi_chu_hoan_tien', 255)->nullable()->after('da_hoan_tien_luc');
        });
    }

    public function down(): void
    {
        Schema::table('giao_dich_thanh_toan', function (Blueprint $table) {
            $table->dropIndex(['can_hoan_tien']);
            $table->dropColumn(['can_hoan_tien', 'ly_do_can_hoan', 'da_hoan_tien_luc', 'ghi_chu_hoan_tien']);
        });
    }
};
