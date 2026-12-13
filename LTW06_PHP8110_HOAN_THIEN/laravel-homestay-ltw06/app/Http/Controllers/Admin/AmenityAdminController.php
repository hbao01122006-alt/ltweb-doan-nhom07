<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TienNghi;
use Illuminate\Http\Request;

class AmenityAdminController extends Controller
{
    public function index()
    {
        return view('admin.rooms.amenities', ['tienNghis' => TienNghi::withCount('phongs')->orderBy('ten')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['ten' => ['required', 'string', 'max:80', 'unique:tien_nghi,ten']]);
        TienNghi::create(['ten' => $data['ten'], 'bieu_tuong' => 'check-circle']);
        return back()->with('success', 'Đã thêm tiện nghi.');
    }

    public function update(Request $request, TienNghi $tienNghi)
    {
        $data = $request->validate(['ten' => ['required', 'string', 'max:80', 'unique:tien_nghi,ten,' . $tienNghi->id]]);
        $tienNghi->update(['ten' => $data['ten']]);
        return back()->with('success', 'Đã đổi tên tiện nghi.');
    }

    public function destroy(TienNghi $tienNghi)
    {
        $so = $tienNghi->phongs()->count();
        $tienNghi->delete(); // bảng nối phong_tien_nghi xóa theo (cascade)
        return back()->with('success', "Đã xóa tiện nghi" . ($so ? " và gỡ khỏi {$so} phòng." : '.'));
    }
}
