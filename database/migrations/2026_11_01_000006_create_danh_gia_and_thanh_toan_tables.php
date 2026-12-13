<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('danh_gia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_phong_id')->constrained('dat_phong')->cascadeOnDelete();
            $table->foreignId('phong_id')->constrained('phong')->cascadeOnDelete();
            $table->foreignId('nguoi_dung_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('so_sao');
            $table->text('nhan_xet');
            $table->timestamps();

            $table->unique(['dat_phong_id', 'phong_id']);
        });

        DB::statement('ALTER TABLE danh_gia ADD CONSTRAINT chk_danh_gia_sao CHECK (so_sao BETWEEN 1 AND 5)');

        Schema::create('giao_dich_thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_phong_id')->constrained('dat_phong')->cascadeOnDelete();
            $table->string('cong_thanh_toan', 30);          // vnpay | momo | vietqr
            $table->string('ma_tham_chieu', 64)->unique();  // vnp_TxnRef
            $table->string('ma_giao_dich_cong', 64)->nullable();
            $table->unsignedInteger('so_tien');
            $table->enum('trang_thai', ['khoi_tao', 'thanh_cong', 'that_bai'])->default('khoi_tao');
            $table->json('du_lieu_ipn')->nullable();
            $table->timestamp('thanh_toan_luc')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('giao_dich_thanh_toan');
        Schema::dropIfExists('danh_gia');
    }
};
