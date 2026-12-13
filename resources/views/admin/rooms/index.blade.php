@extends('layouts.app')
@section('title', 'Quản lý phòng — Chủ nhà')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Quản lý phòng</h1>
  <a href="{{ route('admin.rooms.create') }}" class="btn btn-success btn-sm">+ Thêm phòng</a>
</div>

<form method="GET" class="row g-2 mb-3">
  <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Tìm theo mã hoặc tên phòng"></div>
  <div class="col-md-2">
    <select name="khu_vuc" class="form-select form-select-sm"><option value="">Mọi khu vực</option>
      @foreach($khuVucs as $kv)<option @selected(request('khu_vuc') === $kv)>{{ $kv }}</option>@endforeach
    </select>
  </div>
  <div class="col-md-2">
    <select name="tinh_trang" class="form-select form-select-sm">
      <option value="">Mọi tình trạng</option>
      <option value="mo" @selected(request('tinh_trang') === 'mo')>Đang mở bán</option>
      <option value="an" @selected(request('tinh_trang') === 'an')>Đang ẩn</option>
    </select>
  </div>
  <div class="col-auto"><button class="btn btn-sm btn-outline-success">Lọc</button></div>
</form>

<div class="table-responsive">
<table class="table table-sm table-bordered bg-white align-middle">
  <thead class="table-light"><tr><th style="width:70px">Ảnh</th><th>Mã</th><th>Phòng</th><th>Khu vực</th><th class="text-end">Giá cơ bản</th><th>Khách</th><th>Tình trạng</th><th style="width:240px">Thao tác</th></tr></thead>
  <tbody>
  @forelse($phongs as $p)
    <tr>
      <td>@if($p->anh_url || $p->anh_minh_hoa_url)<img src="{{ $p->anh_url ?: $p->anh_minh_hoa_url }}" alt="" class="rounded" style="width:60px;height:45px;object-fit:cover">@else<div class="bg-light border rounded text-center text-muted small" style="width:60px;height:45px;line-height:45px">—</div>@endif</td>
      <td class="fw-semibold">{{ $p->ma_phong }}</td>
      <td>{{ $p->ten_phong }}<div class="small text-muted">{{ $p->loaiPhong->ten }} · {{ $p->tien_nghis_count }} tiện nghi</div></td>
      <td>{{ $p->khu_vuc }}</td>
      <td class="text-end">{{ number_format($p->gia_co_ban, 0, ',', '.') }} ₫</td>
      <td>{{ $p->so_khach_toi_da }}</td>
      <td><span class="badge bg-{{ $p->dang_mo_ban ? 'success' : 'secondary' }}">{{ $p->dang_mo_ban ? 'Đang mở bán' : 'Đang ẩn' }}</span></td>
      <td>
        <div class="d-flex flex-wrap gap-1">
          <a href="{{ route('admin.rooms.edit', $p) }}" class="btn btn-sm btn-outline-primary py-0">Sửa</a>
          <form method="POST" action="{{ route('admin.rooms.toggle', $p) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary py-0">{{ $p->dang_mo_ban ? 'Ẩn' : 'Mở bán' }}</button></form>
          <form method="POST" action="{{ route('admin.rooms.destroy', $p) }}" data-confirm="Xóa phòng {{ $p->ma_phong }}? Chỉ xóa được phòng chưa từng có đơn.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0">Xóa</button></form>
        </div>
      </td>
    </tr>
  @empty
    <tr><td colspan="8" class="text-center text-muted py-4">Không có phòng nào.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
{{ $phongs->links() }}
@endsection
