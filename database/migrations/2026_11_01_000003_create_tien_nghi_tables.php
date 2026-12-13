<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tien_nghi', function (Blueprint $table) {
            $table->id();
            $table->string('ten', 80)->unique();
            $table->string('bieu_tuong', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('phong_tien_nghi', function (Blueprint $table) {
            $table->foreignId('phong_id')->constrained('phong')->cascadeOnDelete();
            $table->foreignId('tien_nghi_id')->constrained('tien_nghi')->cascadeOnDelete();
            $table->primary(['phong_id', 'tien_nghi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phong_tien_nghi');
        Schema::dropIfExists('tien_nghi');
    }
};
