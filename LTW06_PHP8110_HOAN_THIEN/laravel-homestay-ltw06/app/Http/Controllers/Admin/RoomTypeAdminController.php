<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoaiPhong;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomTypeAdminController extends Controller
{
    public function index()
    {
        $types = LoaiPhong::withCount('phongs')->orderBy('ten')->paginate(15);

        return view('admin.rooms.types', compact('types'));
    }

    public function store(Request $request)
    {
        return $this->save($request, new LoaiPhong);
    }

    public function update(Request $request, LoaiPhong $loaiPhong)
    {
        return $this->save($request, $loaiPhong);
    }

    public function destroy(LoaiPhong $loaiPhong)
    {
        try {
            $loaiPhong->delete();
        } catch (QueryException $error) {
            if (!in_array((int) ($error->errorInfo[1] ?? 0), [1451, 787], true)) {
                throw $error;
            }

            return back()->withErrors(['loai_phong' => 'Hãy chuyển các phòng sang loại khác trước khi xóa loại này.']);
        }

        return back()->with('success', 'Đã xóa loại phòng.');
    }

    private function save(Request $request, LoaiPhong $type)
    {
        $data = $request->validate([
            'ten' => ['required', 'string', 'max:80', Rule::unique('loai_phong', 'ten')->ignore($type)],
            'mo_ta' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['slug'] = Str::slug($data['ten']) ?: 'loai-' . Str::lower(Str::random(12));

        try {
            $type->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['ten' => 'Tên hoặc đường dẫn loại phòng đã tồn tại.']);
        }

        return back()->with('success', 'Đã lưu loại phòng.');
    }
}
