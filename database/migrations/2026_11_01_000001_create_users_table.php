<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('ho_ten', 120);
            $table->string('email', 150)->unique();
            $table->string('so_dien_thoai', 20)->nullable();
            $table->string('password');
            $table->enum('vai_tro', ['khach_hang', 'le_tan', 'quan_tri'])->default('khach_hang');
            $table->boolean('dang_hoat_dong')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
