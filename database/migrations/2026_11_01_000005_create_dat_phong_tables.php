<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ma_giam_gia', function (Blueprint $table) {
            $table->id();
            $table->string('ma', 30)->unique();
            $table->string('mo_ta', 180);
            $table->unsignedTinyInteger('phan_tram_giam'); // 5..50%
            $table->unsignedTinyInteger('so_dem_toi_thieu')->default(3);
            $table->date('bat_dau');
            $table->date('ket_thuc');
            $table->unsignedInteger('so_luot_toi_da')->default(100);
            $table->unsignedInteger('da_dung')->default(0);
            $table->timestamps();
        });

        Schema::create('dat_phong', function (Blueprint $table) {
            $table->id();
            $table->string('ma_don', 24)->unique();
            $table->foreignId('nguoi_dung_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('ma_giam_gia_id')->nullable()->constrained('ma_giam_gia')->nullOnDelete();
            $table->string('ten_khach', 120);
            $table->string('sdt_khach', 20);
            $table->unsignedTinyInteger('so_khach');
            $table->unsignedInteger('tam_tinh');
            $table->unsignedInteger('tien_giam')->default(0);
            $table->unsignedInteger('tong_tien');
            $table->unsignedInteger('tien_coc');            // 30% tổng tiền
            $table->unsignedInteger('tien_hoan_coc')->default(0);
            $table->enum('phuong_thuc_coc', ['vnpay_qr', 'momo_qr', 'tai_quay'])->default('vnpay_qr');
            $table->enum('trang_thai', [
                'cho_coc',
                'da_xac_nhan',
                'da_nhan_phong',
                'da_tra_phong',
                'da_huy',
            ])->default('cho_coc');
            $table->string('ghi_chu', 255)->nullable();
            $table->string('ly_do_huy', 255)->nullable();
            $table->timestamp('huy_luc')->nullable();
            $table->timestamps();

            $table->index(['nguoi_dung_id', 'trang_thai']);
        });

        Schema::create('chi_tiet_dat_phong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_phong_id')->constrained('dat_phong')->cascadeOnDelete();
            $table->foreignId('phong_id')->constrained('phong')->restrictOnDelete();
            $table->date('ngay_nhan');
            $table->date('ngay_tra'); // không tính đêm trả
            $table->unsignedTinyInteger('so_dem');
            $table->json('gia_tung_dem'); // [{ngay, loai, don_gia}, ...] lưu cứng lúc đặt
            $table->unsignedInteger('thanh_tien');
            $table->timestamps();

            $table->index(['phong_id', 'ngay_nhan', 'ngay_tra']);
        });

        DB::statement('ALTER TABLE chi_tiet_dat_phong ADD CONSTRAINT chk_ctdp_ngay CHECK (ngay_tra > ngay_nhan AND so_dem BETWEEN 1 AND 30)');
    }

    public function down(): void
    {
        Schema::dropIfExists('chi_tiet_dat_phong');
        Schema::dropIfExists('dat_phong');
        Schema::dropIfExists('ma_giam_gia');
    }
};
