<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gia_dac_biet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_id')->nullable()->constrained('phong')->cascadeOnDelete(); // null = áp dụng mọi phòng
            $table->date('ngay');
            $table->string('ten_dip', 120);
            $table->decimal('he_so', 4, 2)->nullable();
            $table->unsignedInteger('gia_co_dinh')->nullable();
            $table->timestamps();

            $table->unique(['phong_id', 'ngay']);
            $table->index('ngay');
        });

        Schema::create('dong_phong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_id')->constrained('phong')->cascadeOnDelete();
            $table->date('tu_ngay');
            $table->date('den_ngay'); // ngày mở lại (nửa mở [tu_ngay, den_ngay))
            $table->string('ly_do', 255);
            $table->foreignId('nguoi_tao_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['phong_id', 'tu_ngay', 'den_ngay']);
        });

        DB::statement('ALTER TABLE dong_phong ADD CONSTRAINT chk_dong_phong_ngay CHECK (den_ngay > tu_ngay)');
    }

    public function down(): void
    {
        Schema::dropIfExists('dong_phong');
        Schema::dropIfExists('gia_dac_biet');
    }
};
