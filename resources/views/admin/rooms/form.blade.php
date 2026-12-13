@extends('layouts.app')
@section('title', ($phong->exists ? 'Sửa phòng ' . $phong->ma_phong : 'Thêm phòng') . ' — Chủ nhà')
@section('content')
<h1 class="h3 mb-3">{{ $phong->exists ? 'Sửa phòng ' . $phong->ma_phong : 'Thêm phòng mới' }}</h1>

<form method="POST" enctype="multipart/form-data" class="card card-body shadow-sm"
      action="{{ $phong->exists ? route('admin.rooms.update', $phong) : route('admin.rooms.store') }}">
  @csrf
  @if($phong->exists) @method('PUT') @endif

  @php
    $v = fn($k) => old($k, $phong->{$k});
    $loi = fn($k) => $errors->has($k) ? 'is-invalid' : '';
  @endphp

  <div class="row g-3">
    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="ma_phong">Mã phòng</label>
      <input id="ma_phong" name="ma_phong" value="{{ $v('ma_phong') }}" maxlength="20" class="form-control {{ $loi('ma_phong') }}" required>
      @error('ma_phong')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
      <label class="form-label small fw-semibold" for="ten_phong">Tên phòng</label>
      <input id="ten_phong" name="ten_phong" value="{{ $v('ten_phong') }}" maxlength="150" class="form-control {{ $loi('ten_phong') }}" required>
      @error('ten_phong')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="loai_phong_id">Loại phòng</label>
      <select id="loai_phong_id" name="loai_phong_id" class="form-select {{ $loi('loai_phong_id') }}" required>
        @foreach($loaiPhongs as $l)<option value="{{ $l->id }}" @selected($v('loai_phong_id') == $l->id)>{{ $l->ten }}</option>@endforeach
      </select>
      @error('loai_phong_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="khu_vuc">Khu vực</label>
      <select id="khu_vuc" name="khu_vuc" class="form-select {{ $loi('khu_vuc') }}" required>
        @foreach($khuVucs as $kv)<option @selected($v('khu_vuc') === $kv)>{{ $kv }}</option>@endforeach
      </select>
    </div>
    <div class="col-md-9">
      <label class="form-label small fw-semibold" for="dia_chi">Địa chỉ</label>
      <input id="dia_chi" name="dia_chi" value="{{ $v('dia_chi') }}" maxlength="255" class="form-control {{ $loi('dia_chi') }}" required>
      @error('dia_chi')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="so_khach_toi_da">Số khách tối đa</label>
      <input id="so_khach_toi_da" type="number" min="1" max="12" name="so_khach_toi_da" value="{{ $v('so_khach_toi_da') }}" class="form-control {{ $loi('so_khach_toi_da') }}" required>
      @error('so_khach_toi_da')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="gia_co_ban">Giá cơ bản / đêm (₫)</label>
      <input id="gia_co_ban" type="number" min="100000" step="1000" name="gia_co_ban" value="{{ $v('gia_co_ban') }}" class="form-control {{ $loi('gia_co_ban') }}" required>
      @error('gia_co_ban')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="he_so_cuoi_tuan">Hệ số cuối tuần (T6, T7)</label>
      <input id="he_so_cuoi_tuan" type="number" step="0.01" min="1" max="3" name="he_so_cuoi_tuan" value="{{ $v('he_so_cuoi_tuan') }}" class="form-control {{ $loi('he_so_cuoi_tuan') }}" required>
      @error('he_so_cuoi_tuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <div class="form-check form-switch">
        <input type="hidden" name="dang_mo_ban" value="0">
        <input class="form-check-input" type="checkbox" role="switch" id="dang_mo_ban" name="dang_mo_ban" value="1" @checked(old('dang_mo_ban', $phong->dang_mo_ban))>
        <label class="form-check-label" for="dang_mo_ban">Đang mở bán</label>
      </div>
    </div>

    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="vi_do">Vĩ độ (bản đồ)</label>
      <input id="vi_do" name="vi_do" value="{{ $v('vi_do') }}" class="form-control {{ $loi('vi_do') }}" placeholder="16.0544">
      @error('vi_do')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold" for="kinh_do">Kinh độ (bản đồ)</label>
      <input id="kinh_do" name="kinh_do" value="{{ $v('kinh_do') }}" class="form-control {{ $loi('kinh_do') }}" placeholder="108.2022">
      @error('kinh_do')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 d-flex align-items-end">
      <div class="form-text mb-2">Nhập cả hai ô hoặc để trống. Tọa độ phải nằm trong khu vực đã chọn (Đà Nẵng: vĩ độ 15.96–16.20, kinh độ 108.00–108.32; Hội An: vĩ độ 15.84–15.96, kinh độ 108.28–108.56). Lấy tọa độ bằng cách bấm chuột phải lên điểm trên Google Maps/OpenStreetMap, chọn vị trí trên đất liền, không chọn mép biển.</div>
    </div>

    <div class="col-12">
      <label class="form-label small fw-semibold" for="mo_ta">Mô tả</label>
      <textarea id="mo_ta" name="mo_ta" rows="3" maxlength="2000" class="form-control {{ $loi('mo_ta') }}">{{ $v('mo_ta') }}</textarea>
      @error('mo_ta')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
      <div class="small fw-semibold mb-1">Tiện nghi</div>
      @foreach($tienNghis as $tn)
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="checkbox" name="tien_nghi[]" id="tn{{ $tn->id }}" value="{{ $tn->id }}" @checked(in_array($tn->id, array_map('intval', (array) $daChon)))>
          <label class="form-check-label small" for="tn{{ $tn->id }}">{{ $tn->ten }}</label>
        </div>
      @endforeach
      <div class="small mt-1"><a href="{{ route('admin.amenities.index') }}">Quản lý danh sách tiện nghi</a></div>
    </div>

    <div class="col-12">
      <label class="form-label small fw-semibold" for="anh">Ảnh phòng (JPG/PNG/WEBP, tối đa 2 MB)</label>
      <div class="d-flex flex-wrap gap-3 align-items-center">
        @if($phong->anh_url)
          <img id="xem-truoc" src="{{ $phong->anh_url }}" alt="Ảnh hiện tại" class="rounded border" style="width:160px;height:110px;object-fit:cover">
        @else
          <img id="xem-truoc" src="" alt="" class="rounded border d-none" style="width:160px;height:110px;object-fit:cover">
        @endif
        <div>
          <input id="anh" type="file" name="anh" accept="image/jpeg,image/png,image/webp" class="form-control {{ $loi('anh') }}">
          @error('anh')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          @if($phong->anh_url)
            <div class="form-check mt-2"><input type="checkbox" class="form-check-input" name="xoa_anh" id="xoa_anh" value="1"><label class="form-check-label small" for="xoa_anh">Xóa ảnh hiện tại</label></div>
          @endif
        </div>
      </div>
    </div>
  </div>

  <div class="mt-4 d-flex gap-2">
    <button class="btn btn-success">{{ $phong->exists ? 'Lưu thay đổi' : 'Thêm phòng' }}</button>
    <a href="{{ route('admin.rooms.index') }}" class="btn btn-outline-secondary">Quay lại</a>
  </div>
</form>

@if($phong->exists)
<section class="card card-body mt-4" id="gallery-admin"><h2 class="h5">Thư viện ảnh & toàn cảnh 360°</h2><p class="small text-muted">Thêm ảnh trần nhà, sàn, góc phòng hoặc ảnh panorama equirectangular 2:1 để khách kéo xem mọi hướng. Ảnh 2D chỉ phóng to và kéo, không giả lập góc khuất. Tối đa 20 ảnh, mỗi ảnh 8 MB (giới hạn PHP có thể thấp hơn).</p>
<form method="POST" enctype="multipart/form-data" action="{{ route('admin.rooms.photo.store',$phong) }}" class="row g-2 align-items-end">@csrf<div class="col-md-4"><label class="form-label">Tên góc ảnh</label><input name="tieu_de" class="form-control" maxlength="120" required placeholder="Ví dụ: Trần nhà / Toàn cảnh"></div><div class="col-md-4"><label class="form-label">Tệp ảnh</label><input type="file" name="anh" class="form-control" accept="image/jpeg,image/png,image/webp" required></div><div class="col-md-2"><label class="form-label">Loại ảnh</label><select name="toan_canh" class="form-select"><option value="0">Ảnh 2D</option><option value="1">360°</option></select></div><div class="col-md-2"><button class="btn btn-success w-100">Thêm ảnh</button></div></form>
<div class="admin-gallery mt-3">@foreach($phong->gallery as $photo)<div><img src="{{ $photo->url }}" alt="{{ $photo->tieu_de }}"><strong>{{ $photo->tieu_de }}</strong><small>{{ $photo->toan_canh?'360°':'2D' }}</small><form method="POST" action="{{ route('admin.rooms.photo.destroy',[$phong,$photo]) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Bỏ ảnh</button></form></div>@endforeach</div></section>
@endif
@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
  // Xem trước ảnh và chặn tệp > 2 MB ngay trên trình duyệt (máy chủ vẫn kiểm tra lại)
  document.getElementById('anh').addEventListener('change', function (e) {
    var f = e.target.files[0], img = document.getElementById('xem-truoc');
    if (!f) return;
    if (f.size > 2 * 1024 * 1024) { alert('Ảnh vượt quá 2 MB.'); e.target.value = ''; return; }
    img.src = URL.createObjectURL(f); img.classList.remove('d-none');
  });
</script>
@endpush
@endsection
