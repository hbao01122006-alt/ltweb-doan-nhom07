<?php

namespace App\Http\Controllers;

use App\Models\DanhGia;
use App\Models\DatPhong;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(DatPhong $datPhong, Request $request)
    {
        abort_if($datPhong->nguoi_dung_id !== $request->user()->id, 403);

        if ($datPhong->trang_thai !== 'da_tra_phong') {
            return back()->withErrors(['danh_gia' => 'Chỉ khách đã trả phòng mới được đánh giá.']);
        }

        $data = $request->validate([
            'so_sao'   => ['required', 'integer', 'min:1', 'max:5'],
            'nhan_xet' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $ct = $datPhong->chiTiet()->firstOrFail();
        DanhGia::updateOrCreate(
            ['dat_phong_id' => $datPhong->id, 'phong_id' => $ct->phong_id],
            ['nguoi_dung_id' => $request->user()->id, 'so_sao' => $data['so_sao'], 'nhan_xet' => $data['nhan_xet']]
        );

        return back()->with('success', 'Đã lưu đánh giá trải nghiệm của bạn!');
    }
}
