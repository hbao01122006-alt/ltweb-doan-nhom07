<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoaiPhong;
use App\Models\Phong;
use App\Models\TienNghi;
use App\Support\RoomLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class RoomAdminController extends Controller
{
    public const KHU_VUC = ['Đà Nẵng', 'Hội An'];

    public function index(Request $request)
    {
        $data = $request->validate([
            'q'        => ['nullable', 'string', 'max:100'],
            'khu_vuc'  => ['nullable', 'string', 'max:60'],
            'tinh_trang' => ['nullable', 'in:mo,an'],
        ]);

        $phongs = Phong::query()->with('loaiPhong:id,ten')->withCount('tienNghis')
            ->when($data['q'] ?? null, fn($q, $kw) => $q->where(fn($w) => $w->where('ten_phong', 'like', "%{$kw}%")->orWhere('ma_phong', 'like', "%{$kw}%")))
            ->when($data['khu_vuc'] ?? null, fn($q, $v) => $q->where('khu_vuc', $v))
            ->when($data['tinh_trang'] ?? null, fn($q, $v) => $q->where('dang_mo_ban', $v === 'mo'))
            ->orderBy('ma_phong')->paginate(15)->withQueryString();

        return view('admin.rooms.index', ['phongs' => $phongs, 'khuVucs' => self::KHU_VUC]);
    }

    public function create()
    {
        return view('admin.rooms.form', $this->formData(new Phong(['so_khach_toi_da' => 2, 'he_so_cuoi_tuan' => 1.25, 'dang_mo_ban' => true])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $duongDan = $request->hasFile('anh') ? $request->file('anh')->store('phong', 'public') : null;

        try {
            $phong = DB::transaction(function () use ($data, $duongDan) {
                $phong = Phong::create($this->cotPhong($data) + ['anh_dai_dien' => $duongDan]);
                $phong->tienNghis()->sync($data['tien_nghi'] ?? []);
                return $phong;
            });
        } catch (Throwable $e) {
            if ($duongDan) {
                Storage::disk('public')->delete($duongDan); // không để lại ảnh mồ côi khi lưu CSDL lỗi
            }
            throw $e;
        }

        return redirect()->route('admin.rooms.index')->with('success', "Đã thêm phòng {$phong->ma_phong}.");
    }

    public function edit(Phong $phong)
    {
        return view('admin.rooms.form', $this->formData($phong->load(['tienNghis','gallery'])));
    }

    public function update(Request $request, Phong $phong)
    {
        $data = $this->validated($request, $phong);
        $anhCu = $phong->anh_dai_dien;
        $anhMoi = $request->hasFile('anh') ? $request->file('anh')->store('phong', 'public') : null;

        try {
            DB::transaction(function () use ($data, $phong, $anhMoi, $request) {
                $capNhat = $this->cotPhong($data);
                if ($anhMoi) {
                    $capNhat['anh_dai_dien'] = $anhMoi;
                } elseif ($request->boolean('xoa_anh')) {
                    $capNhat['anh_dai_dien'] = null;
                }
                $phong->update($capNhat);
                $phong->tienNghis()->sync($data['tien_nghi'] ?? []);
            });
        } catch (Throwable $e) {
            if ($anhMoi) {
                Storage::disk('public')->delete($anhMoi);
            }
            throw $e;
        }

        // Chỉ xóa ảnh cũ sau khi CSDL đã lưu thành công
        if ($anhCu && ($anhMoi || $request->boolean('xoa_anh'))) {
            Storage::disk('public')->delete($anhCu);
        }

        return redirect()->route('admin.rooms.index')->with('success', "Đã cập nhật phòng {$phong->ma_phong}. Đơn đã đặt giữ nguyên giá đã lưu.");
    }

    /** Ẩn / hiện phòng: phòng ẩn không còn trong tìm kiếm và không nhận đơn mới, đơn cũ không bị ảnh hưởng. */
    public function toggle(Phong $phong)
    {
        $phong->update(['dang_mo_ban' => !$phong->dang_mo_ban]);
        return back()->with('success', $phong->dang_mo_ban ? "Đã mở bán lại phòng {$phong->ma_phong}." : "Đã ẩn phòng {$phong->ma_phong} khỏi tìm kiếm.");
    }

    public function destroy(Phong $phong)
    {
        if ($phong->chiTietDatPhongs()->exists()) {
            return back()->withErrors(['xoa' => "Phòng {$phong->ma_phong} đã có lịch sử đặt phòng nên không thể xóa. Hãy dùng chức năng Ẩn phòng."]);
        }

        $anh = $phong->anh_dai_dien;
        $gallery = $phong->gallery()->pluck('duong_dan')->all();
        $phong->delete();
        Storage::disk('public')->delete($gallery);
        if ($anh) {
            Storage::disk('public')->delete($anh);
        }
        return redirect()->route('admin.rooms.index')->with('success', 'Đã xóa phòng.');
    }

    private function validated(Request $request, ?Phong $phong = null): array
    {
        $validator = Validator::make($request->all(), [
            'ma_phong'        => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:phong,ma_phong' . ($phong ? ',' . $phong->id : '')],
            'ten_phong'       => ['required', 'string', 'max:150'],
            'loai_phong_id'   => ['required', 'integer', 'exists:loai_phong,id'],
            'khu_vuc'         => ['required', 'in:' . implode(',', self::KHU_VUC)],
            'dia_chi'         => ['required', 'string', 'max:255'],
            'vi_do'           => ['nullable', 'numeric', 'between:-90,90'],
            'kinh_do'         => ['nullable', 'numeric', 'between:-180,180'],
            'so_khach_toi_da' => ['required', 'integer', 'min:1', 'max:12'],
            'gia_co_ban'      => ['required', 'integer', 'min:100000', 'max:100000000'],
            'he_so_cuoi_tuan' => ['required', 'numeric', 'between:1,3'],
            'mo_ta'           => ['nullable', 'string', 'max:2000'],
            'dang_mo_ban'     => ['nullable', 'boolean'],
            'tien_nghi'       => ['nullable', 'array', 'max:50'],
            'tien_nghi.*'     => ['integer', 'exists:tien_nghi,id'],
            // Ảnh: chỉ nhận jpg/png/webp thật (kiểm tra nội dung, không chỉ đuôi tệp), tối đa 2 MB
            'anh'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'xoa_anh'         => ['nullable', 'boolean'],
        ], ['ma_phong.regex' => 'Mã phòng chỉ gồm chữ, số, dấu gạch ngang hoặc gạch dưới.']);

        // Tọa độ phải đủ cặp và nằm trong vùng phục vụ của khu vực đã chọn (tránh ghim rơi sai chỗ)
        $validator->after(function ($v) use ($request) {
            if ($v->errors()->hasAny(['vi_do', 'kinh_do', 'khu_vuc'])) {
                return;
            }
            foreach (RoomLocation::errors($request->input('khu_vuc'), $request->input('vi_do'), $request->input('kinh_do')) as $truong => $loi) {
                $v->errors()->add($truong, $loi);
            }
        });

        return $validator->validate();
    }

    /** Chỉ các cột được phép ghi (không nhận bất kỳ trường lạ nào từ request). */
    private function cotPhong(array $d): array
    {
        return [
            'ma_phong' => strtoupper($d['ma_phong']), 'ten_phong' => $d['ten_phong'], 'loai_phong_id' => $d['loai_phong_id'],
            'khu_vuc' => $d['khu_vuc'], 'dia_chi' => $d['dia_chi'], 'vi_do' => $d['vi_do'] ?? null, 'kinh_do' => $d['kinh_do'] ?? null,
            'so_khach_toi_da' => $d['so_khach_toi_da'], 'gia_co_ban' => $d['gia_co_ban'], 'he_so_cuoi_tuan' => $d['he_so_cuoi_tuan'],
            'mo_ta' => $d['mo_ta'] ?? null, 'dang_mo_ban' => (bool) ($d['dang_mo_ban'] ?? false),
        ];
    }

    private function formData(Phong $phong): array
    {
        return [
            'phong'     => $phong,
            'loaiPhongs' => LoaiPhong::orderBy('ten')->get(),
            'tienNghis' => TienNghi::orderBy('ten')->get(),
            'khuVucs'   => self::KHU_VUC,
            'daChon'    => old('tien_nghi', $phong->exists ? $phong->tienNghis->pluck('id')->all() : []),
        ];
    }
}
