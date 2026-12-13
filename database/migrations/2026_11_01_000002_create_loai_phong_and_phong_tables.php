<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loai_phong', function (Blueprint $table) {
            $table->id();
            $table->string('ten', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->text('mo_ta')->nullable();
            $table->timestamps();
        });

        Schema::create('phong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loai_phong_id')->constrained('loai_phong')->restrictOnDelete();
            $table->string('ma_phong', 20)->unique();
            $table->string('ten_phong', 150);
            $table->string('khu_vuc', 60); // Đà Nẵng | Hội An
            $table->string('dia_chi', 255);
            $table->decimal('vi_do', 10, 7)->nullable();   // Leaflet latitude
            $table->decimal('kinh_do', 10, 7)->nullable(); // Leaflet longitude
            $table->unsignedTinyInteger('so_khach_toi_da')->default(2);
            $table->unsignedInteger('gia_co_ban');          // VNĐ / đêm
            $table->decimal('he_so_cuoi_tuan', 4, 2)->default(1.25);
            $table->string('anh_dai_dien', 255)->nullable();
            $table->text('mo_ta')->nullable();
            $table->boolean('dang_mo_ban')->default(true);
            $table->timestamps();

            $table->index(['khu_vuc', 'so_khach_toi_da', 'dang_mo_ban']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phong');
        Schema::dropIfExists('loai_phong');
    }
};
