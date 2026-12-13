<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('danh_gia', function (Blueprint $t) {
            $t->boolean('dang_hien_thi')->default(true);
            $t->string('ly_do_an', 255)->nullable();
            $t->foreignId('kiem_duyet_boi')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('kiem_duyet_luc')->nullable();
            $t->index(['phong_id', 'dang_hien_thi']);
        });
        Schema::table('yeu_cau_ho_tro', function (Blueprint $t) {
            $t->unsignedBigInteger('khach_doc_den_id')->default(0);
            $t->unsignedBigInteger('quan_tri_doc_den_id')->default(0);
        });
        Schema::create('nhat_ky_quan_tri', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('hanh_dong', 120);
            $t->string('doi_tuong', 100)->nullable();
            $t->string('doi_tuong_id', 80)->nullable();
            $t->timestamps();
            $t->index(['hanh_dong', 'created_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('nhat_ky_quan_tri');
        Schema::table('yeu_cau_ho_tro', fn (Blueprint $t) => $t->dropColumn(['khach_doc_den_id', 'quan_tri_doc_den_id']));
        Schema::table('danh_gia', function (Blueprint $t) {
            $t->dropIndex(['phong_id', 'dang_hien_thi']);
            $t->dropConstrainedForeignId('kiem_duyet_boi');
            $t->dropColumn(['dang_hien_thi', 'ly_do_an', 'kiem_duyet_luc']);
        });
    }
};
