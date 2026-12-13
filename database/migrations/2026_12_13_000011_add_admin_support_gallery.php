<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('ma_giam_gia', fn(Blueprint $t) => $t->boolean('dang_hoat_dong')->default(true));
        Schema::table('dat_phong', fn(Blueprint $t) => $t->foreignId('nguoi_huy_id')->nullable()->constrained('users')->nullOnDelete());
        Schema::create('anh_phong', function(Blueprint $t) {
            $t->id(); $t->foreignId('phong_id')->constrained('phong')->cascadeOnDelete();
            $t->string('duong_dan'); $t->string('tieu_de',120); $t->boolean('toan_canh')->default(false); $t->timestamps();
        });
        Schema::create('yeu_cau_ho_tro', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('dat_phong_id')->nullable()->constrained('dat_phong')->nullOnDelete();
            $t->string('tieu_de',150); $t->string('loai',30); $t->string('trang_thai',30)->default('moi'); $t->timestamps();
            $t->index(['user_id','trang_thai']); $t->index('trang_thai');
        });
        Schema::create('tin_nhan_ho_tro', function(Blueprint $t) {
            $t->id(); $t->foreignId('yeu_cau_id')->constrained('yeu_cau_ho_tro')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete(); $t->text('noi_dung'); $t->boolean('nhan_vien')->default(false); $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('tin_nhan_ho_tro'); Schema::dropIfExists('yeu_cau_ho_tro'); Schema::dropIfExists('anh_phong');
        Schema::table('dat_phong', fn(Blueprint $t) => $t->dropConstrainedForeignId('nguoi_huy_id'));
        Schema::table('ma_giam_gia', fn(Blueprint $t) => $t->dropColumn('dang_hoat_dong'));
    }
};
